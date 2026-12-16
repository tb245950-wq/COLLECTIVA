#!/usr/bin/env python3
"""Fail closed on unsafe production Compose topology and mutable app releases."""
import argparse
import ipaddress
import json
import pathlib
import re
import subprocess
import sys

parser = argparse.ArgumentParser()
parser.add_argument("compose", type=pathlib.Path)
parser.add_argument("--release", action="store_true")
parser.add_argument("--digest")
args = parser.parse_args()
command = ["docker", "compose", "--env-file", "/dev/null", "-f", str(args.compose), "config", "--format", "json"]
result = subprocess.run(command, text=True, capture_output=True, check=False)
if result.returncode:
    sys.exit(result.stderr)
configuration = json.loads(result.stdout)
services = configuration["services"]
expected = {"clamav", "database", "redis", "app", "queue", "scheduler", "web"}
if set(services) != expected:
    sys.exit(f"Unexpected services: {set(services) ^ expected}")
for name, service in services.items():
    if service.get("ports") or service.get("network_mode") == "host" or service.get("privileged"):
        sys.exit(f"Unsafe port or privilege on {name}")
    if not service.get("healthcheck"):
        sys.exit(f"Missing service healthcheck on {name}")
dependencies = {
    "clamav": set(),
    "database": {"clamav"},
    "redis": {"database"},
    "app": {"clamav", "database", "redis"},
    "queue": {"app"},
    "scheduler": {"app"},
    "web": {"app", "queue", "scheduler"},
}
for name, required in dependencies.items():
    actual = services[name].get("depends_on", {})
    if set(actual) != required or any(item.get("condition") != "service_healthy" for item in actual.values()):
        sys.exit(f"Startup dependency graph changed for {name}")
mounts = {
    "clamav": ("/srv/collectiva/data/clamav", "/var/lib/clamav"),
    "database": ("/srv/collectiva/data/postgres", "/var/lib/postgresql/data"),
    "redis": ("/srv/collectiva/data/redis", "/data"),
    "app": ("/srv/collectiva/data/storage", "/var/www/html/storage"),
    "queue": ("/srv/collectiva/data/storage", "/var/www/html/storage"),
    "scheduler": ("/srv/collectiva/data/storage", "/var/www/html/storage"),
}
for name, (source, target) in mounts.items():
    if not any(volume.get("source") == source and volume.get("target") == target for volume in services[name].get("volumes", [])):
        sys.exit(f"Persistent data mount missing on {name}")
if any("storage" in volume.get("target", "") for volume in services["web"].get("volumes", [])):
    sys.exit("Nginx must not mount application storage")
for name in ("app", "queue", "scheduler"):
    image = services[name]["image"]
    if args.release:
        if not args.digest or not re.fullmatch(r"sha256:[0-9a-f]{64}", args.digest):
            sys.exit("Release requires verified image digest")
        if not image.startswith("ghcr.io/") or not image.endswith("@" + args.digest):
            sys.exit(f"Application image digest mismatch on {name}")
        if "build" in services[name]:
            sys.exit("Deployable release must not build on target")
    elif image != "collectiva-app:unreleased":
        sys.exit("Canonical source image reference changed unexpectedly")
expected_networks = {"frontend": "172.30.10.0/24", "backend": "172.30.20.0/24"}
for name, subnet in expected_networks.items():
    actual = configuration["networks"][name]["ipam"]["config"][0]["subnet"]
    if ipaddress.ip_network(actual) != ipaddress.ip_network(subnet):
        sys.exit(f"Unexpected {name} subnet")
if not configuration["networks"]["backend"].get("internal"):
    sys.exit("Backend network must be internal")
if set(services["web"]["networks"]) != {"frontend"}:
    sys.exit("Nginx network membership changed")
if set(services["database"]["networks"]) != {"backend"}:
    sys.exit("Database network membership changed")
web_address = services["web"]["networks"]["frontend"]["ipv4_address"]
app_environment = services["app"]["environment"]
if web_address != "172.30.10.10" or app_environment.get("TRUSTED_PROXIES") != web_address or app_environment.get("COLLECTIVA_WEB_IP") != web_address:
    sys.exit("Dedicated Nginx address and trusted proxy must match exactly")
if services["web"].get("user") != "101:101" or services["web"].get("privileged"):
    sys.exit("Nginx must use its non-root user")
if any(token in args.compose.read_text() for token in ("COLLECTIVA_RELEASE_REVISION", "DOCKER_SUBNET", "APP_IMAGE_TAG", "${")):
    sys.exit("Obsolete Compose environment variable")
print("Compose topology, subnet, port isolation and application image strategy validated")
