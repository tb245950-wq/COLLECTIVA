#!/usr/bin/env python3
"""Check release manifest, archive, and CycloneDX metadata before approval."""
import hashlib
import json
import os
import pathlib
import sys
import re
import tarfile

root = pathlib.Path(sys.argv[1])
manifest = json.loads((root / "manifest.json").read_text())
sbom = json.loads((root / "sbom.cdx.json").read_text())
image_sbom_path = root / "image-sbom.cdx.json"
if manifest.get("image_sbom") != image_sbom_path.name or not image_sbom_path.is_file():
    sys.exit("Image SBOM is missing")
image_sbom_bytes = image_sbom_path.read_bytes()
if hashlib.sha256(image_sbom_bytes).hexdigest() != manifest.get("image_sbom_sha256"):
    sys.exit("Image SBOM checksum mismatch")
image_sbom = json.loads(image_sbom_bytes)
if image_sbom.get("bomFormat") != "CycloneDX" or not image_sbom.get("components"):
    sys.exit("Invalid image SBOM")
archive = root / manifest["artifact"]
expected = {"source_sha": os.environ["SOURCE_SHA"],
            "ci_run_id": str(os.environ["SOURCE_RUN_ID"]),
            "delivery_run_id": str(os.environ["GITHUB_RUN_ID"])}
for key, value in expected.items():
    if manifest.get(key) != value:
        sys.exit(f"Release manifest mismatch: {key}")
with archive.open("rb") as handle:
    actual_checksum = hashlib.file_digest(handle, "sha256").hexdigest()
if actual_checksum != manifest.get("artifact_sha256"):
    sys.exit("Artifact checksum mismatch")
image = manifest.get("application_image", "")
if not re.fullmatch(r"ghcr\.io(?:/[a-z0-9_.-]+){2,}@sha256:[0-9a-f]{64}", image):
    sys.exit("Missing immutable application image digest")
with tarfile.open(archive, "r:gz") as package:
    entries = package.getmembers()
    for item in entries:
        name = item.name.removeprefix("./")
        if item.issym() or item.islnk() or item.name.startswith("/") or ".." in pathlib.PurePosixPath(item.name).parts:
            sys.exit("Unsafe release package entry")
        if name in {".env", ".git"} or name.endswith((".pem", ".key", ".dump", ".backup")):
            sys.exit("Secret or runtime data in release package")
    compose_entries = [item for item in entries if item.name.removeprefix("./") == "compose.yaml"]
    if len(compose_entries) != 1:
        sys.exit("Release package must contain exactly one active Compose file")
    names = {item.name.removeprefix("./") for item in entries}
    required_files = {
        "config/infra/nginx/default.conf",
        "config/infra/php/php.ini",
        "config/infra/php/fpm.conf",
        "config/infra/clamav/clamd.conf",
        "config/infra/postgres/init-app-role.sh",
        "scripts/deployment/check-network-conflicts.py",
    }
    if not required_files.issubset(names):
        sys.exit("Release package is missing required infrastructure files")
    compose_text = package.extractfile(compose_entries[0]).read().decode()
    if compose_text.count("image: " + image) != 1 or "collectiva-app:unreleased" in compose_text or "  build:" in compose_text:
        sys.exit("Release Compose image is not immutable")
if sbom.get("bomFormat") != "CycloneDX" or sbom.get("specVersion") != "1.5" or not sbom.get("components"):
    sys.exit("Missing or invalid SBOM")
if sbom.get("metadata", {}).get("component", {}).get("version") != os.environ["SOURCE_SHA"]:
    sys.exit("SBOM source mismatch")
if manifest.get("release_notes") != "release-notes.md" or not (root / "release-notes.md").is_file():
    sys.exit("Release notes missing")
if not manifest.get("migration_inventory"):
    sys.exit("Migration inventory missing")
rollback_report = root / "rollback-compatibility.json"
if manifest.get("rollback_compatibility_report") != rollback_report.name or not rollback_report.is_file():
    sys.exit("Rollback compatibility report missing")
if json.loads(rollback_report.read_text()).get("status") != manifest.get("rollback_compatibility"):
    sys.exit("Rollback compatibility report mismatch")
if manifest.get("rollback_compatibility") != "PASS":
    sys.exit("Code rollback compatibility is not verified")
print("Release manifest, SBOM, rollback report, and archive checksum verified")
