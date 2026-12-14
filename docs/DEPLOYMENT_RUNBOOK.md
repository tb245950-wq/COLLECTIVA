# Campus deployment runbook — authorization pending

No campus VPS action is authorized. Use [Docker infrastructure](DOCKER_INFRASTRUCTURE.md) for the current Compose layout, prerequisites, network preflight, and startup commands. The generated release package, not the canonical source, is the deployment input. DevOps owns ingress to internal Nginx port 80 and external TLS. The dry-run workflow records unverified target checks as pending and rejects approval. Migrations, public publication, account registration, and competition activation are separate decisions.
