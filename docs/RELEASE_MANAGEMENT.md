# Release management

Delivery produces one archive containing one active `compose.yaml` and its read-only infrastructure configuration. The Compose file references the approved GHCR application image by digest and contains no build step. `manifest.json` records source SHA, image digest, archive SHA-256, CI and Delivery run IDs, migration inventory, SBOM, and rollback assessment. Operators must verify the package before a separately authorized deployment; they do not edit a release revision variable in `.env`.

Normal container startup after provisioning, authorization, backup, and any separately approved migrations is `docker compose pull`, `docker compose up -d --wait`, and `docker compose ps` from the release directory. The canonical source is not deployable. See [Docker infrastructure](DOCKER_INFRASTRUCTURE.md).
