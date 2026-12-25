# Incident response
1. Restrict access/maintenance; stop compromised upload/integration and affected queues without destroying evidence. Notify accountable operator.
2. Preserve private logs/DB/media snapshots, dates and audit trail; do not expose PII or secrets. Determine impacted identities/objects.
3. Revoke compromised sessions/credentials, rotate affected secrets through planned procedure. APP_KEY rotation may make encrypted MFA/leads/backup inaccessible; verify recoverability and previous keys first.
4. Patch root cause, validate restored clean copy and add regression tests; compare CDN/cache state and remove affected objects through authorized procedure.
5. Document timeline, scope, mitigations, privacy notification assessment with qualified local review, and remaining risks. No automated destructive incident actions.
