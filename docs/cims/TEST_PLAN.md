# CIMS Citizens Registry Test Plan

- CI4 migration: apply `000008` to a disposable schema containing existing registry and legacy workflow tables; verify existing rows remain unchanged and rollback refuses to drop non-empty registry-tool tables.
- Reference seeder: run twice; verify permissions and registry links are idempotent, retired built-in submenus and access rows are removed, custom links remain, and existing administrator grants are preserved.
- Citizen and household workflows: search/filter/export, registration, profile edits, validation, archival, household membership changes, duplicate review, and separately approved merges.
- CSV import: required headers, size/row limits, malformed dates, missing or unknown barangay, existing and in-file duplicates, preview counts, cancel, post only valid rows, and repeated-post rejection.
- CBMS: create scoped/unscoped rounds, reject observations from other barangays, record/update observations, verify/reject decisions, audit records, and closed-round write rejection.
- Cards and access: print the local CID card, issue/revoke/download configured QR cards, verify session and CIMS action permissions, and retain the citizen/household API response contracts.
- Retirement regression: portal, appointment, certificate, notification, survey, assistance, mapping, and integration routes are no longer routed; their existing tables remain untouched.

The focused CI4 registry suite covers service/database behaviors. Staging migration against a copy of a populated deployment database and authenticated browser acceptance remain deployment checks.
