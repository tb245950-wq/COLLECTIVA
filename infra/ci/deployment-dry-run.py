#!/usr/bin/env python3
"""Inspect delivery evidence, then record unverified production preflight checks."""
import datetime as dt
import hashlib
import json
import os
import pathlib
import sys
import re
import tarfile

root = pathlib.Path("release-evidence")
manifest = json.loads((root / "manifest.json").read_text(encoding="utf-8"))
gate = json.loads((root / "gate.json").read_text(encoding="utf-8"))
sha = os.environ["SOURCE_SHA"]
checksum = os.environ["ARTIFACT_SHA256"]
delivery_run = os.environ["DELIVERY_RUN_ID"]
if any((manifest.get("source_sha") != sha,
        manifest.get("artifact_sha256") != checksum,
        manifest.get("delivery_run_id") != delivery_run,
        gate.get("approval_decision") != "DELIVERY_APPROVED",
        gate.get("commit_sha") != sha,
        gate.get("artifact_sha256") != checksum,
        gate.get("workflow_run_id") != delivery_run,
        gate.get("target_environment") != "delivery")):
    sys.exit("Delivery approval does not match exact source, run, and artifact")
required_delivery = {"upstream_ci", "image_digest", "image_scan", "image_sbom", "release_compose", "rehearsal", "release_manifest"}
if set(gate.get("required_checks", [])) != required_delivery:
    sys.exit("Delivery gate has an unexpected required-check set")
checks_by_name = {check.get("check_name"): check for check in gate.get("checks", []) if isinstance(check, dict)}
for name in required_delivery:
    check = checks_by_name.get(name, {})
    if any((check.get("check_result") != "PASS", check.get("commit_sha") != sha,
            check.get("workflow_run_id") != delivery_run, check.get("target_environment") != "delivery",
            check.get("artifact_sha256") != checksum)):
        sys.exit(f"Delivery check is missing or mismatched: {name}")
archive_name = manifest.get("artifact")
if not isinstance(archive_name, str) or pathlib.Path(archive_name).name != archive_name:
    sys.exit("Invalid release archive name")
archive = root / archive_name
with archive.open("rb") as handle:
    actual_checksum = hashlib.file_digest(handle, "sha256").hexdigest()
if actual_checksum != checksum:
    sys.exit("Downloaded release archive checksum mismatch")
image = manifest.get("application_image", "")
if not re.fullmatch(r"ghcr\.io(?:/[a-z0-9_.-]+){2,}@sha256:[0-9a-f]{64}", image):
    sys.exit("Delivery image digest missing")
with tarfile.open(archive, "r:gz") as package:
    compose_files = [item for item in package.getmembers() if item.name.removeprefix("./") == "compose.yaml"]
    if len(compose_files) != 1:
        sys.exit("Release Compose file count mismatch")
    compose = package.extractfile(compose_files[0]).read().decode()
    if compose.count("image: " + image) != 1 or "  build:" in compose:
        sys.exit("Release Compose digest mismatch")

checks = ["delivery_evidence", "integration_authorization", "target_identity",
          "runner_attestation", "resource_capacity", "container_runtime", "network_conflicts", "postgresql_health",
          "nginx_health", "clamav_health", "queue_health", "production_env",
          "backup_restore", "migration_compatibility", "previous_release", "deployment_lock"]
directory = pathlib.Path("preflight-evidence/checks")
directory.mkdir(parents=True, exist_ok=True)
for name in checks:
    passed = name == "delivery_evidence"
    record = {"workflow_run_id": os.environ["GITHUB_RUN_ID"], "commit_sha": sha,
              "artifact_sha256": checksum, "target_environment": "campus-vps",
              "check_name": name, "check_result": "PASS" if passed else "PENDING_VERIFICATION",
              "evidence_reference": "release-evidence/gate.json" if passed else "manual campus VPS discovery and operator evidence required",
              "execution_timestamp": dt.datetime.now(dt.timezone.utc).isoformat(),
              "optional": False, "failure_reason": None if passed else "No authorized production verification"}
    (directory / f"{name}.json").write_text(json.dumps(record, indent=2) + "\n", encoding="utf-8")
print("Delivery evidence matched; production preflight remains PENDING_VERIFICATION")
