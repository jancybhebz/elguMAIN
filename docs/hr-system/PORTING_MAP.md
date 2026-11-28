# HR System porting map

The source is the CodeIgniter 3 HMVC application at `C:\Users\frank\Desktop\CODESPACES\xampp\htdocs\hrmis_portal`. This project is CodeIgniter 4, so its modules need translation into CI4 controllers, models, services, migrations and routes. The legacy source contains 27 modules (895 files) and a 123-table baseline SQL schema. The baseline is dated 2019 and does not include later source migrations; do not treat it as a complete production import.

## Integrated CI4 foundation

- `hr_management`: HR System dashboard and read-only employee directory/detail views, using the legacy `tblEmpPersonal`, `tblEmpPosition`, `tblPosition` and `tblAppointment` tables when available.
- Work Authority employee self-service and certification are implemented at `hr-system/requests`: employees matched by a unique HRMIS email can file, list, and cancel their own pending requests; reviewers can certify or disapprove only the request step assigned to their HRMIS employee number. The port preserves the pinned `tblRequestFlow`, `tblEmpRequest`, and optional `tblEmpRequestHistory` contracts. The other request types remain pending.
- `hr-system` routes use project sign-in and menu authorization plus HR System permissions. Administrators can grant module permissions by role.
- `php spark hr-system:import-stage` provides a read-only preview by default. After configuring the isolated `hrmis_stage` connection and applying the CI4 migrations, `php spark hr-system:import-stage --apply` prompts before copying missing source tables and records. It skips the known `migrations` name collision and expired `ci_sessions` data, refuses untracked target-table collisions, and can resume a table whose ledger status is incomplete.
- Import copies the source schema as reported by the validated staging database. HRMIS records, account rows and integration settings remain in separate legacy tables; they are not merged into eLGU accounts or CIMS citizens.
- If employee tables are not imported, the pages report that data is unavailable rather than querying missing objects.

## Source module inventory

| Module | Port status |
| --- | --- |
| api, biometrics, biosync | Pending: authenticated API and device integrations |
| dbmigrate | Pending: replace runtime migration runner with versioned CI4 migrations; data import command is available |
| dtrkiosk, dtrkiosk-scan, dtrkiosk1, dtrkiosk2, dtrkioskqr, dtrlogin-rfid, dtrscan | Pending: attendance and kiosk workflows |
| employee, hr, hr_documents, hr_management | In progress: dashboard, directory, employee detail, role permissions, and Work Authority self-service/certification are ported; employee write, other request types, PDS and document workflows pending |
| finance | Pending: payroll and finance workflows |
| home, login, logout, template | Existing CI4 host application supplies sign-in, dashboard and shared layout; legacy activation/SSO and parity review pending |
| jokiosk, kiosksystem, officer, scan | Pending: operational workflows |
| libraries | In progress: CI4 `ReferenceDataService` provides permission-gated list/search/create/update/delete screens for registered imported reference tables with a single primary key; unavailable and composite-key tables are identified for dedicated workflows. `LegacyHelperService` ports deterministic name/address, number, ordinal, period, date-range, weekday and time helpers. Advanced joins, account/API/system settings, backup/sync, and remaining helper/model behavior still need dedicated ports. |
| messaging | Pending: messaging workflows |
| pds | Pending: personal data sheet workflows |
| reports, xml | Pending: report generation and integrations |

## Database migration requirements

The source baseline dump is `schema/data/migration/schema/hrmis-schema-upt.sql`. It defines 123 tables but uses legacy MyISAM/latin1 definitions and is not the live schema. The reconciled staging report is `docs/hr-system/IMPORT_RECONCILIATION.md`: the isolated stage has 164 tables and 12,991 rows, matching the live source; its applied migration version is `20261123000100`. The only exact eLGU name collision found is the two applications' incompatible `migrations` tables, which the importer excludes.

The importer requires read-only credentials for the stage in local `.env` (`database.hrmis_stage.*`) and the normal eLGU target connection. It copies exact schema definitions and rows from that stage into newly created eLGU tables. It never overwrites a target table without its own import-ledger entry. Run `php spark migrate` before import to create the HR System permissions and import ledger. Both commands must be reviewed against the local eLGU database before execution; neither was run for this porting work.

The staging report identifies credential, API, mail, SSO, activation and biometric data. The importer preserves those as isolated source tables but does not connect them to eLGU authentication, expose them through HR System pages, or copy their secrets into configuration. Keep the stage connection read-only and limit application database access as documented in the reconciliation report.

### Libraries and helper port

Reference data is available at `hr-system/reference-data` for roles granted `settings.manage`. The CI4 service resolves source table casing at runtime, limits edits to a fixed allowlist, uses only single-column primary keys, excludes credential-like and binary columns, and blocks deletion when known employee, payroll, plantilla, or organizational records reference the item. Tables that are absent or need composite-key workflows are labeled accordingly. API, account, backup, email/SMS, and database-sync settings remain excluded from the generic editor because they require dedicated handling. The legacy schema has no enforced foreign keys for many tables, so remaining dependency relationships still need review.

`LegacyHelperService` contains deterministic helpers only. Helpers that query employee/account/organizational records belong in dedicated CI4 services and are not considered ported by the value-helper conversion. Existing database-backed helpers and models across the other HRMIS modules remain pending; this library slice does not claim parity for the complete 27-module source application.
