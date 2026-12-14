#!/usr/bin/env python3
"""Refuse any destructive test command unless the database is the CI-only PostgreSQL service."""
import os
import sys
import xml.etree.ElementTree as ET

required = {"DB_CONNECTION": "pgsql", "DB_HOST": "127.0.0.1",
            "DB_PORT": "5432", "DB_DATABASE": "plai_collectiva_test",
            "DB_USERNAME": "collectiva", "APP_ENV": "testing"}
for key, value in required.items():
    if os.environ.get(key) != value:
        sys.exit(f"Unsafe test database configuration: {key}")
if os.environ.get("DB_URL"):
    sys.exit("DB_URL must be unset for isolated tests")
tree = ET.parse("phpunit.xml")
configured = {node.attrib["name"]: node.attrib.get("value", "") for node in tree.findall(".//env")}
for key, value in required.items():
    if configured.get(key) != value and key != "APP_ENV":
        sys.exit(f"phpunit.xml differs from isolated test database: {key}")
print("Isolated PostgreSQL test database identity verified")
