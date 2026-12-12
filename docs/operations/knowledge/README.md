# Operational Knowledge Repository

Purpose: central index for operational runbooks, FAQs, troubleshooting,
known errors, and operational templates.

## Existing authoritative runbooks
- `docs/runbooks/`
- `docs/incident-playbooks/`
- `docs/governance/V7.5-Security-Operations-Runbooks.md`

Do not duplicate existing procedures. Add links or concise references where
possible; keep the authoritative source in its existing location.

## Knowledge categories
- `runbooks/` — operational procedures and recovery instructions
- `faqs/` — recurring operator/user questions
- `troubleshooting/` — symptoms, safe checks, remediation, escalation
- `known-errors/` — known issue, workaround, fix status
- `templates/` — incident, postmortem, CSI and service report templates

## Required metadata
Every knowledge item should include an ID, owner role, version, last reviewed
date, scope, prerequisites, safe procedure, verification, stop/rollback
conditions, and escalation path.

Never store credentials, tokens, secrets, or unnecessary personal data here.
