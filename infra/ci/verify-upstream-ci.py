#!/usr/bin/env python3
"""Bind a downloaded CI decision to the workflow_run event, source, and environment."""
import json
import os
import pathlib
import sys

data = json.loads(pathlib.Path(sys.argv[1]).read_text(encoding="utf-8"))
expected = {"approval_decision": "CI_APPROVED", "stage": "ci",
            "commit_sha": os.environ["SOURCE_SHA"], "workflow_run_id": os.environ["SOURCE_RUN_ID"],
            "target_environment": "ci", "artifact_sha256": None}
for key, value in expected.items():
    if data.get(key) != value:
        sys.exit(f"CI evidence mismatch: {key}")
if data.get("failure_reason") or not data.get("required_checks"):
    sys.exit("CI gate is incomplete")
if not {"docker_build", "image_runtime", "image_scan", "image_sbom"}.issubset(data["required_checks"]):
    sys.exit("CI image security checks are missing")
checks = {check.get("check_name"): check for check in data.get("checks", []) if isinstance(check, dict)}
for name in data["required_checks"]:
    check = checks.get(name)
    if not check or check.get("check_result") != "PASS" or check.get("commit_sha") != expected["commit_sha"] or check.get("workflow_run_id") != expected["workflow_run_id"]:
        sys.exit(f"CI check evidence invalid: {name}")
print("Upstream CI evidence matches exact source and run")
