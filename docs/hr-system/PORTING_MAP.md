# HR System porting map

The source is the CodeIgniter 3 HMVC application at `C:\Users\frank\Desktop\CODESPACES\xampp\htdocs\hrmis_portal`. This project is CodeIgniter 4, so its modules need translation into CI4 controllers, models, services, migrations and routes. The legacy source contains 27 modules (895 files) and a 123-table baseline SQL schema. The baseline is dated 2019 and does not include later source migrations; do not treat it as a complete production import.

## Integrated slice

- `hr_management`: HR System dashboard and read-only employee directory/detail views, using the legacy `tblEmpPersonal`, `tblEmpPosition`, `tblPosition` and `tblAppointment` tables when available.
- `hr-system` routes use the project login and menu authorization filters plus HR System action permissions. The initial migration grants all HR System permissions to administrator role 1.
- If those source employee tables have not been imported, the pages report that employee data is unavailable rather than failing on missing tables.

## Source module inventory

| Module | Port status |
| --- | --- |
| api, biometrics, biosync | Pending: API and device integrations |
| dbmigrate | Pending: replace legacy migration runner with CI4 migrations |
| dtrkiosk, dtrkiosk-scan, dtrkiosk1, dtrkiosk2, dtrkioskqr, dtrlogin-rfid, dtrscan | Pending: attendance and kiosk workflows |
| employee, hr, hr_documents, hr_management | In progress: employee directory slice; request, PDS, document and write workflows pending |
| finance | Pending: payroll and finance workflows |
| home, login, logout, template | Existing CI4 host application supplies auth, dashboard and shared layout; parity review pending |
| jokiosk, kiosksystem, officer, scan | Pending: operational workflows |
| libraries | Pending: map legacy helpers/models into CI4 services and reference data |
| messaging | Pending: messaging workflows |
| pds | Pending: personal data sheet workflows |
| reports, xml | Pending: report generation and integrations |

## Database migration requirements

The source baseline dump is `schema/data/migration/schema/hrmis-schema-upt.sql`. It defines 123 tables but uses legacy MyISAM/latin1 definitions in places and is not safe to apply wholesale to the eLGU database. Before importing records, reconcile the live HRMIS schema against this baseline and its later migrations, map table collisions with existing eLGU tables, then stage and validate an import. Do not apply the old dump directly to a live database.

The current employee slice is read-only and expects those legacy tables in the configured eLGU database. No data import or migration was run as part of this code change.
