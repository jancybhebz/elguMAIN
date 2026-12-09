# Public Market

The Public Market module manages the Paete market's sections, stalls, tenant records, stall assignments, lease terms, and assignment history. Tenant records can optionally link to an active CIMS citizen; this link does not grant portal access.

## Install and access

Run `php spark migrate` to create the `market_*` tables, role/action permissions, and the Public Market sidebar entry. The administrator role (role ID 1, when present) receives the initial permissions. Use **Public Market permissions** to grant actions to other roles.

Set `PUBLIC_MARKET_ENABLED=false` to disable module routes. Private uploads default to `writable/public-market-private`, outside the public web directory. Configure `PUBLIC_MARKET_PRIVATE_STORAGE_PATH` to move them and `PUBLIC_MARKET_DOCUMENT_MAX_MB` to change the per-file limit (default 10 MB, capped at 50 MB).

## Operations

- Maintain sections and stalls, then create tenant records. CIMS citizen linking is optional.
- Create an assignment for an available stall with lease dates, monthly rent, and optional terms. A stall can have only one active assignment; ending it retains the record and frees the stall for reassignment.
- Attach PDF, JPEG, or PNG lease/permit files to an assignment. Uploads are checked by MIME and file signature, stored under random names with restricted permissions, and checksum-verified on download. Access requires separate document upload and view permissions.
- Monthly rent is stored as a lease term only. Billing and payment collection are outside this module.

The migration rollback refuses to remove the module while operational records remain.
