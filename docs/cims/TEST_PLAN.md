# CIMS Phase 1 Test Plan

- CI4 migration syntax and schema: apply to a fresh disposable MySQL 8 schema and a copy of the current schema; verify unique keys, foreign keys, indexes, and rollback behavior.
- Reference seeder: run twice; compare menu, permission, role grant, and classification row counts; verify role ID 1 is the only seeded role grant.
- Citizen workflow: validate required names, dates, residency values, contact encryption/digest, stable CID after edits, optimistic concurrency, archive behavior, and audit events.
- Numbering: issue simultaneous citizen/household registrations for the same year and verify unique, sequential identifiers.
- Household workflow: create household/head, add/remove/transfer members, change head, archive, and inspect history snapshots; attempt duplicate/overlapping active primary membership and verify rejection.
- Classifications: reject invalid/inactive group/value, preserve unverified status on assignment, and block duplicate active assignments.
- Authorization: verify unauthenticated access is blocked, role menu access and CIMS action access are independently enforced, role ID 1 cannot be stripped, and forbidden API calls return JSON 403.
- DataTables: verify draw/start/length/search/order, filters, total counts, maximum page size, and fixed sort allowlists.
- Regression: login/logout, user/role administration, current system preferences, office management, and existing route/menu behavior.

Production performance, privacy assessment, external integrations, UAT, and disaster recovery are outside Phase 1 and must not be described as passed.
