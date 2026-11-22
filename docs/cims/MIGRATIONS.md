# CIMS Migrations and Seeders

## Install

1. Verify the selected CI4 database group is a development or staging database; `.env` must be checked by the operator without sharing secrets.
2. Create and validate a restorable backup.
3. Run `php spark migrate`.
4. Run `php spark db:seed CimsReferenceSeeder`.

`CimsReferenceSeeder` is idempotent. It adds six baseline classification groups and values, CIMS action permission definitions, the CIMS navigation tree, and the role ID 1 grants when that role exists. It does not insert barangays or citizen examples.

## Rollback

`php spark migrate:rollback` rolls back the most recent migration batch. The Phase 1 migration refuses to drop any non-empty CIMS table. Prefer restoring the prior application code while retaining the additive CIMS schema; only roll back empty tables after verifying the data impact and backup.
