# PropertyLink — Real Estate Listing & Management

Official website: https://propertylink-fyp-demo.onrender.com/

Administrator login: https://propertylink-fyp-demo.onrender.com/admin/login.php

Use the existing hosted application for business. Property Management is the property inventory; no duplicate local demonstration site is needed.

## Current verified scope

The current release source focuses on property/customer management, follow-ups, viewings, standalone PDF exchange and a property handover checkbox with Malaysia time. Transactions and transaction summaries are retired; old records, receipts and private document versions remain retained. See [the current implementation report](docs/PROPERTYLINK-SIMPLE-PDF-HANDOVER-REPORT.md) for deployment status and actual verification.

The owner-approved 20261102 standalone agreement migration is non-destructive. Historical financial models and cleanup reports describe earlier releases, not current account balances or an active purchase-money custody feature. Never use synthetic fixtures on the hosted website.

## One development workspace

Open `C:\Users\User\Desktop\Gibson\Property-FYP` in VS Code. It tracks the existing private GitHub repository. Git Credential Manager stores authentication; never paste keys into source, command arguments or chat.

1. Edit the existing source and test with explicitly isolated PostgreSQL fixtures.
2. Review exact files and staged diffs; scan for credentials and personal data.
3. Commit reviewed paths and `git push origin main`.
4. In the existing Render service, select Manual Deploy → Deploy latest commit.
5. Wait for Live, check the actual commit, HTTPS website and admin functionality.

Do not assume pushes automatically deploy. Do not force-push, recreate services, access the protected original project or execute schema.sql against an existing database. Legacy local .env is private historical configuration and is not the Render environment; do not start it against protected or live business data for tests.

## Runtime and tests

Render uses deploy/Dockerfile.free and entrypoint-free.sh with secure provider environment variables, TLS PostgreSQL and protected server-only Storage credentials. Legacy technical isolation variable/schema names remain for target safety, not public branding. Never disable target guards to remove the word demo.

Startup does not seed or migrate. Production seed/media commands refuse before database initialization; fixture assets remain for isolated tests only. Test scripts requiring --isolated and loopback database identities must never be adapted casually to live business data.

Keep .env, dumps, recovery keys, customer data and private documents outside Git and submission packages. Preserve third-party licenses, financial disclaimers and historical academic records. Manual encrypted backups are verified; ongoing off-device backup/alerting and commercial availability commitments are not configured.

Detailed evidence: docs/PROPERTYLINK-FINAL-LIVE-VERIFICATION.md and the other production-conversion reports.


Production testing boundary: never create synthetic records on the official live website. Use isolated loopback PostgreSQL/browser/Storage fixtures only. See [AGENTS.md](AGENTS.md) and [verified residual cleanup](docs/PROPERTYLINK-SYNTHETIC-DATA-CLEANUP-20261029.md).
