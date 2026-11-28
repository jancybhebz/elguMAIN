# Legacy HRMIS helpers and library models

Source: `C:\Users\frank\Desktop\CODESPACES\xampp\htdocs\hrmis_portal\application`. The legacy `libraries` module contains 30 first-party model files.
Do not load CI3 helpers or models into CI4. Use constructor-injected services for business behavior, imported-table access, and external adapters.

## Global helpers

| Legacy source | CI4 destination | Port status |
| --- | --- | --- |
| `general_helper.php` | `LegacyHelperService` for deterministic formatting, date, and value functions; `HrSystemModel` and `ReferenceDataService` for HR lookups | Partial: pure helpers are available; session, payroll, employee and office lookup functions need dedicated ports |
| `dtr_helper.php` | `LegacyHelperService` for validated time/date and weekday calculations; attendance policy service for scheme/agency settings | Partial: foundational calculations ported; scheme, agency, required-hours and DTR workflows pending |
| `config_helper.php` | CI4 configuration and domain services (`HrSystemSettingsService`, `PayrollSettingsService`) | Pending: only values shared with the utility service are ported |
| `payroll_helper.php` | `PayrollCalculationService` and payroll data services | Pending: tax, allowance, RATA, salary-period and payroll-date logic requires contract tests before use |
| `report_helper.php` | `HrReportService`, `ReferenceDataService`, and `LegacyHelperService` | Partial: deterministic date/name terms and report reference tables are available; report generation and selector behavior pending |
| `menu_helper.php` | CI4 menu model, authorization filters, and HR System permission checks | Partial: route authorization exists; notifications and legacy per-user permission semantics pending |
| `log_helper.php` | `HrAuditService` backed by the imported audit/log tables | Pending |
| `plugin_helper.php` | CI4 asset pipeline, view components, and framework security settings | Pending parity review; no CI3 plugin loader should be carried forward |

## `libraries` module models

| Legacy models | CI4 destination | Status |
| --- | --- | --- |
| `Appointment_status_model`, `Attendance_scheme_model`, `Country_model`, `Courses_model`, `Duties_responsibilities_model`, `Educ_level_model`, `Exam_type_model`, `Leave_type_model`, `Separation_mode_model`, `Service_code_model`, `Scholarship_model`, `Zone_model` | `ReferenceDataService` over imported HRMIS reference tables | Basic CRUD available where the source table exists and has a single-column primary key; relationship-specific validation and legacy joins remain pending |
| `Org_structure_model`, `Holiday_model` | `ReferenceDataService` for simple rows; dedicated organization/holiday services for hierarchy and schedule rules | Basic row workflows available where safe; cross-level and date-rule parity pending |
| `Payroll_group_model`, `Payroll_process_model`, `Philhealth_range_model`, `Plantilla_duties_model`, `Plantilla_group_model`, `Plantilla_model`, `Position_model`, `Project_code_model`, `Salary_sched_model`, `Signatory_model` | `PayrollSettingsService`, `PlantillaService`, and `OrganizationReferenceService` | Basic reference access is available through the generic editor when safe; salary activation, joins, uniqueness and payroll impact rules need dedicated workflows |
| `Agency_profile_model` | `HrAgencyProfileService` | Agency text rows are eligible for basic reference editing; logo/image handling is not ported |
| `Api_settings_model` | `HrApiSettingsService` with encrypted secrets and API scopes | Pending; excluded from generic editing |
| `Backup_model` | CI4 backup command/service with explicit operator controls | Pending; excluded from generic editing |
| `Database_sync_model` | `HrDatabaseSyncService` plus a gated adapter | Pending; excluded from generic editing |
| `System_settings_model` | `HrSystemSettingsService` and existing CI4 messaging/settings services | Partial: current CI4 email/SMS settings work is separate; legacy leave-policy, activation, template and audit behavior pending |
| `User_account_model` | `HrEmployeeAccountService`; keep HRMIS identities separate from eLGU accounts | Pending; excluded from generic editing |

The generic editor is restricted to an allowlist, reads only displayable columns, requires a single-column primary key, and blocks deletion for known dependent records. It does not replace complex legacy joins, payroll rules, integration settings, account activation, report output, or the remaining model behavior across the other HRMIS modules. See [PORTING_MAP.md](PORTING_MAP.md) for module status.
