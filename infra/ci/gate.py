#!/usr/bin/env python3
"""Record checks and derive fail-closed, release-bound gate decisions."""

import argparse
import datetime as dt
import json
import os
import pathlib
import re
import subprocess
import sys

STATUSES = {"PASS", "FAIL", "BLOCKED", "PENDING_VERIFICATION", "NOT_APPLICABLE"}
DECISIONS = {
    "ci": ("CI_APPROVED", "CI_REJECTED"),
    "delivery": ("DELIVERY_APPROVED", "DELIVERY_REJECTED"),
    "pre_deployment": ("PRE_DEPLOYMENT_APPROVED", "PRE_DEPLOYMENT_REJECTED"),
    "deployment": ("DEPLOYMENT_APPROVED", "DEPLOYMENT_FAILED"),
    "rollback": ("ROLLBACK_SUCCESS", "ROLLBACK_FAILED"),
}


def now():
    return dt.datetime.now(dt.timezone.utc).isoformat()


def context(args):
    sha = args.sha.lower()
    if not re.fullmatch(r"[a-f0-9]{40}", sha):
        raise ValueError("A full 40-character source commit SHA is required")
    if not args.run_id or not args.environment:
        raise ValueError("Run ID and environment are required")
    checksum = (args.artifact_sha256 or "").lower()
    if checksum and not re.fullmatch(r"[a-f0-9]{64}", checksum):
        raise ValueError("Artifact checksum must be SHA-256")
    return {"workflow_run_id": str(args.run_id), "commit_sha": sha,
            "artifact_sha256": checksum or None, "target_environment": args.environment}


def write_json(path, data):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(data, indent=2, sort_keys=True) + "\n", encoding="utf-8")


def record(args):
    ctx = context(args)
    if args.result not in STATUSES:
        raise ValueError("Invalid result")
    if args.result == "NOT_APPLICABLE" and not args.optional:
        raise ValueError("Only an explicitly optional check may be not applicable")
    if args.command and args.result != "PASS":
        raise ValueError("Commands must start as PASS; execution determines failure")
    outcome = args.result
    reason = args.reason
    if args.command:
        finished = subprocess.run(args.command, check=False)
        if finished.returncode:
            outcome = "FAIL"
            reason = f"Command exited with status {finished.returncode}"
    entry = {**ctx, "check_name": args.name, "check_result": outcome,
             "evidence_reference": args.evidence, "execution_timestamp": now(),
             "optional": args.optional, "failure_reason": reason if outcome != "PASS" else None}
    write_json(pathlib.Path(args.directory) / f"{args.name}.json", entry)
    print(f"{args.name}: {outcome}")
    return 0 if outcome == "PASS" or (outcome == "NOT_APPLICABLE" and args.optional) else 1


def evaluate(args):
    ctx = context(args)
    required = [item.strip() for item in args.required.split(",") if item.strip()]
    failures = []
    checks = []
    if not required or len(set(required)) != len(required):
        failures.append("Required checks must be a nonempty unique list")
    for name in required:
        path = pathlib.Path(args.directory) / f"{name}.json"
        try:
            entry = json.loads(path.read_text(encoding="utf-8"))
            if not isinstance(entry, dict):
                raise ValueError("Check must be an object")
        except (OSError, ValueError):
            failures.append(f"{name}: missing or invalid evidence")
            continue
        checks.append(entry)
        if entry.get("check_name") != name:
            failures.append(f"{name}: check identity mismatch")
        for key, value in ctx.items():
            if entry.get(key) != value:
                failures.append(f"{name}: {key} mismatch")
        if entry.get("check_result") != "PASS":
            failures.append(f"{name}: required result is {entry.get('check_result')}")
        if not entry.get("evidence_reference") or not entry.get("execution_timestamp"):
            failures.append(f"{name}: missing evidence reference or timestamp")
        if args.stage in ("ci", "delivery"):
            reference = pathlib.Path(str(entry.get("evidence_reference", "")))
            evidence_root = pathlib.Path(args.directory).parent.resolve()
            resolved = (evidence_root / reference).resolve()
            if not resolved.is_relative_to(evidence_root) or not resolved.is_file():
                failures.append(f"{name}: evidence file missing or outside evidence directory")
    passed, rejected = DECISIONS[args.stage]
    decision = rejected if failures else passed
    report = {**ctx, "stage": args.stage, "approval_decision": decision,
              "execution_timestamp": now(), "required_checks": required,
              "checks": checks, "failure_reason": "; ".join(failures) if failures else None}
    write_json(pathlib.Path(args.output), report)
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    lines = [f"## {decision}", "", f"Source: `{ctx['commit_sha']}`",
             f"Run: `{ctx['workflow_run_id']}` · Target: `{ctx['target_environment']}`", "",
             "| Required check | Result |", "| --- | --- |"]
    found = {entry.get("check_name"): entry for entry in checks}
    lines += [f"| {name} | {found.get(name, {}).get('check_result', 'MISSING')} |" for name in required]
    if failures:
        lines += ["", "**Blocking reasons:** " + "; ".join(failures)]
    if summary:
        with open(summary, "a", encoding="utf-8") as handle:
            handle.write("\n".join(lines) + "\n")
    print(decision)
    return 0 if not failures else 1


def bind(args):
    ctx = context(args)
    if not ctx["artifact_sha256"]:
        raise ValueError("Artifact checksum is required for binding")
    directory = pathlib.Path(args.directory)
    paths = sorted(directory.glob("*.json"))
    if not paths:
        raise ValueError("No check evidence to bind")
    entries = []
    for path in paths:
        entry = json.loads(path.read_text(encoding="utf-8"))
        for key in ("workflow_run_id", "commit_sha", "target_environment"):
            if entry.get(key) != ctx[key]:
                raise ValueError(f"{path.name}: source binding mismatch")
        if entry.get("artifact_sha256") not in (None, ctx["artifact_sha256"]):
            raise ValueError(f"{path.name}: already bound to another artifact")
        entry["artifact_sha256"] = ctx["artifact_sha256"]
        entries.append((path, entry))
    for path, entry in entries:
        write_json(path, entry)
    print(f"Bound {len(entries)} checks to artifact {ctx['artifact_sha256']}")
    return 0


def main():
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest="action", required=True)
    for action in ("record", "evaluate", "bind"):
        p = sub.add_parser(action)
        for flag in ("run-id", "sha", "environment", "directory"):
            p.add_argument("--" + flag, required=True)
        p.add_argument("--artifact-sha256")
        if action == "record":
            p.add_argument("--name", required=True)
            p.add_argument("--result", choices=sorted(STATUSES), default="PASS")
            p.add_argument("--evidence", required=True)
            p.add_argument("--reason")
            p.add_argument("--optional", action="store_true")
            p.add_argument("command", nargs=argparse.REMAINDER)
        elif action == "evaluate":
            p.add_argument("--stage", choices=sorted(DECISIONS), required=True)
            p.add_argument("--required", required=True)
            p.add_argument("--output", required=True)
    args = parser.parse_args()
    if args.action == "record" and args.command and args.command[0] == "--":
        args.command.pop(0)
    try:
        return {"record": record, "evaluate": evaluate, "bind": bind}[args.action](args)
    except (OSError, ValueError) as exc:
        print(f"Gate error: {exc}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    sys.exit(main())
