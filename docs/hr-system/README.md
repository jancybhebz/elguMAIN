# HR System

The HR System is being ported from the CI3 HRMIS source into the CI4 application. The current CI4 slice provides the HR dashboard, employee directory, employee details, role permissions, and a staged schema/data import command. See [PORTING_MAP.md](PORTING_MAP.md) for the source module checklist and remaining parity work.

## HRMIS data import

The import reads from the reconciled staging database and writes only to the configured eLGU default database. The connection to staging is optional and must use a read-only database account.

1. Configure `database.hrmis_stage.*` in the local `.env` file. Do not add credentials to tracked files.
2. Review the HRMIS source and eLGU target database names before running anything.
3. Apply the pending CI4 migrations in a development or staging environment to create HR permissions and the import ledger.
4. Run `php spark hr-system:import-stage` and review the table list and row counts.
5. When the preview and target are correct, run `php spark hr-system:import-stage --apply` and confirm at the prompt.

The command excludes the colliding HRMIS `migrations` table and obsolete `ci_sessions` data, refuses untracked target-table collisions, preserves source table definitions, and records per-table progress so an interrupted import can resume. It does not merge HRMIS accounts into eLGU users or employee identities into CIMS citizens. It copies sensitive HRMIS tables as isolated legacy tables; keep access to the eLGU database and application server restricted.

The import command does not replace the remaining CI4 workflow ports. It prepares the source data for those ports while preserving the existing HRMIS schema and records.
