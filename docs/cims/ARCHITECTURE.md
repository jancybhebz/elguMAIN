# CIMS Citizens Registry Architecture

- **UI:** Existing Bootstrap 5 layout, CI4 views, AJAX, and DataTables 2 server-side mode.
- **Authentication:** Existing session login; no second credential store.
- **Authorization:** Existing menu grants decide navigation access. CIMS action permissions are granted to existing role IDs and enforced by a route filter on every CIMS page and API action.
- **Domain layer:** `CimsRegistryService` owns registry mutations, number allocation, household membership rules, history snapshots, and transactional audit writes. `CimsRegistryModel` owns read queries and DataTables filtering.
- **Registry tools:** `CimsCitizenImportService` stages and validates CSV batches before calling the registry service for posting. `CimsCbmsService` owns collection rounds, household observations, review state, and audit events.
- **Persistence:** CI4 migrations create additive `cims_` tables in dependency order, using foreign keys, unique public references, and indexes.
- **API:** Session-authenticated endpoints under `/api/v1/cims`. DataTables endpoints retain native DataTables JSON; other endpoints use the documented `success/data/meta` or `success/error/meta` envelope.
- **Sensitive contact values:** Encrypted with the existing CI4 encryption service; a keyed SHA-256 digest supports exact contact lookup without storing the plaintext value. The CI4 encryption key and separate `CIMS_CONTACT_LOOKUP_KEY` (minimum 32 characters) must be configured before saving a contact.
- **Audit:** Application writes append audit rows for citizen, household, membership, classification, and role-permission changes. Ordinary registry forms do not expose audit editing or deletion.

The CI3 source module's taxpayer, iBPLS, and other cross-module dependencies are not copied into `elguMAIN`. Portal, certificates, appointments, notifications, assistance, surveys, mapping, and integration routes are retired while their existing storage tables remain intact. The public citizen verification endpoint remains available for existing QR credentials when configured.
