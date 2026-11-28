# HRMIS schema reconciliation and staged import

Reconciled and staged on 2026-11-28. This report contains schema metadata only; it does not include imported personnel data or credentials.

## Source and staging snapshot

- Source database: `hrmisdb` on local MySQL 8.0.46. The HRMIS migration table reports version `20261123000100`; 27 migration files are present in the source checkout.
- Staging database: `hrmis_stage_20261128`, on the same local MySQL instance, with `utf8mb4_general_ci` as its database default. The original staging restore copied the complete live schema and rows without changing the HRMIS source. On 2026-11-28, the CI4 staged importer subsequently copied all eligible staged tables into the configured eLGU database; see the post-import validation below.
- The 2019 baseline at `schema/data/migration/schema/hrmis-schema-upt.sql` defines 123 tables and 1,283 columns. All 123 tables and all 1,283 baseline columns are present in the live database.
- The live database contains 164 tables total: 41 beyond the 2019 baseline, including later HR, system, biometric, and device objects. It has 1,729 columns total, 313 index entries, 69 InnoDB tables, and 95 MyISAM tables.
- The live and staged migration tables both report `20261123000100`. The source and stage each contain 164 tables and 12,991 total rows.

The import used a logical MySQL dump with table locks to cover the mixed InnoDB/MyISAM source consistently. The temporary dump was removed after restoration. The source had no triggers, routines, or events; staging has none.

## Baseline and migration reconciliation

- Nineteen baseline tables use InnoDB in the live source where the 2019 baseline specifies MyISAM. Fourteen conversions are explicitly present in the two payroll engine migrations (`20260822000100` and `20260822000200`). Five engine changes have no matching conversion in the checked-in migration files: `tblAgency`, `tblDuties`, `tblPlantillaDuties`, `tbl_adfs_settings`, and `tblEmpDTR`. Staging preserves the live engines; none were changed during import.
- The baseline declares `latin1` for 122 tables. All 122 now use an `utf8mb4` table collation in the live database; the remaining baseline table was already `utf8mb4`. The checked-in migrations do not document this broad charset conversion. The staged copy preserves the live character sets and collations exactly. This comparison does not certify that historic text was converted without mojibake; review text data before any production-facing merge.
- All baseline columns remain present; the live source has 446 columns beyond the baseline. Static inspection found creation or `ensure_table` declarations for 27 of the 41 tables beyond baseline. The other 14 are not named in those declarations and need source-module or deployment history to explain them: `audit_log`, `biometric_quarantine`, `biometric_retry_queue`, `hikcentral_device_whitelist`, `hikcentral_employee_map`, `hikcentral_raw_logs`, `hikcentral_sync_state`, `migrations`, `raw_biometric_events`, `tblattendancescheme_online_dtr`, `tbldynamicforms`, `tblkioskrequestevent`, `tblzkfingerauditlog`, and `tblzkfingertemplate`. The stage was restored from the current source schema rather than by replaying the old dump.
- The HRMIS check command reports no missing schema objects, but its configured canonical file, `schema/hrmisv10/hrmis-schema-upt.sql`, is zero bytes. Its missing-table/column/index result is therefore not useful as a schema comparison. The findings above come from comparing the non-empty 2019 baseline, live `information_schema`, and the applied migration history.

The 41 tables beyond the baseline are: `audit_log`, `biometric_quarantine`, `biometric_retry_queue`, `ci_sessions`, `hikcentral_device_whitelist`, `hikcentral_employee_map`, `hikcentral_raw_logs`, `hikcentral_sync_state`, `migrations`, `raw_biometric_events`, `tbl_hr_document_audit_logs`, `tbl_hr_document_email_logs`, `tbl_hr_document_sequences`, `tbl_hr_document_template_versions`, `tbl_hr_document_types`, `tbl_hr_issuances`, `tbl_hr_report_templates`, `tbl_system_api_rate_limits`, `tbl_system_api_settings`, `tbl_system_email_settings`, `tbl_system_email_templates`, `tbl_system_sms_events`, `tbl_system_sms_queue`, `tbl_system_sms_settings`, `tbl_system_sync_connections`, `tbl_system_sync_items`, `tbl_system_sync_runs`, `tblattendancescheme_online_dtr`, `tbldynamicforms`, `tblempaccount_activation_tokens`, `tblemprequesthistory`, `tblfinanceaudit`, `tblkioskrequestevent`, `tblkioskrequesttemplate`, `tblleavefilingpolicy`, `tblmessage`, `tblmessageparticipant`, `tblmessageread`, `tblmessagethread`, `tblzkfingerauditlog`, and `tblzkfingertemplate`.

## eLGU collision map

Before the HRMIS stage import, the eLGU database had 106 tables. There was one exact name collision:

| HRMIS table | eLGU table | Relationship and handling |
| --- | --- | --- |
| `migrations` (`version BIGINT`; two rows in the source) | `migrations` (CI4 fields `id`, `version`, `class`, `group`, `namespace`, `time`, `batch`; 17 rows) | Different migration-runner contracts. Keep the HRMIS version table only in `hrmis_stage_20261128`; never restore it into eLGU. |

Semantic identity overlaps to review before any later merge:

| HRMIS data | eLGU area | Handling |
| --- | --- | --- |
| `tblEmpAccount` | `users` | Separate account and authorization systems. Do not merge employee credentials into eLGU users. |
| `tblEmpPersonal` | `cims_citizens` | Person records may refer to the same people, but identifiers and ownership differ. No automatic match or merge was performed. |
| `tblEmpPosition`, `tblPosition`, `tblAppointment` | `offices` and HR directory | Organizational concepts overlap, but the source keys and meanings are not a direct table mapping. Keep source tables isolated. |

## Validation results

- Source and staging table sets: identical, 164/164.
- Column definitions, indexes, engines, collations, and row formats: identical across source and stage.
- Per-table exact row counts: identical for 164/164 tables; 12,991 rows total in each database.
- `CHECKSUM TABLE ... EXTENDED`: matching checksums for 164/164 tables; no unavailable checksums.
- Migration version: `20261123000100` in both databases.
- The HRMIS stage import completed. The importer ledger records 12,955 copied rows across all 162 eligible source tables; `migrations` and `ci_sessions` were skipped. A subsequent read-only preview reports zero tables to import or resume. The incompatible HRMIS `migrations` table remains only in `hrmis_stage_20261128`.
- The CI4 `CreateHrSystemFoundation` and `CreateHrSystemImportLedger` migrations are applied. HRMIS account and integration tables remain separate from eLGU accounts and settings; no identity merges were performed.

## Handling note

This staging database contains the full HRMIS dataset, including employee records and credential/configuration tables. Keep it isolated from application connections and restrict database access to authorized operators. Charset drift and the five undocumented engine changes remain review items before any production-facing merge.
