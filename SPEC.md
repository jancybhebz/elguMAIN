# elguMAIN System Specification

**Status:** Code-derived repository baseline  
**Reviewed:** 2026-12-04
**Source of truth:** Current routes, controllers, services, migrations, configuration, and dependency manifests. This document describes implemented surfaces; it is not a production-readiness or deployment certification.

## 1. System Overview

elguMAIN is a server-rendered municipal government operations application for Paete, Philippines. It is built on CodeIgniter 4 with PHP, MySQL, CI4 views, and Bootstrap-based layouts. Staff modules share one application login, user/role records, navigation, CSRF protection, and role/action authorization. The CIMS citizen portal uses the same application account store with citizen-specific linking and workflows.

The main application areas are system administration, Citizen Information Management System (CIMS), HR System, Business Permits, Public Market, Waterworks, Fleet Management, Treasury and Finance, Transaction & Document Management, and Information Management Systems (IMS). A citizen portal controller/service and views are present, but most portal actions do not currently have explicit routes; only Waterworks portal request routes are registered. Feature availability and permissions are enforced through explicit routes and filters; generic menu pages also exist for configured menu entries.

## 2. Repository and Architecture

- `app/Config/Routes.php`: explicit HTTP route map.
- `app/Controllers/`: HTTP orchestration for authentication, settings, module pages, and APIs.
- `app/Services/`: domain operations, import/export, messaging, and module workflows.
- `app/Models/`: shared and module query models.
- `app/Filters/`: authentication, authorization, module enablement, and action permission checks.
- `app/Views/`: PHP-rendered Bootstrap interface, including staff and citizen portal views.
- `app/Database/Migrations/`: additive application schema and module permission setup.
- `app/Commands/`: CLI import and notification dispatch commands.
- `public/`: web entry point and public assets; `writable/` is runtime state.
- `docs/`: detailed CIMS, HR, Waterworks, and UI implementation notes.

Typical request flow: route -> global login/authorization/CSRF and security filters -> module permission filter -> controller -> service/model -> MySQL -> CI4 view or JSON response. Domain services own important transactional workflows; route authorization remains server-side.

## 3. Modules and Capabilities

### Authentication and shared administration

Shared login/logout (including optional SAML 2.0 Single Sign-On via `GET /auth/sso/login`, `POST /auth/sso/acs`, `GET /auth/sso/metadata`, and `GET|POST /auth/sso/sls` matching authenticated email/`NameID` to `users.username`), dashboard, blocked-access page, registration route, user/role administration, administrator-only user profile view/edit pages with private photos stored under `writable/user-profile-photos` (photo references in `users.profile_photo_path`, migration `AddUserProfilePhotos`), centralized role-based module permission editing at `/users/role-access` alongside menu access, menu management (including drag-and-drop category ordering via `user_menu_category.sort_order` and `POST /menu-management/reorder-menu-categories` applied to sidebar navigation), system preferences (including the **SSO Login** tab backed by encrypted `system_sso_settings` with enable/disable toggle and Federation Metadata XML import), offices, barangays, system messaging settings, and the administrator-only Template Designer. Centralized permissions use the existing module permission catalogs and grant tables. The designer stores document, email, and SMS templates in `document_templates`, exposes module/output token catalogs, supports DataTables CRUD modals, visual and HTML/CSS editing, and falls back to module defaults after deletion. Registration is a routed capability; deployment policy and public exposure should be confirmed from the active configuration before enabling it.

### CIMS

Citizen and household registry; citizen number allocation; encrypted contact storage and keyed lookup; photo ID capture and citizen card/QR; classifications; household membership, transfers, and history; audit; import/export and data tools; CBMS collection rounds and observation review; identity verification and relationship workflows; citizen documents; citizen services; portal account verification/linking, profile/data requests, appointments, certificates, notifications, and Waterworks self-service. Certificate and citizen ID output use shared document templates; certificate types retain their per-type template content and synchronize it with the Template Designer. CIMS notification email uses its shared email template. Module pages are protected by CIMS enablement and granular CIMS permissions. See `docs/cims/` for schema, RBAC, and detailed API conventions.

### HR System

Dashboard, imported employee directory/details, Work Authority request creation/cancellation and review/certification, reference data maintenance, module permissions, and staged legacy HRMIS data import. The import command is `php spark hr-system:import-stage`; it previews by default and supports an explicit `--apply` path. This is a partial port, not full HRMIS parity; see `docs/hr-system/PORTING_MAP.md`.

### Business Permits

Dashboard, establishment records, compliance, cases, notices, issuances, business notice/issuance templates, permission administration, and staged batch imports. Add-record forms for compliance, cases, notices, and issuances provide a searchable establishment selector matching business names and BINs. Cases auto-generate sequential Case Numbers (`C00000000`), automatically assign the selected business owner as recipient, and support multiple private file attachments stored in `writable/business-permits-attachments` (`business_record_attachments`, downloadable via `GET /business-permits/attachments/{id}/download`, gated by `cases.view`). Notices auto-generate sequential Notice Numbers (`N00000000`), automatically assign the selected business owner as recipient, and provide a Notice Template dropdown (active `notice` templates from `business_templates`) that generates rich-text Notice Contents (`notes`, with `template_id` persisted via migration `AddBusinessRecordAttachmentsAndTemplate`). Establishment detail profiles group owner, business, permit, and payment information, show per-type case, compliance, notice, and issuance status summaries through `GET /business-permits/establishments/{id}/record-status`, and expose permission-gated quick-create modals for those record types. Business Templates (`/business-permits/templates`, gated by `templates.view` and `templates.manage`) stores HTML/CSS templates in `business_templates` (migration `CreateBusinessTemplates`) and provides a TinyMCE WYSIWYG editor with drag-and-drop Business Permit token variables and layout blocks; Notices and Issuances can be printed through `/business-permits/records/{id}/print` using the default or selected active template (or saved HTML Notice Contents). Import batches are validated before posting; review `docs` and service behavior for the current supported source formats and field rules.

### Waterworks

Customer accounts, service requests and staged approvals, work orders, ledger/readings, payments, tariffs, surcharge, service areas, officers, citizen-account links, permissions, legacy import, and batch billing. Staff can generate a batch for active accounts by date range and optional barangay/area; each bill starts at 10 units above the latest reading, receives a unique 10-digit billing number, and can be updated with the actual reading while retaining payment history. Accounts without a tariff or with a later reading are skipped and counted. Printable work orders and per-transaction water bills use shared document templates; batch bill printing renders 40 bills per page with page navigation to bound memory use. Bill templates expose transaction, account, reading, charge, payment, and balance tokens, with repeating payment rows. CLI commands include `waterworks:import` and workbook import. See `docs/waterworks/README.md` for prerequisites and safeguards.

### Public Market

One market's sections and stalls (managed under **Market Settings** via DataTables and modal forms), tenant records with optional CIMS citizen links, active stall assignments and retained assignment history, lease terms and monthly rent values, configurable market settings (market name/address/office, administrator/signatory, currency symbol, default rent/lease term/terms, open-ended lease toggle, expiry notice window, and max document upload size), printable **Public Market Lease Agreement** documents rendered via the shared Template Designer (`public-market.lease-agreement`), private lease/permit document uploads and permission-gated downloads, overview counts, and role-based permissions (`dashboard.view`, `stalls.view`, `stalls.manage`, `tenants.view`, `tenants.manage`, `assignments.view`, `assignments.manage`, `documents.view`, `documents.manage`, `settings.manage`, `permissions.manage`). Billing, payment recording, and collections are not implemented. New data is stored in `market_*` tables by migrations `CreatePublicMarket` and `AddPublicMarketSettings`. Set `PUBLIC_MARKET_ENABLED=false` to disable its routes, `PUBLIC_MARKET_DOCUMENT_MAX_MB` for default upload size (default 10 MB), or `PUBLIC_MARKET_PRIVATE_STORAGE_PATH` for private file storage (default `writable/public-market-private`).

### Fleet Management

Vehicles, drivers, assignments, trip tickets and approval/dispatch/completion, fuel requests/issues, maintenance, documents, incidents, settings, printable trip/fuel documents, and public verification routes for vehicles, trips, and fuel records. Trip and fuel outputs use shared templates, importing existing Fleet print templates when the shared catalog is initialized. Actions are guarded by fleet permissions.

### Treasury and Finance

Cashier shifts, cash/cheque/recorded-ePayment collections, sequential FORM-51 receipt printing, and shift cash balancing; property records with optional CIMS citizen links and GIS coordinates/references; tax declarations and annual assessments; payable tracking; bank deposit reconciliation against posted cash and cheque collections; and treasury-only collection analytics, period comparisons, and a straight-line current-month forecast. FORM-51 output uses the shared document template. RPTAS assessment base tax is taxable value × configured tax-class rate; discount, penalty, and due date settings are configurable. Settings include receipt numbering/header, tax classes, and encrypted ePayment/GIS provider credentials. GCash, LandBank, eGovPay, and GIS values configure provider readiness only; there is no live gateway transaction, citizen checkout, GIS map rendering, or external synchronization. New data uses `treasury_*` tables through migration `CreateTreasuryFinance`; staff import of property CSVs requires `property_code`, `owner_name`, and `address` columns.

### Transaction & Document Management

Staff-facing request registration and tracking with request types managed as administrator CRUD catalogs in System Preferences, a shared number sequence, status history, default SLA due dates, responsible office and role assignments from the existing `offices` and `user_role` tables, dashboards, CSV exports, bulk status updates, audit history, and configured email/SMS status notifications. These transaction notifications render through shared, editable email and SMS templates. Registration optionally accepts up to 10 PDF, DOC/DOCX, XLSX, TXT, JPEG, PNG, or TIFF attachments per request; files are stored privately under `writable/tdms-archive` and linked to the new transaction. Extracted text is included in archive search metadata, with extraction/OCR status and errors retained on the document record. Staff with `documents.manage` can reindex failed archive documents through `POST /transaction-documents/documents/{id}/reindex`; successful extraction refreshes searchable text, while failures retain an updated diagnostic. PDF and image OCR requires local Poppler and Tesseract tools; DOC conversion requires LibreOffice; Office archive parsing requires PHP ZIP and XML support. Public read-only transaction QR verification reveals only transaction number, request type, subject, status, and timestamps. The document archive provides a permission-gated view modal with indexed contents and transaction attachments through `GET /transaction-documents/documents/{id}/view`, plus direct private file viewing/download through `GET /transaction-documents/documents/{id}/file`; the archive Preview action displays PDFs, common images, and text files inline within the modal's right-column preview pane fitted to the modal window, while other supported formats show a local indexed-text viewer and original-file download link within that pane. Only preview responses permit same-origin framing; other application responses retain frame denial. These routes require `documents.view` and are audited. The transactions list also provides a permission-gated view modal backed by `GET /transaction-documents/transactions/{id}/view` (`transactions.view`, audited) with inline assignment and status updates for staff with `transactions.manage`, while preserving the standalone `/transaction-documents/transactions/{id}` detail page. Routing steps can be limited by optional request type and document type; nonblank filters combine with AND, while blank filters match any. Existing document-type routing rules remain applicable to all request types. Each step configures whether its assigned reviewer may approve, reject, or both; existing and new steps default to both actions. Migration `SeedInitialTdmsWorkflow` adds an unrestricted Initial review step only when the workflow has no configured steps. Approval advances to the next matching step, rejection ends routing, and the server rejects actions disabled for the active step. The permission-gated Routing workflow designer previews a selected request/document type pair and each step's reviewer actions. System Preferences contains numbering, SLA, citizen notification, upload-size, catalog, and retention-policy settings. Request/document type tables use DataTables; active types are offered for new records. Deleting an in-use type deactivates it to preserve historical transactions, documents, and routing rules; unused types are removed. Type catalogs use `tdms_request_types` and `tdms_document_types` from migration `CreateTdmsTypeCatalogs`; workflow request-type constraints and removal of OTP archive state use additive migrations. Retention is metadata only and does not automatically delete records.

### Information Management Systems (IMS)

Tabbed operational workspace at `/ims` providing a user dashboard (open/resolved/overdue IT service requests, SLA compliance rate, technician workload, low-stock alerts, and upcoming preventive maintenance), Service Request Management for IT repairs and maintenance, IT Equipment & Asset Registry with office/staff accountability assignments and returns, IT Supplies & Inventory management with stock-in/out/adjustment ledger, Preventive Maintenance scheduling and completion, printable Job Orders (`/ims/requests/{id}/print`), CSV exports (`/ims/reports/requests.csv`, `equipment.csv`, `supplies.csv`), and role-based permissions (`/ims/permissions`, guarded by `imsPermission`). All new IT service requests originate from TDMS's Register transaction request modal using the `Repair and Maintenance - ITE` request type; `TransactionDocumentService::createTransaction()` automatically routes these records into `ims_service_requests` in the same database transaction, and IMS status/assignment updates sync back to `tdms_transactions` and `tdms_transaction_history`. Issuing IT supplies on a service request deducts `ims_supplies.current_stock` and logs `ims_supply_movements` (`stock_out`). Schema and initial `Repair and Maintenance - ITE` request type seed are created by migration `CreateInformationManagementSystem`.

### Citizen portal (partial / route gap)

`CimsPortalController`, its service, and views implement portal registration/email verification, linked-citizen dashboard, profile/document requests, appointments, certificates, notifications/preferences, data requests, and citizen card behavior. However, `app/Config/Routes.php` does not register these `CimsPortalController` actions, so those behaviors are not reachable through the explicit route map as checked on 2026-11-29. The only registered `/citizen-portal` paths are Waterworks request listing/submission, and they do not define a full portal registration/login workflow. Document controller/service functionality as implemented in code, but do not represent it as an available routed user flow until routes are added and protected. Waterworks self-service depends on existing authenticated session and linked citizen/account checks.

## 4. Routes and API Surface

The canonical route definitions are in `app/Config/Routes.php`. Route groups currently include `/hr-system`, `/business-permits`, `/public-market`, `/waterworks`, `/fleet`, `/treasury`, `/transaction-documents`, `/ims`, `/cims`, `/api/v1/cims`, `/users`, `/menu-management`, `/system-preferences`, and administrator-only `/template-designer` (GET list, POST save, POST delete/{id}), plus authentication, dashboard, generic menu, and limited `/citizen-portal/waterworks` routes. Administrator-only user routes include `GET/POST /users/profile/{id}` and `GET /users/profile-photo/{id}`; `POST /users/role-module-permissions` updates module grants for a role. Waterworks batch billing uses `POST /waterworks/billing-batches` to generate bills, `GET /waterworks/billing-batches/{id}/accounts` to search accounts in a batch, `GET /waterworks/billing-batches/{id}/skipped` to inspect skipped accounts, and `POST /waterworks/billing-batches/{id}/readings` to replace a provisional reading; these require `billing.manage` except the skipped-account lookup, which requires `billing.view`. `GET /waterworks/bills/{transactionId}/print` prints a ledger bill and requires `billing.view`. Public verification paths include `/transactions/verify/{token}` and `/documents/verify/{token}`. The code also contains citizen portal controllers/views without corresponding explicit routes for most of their methods.

Public or unauthenticated exceptions include login/root, CIMS QR verification (`GET /cims/verify/{token}`), Fleet verification (`GET /fleet/verify_vehicle/{token}`, `/fleet/verify_trip/{token}`, `/fleet/verify_fuel/{token}`), and Transaction & Document verification (`GET /transactions/verify/{token}`, `/documents/verify/{token}`). Other explicit routes are subject to global authentication/authorization and route-level module permissions, though the limited Waterworks portal routes should be reviewed against desired portal access. Mutating browser requests use global CSRF protection.

### CIMS API v1

Base path: `/api/v1/cims`. This is a session-authenticated API, not a separately provisioned bearer-token API. Requests that mutate state are subject to application CSRF and CIMS action permissions. JSON endpoints use `success/data/meta` or `success/error/meta`; DataTables collection endpoints retain DataTables server-side response format. Citizen and household updates use optimistic concurrency (`version`) and reject stale writes.

| Method | Resource | Purpose |
|---|---|---|
| GET, POST | `/citizens` | List/search and register citizens |
| GET, PATCH, POST | `/citizens/{id}`; `/citizens/{id}/archive` | Read, update, archive citizen |
| GET, POST | `/households` | List and create households |
| GET, PATCH, POST | `/households/{id}`; `/households/{id}/archive` | Read, update, archive household |
| POST | `/households/{id}/members` | Add member |
| POST | `/households/{id}/transfer` | Transfer citizen between households |
| GET, POST | `/classifications` | List and create classification values |
| POST | `/citizens/{id}/classifications` | Assign a classification |
| GET | `/lookups` | Active barangay, classification, and citizen lookups |

Permission identifiers and response details: `docs/cims/API_REFERENCE.md` and `docs/cims/RBAC_MATRIX.md`. Other module endpoints are primarily server-rendered form/action routes; do not assume a public REST API exists beyond explicit API routes.

## 5. Integrations and Data Exchange

- **MySQL:** primary application persistence via CI4 database configuration and migrations.
- **CIMS contact protection:** CI4 encryption plus `CIMS_CONTACT_LOOKUP_KEY` for keyed exact lookup; configure secrets only in local/deployment environment.
- **SMTP/email:** CI4 email configuration and `SmtpDeliveryService`; system messaging settings support provider configuration and OAuth connection/callback routes. Credentials and provider readiness are deployment-specific.
- **SMS:** `HuaweiSmsGateway` and SMS settings/test/inbox routes; runtime depends on Huawei modem/API reachability and configured credentials. A successful code path does not prove a live provider connection.
- **HRMIS legacy database:** optional read-only staging connection for `hr-system:import-stage`; importer copies selected legacy data to the configured application database and does not merge legacy credentials.
- **Waterworks legacy database:** optional source connection via `WATERWORKS_SOURCE_*`; import supports preview and explicit apply, skips repeat identifiers, and does not import source credentials.
- **Public Market document storage:** PDF, JPEG, and PNG assignment attachments are signature-checked, checksum-recorded, and stored outside the public web root; downloads require the module's document-view permission. Storage path is configurable with `PUBLIC_MARKET_PRIVATE_STORAGE_PATH`.
- **Treasury provider configuration:** payment and GIS endpoint/account/key values are stored encrypted in the Treasury settings table. These settings do not call providers; live GCash, LandBank, eGovPay, and GIS integration remains unimplemented pending provider specifications and onboarding.
- **Transaction & Document messaging:** citizen transaction notifications call the existing SMTP and Huawei SMS services according to the selected module channel. Provider delivery depends on deployment settings and connectivity; failures are logged.
- **Shared template rendering:** migration `CreateSharedDocumentTemplates` stores module outputs and message templates in `document_templates`. Document integrations cover Fleet trip/fuel, Treasury FORM-51, Waterworks work orders and bills, CIMS certificates and citizen ID; email/SMS integrations cover TDMS transaction notifications and CIMS notification email. Template Designer assets use locally bundled GrapesJS 0.23.9 (MIT). Scripts, embedded documents, event handlers, and external asset URLs are rejected when saving.
- **TDMS document text extraction:** PDF text extraction and scanned PDF rendering use Poppler (`pdftotext`, `pdftoppm`); image and scanned-page OCR use Tesseract; legacy DOC conversion uses LibreOffice. Configure nonstandard executable paths with `TDMS_PDFTOTEXT_BIN`, `TDMS_PDFTOPPM_BIN`, `TDMS_TESSERACT_BIN`, and `TDMS_LIBREOFFICE_BIN`; `TDMS_OCR_LANGUAGE` defaults to `eng`. Files remain archived if extraction fails. Extraction runs during request registration, so these local tools should be installed and reachable by the PHP service account.
- **CIMS module synchronization:** import/synchronization workflows link registry data with application modules; this is internal database integration, not evidence of external third-party API availability.
- **PDF/QR:** Dompdf generates documents/cards and Endroid QR Code generates QR assets.
- **OAuth:** League OAuth2 client and Google provider are installed; email OAuth settings routes exist. Actual provider use requires configuration and callback validation.
- **CORS:** `app/Config/Cors.php` contains allowed origins. Review against deployment domains before exposing cross-origin use.

No external payment gateway, government identity provider, or general-purpose API key management surface is established by this repository baseline.

## 6. Technology Stack

| Area | Current repository evidence |
|---|---|
| Runtime | PHP `^8.1` in Composer manifest; README documents PHP 8.4 |
| Framework | CodeIgniter 4 `^4.7.4` |
| Database | MySQL-compatible CI4 connection and migrations |
| UI | PHP views, Bootstrap 5 documented in README, JavaScript/AJAX, DataTables, locally bundled GrapesJS 0.23.9 and TinyMCE 8.10.2 for visual template editing |
| PDF / QR | `dompdf/dompdf` 3.1.6; `endroid/qr-code` 5.1 |
| Messaging | PHPMailer 6.10 and CI4 email; Huawei LTE API PHP dev-master package |
| OAuth | `league/oauth2-client` 2.8; `league/oauth2-google` 4.0 |
| Tests | PHPUnit 10.5 (development dependency) |
| Other PHP dependencies | Faker and vfsStream for development/testing |

There is no frontend package manifest at repository root; Composer is the declared dependency manager. `composer.lock` is the resolved dependency snapshot. The runtime must also provide the PHP extensions listed in `README.md` (including curl, fileinfo, GD, intl, mbstring, mysqlnd, openssl, JSON, and XML).

## 7. Security and Operational Boundaries

Global filters include login, authorization, CSRF, HTTPS redirect, secure headers, application security headers, and configured page cache/performance/debug toolbar filters. Individual module filters enforce action permissions. Template Designer routes are administrator-only; saves validate output-specific tokens and reject script tags, embedded documents, event handlers, unsafe URL schemes, and external CSS assets. Its editor page permits inline style attributes for editor controls, locally bundles GrapesJS 0.23.9 and TinyMCE 8.10.2 (TinyMCE configured for GPLv2+), disables editor telemetry and remote icon CSS, and keeps external connections blocked. Public QR/verification endpoints intentionally bypass staff login. Sensitive contact data requires encryption configuration. Import commands may touch large or sensitive datasets; follow module documentation, use read-only source credentials, preview first, and review target connection before applying.

Transaction & Document staff routes require `tdmsPermission` granular permissions. System Preferences TDMS settings remain administrator-only. Document files are stored outside the public web root; archive backup and retention operations must account for `writable/tdms-archive` separately from the database.

Treasury routes require the `treasuryPermission` filter for dashboard, collections, cashier shifts, RPTAS, finance, reporting, and permission administration. System Preferences Treasury settings and tax-class changes require administrator access. Payment and GIS secrets use the application encryption key; configuration only reports readiness and does not initiate provider calls.

`.env`, database credentials, encryption keys, OAuth secrets, runtime uploads, debug output, and user data are local/runtime material and must not be committed. Existing local `.env` presence is not evidence of production configuration.

## 8. Verification and Known Limits

This baseline was assembled by static inspection of source and repository documentation. It does not claim that external providers are reachable, public routes are deployed, all UI flows work in a browser, or the complete PHPUnit suite passes. CIMS portal methods/views exist without their expected explicit route registrations; this is a known route/availability gap. Treasury and Finance and Transaction & Document Management are implemented in source; database migration status and any functional verification are specific to the environment where checks are performed. Some feature documentation may lag route/controller code; explicit source routes and current implementation take precedence, and discrepancies should be reconciled when discovered.

## 9. Change Log

- 2026-12-04: Integrated SAML 2.0 SSO authentication (`Auth::ssoLogin()`, `Auth::ssoAcs()`, `Auth::ssoMetadata()`, `Auth::ssoSls()`, `SamlSsoService`, `SsoSettingsService`, `CreateSystemSsoSettings` migration, `auth/sso/*` routes and filter exceptions), conditional SSO sign-in button on `pages/commons/login`, and System Preferences **SSO Login** tab (`POST /system-preferences/sso/save`, `POST /system-preferences/sso/fetch-metadata`) with enable/disable toggle and Microsoft Entra ID Federation Metadata XML import.
- 2026-12-04: Added administrator user profile view/edit with validated private photo upload (`AddUserProfilePhotos`, `GET/POST /users/profile/{id}`, `GET /users/profile-photo/{id}`) and centralized role permission editing across existing module permission catalogs (`POST /users/role-module-permissions`).
- 2026-12-04: Added drag-and-drop navigation order arrangement for Menu Management categories (`AddSortOrderToUserMenuCategory` migration adding `user_menu_category.sort_order`, `ApplicationModel::reorderMenuCategories()`, `POST /menu-management/reorder-menu-categories`, live sidebar DOM update, and `sort_order`-ordered `getMenuCategory()` / `getAccessMenuCategory()` queries for the sidebar).
- 2026-12-04: Updated System Preferences SMTP Email settings (`Settings::saveEmailSettings()`, `Settings::connectEmailOAuth()`, `SmtpDeliveryService::send()`, and `pages/settings/system_preferences`) to configure mail host, port, SSL/TLS encryption (`tls`, `ssl`, `none`), authentication mode (`authlogin` / `xoauth2`), and **SMTP Secret Password** independently of provider presets, and removed OAuth client ID and client secret fields from the SMTP Email form.
- 2026-12-04: Added **Send as Email** on the Business Permits Add Notice modal (`POST /business-permits/notices/send-email`, gated by `notices.manage`) to render Notice Contents into an A4 PDF via Dompdf and send both the HTML body and PDF attachment to the business owner's email via `SmtpDeliveryService`.
- 2026-12-04: Updated Business Permits Case and Notice modals (in both Establishment profile and Cases/Notices pages): Cases auto-generate `C00000000` Case Numbers, use the selected business owner as recipient, and support multiple file attachments (`business_record_attachments`, `GET /business-permits/attachments/{id}/download`); Notices auto-generate `N00000000` Notice Numbers, use the selected business owner as recipient, replace Findings and notes with rich-text Notice Contents, and generate Notice Contents from a selected Business Templates Notice Type (`template_id` via migration `AddBusinessRecordAttachmentsAndTemplate`).

- 2026-12-04: Added the Information Management Systems (IMS) module (`/ims`, `imsPermission` filter, `CreateInformationManagementSystem` migration, `ImsController`, `ImsService`, tabbed views, DataTables, modals, printable Job Orders, CSV exports, and RBAC permissions) with automatic intake routing from TDMS when `Repair and Maintenance - ITE` is selected and bi-directional status sync back to TDMS.
- 2026-12-04: Added Public Market Settings (`/public-market/settings`, `market_settings`, `settings.manage`), moved Sections and Stalls management into Market Settings with DataTables, action buttons, and modals, and added `public-market.lease-agreement` to Template Designer for rendering printable Lease Agreements from Stall Assignments (`/public-market/assignments/{id}/lease-agreement`).
- 2026-12-04: Bounded Waterworks batch bill printing to 40 bills per page with navigation, and limited payment loading to each rendered page to avoid memory exhaustion on large batches.
- 2026-12-02: Added batch bill printing action on Generated bill batches via `GET /waterworks/billing-batches/{id}/print` (`billing.view`), rendering generated bills in the batch using the shared `waterworks.billing` template.
- 2026-12-02: Added `issuance_type` (`Business Permit`, `Certification`) to Business Permits issuance records via migration `AddBusinessIssuanceType` and exposed `{{issuance_type}}` in Business Templates.
- 2026-12-02: Added Business Templates (`/business-permits/templates`) with a TinyMCE WYSIWYG drag-and-drop HTML/CSS editor, Business Permit token variables, `business_templates` persistence (`CreateBusinessTemplates`), `templates.view`/`templates.manage` permissions, and printable Notice/Issuance output (`/business-permits/records/{id}/print`); rebuilt Business Permits views and CSS.
- 2026-12-02: Added Waterworks batch billing with provisional 10-unit bills, unique 10-digit billing numbers, account-specific actual-reading replacement, and `billing.manage` routes.
- 2026-12-02: Served Bootstrap 5.1.1 CSS locally without its external source-map reference, removing the browser's blocked cross-origin source-map request under `connect-src 'self'`.
- 2026-12-02: Scoped CSP style-attribute permission to the admin-only Template Designer for GrapesJS, disabled editor telemetry and remote icon CSS, and corrected modal initialization for the deployed Bootstrap API.
- 2026-12-02: Added a locally bundled TinyMCE 8.10.2 rich-text mode to Template Designer, preserving visual drag-and-drop and HTML/CSS modes and keeping SMS templates in plain-text editing.
- 2026-12-02: Added shared Template Designer for module documents and email/SMS notifications, with local GrapesJS editor assets and administrator-only CRUD routes; added printable Waterworks bills.
- 2026-12-02: Rebuilt Business Permits establishment detail profile and added permission-gated quick-create modals for cases, compliance, notices, and issuances.
- 2026-12-04: Added name and BIN search to the establishment selector in Business Permits add-record modals.
- 2026-12-04: Added per-establishment status summaries for cases, compliance, notices, and issuances; moved profile quick-add modals to the document root and fixed modal transitions.
- 2026-11-29: Initial code-derived specification covering architecture, modules, route/API families, integrations, and technology stack.
- 2026-11-29: Added the Public Market module with private documents, assignment history, and role-based access.
- 2026-11-29: Added Treasury and Finance collections, FORM-51 receipts, cashier shifts, RPTAS records and configurable assessments, payables, deposits, reporting, provider settings, and module permissions.
- 2026-11-29: Added Transaction & Document Management routes, staff transaction tracking and assignment using configured office/role records, QR verification, private archive uploads, configurable sequential routing, settings, audit history, CSV exports, bulk status updates, and role permissions.
- 2026-11-29: Rebuilt the permission-gated Routing workflow designer with ordered step editing and a live read-only preview by document type; routing rules and persistence remain sequential.
- 2026-11-29: Added System Preferences CRUD catalogs and DataTables for transaction request types and document types; new submissions and uploads use active catalog entries, and used types are deactivated on deletion.
- 2026-12-02: Added optional multiple transaction attachments, private archive metadata, local document text extraction/OCR and indexed text search with visible extraction status.
- 2026-12-02: Added permission-gated reindexing for archived documents whose text extraction failed.
- 2026-12-02: Added the archive document view modal and authenticated file access, removed OTP downloads, and expanded routing rules and preview to combine transaction request type with document type.
- 2026-12-02: Added per-step approval/rejection configuration, archive actions for the active workflow step, and server-side enforcement.
- 2026-12-02: Seeded an unrestricted initial review step for TDMS installations with an empty routing workflow.
- 2026-12-02: Added inline file previews and indexed-text viewing inside the archive document modal.
- 2026-12-04: Added a Transaction & Document Management transaction view modal (`GET /transaction-documents/transactions/{id}/view`) with inline assignment/status updates and updated the document view modal to render file previews in a viewport-fitted right column.
