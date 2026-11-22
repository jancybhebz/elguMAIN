# Waterworks module

The module adds municipal water utility operations to the existing CodeIgniter 4 application. It uses the current staff sign-in, role system, sidebar, and CIMS citizen portal. New operational tables use the `waterworks_` prefix.

## Install

Run `php spark migrate`. The migration creates the module tables, its action permission catalog, and a Waterworks sidebar entry. The existing administrator role receives the initial permissions. Open **Waterworks permissions** to grant actions to building inspectors, Waterworks inspectors, engineers, cashiers, and other roles. Menu access follows the selected role's Waterworks grants.

## Operations

- Create or edit consumer accounts, then submit service requests from staff intake or the citizen portal.
- The request stages follow the legacy flow: building inspection, Waterworks inspection, engineer review, work order payment, scheduling, and completion. Request types that historically entered at a later stage retain that initial stage.
- Tariffs are selected by the customer's connection type. The first consumption block uses the base rate; additional consumption uses the excess rate. An overdue balance accrues the configured surcharge.
- Consumer ledger payments and work order payments require receipt numbers and are written to separate payment records. Completing a new connection activates its account.
- To enable citizen self-service, staff must link a Waterworks account to an active CIMS citizen and approve the pending link. A citizen must also have that CIMS record linked to their portal account.

## Legacy import

Configure the `WATERWORKS_SOURCE_*` values in `.env` with a read-only database account for the source `waterworks_portal` database. Run `php spark waterworks:import` to validate required tables and columns and review source and destination counts. Run `php spark waterworks:import --apply` to insert legacy customers, service requests, ledger transactions, payments, work order payments, water rates, surcharge history, and officer records.

The import preserves account numbers and primary identifiers, clears source user references that cannot safely map to elguMAIN users, and never imports passwords, source staff accounts, or consumer credentials. Exact normalized name matches to CIMS citizens are queued as pending link suggestions; they do not grant portal access until staff approves them. Existing identifiers are skipped on repeat imports. Database errors roll back the data import transaction.

## Notes

The import reads a snapshot of source rows into memory before applying it. For large databases, run the import during a maintenance window and ensure PHP CLI memory limits are sufficient. Back up the destination database before applying a legacy import. Migration rollback refuses to remove operational tables when imported or locally entered Waterworks data exists.
