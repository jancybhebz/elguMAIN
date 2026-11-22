# CIMS Citizens Registry

The CI4 registry adapts the source project's CI3 `citizens` module to `elguMAIN`'s controllers, services, database schema, Bootstrap 5 views, session login, and role permissions. The current `cims_*` citizen and household tables remain the system of record, so existing registry data stays in place. The additive registry tools migration adds staged imports and CBMS collection tables without dropping prior CIMS data.

## Registry workflows

- Citizen search, registration, profiles, updates, archival, verification, classifications, and printable municipal ID cards.
- Household profiles and membership management, duplicate review, and separately authorized duplicate merges.
- CSV citizen import preview, validation, manual review, and posting. Existing matching active citizens and repeated rows in a file are blocked from posting until resolved.
- Filtered CSV export. Export columns exclude encrypted contact and identity values.
- CBMS collection rounds and household observations with separate collection and review permissions.
- Existing session-authenticated citizen and household APIs at `/api/v1/cims` remain available.

The port does not rely on CI3 HMVC, `Modules::run`, or the source application's taxpayer tables. Legacy portal, appointment, certificate, notification, assistance, survey, mapping, and integration endpoints are retired. Their existing database tables remain untouched for data retention. The idempotent seed updates CIMS navigation and removes the retired built-in submenu links while preserving unrelated custom CIMS links.

## Install and access

1. Confirm the configured database is the intended development or staging database and create a verified backup before deployment.
2. Run `php spark migrate` to apply `2026-11-22-000008_CreateCimsRegistryTools`.
3. Run `php spark db:seed CimsReferenceSeeder` to seed registry permissions and the supported CIMS navigation.
4. Grant the intended staff roles access through Users → Role Access, then grant registry actions through CIMS → Role Permissions.

Imports accept UTF-8 CSV files with `first_name`, `last_name`, and `barangay` headers. Barangay may be the configured name or official code. Optional columns are `middle_name`, `suffix`, `birth_date`, `birth_place`, `sex`, `civil_status`, `nationality`, `occupation`, `educational_attainment`, `residency_status`, `purok`, `street`, `house_no`, `building`, `landmark`, and `postal_code`. The default size cap is 10 MB (`CIMS_IMPORT_MAX_MB`) and each batch is limited to 5,000 rows.

## API and limits

See [API_REFERENCE.md](API_REFERENCE.md). Registry APIs continue to require the existing authenticated session, route permissions, and CSRF protection for mutations. The server-side DataTables list responses retain their existing shape.

The printable municipal ID view uses the existing CID; an optional separately configured QR credential can be issued from the citizen profile. Neither card is a PhilSys National ID. CBMS round/questionnaire compatibility must be reviewed with the municipality before treating collected observations as official CBMS submissions.
