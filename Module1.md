# **eLGU Paete – Citizens Information Management System (CIMS)**

Production-Ready Codex Implementation Specification · Version 1.0 · November 22, 2026

Specification Finalized

**Project:** eLGU Paete Digital Governance Systems\
**Client:** Municipal Government of Paete, Laguna\
**Implementation:** Extension of the existing CodeIgniter 4 application\
**Stack:** CodeIgniter 4, PHP, MySQL 8, Bootstrap, jQuery DataTables, AJAX\
**Scope:** 26 functional areas, including all 14 requested additional features

## **Executive technical directive**

Build CIMS as the authoritative master registry for citizens, residents, non-residents, households, and eligible LGU service recipients. The implementation must integrate with existing government systems without rebuilding their core modules or changing established identifiers, transactions, user accounts, or permissions.

The solution must support internal administrative operations, citizen self-service, field enumeration, demographic analysis, service delivery, and secure inter-office data exchange.

**Non-negotiable architectural requirements:**

- Extend the existing repository; do not scaffold a replacement application.
- Preserve existing authentication, RBAC, layouts, navigation, database tables, and workflows.
- All new database objects must be managed through CodeIgniter 4 migrations and seeders.
- Use server-side DataTables, responsive forms, Bootstrap modals, and AJAX interactions.
- Deliver functioning workflows with validation, permission checks, audit trails, and integration tests—not placeholder pages.
- Apply privacy-by-design principles to personal, household, geolocation, and beneficiary data.
- Provide installation, migration, deployment, rollback, and operational documentation.

## **Target architecture**

**Existing eLGU Paete CodeIgniter 4 Application**

Shared authentication · RBAC · Layouts · System settings

CIMS Administration

Citizen and household registry

Citizen Portal

Self-service and certificates

Field Enumeration

Mobile and offline profiling

Government Services

Assistance and appointments

GIS and Analytics

Mapping and dashboards

Integration Gateway

Existing eLGU systems

**CI4 Models · Services · APIs · Jobs**

Validation, workflows, authorization, domain events

**Existing MySQL 8 Database**

New cims\_\* tables · Existing tables preserved

## **Delivery scope**

| Workstream          | Included capabilities                                                                                   |
| ------------------- | ------------------------------------------------------------------------------------------------------- |
| Master Data         | Citizen registry, household management, classification, addresses, identification, family relationships |
| Citizen Services    | Self-service portal, QR identification, certificates, appointments, notifications                       |
| Profiling           | Mobile field enumeration, CBMS-compatible surveys, custom form builder                                  |
| Government Programs | Social assistance, beneficiary management, eligibility review                                           |
| Intelligence        | GIS mapping, demographics, data quality, advanced analytics                                             |
| Interoperability    | Identity matching, duplicate management, inter-office synchronization                                   |
| Platform            | RBAC, auditing, migration, import/export, configuration, API, monitoring                                |

The implementation specification follows below, including the technical tasks Codex must execute.

## **Codex master implementation specification**

The following specification is designed for execution against the existing project repository. It includes the implementation inventory, normalized database structure, module contracts, workflows, integrations, and production acceptance requirements.

# CODEX IMPLEMENTATION DIRECTIVE

## eLGU Paete – Citizens Information Management System (CIMS)

**Project:** eLGU Paete Digital Governance Systems\
**Development Type:** Existing application enhancement\
**Framework:** CodeIgniter 4\
**Database:** MySQL 8\
**UI:** Existing Bootstrap theme, jQuery DataTables, AJAX\
**Timezone:** Asia/Manila\
**Currency:** PHP\
**Implementation Status:** Approved for development specification

---

# 1. ROLE AND PRIMARY OBJECTIVE

Act as a Principal Full-Stack Engineer, Senior CodeIgniter 4 Architect, MySQL Database Engineer, Security Specialist, and Philippine Local Government Information Systems Consultant.

Implement a complete, secure, production-ready Citizens Information Management System within the existing eLGU Paete application.

The module must function as a centralized citizen and household registry and provide the following:

1. Centralized citizen information.
2. Household registry and profiling.
3. Citizen classifications.
4. Identity and document verification.
5. Citizen self-service portal.
6. QR Code Citizen Identification.
7. Mobile household profiling.
8. GIS mapping.
9. CBMS-compatible profiling.
10. Social assistance and beneficiary management.
11. Citizen certification.
12. SMS and email notifications.
13. Citizen appointments.
14. Family tree and relationship management.
15. Advanced identity matching.
16. Inter-office synchronization.
17. Custom survey form builder.
18. Advanced demographic analytics.
19. Data import, export, and reconciliation.
20. System administration and auditing.

All functional areas must be fully connected to the existing CI4 application's authentication, permission, navigation, and configuration systems.

# 2. EXISTING APPLICATION PRESERVATION

## 2.1 Mandatory repository discovery

Before implementing any changes, inspect the existing repository and document:

- Installed CodeIgniter 4 and PHP versions.
- Composer dependencies and autoload configuration.
- Existing controllers, models, services, helpers, and filters.
- Existing authentication provider and session handling.
- Existing users, roles, and permissions.
- Database connections and migration history.
- Frontend framework and DataTables initialization patterns.
- Existing sidebar/top-navbar structure.
- System settings and SMTP configuration.
- Existing upload and document management services.
- Existing logging and audit mechanisms.
- Existing REST API conventions.
- Deployment environment and scheduled job infrastructure.

Create `docs/cims/EXISTING_SYSTEM_ASSESSMENT.md`.

Never assume the existing application uses a specific authentication package, framework version, or table naming convention.

## 2.2 Preservation policies

Do not:

- Rebuild the existing CI4 project.
- Replace authentication.
- Reset existing tables.
- Delete existing migration files.
- Rewrite unrelated controllers or models.
- Break existing foreign keys.
- Remove existing roles or permissions.
- Change existing numbering configurations.
- Introduce competing login systems without a documented integration requirement.
- Replace the current Bootstrap theme.
- Install a new frontend framework for standard administrative pages.
- Automatically synchronize sensitive records with unauthorized external systems.

New database objects must use the `cims_` prefix unless a naming conflict requires a documented alternative.

Use additive, reversible schema changes wherever practical.

## 2.3 Implementation structure

Prefer the existing project's organization. If modular namespaces are supported, use:

```
app/
  Modules/
    CIMS/
      Config/
        Routes.php
        Permissions.php
        Services.php
      Controllers/
        Admin/
        Portal/
        Api/V1/
      Models/
      Entities/
      Services/
        Citizens/
        Households/
        Verification/
        Identity/
        Surveys/
        Assistance/
        Certifications/
        Appointments/
        GIS/
        Analytics/
        Integration/
        Notifications/
      Repositories/
      Validation/
      Policies/
      Filters/
      Events/
      Jobs/
      Views/
        dashboard/
        citizens/
        households/
        surveys/
        assistance/
        appointments/
        certificates/
        analytics/
        settings/
        portal/
      Tests/
        Unit/
        Feature/
        Integration/

app/Database/
  Migrations/
  Seeds/

public/assets/cims/
  css/
  js/
  images/

docs/cims/
```

Register the module through the existing CI4 routing, autoloading, menu registration, and permission systems.

# 3. FUNCTIONAL MODULE SPECIFICATIONS

## M01 – CIMS Dashboard

Implement a central administrative dashboard displaying:

- Total registered citizens.
- Active citizen records.
- Verified and unverified records.
- Permanent, temporary, and non-resident citizens.
- Household totals.
- Citizens by barangay.
- Registrations by month.
- Age and sex distributions.
- Senior citizens, PWDs, solo parents, and other authorized classification totals.
- Open verification requests.
- Suspected duplicate records.
- Active field surveys.
- Pending assistance applications.
- Today's appointments.
- Certificates issued.
- Data synchronization status.

Provide filters for reporting period, barangay, age group, sex, residency, classification, and record status.

All statistics must originate from actual database queries. Never use hardcoded production metrics.

## M02 – Citizen Master Registry

Implement complete citizen CRUD and lifecycle management.

### Identity fields

- Internal citizen primary key.
- Permanent Citizen ID Number (CID).
- First name.
- Middle name.
- Last name.
- Suffix.
- Preferred name.
- Birthdate.
- Birthplace.
- Sex.
- Civil status.
- Nationality.
- Residency status.
- Current address.
- Contact information.
- Registered household.
- Occupation.
- Educational attainment.
- Citizen photo.
- Record source.
- Verification status.
- Last verification date.
- Created/updated metadata.

Suggested CID format:

`CIMS-YYYY-NNNNNN`

The CID must never change when citizen details are modified.

Implement a concurrency-safe numbering service and unique database constraints.

### Citizen DataTables

Columns:

- Citizen ID.
- Full name.
- Sex.
- Calculated age.
- Barangay.
- Residency.
- Household.
- Classification badges.
- Verification.
- Status.
- Last updated.
- Actions.

Implement:

- Server-side pagination.
- Global and column-specific search.
- Sorting.
- Advanced filtering.
- Saved filter presets.
- Configurable columns.
- Export permissions.
- Bulk review operations.
- Record-level authorization.

### Citizen profile tabs

1. Overview.
2. Personal information.
3. Addresses and residency.
4. Family and household.
5. Employment and education.
6. Classifications.
7. Identification and documents.
8. Government programs.
9. Appointments and certificates.
10. Linked transactions.
11. Record history and audit logs.

## M03 – Household Management

Implement household registration, modification, verification, and archival.

Fields:

- Household ID.
- Household name or reference label.
- Household head.
- Residence or dwelling.
- Barangay.
- Purok/sitio.
- Street and address.
- Household type.
- Housing tenure.
- Structure type.
- Water source.
- Electricity access.
- Sanitation facilities.
- Internet access.
- Cooking fuel.
- Number of members.
- Dependents.
- Income bracket.
- Livelihood.
- Profile completeness.
- Last profiling date.
- Verification status.

Household composition must be calculated using active membership records, not a manually edited population count.

Support:

- Assign household head.
- Add/remove members.
- Transfer citizen between households.
- Change household head.
- Split household.
- Merge households under controlled review.
- Record relocation.
- Record household history.
- Generate household profile.
- Validate household membership.

Track membership start/end dates and relationships.

A citizen must not have overlapping primary household membership periods unless a documented business exception is explicitly supported.

## M04 – Classification Management

Create database-configurable classifications.

Default groups:

- Residency.
- Age category.
- Civil status.
- Employment.
- Occupation.
- Education.
- Social sector.
- Household relationship.
- Vulnerability.
- Beneficiary category.
- LGU service relationship.
- Income classification.

Support:

- Classification hierarchy.
- Effective dates.
- Active/inactive status.
- Required evidence.
- Verified/unverified status.
- Assigned by and verified by.
- Classification change history.

Do not infer officially certified eligibility from age, income, or self-report alone.

## M05 – Address and Residency

Implement normalized address management.

Fields:

- Barangay code.
- Purok/sitio.
- Street.
- House/building number.
- Subdivision/landmark.
- Municipality.
- Province.
- Postal code.
- Country.
- Address type.
- Residency start/end dates.
- Address verification.
- Optional geolocation.

Seed the official and currently configured municipality/barangay reference data only after validating it against the approved LGU source.

Use existing geographic reference tables when appropriate.

Store current and historical addresses separately.

## M06 – Identification and Supporting Documents

Support controlled uploads of:

- Birth certificate.
- Residency documents.
- Government-issued ID references.
- Senior citizen evidence.
- PWD evidence.
- Solo parent evidence.
- Authorization documents.
- Household survey attachments.
- Other approved documents.

Requirements:

- Private storage outside the public web root.
- Encrypted sensitive fields where appropriate.
- File signature/MIME validation.
- Configurable size limits.
- Malware scanning where available.
- Access-controlled downloads.
- Document expiration and review.
- File checksum verification.
- Optional version history.
- Watermarked export for authorized copies.

Never store unnecessary government identifiers or unrestricted document images.

## M07 – Citizen Self-Service Portal

Implement a responsive citizen-facing portal using the existing CI4 application.

Features:

- Citizen account enrollment.
- Secure login.
- Contact verification.
- Citizen-to-account linking.
- Profile review.
- Profile update requests.
- Household summary, subject to authorization.
- Document submissions.
- Certificate requests.
- Appointment booking.
- Assistance application tracking.
- Notification inbox.
- Request history.
- Privacy notice and data subject request channels.

Citizen-submitted changes must pass configurable verification where required.

### Account linking

Provide a verified workflow to associate an existing citizen record with a portal user.

Do not grant control of a record based solely on possession of a CID or matching name.

Support one citizen linked to one or more approved account relationships where justified, including authorized guardianship.

## M08 – QR Code Citizen Identification

Implement digital and printable citizen identification cards.

Card contents may include:

- Municipality name.
- Citizen full name.
- Citizen ID Number.
- Photo when authorized.
- QR code.
- Card issuance date.
- Card status.

Use QR codes containing an opaque identifier or signed verification token, not raw personal data.

### Verification process

1. Scan QR code.
2. Open HTTPS verification endpoint.
3. Validate signature or lookup token.
4. Confirm active/revoked/expired status.
5. Display minimum authorized verification details.
6. Log verification event under approved retention policies.

Support:

- Card issuance.
- Reissuance.
- Revocation.
- Expiration.
- Template configuration.
- PDF/print rendering.
- Rate-limited public verification.
- QR key rotation.

**Important:** The CIMS ID card is an LGU-issued system identification credential. It must not be marketed as a PhilSys National ID or automatically accepted as a substitute for government-mandated identification.

## M09 – Mobile Household Profiling

Implement a mobile-responsive field enumeration interface with Progressive Web App capabilities.

Functions:

- Enumerator login.
- Assigned barangay/area.
- Assigned survey forms.
- Household lookup.
- New household profiling.
- Member registration.
- Conditional questionnaires.
- GPS capture with authorization.
- Photo/document capture.
- Draft saving.
- Offline collection.
- Pending upload queue.
- Synchronization status.
- Rejected/returned submissions.
- Supervisor verification.

### Offline architecture

Use HTTPS, a service worker, and an authenticated IndexedDB storage layer.

Do not cache highly sensitive records indiscriminately.

Require:

- Device enrollment or approved session registration.
- Minimal offline dataset.
- Encryption where technically supportable.
- Explicit synchronization controls.
- Secure local draft purge.
- Session expiration behavior.
- Device loss/revocation procedures.
- Conflict resolution.

For offline entries, use client-generated UUIDs and server-generated permanent IDs upon acceptance.

A successful sync must never overwrite a newer approved record without conflict checks.

## M10 – GIS Mapping

Provide an interactive household and demographic mapping interface.

Recommended implementation: Leaflet with an approved and properly licensed map tile source.

Functions:

- Household location points.
- Barangay filtering.
- Purok filtering.
- Map clustering.
- Density visualization.
- Survey coverage visualization.
- Field verification markers.
- Optional hazard overlay imports.
- Area-based demographic summaries.
- Authorized KML/GeoJSON export.

Store coordinates in an appropriate MySQL spatial representation and use spatial indexes where supported.

Separate approximate/location-derived analytics from precise household coordinates.

Public maps must show aggregated results only.

Apply minimum group-size suppression and geographic generalization to reduce re-identification risks.

Do not geocode a citizen's home without a documented operational purpose and proper privacy controls.

## M11 – CBMS-Compatible Profiling

Build a configurable profiling engine that can support LGU community-based data collection aligned with approved CBMS concepts.

Potential domains:

- Household composition.
- Demographic characteristics.
- Education.
- Employment.
- Income and livelihood.
- Housing conditions.
- Water and sanitation.
- Health service access.
- Food security.
- Disaster vulnerability.
- Access to government services.
- Program participation.

The system must:

- Support official questionnaires only when duly authorized.
- Track questionnaire version and source.
- Support validation rules and coded responses.
- Preserve survey rounds and historical snapshots.
- Maintain respondent/enumerator metadata.
- Implement review and correction workflows.
- Export approved datasets and aggregates.

Do not claim PSA certification, official CBMS equivalence, or automatic compatibility with an unpublished data exchange interface.

Formal CBMS data interoperability must be confirmed with the PSA and relevant implementing offices.

## M12 – Social Assistance Management

Implement configurable LGU programs.

Program fields:

- Program code/name.
- Managing office.
- Description.
- Funding source.
- Eligibility requirements.
- Application period.
- Budget allocation.
- Approved assistance types.
- Supporting documents.
- Authorized approvers.
- Status.

### Application workflow

`DRAFT → SUBMITTED → UNDER_REVIEW → VERIFIED → APPROVED/REJECTED → SCHEDULED → RELEASED → CLOSED`

Include `RETURNED_FOR_CORRECTION`, `CANCELLED`, and `ON_HOLD` where needed.

Functions:

- Citizen program application.
- Household-based eligibility review.
- Required document checklist.
- Duplicate assistance detection.
- Approval workflow.
- Assistance scheduling.
- Disbursement/release recording.
- Receipt or acknowledgment.
- Program balance reporting.
- Beneficiary history.
- Case notes.
- Audit logging.

Apply per-program eligibility rules. Never establish one universal automatic qualification for all assistance categories.

Record actual disbursements as operational records and integrate with the authorized financial system when required.

Never treat this module as a replacement for Treasury, Accounting, or COA-prescribed processes.

## M13 – Citizen Certification

Create a certification request and issuance module.

Configurable certificate types:

- Certificate of Residency.
- Certificate of Indigency.
- Household Composition Certification.
- Citizen Registration Certification.
- Other LGU-approved certifications.

Support:

- Request intake.
- Requirements checklist.
- Validation.
- Assigned reviewer.
- Approval.
- Template-based certificate generation.
- Certificate numbering.
- Authorized digital signatures or approved signing workflow.
- QR verification.
- PDF generation.
- Issuance ledger.
- Reprinting.
- Revocation.
- Expiration when applicable.

Certificate templates must be maintained through a secured WYSIWYG/template configuration interface, with placeholder allowlisting and output sanitization.

Require approval before production activation of new certificate templates.

Only offices legally authorized to issue a given certification may approve or issue it.

## M14 – SMS and Email Notifications

Use the existing SMTP settings and notification mechanisms where available.

Build provider-adapter services for SMS gateways.

Events:

- Registration acknowledgment.
- Citizen verification updates.
- Profile correction requests.
- Survey assignment.
- Appointment confirmation/reminder.
- Certificate status.
- Assistance application status.
- Approved service notifications.

Features:

- Template management.
- Email and SMS delivery adapters.
- Queue-based dispatch.
- Retry/backoff.
- Failed delivery queue.
- Provider status callbacks.
- Message tracking.
- Per-channel preferences.
- Approved opt-out handling.
- Delivery reports.

Do not send sensitive identification, household, assistance, or medical data in plain SMS messages.

Use notification references and secure portal links instead.

## M15 – Citizen Appointments

Implement booking workflows for participating LGU offices.

Entities:

- Service office.
- Appointment service.
- Schedule configuration.
- Slot.
- Holiday/closure.
- Appointment.
- Check-in.
- Staff assignment.

Workflow:

`AVAILABLE → BOOKED → CONFIRMED → CHECKED_IN → SERVED → COMPLETED`

Additional states: `CANCELLED`, `NO_SHOW`, `RESCHEDULED`.

Features:

- Office/service selection.
- Calendar availability.
- Reservation capacity.
- Slot locking.
- Duplicate appointment prevention.
- Appointment reference.
- QR check-in.
- Reschedule/cancel.
- Notification reminders.
- Staff dashboard.
- Daily appointment reports.

Use database transactions and unique booking constraints to prevent double booking.

## M16 – Family Tree and Relationships

Manage connections between citizens.

Supported relationship categories:

- Parent.
- Child.
- Spouse.
- Sibling.
- Guardian.
- Dependent.
- Other approved relationship.

Provide a family-tree visualization and relationship management interface.

Requirements:

- Existing citizen lookup.
- Relationship evidence.
- Effective dates.
- Guardian authorization.
- Relationship history.
- Prevention of self-reference.
- Prevention of impossible parent-child cycles.
- Rules for reciprocal relationships.
- Privacy controls for minors and sensitive family information.

Do not automatically equate family relationships with household membership.

## M17 – Advanced Identity Matching

Build an identity resolution engine.

Matching signals:

- Normalized full name.
- Alias/previous name.
- Birthdate.
- Birthplace.
- Address.
- Household.
- Contact reference.
- Authorized government identifier hash.
- Existing external reference.

Implement:

- Exact matching.
- Phonetic/normalized comparison.
- Typographical similarity.
- Weighted match scores.
- Candidate identification.
- Confidence explanations.
- Manual review.
- Confirmed non-match decisions.
- Duplicate case resolution.
- Controlled citizen merge.

### Merge workflow

1. Select source and surviving records.
2. Compare all core fields.
3. Review dependent household records.
4. Review linked systems.
5. Require authorized approval.
6. Create backup/snapshot of relevant values.
7. Execute merge transaction.
8. Preserve original IDs as aliases.
9. Relink references safely.
10. Write complete audit and merge records.

Never permanently delete merged identity history.

## M18 – Inter-Office Data Synchronization

Implement a governed integration layer.

Potential consumers:

- Business Permits.
- Taxpayer Management.
- Real Property Tax.
- Waterworks.
- Document Tracking.
- Transaction Management.
- Authorized social services.
- Other approved LGU systems.

Provide:

- Citizen search API.
- Citizen existence verification.
- Citizen ID association.
- Approved field retrieval.
- Event subscriptions.
- Mapping configuration.
- External system identity linkage.
- Sync job monitoring.
- Error/retry history.
- Reconciliation reports.

### Data ownership rules

CIMS owns citizen identity and approved master demographic attributes.

Other modules remain authoritative for their own transactional and statutory information.

Example:

- BPLO owns business permits.
- Treasury owns payment transactions.
- RPT owns property tax records.
- Document Tracking owns document transactions.

CIMS must not silently overwrite those records.

### Synchronization architecture

Use versioned APIs and an outbox/inbox event model.

Events:

- `citizen.created`
- `citizen.updated`
- `citizen.verified`
- `citizen.archived`
- `citizen.merged`
- `household.updated`
- `classification.changed`

Every event must have:

- Event UUID.
- Event type/version.
- Source system.
- Entity reference.
- Timestamp.
- Correlation ID.
- Idempotency key.
- Schema version.
- Whitelisted payload.

Use signed requests or approved machine-to-machine authentication and maintain an auditable integration registry.

No personal data should be shared solely because two systems belong to the same municipality.

## M19 – Custom Survey Form Builder

Build a controlled form designer for LGU surveys.

Supported question types:

- Short text.
- Long text.
- Number.
- Date.
- Single choice.
- Multiple choice.
- Boolean.
- Dropdown.
- Address.
- Citizen lookup.
- Household member selector.
- Repeating group.
- File upload.
- GPS point.
- Calculated field.

Features:

- Drag-and-drop or schema-based editor.
- Question groups.
- Conditional visibility.
- Required-field rules.
- Minimum/maximum values.
- Survey versioning.
- Save draft.
- Preview.
- Publish.
- Retire.
- Enumerator assignment.
- Response validation.
- Survey progress.
- Export.

Use a versioned, validated JSON form schema rather than dynamically executing stored code.

Never execute arbitrary PHP or JavaScript supplied through form configurations.

Published survey versions must remain immutable for submitted responses.

## M20 – Advanced Demographic Analytics

Implement reports and dashboards covering:

- Population registry trends.
- Citizen distribution by barangay.
- Age-sex population pyramids.
- Household size.
- Employment categories.
- Educational attainment.
- Residency trends.
- Vulnerable sector statistics.
- Social assistance coverage.
- Survey participation rates.
- Housing and utilities access.
- Data completeness.
- Registration trends.
- Geographic service coverage.
- Historical comparisons.

Use approved reporting snapshots and data dictionaries.

Allow filtering by date, barangay, purok, classification, and relevant survey round.

Implement PDF, Excel, and CSV exports.

Only authorized users may obtain record-level reports.

Public dashboards must use privacy-preserving aggregate data.

## M21 – Import, Export and Data Migration

Support Excel and CSV imports.

Features:

- File upload.
- Source selection.
- Header matching.
- Field mapping.
- Data type validation.
- Duplicate preview.
- Barangay normalization.
- Dry-run results.
- Approved import execution.
- Row-level errors.
- Import audit history.
- Rollback of unreferenced newly imported records where safe.

Use chunked processing for large datasets.

Use background jobs for large imports.

Exports must use role- and purpose-based field allowlists.

Prevent spreadsheet formula injection in generated CSV/XLSX exports.

## M22 – Verification and Approval Workflows

Implement a configurable verification queue.

Verification types:

- New citizen registration.
- Identity document review.
- Household address validation.
- Household membership correction.
- Classification verification.
- Portal account linking.
- Certificate approval.
- Assistance eligibility review.
- Citizen merge approval.

All approval requests must record:

- Submitted by.
- Submitted date.
- Verification type.
- Subject.
- Assigned reviewer.
- Decision.
- Decision date.
- Evidence.
- Remarks.
- Audit reference.

Use separation of duties where the workflow requires it.

## M23 – Administration and System Settings

Admin settings:

- CID format and numbering.
- Household ID format.
- Barangay references.
- Classification catalogs.
- Survey configuration.
- Verification settings.
- Certificate templates.
- Notification templates.
- SMS gateway settings.
- QR signing keys.
- Appointment rules.
- Map configuration.
- Retention policies.
- API clients.
- Synchronization settings.
- Import mappings.
- Data quality thresholds.
- Role permissions.

Changes to security-critical settings require elevated authorization and audit logging.

## M24 – Audit, Privacy and Governance

Track:

- Record creation.
- Profile updates.
- Verification changes.
- Sensitive field access.
- Document downloads.
- Bulk exports.
- Merge operations.
- Beneficiary approvals.
- Certificate issuance.
- QR revocation.
- API access.
- Administrator configuration changes.

Logs must be append-only at the application level, protected from ordinary administrators, and subject to approved retention policies.

Implement data subject request tracking and retention/disposal workflows.

## M25 – Data Quality Management

Provide a data quality dashboard.

Checks:

- Missing required values.
- Invalid dates.
- Missing barangay.
- Duplicate identifiers.
- Inconsistent household relationships.
- Impossible age/date combinations.
- Orphaned relations.
- Expired documents.
- Outdated profile verification.
- Incomplete survey records.
- Failed synchronization jobs.

Provide review queues and corrective action logs.

## M26 – Operational Monitoring

Implement a health and operations page for authorized administrators.

Include:

- Database connectivity.
- Pending background jobs.
- Failed jobs.
- Import processing status.
- SMTP/SMS adapter health.
- API integration health.
- Last synchronization.
- Storage capacity indicators.
- Missing required configuration.
- Scheduled backup status from approved backup system.
- Audit log processing status.

Do not expose secrets, database credentials, raw error traces, or server internals to unauthorized users.

---

# 4. MYSQL 8 DATABASE SCHEMA

## 4.1 General requirements

- Use `utf8mb4`.
- Use InnoDB.
- Use `BIGINT UNSIGNED` or established project-compatible primary key types.
- Use foreign keys for internal relationships.
- Use `DATETIME` timestamps stored consistently in UTC, rendered in Asia/Manila.
- Separate system primary keys from public reference numbers.
- Include concurrency controls for mutable records.
- Use soft archival for sensitive master records.
- Enforce unique identifiers at the database level.
- Include optimized indexes for filtered DataTables queries.
- Store secrets outside the database where possible.
- Use JSON only for appropriate versioned flexible data, not unrestricted master fields.

## 4.2 Migration inventory

Create migration classes in dependency order.

### A. Core Registry

| Table                          | Key columns                                                                                                                                                                                                      |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `cims_citizens`                | id, cid, uuid, first_name, middle_name, last_name, suffix, birth_date, birth_place, sex, civil_status_id, nationality, residency_status, verification_status, record_status, created_at, updated_at, archived_at |
| `cims_citizen_contacts`        | id, citizen_id, contact_type, value_encrypted, value_lookup_hash, is_primary, verified_at                                                                                                                        |
| `cims_citizen_addresses`       | id, citizen_id, address_id, address_type, valid_from, valid_to, is_current                                                                                                                                       |
| `cims_addresses`               | id, barangay_id, purok, street, house_no, building, landmark, municipality, province, postal_code, country                                                                                                       |
| `cims_barangays`               | id, official_code, name, active                                                                                                                                                                                  |
| `cims_citizen_identifications` | id, citizen_id, id_type, encrypted_identifier, identifier_hash, issued_at, expires_at, verification_status                                                                                                       |
| `cims_documents`               | id, citizen_id, household_id, document_type, storage_key, mime_type, checksum, scan_status, status, uploaded_by                                                                                                  |
| `cims_citizen_employment`      | id, citizen_id, employment_type, occupation, employer, income_bracket_id, effective_from, effective_to                                                                                                           |
| `cims_citizen_education`       | id, citizen_id, education_level, school_status, institution, year_completed                                                                                                                                      |

### B. Households and Relationships

| Table                        | Key columns                                                                                                        |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| `cims_dwellings`             | id, address_id, structure_type, tenure_type, spatial_point, verification_status                                    |
| `cims_households`            | id, household_no, dwelling_id, head_citizen_id, household_type, income_bracket_id, status                          |
| `cims_household_members`     | id, household_id, citizen_id, relationship_type, joined_at, left_at, is_primary                                    |
| `cims_citizen_relationships` | id, citizen_id, related_citizen_id, relationship_type, evidence_status, effective_from, effective_to               |
| `cims_household_profiles`    | id, household_id, profile_version, water_source, sanitation_type, electricity_access, internet_access, survey_date |
| `cims_household_history`     | id, household_id, event_type, previous_snapshot, new_snapshot, event_at                                            |

### C. Classifications

| Table                          | Key columns                                                                          |
| ------------------------------ | ------------------------------------------------------------------------------------ |
| `cims_classification_groups`   | id, code, name, is_multiple, active                                                  |
| `cims_classifications`         | id, group_id, parent_id, code, name, active                                          |
| `cims_citizen_classifications` | id, citizen_id, classification_id, verification_status, source, valid_from, valid_to |
| `cims_income_brackets`         | id, code, lower_bound, upper_bound, label, effective_from, effective_to              |

### D. Identity, Verification and QR

| Table                        | Key columns                                                                                           |
| ---------------------------- | ----------------------------------------------------------------------------------------------------- |
| `cims_verification_requests` | id, subject_type, subject_id, request_type, status, submitted_by, assigned_to, decided_by, decided_at |
| `cims_identity_match_cases`  | id, citizen_id, candidate_id, score, reasons_json, status, reviewed_by                                |
| `cims_citizen_merges`        | id, surviving_id, merged_id, approval_id, merge_snapshot, executed_at                                 |
| `cims_citizen_aliases`       | id, citizen_id, alias_type, alias_value, origin                                                       |
| `cims_qr_credentials`        | id, citizen_id, token_hash, key_id, issued_at, expires_at, revoked_at                                 |
| `cims_portal_links`          | id, user_id, citizen_id, link_status, verification_request_id                                         |

### E. Surveys and Mobile Profiling

| Table                       | Key columns                                                                                 |
| --------------------------- | ------------------------------------------------------------------------------------------- |
| `cims_surveys`              | id, code, title, description, category, status                                              |
| `cims_survey_versions`      | id, survey_id, version_no, schema_json, published_at, immutable_hash                        |
| `cims_survey_assignments`   | id, version_id, enumerator_user_id, barangay_id, assigned_at, due_at                        |
| `cims_survey_responses`     | id, version_id, household_id, citizen_id, respondent_id, survey_round, status, submitted_at |
| `cims_survey_answers`       | id, response_id, question_key, answer_json, data_type                                       |
| `cims_survey_reviews`       | id, response_id, reviewer_id, decision, remarks, reviewed_at                                |
| `cims_enumerator_devices`   | id, user_id, device_uuid_hash, approval_status, last_sync_at, revoked_at                    |
| `cims_offline_sync_batches` | id, device_id, batch_uuid, status, received_at                                              |
| `cims_offline_sync_items`   | id, batch_id, client_uuid, entity_type, entity_id, payload_hash, conflict_status            |

### F. Assistance, Certification and Appointments

| Table                          | Key columns                                                                                      |
| ------------------------------ | ------------------------------------------------------------------------------------------------ |
| `cims_programs`                | id, program_code, name, managing_office, fund_source, status                                     |
| `cims_program_rules`           | id, program_id, version, rules_json, effective_from                                              |
| `cims_assistance_applications` | id, application_no, program_id, citizen_id, household_id, status, submitted_at                   |
| `cims_assistance_reviews`      | id, application_id, reviewer_id, outcome, findings, reviewed_at                                  |
| `cims_assistance_approvals`    | id, application_id, approver_id, decision, approved_amount, decision_at                          |
| `cims_assistance_releases`     | id, application_id, release_ref, amount, released_at, received_by, acknowledgment_key            |
| `cims_certificate_types`       | id, code, title, issuing_office, validity_rules, active                                          |
| `cims_certificate_templates`   | id, type_id, version, template_content, status                                                   |
| `cims_certificate_requests`    | id, request_no, citizen_id, certificate_type_id, purpose, status                                 |
| `cims_certificates`            | id, certificate_no, request_id, template_version, file_key, signed_status, issued_at, revoked_at |
| `cims_appointment_services`    | id, office_id, name, duration_minutes, capacity, active                                          |
| `cims_appointment_slots`       | id, service_id, starts_at, ends_at, capacity, booked_count, status                               |
| `cims_appointments`            | id, appointment_no, citizen_id, service_id, slot_id, status, booked_at, checked_in_at            |

### G. Integration and Platform

| Table                         | Key columns                                                                               |
| ----------------------------- | ----------------------------------------------------------------------------------------- |
| `cims_external_links`         | id, citizen_id, source_system, external_type, external_id, link_status                    |
| `cims_api_clients`            | id, client_code, name, permitted_scopes, status, secret_reference                         |
| `cims_outbox_events`          | id, event_uuid, event_type, aggregate_type, aggregate_id, payload_json, status            |
| `cims_inbox_events`           | id, source_system, event_uuid, processed_at, status                                       |
| `cims_sync_runs`              | id, integration_code, started_at, finished_at, status, totals_json                        |
| `cims_sync_failures`          | id, sync_run_id, event_uuid, error_code, attempts, next_retry_at                          |
| `cims_notification_templates` | id, code, channel, subject, content, active                                               |
| `cims_notification_queue`     | id, citizen_id, channel, template_id, recipient_ref, status, attempts                     |
| `cims_notification_attempts`  | id, queue_id, provider, status, response_code, attempted_at                               |
| `cims_import_batches`         | id, source, file_key, total_rows, valid_rows, invalid_rows, status                        |
| `cims_import_rows`            | id, batch_id, row_no, validation_status, error_json, linked_citizen_id                    |
| `cims_audit_logs`             | id, actor_id, action, subject_type, subject_id, metadata_json, correlation_id, created_at |
| `cims_data_access_requests`   | id, requester_id, request_type, legal_basis_ref, status, resolved_at                      |
| `cims_report_snapshots`       | id, report_code, period_start, period_end, filters_hash, result_ref                       |
| `cims_settings`               | id, setting_key, setting_value, value_type, updated_by                                    |
| `cims_number_sequences`       | id, sequence_code, scope_year, next_number                                                |
| `cims_background_jobs`        | id, job_type, payload_ref, status, attempts, available_at, locked_at                      |

### Additional tables as required

Create narrowly scoped supplementary tables for:

- Offices.
- Holidays and service closures.
- Appointment history.
- Certificate approvals.
- Survey definitions and options, if necessary.
- GIS layers.
- Mobile device policies.
- Notification preferences.
- Data retention schedules.
- Merge approvals.
- User-filtered reports.
- Controlled integration field mappings.

Reuse existing organizational and permissions reference tables when practical.

## 4.3 Database integrity rules

Required constraints:

- `cims_citizens.cid` unique.
- `cims_citizens.uuid` unique.
- `cims_households.household_no` unique.
- `cims_appointments.appointment_no` unique.
- `cims_certificates.certificate_no` unique.
- `cims_external_links(source_system, external_type, external_id)` unique for active authoritative links.
- `cims_inbox_events(source_system, event_uuid)` unique.
- `cims_offline_sync_items(batch_id, client_uuid)` unique.
- Classification codes unique within groups.
- Prevent duplicate active QR tokens.
- Prevent duplicate event processing.

MySQL cannot express every effective-date overlap restriction using simple unique indexes. Enforce interval rules transactionally with appropriate locking, service validation, and concurrency tests.

Use indexes for:

- Normalized names.
- Birthdates.
- Barangay references.
- Record status.
- Verification status.
- Household membership.
- Assistance application status.
- Appointment service/time.
- Survey assignments.
- Job status/availability.
- External system references.

## 4.4 Migration requirements

All migrations must:

1. Follow dependency order.
2. Use the existing migration namespace convention.
3. Avoid destructive changes to unrelated tables.
4. Support existing populated installations.
5. Define foreign keys and indexes.
6. Support safe rollback when feasible.
7. Include migration validation.
8. Be tested against a fresh database and a copy of the current schema.
9. Document irreversible data changes.
10. Never drop live citizen data during ordinary rollback.

Seeders must be idempotent and use stable lookup codes.

---

# 5. CONTROLLERS, MODELS AND SERVICES

## 5.1 Controllers

Implement thin controllers:

```
Admin/
  CimsDashboardController
  CitizenController
  CitizenContactController
  CitizenAddressController
  CitizenDocumentController
  HouseholdController
  HouseholdMemberController
  ClassificationController
  VerificationController
  IdentityMatchController
  CitizenMergeController
  SurveyController
  SurveyBuilderController
  SurveyAssignmentController
  EnumeratorController
  GisController
  AssistanceProgramController
  AssistanceApplicationController
  AssistanceReleaseController
  CertificateTypeController
  CertificateRequestController
  CertificateTemplateController
  AppointmentServiceController
  AppointmentController
  NotificationController
  IntegrationController
  CimsReportController
  CimsImportController
  CimsAuditController
  CimsSettingsController

Portal/
  CitizenPortalController
  PortalProfileController
  PortalHouseholdController
  PortalCertificateController
  PortalAppointmentController
  PortalAssistanceController
  PortalNotificationController

Api/V1/
  CitizenApiController
  HouseholdApiController
  SurveyApiController
  SyncApiController
  VerificationApiController
  QrVerificationController
```

Use the existing CI4 response conventions and error handling.

## 5.2 Models

Create a model for each major table or aggregate that requires direct persistence access.

Models must define:

- Table name.
- Primary key.
- Allowed fields.
- Return type.
- Timestamps.
- Validation rules where appropriate.
- Soft delete behavior where required.
- Query scopes or reusable filtered methods.

Never allow unrestricted mass assignment from submitted form data.

## 5.3 Domain services

Mandatory services:

- `CitizenRegistrationService`
- `CitizenProfileService`
- `CitizenNumberService`
- `HouseholdManagementService`
- `HouseholdTransferService`
- `ClassificationService`
- `VerificationWorkflowService`
- `DocumentStorageService`
- `IdentityMatchingService`
- `CitizenMergeService`
- `CitizenQrService`
- `CitizenPortalService`
- `SurveyDefinitionService`
- `SurveySubmissionService`
- `OfflineSyncService`
- `GeospatialService`
- `AssistanceEligibilityService`
- `AssistanceApprovalService`
- `AssistanceReleaseService`
- `CertificateGenerationService`
- `CertificateVerificationService`
- `AppointmentBookingService`
- `NotificationDispatchService`
- `CitizenIntegrationService`
- `OutboxEventService`
- `ImportProcessingService`
- `DemographicAnalyticsService`
- `CimsAuditService`

Business logic belongs in services, not in views or excessively large controllers.

Use transactions for multi-record operations.

Dispatch external side effects after a successful commit through an outbox/queue pattern.

---

# 6. REST API CONTRACT

## 6.1 API conventions

Prefix:

`/api/v1/cims`

Use JSON request/response payloads.

Use existing authentication for authorized internal UI requests and approved machine authentication for external systems.

Common response:

```
{
  "success": true,
  "data": {},
  "meta": {
    "request_id": "uuid",
    "version": "v1"
  }
}
```

Error response:

```
{
  "success": false,
  "error": {
    "code": "VALIDATION_FAILED",
    "message": "Request validation failed.",
    "fields": {}
  },
  "meta": {
    "request_id": "uuid"
  }
}
```

Do not reveal stack traces or sensitive model fields.

## 6.2 Core API endpoints

### Citizens

```
GET    /api/v1/cims/citizens
POST   /api/v1/cims/citizens
GET    /api/v1/cims/citizens/{id}
PATCH  /api/v1/cims/citizens/{id}
GET    /api/v1/cims/citizens/{id}/history
POST   /api/v1/cims/citizens/{id}/archive
GET    /api/v1/cims/citizens/search
```

### Household

```
GET    /api/v1/cims/households
POST   /api/v1/cims/households
GET    /api/v1/cims/households/{id}
PATCH  /api/v1/cims/households/{id}
POST   /api/v1/cims/households/{id}/members
POST   /api/v1/cims/households/{id}/transfer
GET    /api/v1/cims/households/{id}/history
```

### Classifications and verification

```
GET    /api/v1/cims/classifications
POST   /api/v1/cims/citizens/{id}/classifications
POST   /api/v1/cims/verification-requests
GET    /api/v1/cims/verification-requests
POST   /api/v1/cims/verification-requests/{id}/approve
POST   /api/v1/cims/verification-requests/{id}/reject
```

### Identity resolution

```
POST   /api/v1/cims/identity/match
GET    /api/v1/cims/identity/candidates/{citizenId}
POST   /api/v1/cims/identity/merge-preview
POST   /api/v1/cims/identity/merge
```

### Surveys

```
GET    /api/v1/cims/surveys
POST   /api/v1/cims/surveys
POST   /api/v1/cims/surveys/{id}/versions
POST   /api/v1/cims/surveys/{id}/publish
GET    /api/v1/cims/survey-assignments
POST   /api/v1/cims/survey-responses
POST   /api/v1/cims/survey-responses/{id}/submit
POST   /api/v1/cims/sync/offline
```

### Assistance

```
GET    /api/v1/cims/programs
POST   /api/v1/cims/assistance/applications
GET    /api/v1/cims/assistance/applications/{id}
POST   /api/v1/cims/assistance/applications/{id}/review
POST   /api/v1/cims/assistance/applications/{id}/approve
POST   /api/v1/cims/assistance/applications/{id}/release
```

### Certificates

```
GET    /api/v1/cims/certificate-types
POST   /api/v1/cims/certificate-requests
GET    /api/v1/cims/certificate-requests/{id}
POST   /api/v1/cims/certificate-requests/{id}/approve
POST   /api/v1/cims/certificate-requests/{id}/issue
GET    /api/v1/cims/certificates/{id}/download
```

### Appointments

```
GET    /api/v1/cims/appointment-services
GET    /api/v1/cims/appointments/availability
POST   /api/v1/cims/appointments
PATCH  /api/v1/cims/appointments/{id}
POST   /api/v1/cims/appointments/{id}/check-in
POST   /api/v1/cims/appointments/{id}/cancel
```

### GIS and analytics

```
GET    /api/v1/cims/gis/households
GET    /api/v1/cims/gis/aggregates
GET    /api/v1/cims/analytics/demographics
GET    /api/v1/cims/analytics/households
GET    /api/v1/cims/analytics/programs
POST   /api/v1/cims/reports/export
```

### Inter-office integration

```
GET    /api/v1/cims/integrations/citizen-lookup
POST   /api/v1/cims/integrations/link
POST   /api/v1/cims/integrations/events
GET    /api/v1/cims/integrations/sync-status
```

## 6.3 Public-facing routes

Use separately authorized public routes with explicit response allowlists.

```
GET    /cims/verify/{opaqueToken}
GET    /cims/certificate/verify/{opaqueToken}

GET    /citizen-portal
GET    /citizen-portal/profile
GET    /citizen-portal/appointments
GET    /citizen-portal/certificates
GET    /citizen-portal/assistance
```

Do not expose the entire API to unauthenticated portal users.

## 6.4 API quality requirements

For every endpoint:

- Define request validation.
- Define authorization scope.
- Define success and error responses.
- Define audit behavior.
- Support pagination where applicable.
- Apply rate limits.
- Handle optimistic concurrency.
- Test invalid and unauthorized requests.
- Document response field visibility.
- Include OpenAPI documentation.

Use HTTP semantics consistently:

- 200/201 for successful reads/creation.
- 204 where applicable for successful no-content actions.
- 400 for malformed requests.
- 401 for unauthenticated requests.
- 403 for forbidden operations.
- 404 for missing or unavailable resources.
- 409 for state/concurrency conflicts.
- 422 for validation failures.
- 429 for rate limits.

---

# 7. UI/UX AND DATATABLES IMPLEMENTATION

## 7.1 UI standards

Use the existing Bootstrap theme.

All administrative modules must have:

- Responsive layout.
- Full-width DataTables.
- Advanced search.
- Server-side pagination.
- Action dropdowns.
- Modal-based quick operations.
- Confirmation dialogs.
- Toast notifications.
- Validation feedback.
- Accessible labels.
- Loading and empty states.
- Error recovery.
- Role-based visible actions.

## 7.2 Core pages

Implement the following navigation hierarchy:

```
CIMS
 ├── Dashboard
 ├── Citizen Registry
 │    ├── All Citizens
 │    ├── Register Citizen
 │    ├── Verification Queue
 │    ├── Duplicate Review
 │    └── Data Quality
 ├── Households
 │    ├── Household Registry
 │    ├── Household Profiles
 │    └── Household Transfers
 ├── Field Profiling
 │    ├── Surveys
 │    ├── Form Builder
 │    ├── Enumerator Assignments
 │    ├── Survey Submissions
 │    └── Sync Monitoring
 ├── GIS Mapping
 ├── Social Assistance
 │    ├── Programs
 │    ├── Applications
 │    ├── Approval Queue
 │    └── Releases
 ├── Certifications
 │    ├── Requests
 │    ├── Issued Certificates
 │    └── Templates
 ├── Appointments
 │    ├── Calendar
 │    ├── Bookings
 │    └── Service Configuration
 ├── Reports & Analytics
 ├── Import / Export
 ├── Integrations
 ├── Audit Logs
 └── Settings
      ├── General
      ├── Classifications
      ├── Barangays
      ├── Verification Rules
      ├── Notifications
      ├── QR Identification
      ├── API Clients
      └── Privacy & Retention
```

## 7.3 DataTables backend contract

For administrative DataTables, support the native DataTables protocol:

- draw
- start
- length
- search
- order
- columns

Return:

```
{
  "draw": 1,
  "recordsTotal": 1000,
  "recordsFiltered": 100,
  "data": []
}
```

Validate requested sort columns against a fixed allowlist.

Do not trust arbitrary column names supplied by the browser.

Apply mandatory RBAC, barangay, office, and field restrictions to the database query before returning results.

---

# 8. AUTHENTICATION, RBAC AND SECURITY

## 8.1 Existing authentication

Reuse the current authentication and user session implementation.

Citizen portal registration must integrate with the existing identity architecture.

If the current application lacks a citizen identity type, extend it safely without creating a completely separate credentials database.

## 8.2 Proposed roles

- CIMS Super Administrator.
- CIMS Administrator.
- Registration Officer.
- Verification Officer.
- Household Profiling Supervisor.
- Field Enumerator.
- Barangay Encoder.
- MSWDO Program Officer.
- Assistance Approver.
- Certification Officer.
- Appointment Officer.
- Planning and Analytics Officer.
- Inter-Office API Client.
- Citizen Portal User.
- Read-Only Auditor.

Map them to the current role/permission architecture. Existing system administrators retain their established privileges, subject to sensitive-data access rules.

## 8.3 Permission namespaces

Examples:

```
cims.dashboard.view

cims.citizens.view
cims.citizens.create
cims.citizens.update
cims.citizens.archive
cims.citizens.verify
cims.citizens.export

cims.households.view
cims.households.manage
cims.households.transfer

cims.identity.review
cims.identity.merge

cims.surveys.manage
cims.surveys.publish
cims.surveys.enumerate
cims.surveys.review

cims.gis.view
cims.gis.precise_location

cims.assistance.view
cims.assistance.review
cims.assistance.approve
cims.assistance.release

cims.certificates.manage
cims.certificates.approve
cims.certificates.issue

cims.appointments.manage
cims.analytics.view
cims.analytics.export

cims.integrations.manage
cims.settings.manage
cims.audit.view
```

Implement server-side authorization for every relevant route and action.

## 8.4 Required security controls

- CSRF protection for session-authenticated mutations.
- Prepared queries/CI4 Query Builder.
- Contextual HTML output escaping.
- XSS-safe templates.
- Server-side request validation.
- Content Security Policy.
- HTTPS.
- Secure session cookies.
- MFA for privileged users where supported.
- Password hashing through established authentication.
- Login/session rate limiting.
- API throttling.
- Secure file storage.
- Strict upload validation.
- Malware scanning when available.
- Restrictive CORS.
- Security event logging.
- Signed, revocable QR credentials.
- Integration secret rotation.
- Field-level masking.
- Data minimization.
- Privacy-aware logs.
- Restricted report exports.
- Encrypted backups.
- Key management outside source control.

## 8.5 Sensitive personal information

Protect:

- Health-related information.
- Disability status.
- Sensitive household financial details.
- Identification references.
- Certain assistance records.
- Family and minor information.
- Precise residence coordinates.

Implement policies based on lawful purpose, necessity, and appropriate authorization.

Record access to sensitive datasets and bulk export operations.

Do not place complete personal records inside QR codes, email notifications, or public verification pages.

---

# 9. BACKGROUND JOBS AND SCHEDULING

Use the existing queue infrastructure if present. Otherwise implement a safe CI4 CLI worker with database-backed jobs.

Required background jobs:

- Import processing.
- Duplicate detection.
- Survey synchronization processing.
- Notification sending.
- Certificate rendering.
- Analytics snapshot generation.
- Data quality scanning.
- Integration event delivery.
- Integration retries.
- Expired QR credential processing.
- Appointment reminders.
- Scheduled report generation.

Requirements:

- Atomic job claiming.
- Lock expiration.
- Retry with backoff.
- Idempotency.
- Failure categorization.
- Dead-letter handling.
- Structured logging.
- Job monitoring.
- Worker shutdown handling.

Sample CLI tasks:

```
php spark migrate
php spark db:seed CimsReferenceSeeder

php spark cims:health
php spark cims:queue:work
php spark cims:quality:scan
php spark cims:analytics:refresh
php spark cims:sync:retry
php spark cims:notifications:dispatch
```

Register actual CI4 CLI commands before documenting them as operational.

Avoid hardcoding paths or server-specific credentials.

---

# 10. SEEDERS AND DEFAULT CONFIGURATION

Create idempotent seeders for:

1. Module registration.
2. RBAC permissions.
3. Default roles where authorized.
4. Classification groups.
5. Classification values.
6. Residency statuses.
7. Household relationship types.
8. Address reference configuration.
9. Document types.
10. Verification request types.
11. Default survey categories.
12. Assistance program categories.
13. Certificate types.
14. Appointment statuses.
15. Notification event types.
16. Integration event types.
17. Data quality rules.
18. Default module settings.

Do not insert fabricated production citizens, real-looking beneficiary data, or unapproved government assistance programs.

Generate synthetic sample records only in development/testing environments using clearly designated seeders.

---

# 11. CONFIGURATION AND ENVIRONMENT

Extend `.env.example` with new configuration entries.

Example:

```
CIMS_ENABLED=true
CIMS_CID_PREFIX=CIMS
CIMS_HOUSEHOLD_PREFIX=HH

CIMS_PUBLIC_PORTAL_ENABLED=false
CIMS_SELF_REGISTRATION_ENABLED=false

CIMS_QR_ENABLED=true
CIMS_QR_KEY_ID=
CIMS_QR_SIGNING_KEY_REFERENCE=

CIMS_GIS_ENABLED=true
CIMS_MAP_TILE_URL=
CIMS_MAP_ATTRIBUTION=

CIMS_OFFLINE_PROFILING_ENABLED=false

CIMS_SMS_ENABLED=false
CIMS_SMS_PROVIDER=
CIMS_SMS_API_SECRET=

CIMS_MAIL_ENABLED=true

CIMS_API_ENABLED=true
CIMS_API_RATE_LIMIT=60

CIMS_QUEUE_DRIVER=database
CIMS_QUEUE_MAX_ATTEMPTS=5

CIMS_DOCUMENT_MAX_MB=10
CIMS_PRIVATE_STORAGE_PATH=

CIMS_AUDIT_ENABLED=true
```

Adapt configuration naming to existing conventions.

The environment file must not contain production secrets in source control.

New external-facing capabilities should remain disabled until the administrator has configured, secured, and accepted them.

---

# 12. IMPLEMENTATION PHASES

## Phase 0 – Repository assessment and baseline

Deliver:

- Existing system assessment.
- Dependency inventory.
- Database snapshot and migration baseline.
- Existing authentication/RBAC mapping.
- System compatibility report.
- Development setup validation.

**Exit condition:** Existing application baseline tests pass.

## Phase 1 – Master registry foundation

Implement:

- Migrations and reference seeders.
- Citizen registry.
- Contact and address management.
- Household registry.
- Classification management.
- DataTables and forms.
- Audit and permissions.

**Exit condition:** End-to-end citizen and household registration works.

## Phase 2 – Identity verification and relationships

Implement:

- Verification queue.
- Identification uploads.
- Duplicate matching.
- Merge approval.
- Family tree.
- Household transfer history.

**Exit condition:** Identity updates and merges are controlled, auditable, and reversible through approved recovery procedures where technically possible.

## Phase 3 – Citizen-facing services

Implement:

- Citizen portal.
- Portal account linking.
- QR citizen identification.
- Certification requests.
- Appointments.
- Notification services.

**Exit condition:** Citizens can securely access approved services without accessing unrelated records.

## Phase 4 – Field profiling and CBMS-compatible surveys

Implement:

- Survey builder.
- Survey assignments.
- Responsive enumerator UI.
- Offline collection.
- Synchronization.
- Submission validation.
- Review workflows.
- Survey reporting.

**Exit condition:** An assigned enumerator can collect, sync, submit, and review an approved household survey.

## Phase 5 – Social assistance

Implement:

- Program management.
- Applications.
- Eligibility workflow.
- Approval workflow.
- Assistance releases.
- Beneficiary history.
- Reports.

**Exit condition:** Approved assistance transactions have traceable decision, release, and acknowledgment records.

## Phase 6 – GIS and analytics

Implement:

- Household mapping.
- Barangay aggregates.
- Demographic dashboards.
- Data completeness monitoring.
- Reporting snapshots.
- PDF/Excel exports.

**Exit condition:** Analytics reconcile with the underlying approved records.

## Phase 7 – Integration gateway

Implement:

- Versioned API.
- API clients.
- Field-scoped access.
- Citizen external references.
- Outbox/inbox.
- Synchronization workers.
- Reconciliation dashboards.

**Exit condition:** Authorized modules can link and retrieve approved citizen information without data corruption.

## Phase 8 – Production hardening

Implement:

- Security review.
- Performance tuning.
- Backup/restore verification.
- Privacy validation.
- Monitoring.
- Deployment automation.
- UAT.
- Production rollout and documentation.

**Exit condition:** All production acceptance gates pass.

---

# 13. AUTOMATED TESTING REQUIREMENTS

Use the project's existing test framework; use PHPUnit/CI4 Test where compatible.

## 13.1 Unit tests

Test:

- Citizen ID generation.
- Household ID generation.
- Name normalization.
- Duplicate matching.
- Citizen age calculation.
- Classification rules.
- Household membership validation.
- Family relationship cycle prevention.
- Assistance state transitions.
- Certificate numbering.
- Appointment slot capacity.
- QR signature verification.
- Survey schema validation.
- Survey branching logic.
- Analytics calculations.

## 13.2 Integration tests

Test:

- Citizen registration transaction.
- Household creation and member association.
- Concurrent citizen numbering.
- Concurrent appointment booking.
- Approval workflows.
- Citizen merge with linked records.
- File upload and retrieval.
- Notification queue/retry.
- Outbox/inbox delivery.
- Offline synchronization.
- Duplicate submission idempotency.
- Import dry-run and commit.
- Export restrictions.

## 13.3 Security tests

Test:

- Unauthenticated access.
- Role privilege escalation.
- Barangay-scoped record access.
- Insecure direct object reference.
- CSRF.
- XSS.
- SQL injection.
- Malicious upload.
- Report overexposure.
- QR token tampering.
- Replay attacks.
- API rate limiting.
- Unauthorized citizen-account linking.
- Cross-user portal access.
- Unauthorized GIS precise coordinate access.

## 13.4 Performance tests

Proposed baseline performance targets, subject to infrastructure assessment:

- 100,000 citizen records.
- 30,000 household records.
- 500,000 survey answers.
- 50 concurrent administrative users.
- 20 concurrent field users synchronizing.
- Typical DataTables response p95 below 1.5 seconds on approved staging hardware.
- Standard citizen profile retrieval p95 below 800 milliseconds.
- Heavy reports executed asynchronously.
- Import batches processed without exhausting PHP request time limits.

Record actual measured results in the performance test report. Do not claim compliance without running tests.

## 13.5 Regression tests

Existing modules must retain:

- Login and logout.
- User/role administration.
- Existing dashboards.
- Existing database functionality.
- Existing document handling.
- Existing permits and taxpayer operations.
- Existing API routes.
- Existing global system settings.

No unrelated functionality may be disabled to accommodate CIMS.

---

# 14. DEPLOYMENT PLAN

## 14.1 Supported deployment

Use the existing deployment topology.

Support:

- Existing Linux/Windows installation as applicable.
- Existing Apache or Nginx.
- Existing PHP runtime supported by the installed CI4 version.
- MySQL 8.
- Existing HTTPS/reverse proxy.
- Existing backup mechanism.
- Scheduled CLI workers.

Verify actual platform versions before dependency selection.

## 14.2 Pre-deployment

1. Complete repository and database assessment.
2. Create database backup.
3. Verify restore capability.
4. Record current application release.
5. Validate environment variables.
6. Check directory permissions.
7. Run automated tests.
8. Apply migrations in staging.
9. Execute UAT.
10. Prepare rollback procedure.
11. Secure production approval.

## 14.3 Deployment

1. Enable maintenance controls only where necessary.
2. Deploy approved application code.
3. Install approved dependencies using locked versions.
4. Run additive migrations.
5. Execute idempotent seeders.
6. Register module menus and permissions.
7. Configure secure storage.
8. Start or reload queue workers.
9. Validate services.
10. Enable internal CIMS routes.
11. Run smoke tests.
12. Enable citizen-facing services only after separate security checks.
13. Monitor errors and performance.

## 14.4 Rollback

Rollback must account for:

- Application code version.
- Additive schema compatibility.
- Newly generated data.
- External notifications.
- Previously issued certificates.
- Integration events.
- Citizen ID references.

Do not drop populated CIMS tables as a standard rollback mechanism.

Prefer code rollback with forward-compatible database migrations. For destructive incidents, use the approved restoration/reconciliation plan.

---

# 15. DOCUMENTATION DELIVERABLES

Generate:

```
docs/cims/
  README.md
  EXISTING_SYSTEM_ASSESSMENT.md
  ARCHITECTURE.md
  DATABASE_SCHEMA.md
  ERD.md
  MIGRATIONS.md
  API_REFERENCE.md
  OPENAPI.yaml
  RBAC_MATRIX.md
  SECURITY_MODEL.md
  PRIVACY_DATA_INVENTORY.md
  DATA_FLOW_DIAGRAMS.md
  USER_MANUAL_ADMIN.md
  USER_MANUAL_REGISTRATION.md
  USER_MANUAL_ENUMERATOR.md
  USER_MANUAL_CITIZEN_PORTAL.md
  SURVEY_BUILDER_GUIDE.md
  INTEGRATION_GUIDE.md
  DEPLOYMENT.md
  ROLLBACK.md
  BACKUP_RESTORE.md
  OPERATIONS_RUNBOOK.md
  TEST_PLAN.md
  UAT_CHECKLIST.md
  RELEASE_NOTES.md
```

Document every required external dependency, environment setting, API permission, and operational job.

---

# 16. DEFINITION OF DONE

CIMS is production-ready only when:

- All scoped modules are implemented and integrated.
- Pages and forms are functional.
- CRUD operations persist correctly.
- Validation and permissions work server-side.
- Database migrations work on fresh and existing installations.
- Seeders are idempotent.
- DataTables operate with real database data.
- All critical workflows complete successfully.
- No critical placeholder controller or fake production service remains.
- API contracts are documented and tested.
- Offline synchronization is conflict-safe.
- QR verification is signed/revocable.
- Certificate issuance is authorized and auditable.
- Assistance approval and release are traceable.
- Sensitive information access is restricted.
- Automated regression tests pass.
- Security and performance testing is completed.
- Staging UAT is accepted.
- Backups and rollback procedures are validated.
- The existing application remains operational.

# 17. FINAL CODEX EXECUTION INSTRUCTIONS

1. Inspect the actual repository before writing new application code.
2. Produce an architecture and compatibility assessment.
3. Identify existing components to reuse.
4. Implement Phase 1 and its tests before moving to subsequent phases.
5. Maintain backward compatibility throughout development.
6. Use the existing project conventions and shared services.
7. Implement real backend logic and database persistence.
8. Integrate the UI with genuine API responses.
9. Run and resolve test failures.
10. Document each completed phase.
11. Produce a final implementation inventory identifying completed, partially completed, and blocked functionality.
12. Never represent an untested feature as production-ready.
13. Never fabricate successful test results or external integrations.
14. Do not bypass security or privacy controls to meet an implementation target.
15. Preserve every existing application module not explicitly targeted for modification.

**FINAL TARGET:** A secure, integrated, deployable Citizens Information Management System for the Municipal Government of Paete that extends the current CodeIgniter 4 and MySQL 8 application and provides fully functional citizen, household, profiling, government service, analytics, and interoperability capabilities.

## **Philippine Government Compliance Requirements**

Two areas need explicit governance approval before production rollout:

**Data privacy and inter-office sharing.** The Data Privacy Act and National Privacy Commission requirements apply to citizen records, identification documents, household profiles, and sensitive beneficiary data. Conduct a Privacy Impact Assessment, establish approved access purposes, and review applicable data-sharing agreements before activating integrations.&#x20;

[image](https://www.google.com/s2/favicons?domain=https://privacy.gov.ph\&sz=32)

National Privacy Commission+2



**CBMS interoperability.** Republic Act No. 11315 establishes the PSA's lead role in the Community-Based Monitoring System. CIMS can implement configurable, CBMS-aligned profiling, but official questionnaire conformity, datasets, interoperability, and data-sharing arrangements must be validated with the PSA.&#x20;

[image](https://www.google.com/s2/favicons?domain=https://psa.gov.ph\&sz=32)

Philippine Statistics Authority+2



## **Recommended implementation priority**

P1

**Master Registry**

Citizen, household, classification, identity verification, and audit foundation

Critical priority

P2

**Citizen Services**

Self-service, QR identification, certificates, appointments, and notifications

High priority

P3

**Community Profiling**

Mobile enumeration, CBMS-compatible surveys, and custom form builder

High priority

P4

**Government Intelligence**

Social assistance, GIS, analytics, and inter-office synchronization

High priority

**Implementation status:** The production build specification is complete and ready for Codex. No changes have been made to the existing CI4 repository, and production readiness must be confirmed through implementation, security testing, and user acceptance testing.

The recommended starting point is **Phase 0 — Repository Assessment**, followed by the core Citizen and Household Registry. This establishes a stable data foundation for all 14 additional features without disrupting existing eLGU Paete operations.