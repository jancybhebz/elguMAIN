# CIMS Implementation Notes

This delivery extends the existing CI4 application with an internal citizen and household registry, identity workflows, a configurable citizen service portal, and initial operational workspaces for Phases 4–7. It reuses the current login and menu access system and CIMS action-level role permissions.

## Install

1. Confirm the application is connected to a development or staging database and make a backup.
2. Set the existing CI4 encryption key and separate random `CIMS_CONTACT_LOOKUP_KEY` and `CIMS_ID_LOOKUP_KEY` values of at least 32 characters. Citizen contact fields and external identity references are encrypted; keyed lookup digests support matching without storing plaintext identifiers.
3. Apply CI4 migrations with `php spark migrate`.
4. Run the idempotent reference/menu/permission seeder with `php spark db:seed CimsReferenceSeeder`.
5. Grant the intended staff roles CIMS menu access through the existing Users → Role Access page, then grant their action permissions from CIMS → Registry → Role Permissions.

The seeder grants the existing role ID 1 access and CIMS permissions and idempotently seeds Paete's nine barangays with their PSGC codes. It does not create roles, citizens, or programs.

## Features

- Database-backed dashboard counts and barangay/residency summaries.
- Citizen registration, profile, edit, archival, contact and address history.
- Household registration, membership, removal, transfer, head changes, archival, and event snapshots.
- Configurable classification values and unverified citizen classification assignments.
- Server-side DataTables and authenticated `/api/v1/cims` endpoints.
- CIMS audit history and role permission management.
- Staff identity verification, private document scan/review, duplicate triage, approved merge requests, encrypted identity references, and evidence-backed relationships.
- Citizen portal account enrollment with email verification, staff-reviewed record linking, profile correction and privacy requests, documents, appointments, certificate requests, and notification preferences.
- Opaque revocable CIMS QR credentials, QR appointment check-in, certificate templates and separately reviewed issuance, plus rate-limited public verification pages.
- Email delivery queue with encrypted payloads and retries, dispatched by `php spark cims:notifications:dispatch [limit]`.
- Phase 4 foundation: versioned survey publishing, enumerator assignment, validated answer submission with offline client UUID deduplication, and staff review decisions.
- Phase 5 foundation: program setup, application submission, eligibility review, separate approval, bounded releases, and acknowledgment digests.
- Phase 6 foundation: permission-gated restricted household coordinate capture.
- Phase 7 foundation: idempotent event IDs, payload hashes, inbox/outbox queue records, failure retry, and audit entries.

## Phase 2 and 3 configuration

All public features default to disabled. `CIMS_ENABLED` enables the module. Before enabling portal enrollment, configure `CIMS_PUBLIC_PORTAL_ENABLED=true`, an existing low-privilege `CIMS_PORTAL_ROLE_ID` (ID must be greater than 1), a valid `CIMS_PUBLIC_BASE_URL`, the CI4 encryption key, SMTP, and `CIMS_MAIL_ENABLED=true`. Require HTTPS in production. Citizen accounts cannot access records until email is verified and staff approve each record link after identity review.

Set `CIMS_PRIVATE_STORAGE_PATH` to a directory outside the public web root. Uploaded evidence is private, limited by `CIMS_DOCUMENT_MAX_MB`, signature-checked, and withheld from download until a staff scanner records a clean result and a separate reviewer approves it. The scanner attestation records a tool name; it is not a substitute for configuring an actual malware scanner or quarantine process.

QR cards require `CIMS_QR_ENABLED=true`, a random `CIMS_QR_SIGNING_KEY` of at least 32 characters, and an optional `CIMS_QR_KEY_ID`. Certificate verification also requires `CIMS_CERTIFICATE_VERIFY_ENABLED=true`. Public verification reveals only the minimum credential result and applies per-IP rate limits. The municipal CIMS card is not a PhilSys ID.

Certificate types remain inactive unless a role with `cims.certificates.activate` activates them. Request review and issuance are separate permissions, and the service enforces separate reviewers/issuers. Appointment slots use Manila local time in staff forms and store UTC. SMS delivery and third-party API clients remain disabled pending provider credentials, client provisioning, scopes, and a sync worker.

After migrations are applied, run `php spark db:seed CimsReferenceSeeder`, grant intended role access and permissions, configure services with approved templates and operating procedures, then run the focused CIMS test suite against the test database before using real data. Do not use `.env` production credentials in local test runs.

## API

See [API_REFERENCE.md](API_REFERENCE.md). Session authentication and the application CSRF protection are required. DataTables list endpoints use the native DataTables request and response format.

## Phase 4–7 operational limits

Apply the additive `2026-11-22-000007_CreateCimsPhasesFourToSeven` migration and rerun `php spark db:seed CimsReferenceSeeder` to provision Phase 4–7 tables, role permissions, and submenu entries. Assign permissions through the existing CIMS Role Permissions page.

Survey capture currently accepts a single online submission (or a client UUID for duplicate detection); it does not cache encrypted drafts, register devices, implement batch synchronization, or resolve conflicts. Questionnaire alignment is configurable and does not assert PSA certification or formal CBMS compatibility.

Assistance decisions and releases are traceable but do not replace municipal accounting, fund checks, program eligibility rules, payout integration, or legally approved acknowledgments. Reviewer and approver must be separate accounts.

Mapping records precise household coordinates behind `cims.gis.view` and `cims.gis.manage`. There is no interactive tile map, public map, location generalization, aggregate dashboard, or export. Do not capture coordinates without an approved purpose and privacy notice.

Integration events can be queued and retried from the staff workspace, but no API client issuance, bearer authentication, field-scoped API, background delivery worker, signature verification, or reconciliation protocol is enabled. Use approved test data until those controls are implemented.

## Existing operational limits

This implementation is not production sign-off for the full 26-area specification. Do not load real records until deployment versions, encryption, access purpose, privacy governance, scanner operations, backup/restore, Phase 4–7 controls, and UAT have been approved.
