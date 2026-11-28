# HR System

The HR System is being ported from the CI3 HRMIS source into the CI4 application. The current CI4 slice provides the HR dashboard, employee directory and details, Work Authority self-service and certification, role permissions, and a staged schema/data import command. See [PORTING_MAP.md](PORTING_MAP.md) for the source module checklist and remaining parity work.

## HRMIS data import

The import reads from the reconciled staging database and writes only to the configured eLGU default database. The connection to staging is optional and must use a read-only database account.

1. Configure `database.hrmis_stage.*` in the local `.env` file. Do not add credentials to tracked files.
2. Review the HRMIS source and eLGU target database names before running anything.
3. Apply the pending CI4 migrations in a development or staging environment to create HR permissions and the import ledger.
4. Run `php spark hr-system:import-stage` and review the table list and row counts.
5. When the preview and target are correct, run `php spark hr-system:import-stage --apply` and confirm at the prompt.

The command excludes the colliding HRMIS `migrations` table and obsolete `ci_sessions` data, refuses untracked target-table collisions, preserves source table definitions, and records per-table progress so an interrupted import can resume. It does not merge HRMIS accounts into eLGU users or employee identities into CIMS citizens. It copies sensitive HRMIS tables as isolated legacy tables; keep access to the eLGU database and application server restricted.

The import command does not replace the remaining CI4 workflow ports. It prepares the source data for those ports while preserving the existing HRMIS schema and records.

## Work Authority requests

Employees and reviewers must have an eLGU sign-in email that matches exactly one `tblEmpPersonal.email`. Requests use the legacy `tblEmpRequest` row format and pin the active `WA` request flow (falling back to the active `Leave` flow). Reviewers can certify or disapprove only when their matched employee number is assigned to the current certification step. Grant `requests.view` and `requests.manage` through HR System role permissions. This port does not merge HRMIS credentials into eLGU accounts.

On the current Windows/MySQL target, imported HRMIS tables are listed in lowercase. CI4 table-existence checks use those physical names so the employee directory remains available across case-sensitive and case-insensitive MySQL hosts.

The staging importer temporarily relaxes strict zero-date checks only on its target database session so legacy `0000-00-00` values can be copied. It restores the session SQL mode when the command exits.
