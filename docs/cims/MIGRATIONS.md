# CIMS Migrations and Seeders

## Install

1. Verify the selected CI4 database group is a development or staging database; `.env` must be checked by the operator without sharing secrets.
2. Create and validate a restorable backup.
3. Run `php spark migrate`.
4. Run `php spark db:seed CimsReferenceSeeder`.

`CimsReferenceSeeder` is idempotent. It adds six baseline classification groups and values, Paete's nine barangays with PSA PSGC codes, CIMS action permission definitions, and registry navigation. It does not insert citizen examples. It removes the retired built-in CIMS submenu links and their role-access rows; unrelated custom CIMS links are preserved. Migrations 000004–000007 create the existing registry and legacy workflow tables. Migration 000008 adds citizen CSV import staging and CBMS rounds/observations. No existing citizen, household, or legacy workflow table is dropped. Barangay names and codes follow the [PSA PSGC Paete listing](https://psa.gov.ph/classification/psgc/barangays/0403418000).

## Rollback

`php spark migrate:rollback` rolls back the most recent migration batch. CIMS migrations refuse to drop non-empty tables. Prefer restoring the prior application code while retaining the additive CIMS schema; only roll back empty tables after verifying data impact and backup.
