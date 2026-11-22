# CIMS Migrations and Seeders

## Install

1. Verify the selected CI4 database group is a development or staging database; `.env` must be checked by the operator without sharing secrets.
2. Create and validate a restorable backup.
3. Run `php spark migrate`.
4. Run `php spark db:seed CimsReferenceSeeder`.

`CimsReferenceSeeder` is idempotent. It adds six baseline classification groups and values, Paete's nine barangays with PSA PSGC codes, Phase 0–3 CIMS action permission definitions, the CIMS navigation tree, and role ID 1 grants when that role exists. It does not insert citizen examples. Migrations 000004–000006 create the registry, identity workflow, and citizen service tables respectively. Barangay names and codes follow the [PSA PSGC Paete listing](https://psa.gov.ph/classification/psgc/barangays/0403418000).

## Rollback

`php spark migrate:rollback` rolls back the most recent migration batch. CIMS migrations refuse to drop non-empty tables. Prefer restoring the prior application code while retaining the additive CIMS schema; only roll back empty tables after verifying data impact and backup.
