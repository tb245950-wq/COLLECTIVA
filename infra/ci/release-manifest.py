#!/usr/bin/env python3
"""Write release provenance without embedding runtime configuration or credentials."""
import datetime as dt
import hashlib
import json
import pathlib
import subprocess
import sys
import re
import os

source_sha, ci_run_id, delivery_run_id, archive, output = sys.argv[1:]
image = os.environ.get("RELEASE_IMAGE", "")
if not re.fullmatch(r"ghcr\.io(?:/[a-z0-9_.-]+){2,}@sha256:[0-9a-f]{64}", image):
    sys.exit("Verified release image digest is required")
artifact = pathlib.Path(archive)
image_sbom = pathlib.Path(output).with_name("image-sbom.cdx.json")
if not image_sbom.is_file():
    sys.exit("Image SBOM is required")
image_sbom_sha256 = hashlib.sha256(image_sbom.read_bytes()).hexdigest()
with artifact.open("rb") as handle:
    checksum = hashlib.file_digest(handle, "sha256").hexdigest()
subject = subprocess.check_output(["git", "log", "-1", "--format=%s", source_sha], text=True).strip()
changed_paths = subprocess.check_output(["git", "diff", "--name-only", "HEAD^", "HEAD"], text=True).splitlines()
notes_path = pathlib.Path(output).with_name("release-notes.md")
notes_path.write_text("# Release notes\n\nSource: `" + source_sha + "`\n\nCommit: " + subject +
                      "\n\nChanged paths:\n" + "".join("- `" + path + "`\n" for path in changed_paths) +
                      "\nPublication and deployment require the configured automated release gates.\n", encoding="utf-8")
migrations = sorted(path.name for path in pathlib.Path("database/migrations").glob("*.php"))
changed = subprocess.run(["git", "diff", "--name-only", "HEAD^", "HEAD", "--", "database/migrations"],
                         capture_output=True, text=True, check=False)
rollback = "PENDING_VERIFICATION" if changed.returncode or changed.stdout.strip() else "PASS"
rollback_path = pathlib.Path(output).with_name("rollback-compatibility.json")
rollback_path.write_text(json.dumps({"source_sha": source_sha, "status": rollback,
                                     "changed_migrations": changed.stdout.splitlines() if changed.returncode == 0 else [],
                                     "scope": "Source migration-file diff only; campus schema and data require separate verification"}, indent=2) + "\n", encoding="utf-8")
result = {"schema": "collectiva-release-manifest-v1", "source_sha": source_sha,
          "ci_run_id": str(ci_run_id), "delivery_run_id": str(delivery_run_id),
          "build_timestamp": dt.datetime.now(dt.timezone.utc).isoformat(),
          "artifact": artifact.name, "artifact_sha256": checksum, "application_image": image,
          "migration_inventory": migrations, "rollback_compatibility": rollback,
          "rollback_compatibility_report": rollback_path.name,
          "rollback_reason": "Migration changes require operator review" if rollback != "PASS" else "No migration file changes in this commit",
          "sbom": "sbom.cdx.json", "ci_evidence": "upstream-ci/gate.json",
          "image_sbom": image_sbom.name, "image_sbom_sha256": image_sbom_sha256,
          "release_notes": notes_path.name}
pathlib.Path(output).write_text(json.dumps(result, indent=2) + "\n", encoding="utf-8")
print(checksum)
