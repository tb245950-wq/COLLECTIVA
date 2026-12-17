#!/usr/bin/env python3
"""Render one deployable Compose file from the canonical source and pushed digest."""
import argparse
import pathlib
import re
import sys

parser = argparse.ArgumentParser()
parser.add_argument("source", type=pathlib.Path)
parser.add_argument("destination", type=pathlib.Path)
parser.add_argument("image")
args = parser.parse_args()
if not re.fullmatch(r"ghcr\.io(?:/[a-z0-9_.-]+){2,}@sha256:[0-9a-f]{64}", args.image):
    sys.exit("A fully qualified GHCR application image digest is required")
source = args.source.read_text()
if source.count("image: collectiva-app:unreleased") != 1:
    sys.exit("Canonical application image marker missing or duplicated")
build = "    build:\n        context: .\n        dockerfile: Dockerfile\n"
if source.count(build) != 1:
    sys.exit("Canonical build declaration changed")
rendered = source.replace("image: collectiva-app:unreleased", "image: " + args.image).replace(build, "")
if args.destination.exists():
    sys.exit("Release Compose destination already exists")
args.destination.parent.mkdir(parents=True, exist_ok=True)
args.destination.write_text(rendered)
print(args.destination)
