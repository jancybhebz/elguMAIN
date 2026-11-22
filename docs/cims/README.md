# CIMS Phase 1

This delivery adds an internal citizen and household registry to the existing CI4 application. It reuses the current login and menu access system and adds CIMS action-level role permissions.

## Install

1. Confirm the application is connected to a development or staging database and make a backup.
2. Set the existing CI4 encryption key and a separate random `CIMS_CONTACT_LOOKUP_KEY` of at least 32 characters. Citizen contact fields are encrypted and a keyed lookup digest is stored.
3. Apply CI4 migrations with `php spark migrate`.
4. Run the idempotent reference/menu/permission seeder with `php spark db:seed CimsReferenceSeeder`.
5. Grant the intended staff roles CIMS menu access through the existing Users → Role Access page, then grant their action permissions from CIMS → Registry → Role Permissions.

The seeder grants the existing role ID 1 access and CIMS permissions. It does not create roles, citizens, programs, or barangays.

## Features

- Database-backed dashboard counts and barangay/residency summaries.
- Citizen registration, profile, edit, archival, contact and address history.
- Household registration, membership, removal, transfer, head changes, archival, and event snapshots.
- Configurable classification values and unverified citizen classification assignments.
- Server-side DataTables and authenticated `/api/v1/cims` endpoints.
- CIMS audit history and role permission management.

## API

See [API_REFERENCE.md](API_REFERENCE.md). Session authentication and the application CSRF protection are required. DataTables list endpoints use the native DataTables request and response format.

## Operational limits

This is the Phase 0 and Phase 1 foundation, not production sign-off for the 26-area specification. The Citizen Portal, uploads, verification queue, QR credentials, enumeration/offline sync, GIS, assistance, certificates, messaging, analytics exports, and inter-office integration are deferred. Do not load real records until deployment versions, encryption, access purpose, privacy governance, and backups have been approved.
