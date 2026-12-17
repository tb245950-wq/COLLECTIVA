# Container architecture

The canonical production source is `Dockerfile` and `compose.yaml`. A locally built `collectiva-app:manual` image supplies PHP-FPM, queue and scheduler. Compose also defines internal Nginx, PostgreSQL, Redis and ClamAV. The database, scanner data, Redis data and private application storage use persistent host paths. Nginx does not mount private storage. No host ports are published. The application trusts only the dedicated Nginx address.

Campus DevOps owns host capacity, existing data, ingress and network verification. See [manual deployment](DEPLOYMENT.md) for prerequisites, update, backup and rollback. Historical reports describe prior automation and are retained as evidence; they are not current operating instructions.
