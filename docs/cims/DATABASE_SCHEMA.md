# CIMS Database Schema — Phase 1

All tables are created by `2026-11-22-000004_CreateCimsRegistry`. Existing user and role tables are referenced but not altered.

| Aggregate | Tables | Purpose |
|---|---|---|
| Geographic/reference | `cims_barangays`, `cims_addresses` | Approved barangay references and normalized address components. No municipality list is preloaded. |
| Citizen | `cims_citizens`, `cims_citizen_contacts`, `cims_citizen_addresses` | Stable CID/UUID, profile, encrypted contacts, and effective-dated current/historical addresses. |
| Household | `cims_households`, `cims_household_members`, `cims_household_profiles`, `cims_household_history` | Household reference, current head, membership intervals, profile data, and event snapshots. Member counts are queried from active memberships. |
| Classification | `cims_classification_groups`, `cims_classifications`, `cims_citizen_classifications` | Configurable taxonomy and effective-dated, initially unverified citizen assignments. |
| Platform | `cims_number_sequences`, `cims_permissions`, `cims_role_permissions`, `cims_audit_logs` | Transactional annual identifiers, role action grants, and append-only application audit entries. |

Citizen and household CIDs use separate yearly sequence rows and unique database constraints. Household membership transfers lock the citizen row in MySQL transactions before closing one active primary membership and opening another. Citizen and household edits use a `version` field for optimistic concurrency. All DB timestamps are written in UTC; effective dates use the Asia/Manila local calendar.

The current schema records neither precise coordinates nor government ID numbers or document images. Household profile extension data is reserved as a versioned field; Phase 1 only exposes the explicitly supported household fields in its admin UI.
