# CIMS Database Schema — Registry

All tables are created by `2026-11-22-000004_CreateCimsRegistry`. Existing user and role tables are referenced but not altered.

| Aggregate | Tables | Purpose |
|---|---|---|
| Geographic/reference | `cims_barangays`, `cims_addresses` | Approved barangay references and normalized address components. No municipality list is preloaded. |
| Citizen | `cims_citizens`, `cims_citizen_contacts`, `cims_citizen_addresses` | Stable CID/UUID, profile, encrypted contacts, and effective-dated current/historical addresses. |
| Household | `cims_households`, `cims_household_members`, `cims_household_profiles`, `cims_household_history` | Household reference, current head, membership intervals, profile data, and event snapshots. Member counts are queried from active memberships. |
| Classification | `cims_classification_groups`, `cims_classifications`, `cims_citizen_classifications` | Configurable taxonomy and effective-dated, initially unverified citizen assignments. |
| Platform | `cims_number_sequences`, `cims_permissions`, `cims_role_permissions`, `cims_audit_logs` | Transactional annual identifiers, role action grants, and append-only application audit entries. |
| Registry tools | `cims_import_batches`, `cims_import_rows`, `cims_cbms_rounds`, `cims_cbms_observations` | Reviewable CSV staging and CBMS round observations with collection/review attribution. |

Citizen and household CIDs use separate yearly sequence rows and unique database constraints. Household membership transfers lock the citizen row in MySQL transactions before closing one active primary membership and opening another. Citizen and household edits use a `version` field for optimistic concurrency. All DB timestamps are written in UTC; effective dates use the Asia/Manila local calendar.

The registry tools migration is additive; existing CIMS and legacy workflow tables are retained. The import tables store staged citizen row data until posted or cancelled. CBMS observations are scoped to a household and round; they do not establish official questionnaire or PSA compatibility.
