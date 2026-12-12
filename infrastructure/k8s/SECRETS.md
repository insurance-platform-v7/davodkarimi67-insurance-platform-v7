# Kubernetes Secret Management

The blank base/secret.yaml manifest is not included in Kustomize output.
Do not deploy with empty credentials.

Required keys:
- APP_KEY
- DB_PASSWORD
- REDIS_PASSWORD

Create secrets through a secure deployment process, using values supplied
from an approved secret manager or protected CI environment variables.
Never commit real secret values or print them in logs.

Expected names after Kustomize overlays:
- Base: backend-secret
- Stage: backend-secret-stage
- Production: backend-secret-prod

Create each Secret in its matching Kubernetes namespace before deployment.
Production deployment remains blocked until valid credentials are provisioned.
