# CI/CD architecture

CI runs source quality, PostgreSQL-isolated regression tests, dependency and secret scans, canonical Compose validation, and a production application image build. Delivery is tied to the exact successful CI source SHA, pushes one GHCR application image, records its digest, scans vulnerabilities, generates a single release Compose package, performs an isolated synthetic startup rehearsal, and records an SBOM, manifest, checksum, rollback assessment, and gate evidence. A missing required check rejects approval.

The deployment workflow is a fail-closed dry run. It neither connects to nor changes the campus VPS. Target identity, ingress, subnet conflict, persistent data, backup/restore, migration, and rollback checks remain pending until separately verified and authorized. See [Docker infrastructure](DOCKER_INFRASTRUCTURE.md) and [quality gates](QUALITY_GATES.md).
