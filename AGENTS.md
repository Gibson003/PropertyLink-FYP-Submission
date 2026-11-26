# PropertyLink production data boundary

- Official workspace: `C:\Users\User\Desktop\Gibson\Property-FYP`. Reuse the existing private repository and Render service.
- Official website: https://propertylink-fyp-demo.onrender.com . Its dedicated database is `hdsbhqkzuqucjtkivdcy`.
- Never access or modify original business project `jwoafkngsjefywyoviyr`.
- **Never create synthetic records in the live website/database for automated testing.** This includes properties, customers, payments, confirmations, documents and test uploads. Use isolated PostgreSQL and loopback browser/Storage fixtures only. Do not re-enable retired historical live-write harnesses.
- All browser mutation tests must use `tests/isolation-guard.cjs` before reading credentials or launching a browser. Database mutation tests must independently verify the loopback server and `propertylink_test_*` database identity before writing. A test flag alone is insufficient.
- Live verification is read-only business access. Normal authorized administrator login/logout is allowed; it creates session/rate-limit runtime state. Do not submit business mutation forms for verification.
- Production maintenance is a separate owner-authorized operation, never a test. It needs conclusive provenance, an exact ID/row manifest, a current verified backup and isolated restore/rehearsal, concurrent-change detection, and post-operation integrity/preservation checks. Unknown records are preserved.
- Never disable foreign keys or their constraint triggers. Normal financial/legal retention protections must remain in place. No permanent trigger/RLS/grant changes without explicit authorization.
- Never report old cleanup receipts as evidence for a later fixture. Bind evidence to exact IDs, content and run identity. Any remaining owned fixture is a failed cleanup, not a completed task.
- Do not commit credentials, environment files, database dumps, private recovery material or customer documents.
