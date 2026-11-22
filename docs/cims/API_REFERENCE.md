# CIMS API Reference — Phase 1

All endpoints require an authenticated existing application session. Mutating requests use the application CSRF protection. Requests and responses use JSON except DataTables list requests.

| Method | Path | Permission | Behavior |
|---|---|---|---|
| GET | `/api/v1/cims/citizens` | `cims.citizens.view` | DataTables server-side citizen listing, search, filtering, sorting, pagination |
| POST | `/api/v1/cims/citizens` | `cims.citizens.create` | Register a citizen |
| GET | `/api/v1/cims/citizens/{id}` | `cims.citizens.view` | Read citizen profile and linked Phase 1 records |
| PATCH | `/api/v1/cims/citizens/{id}` | `cims.citizens.update` | Optimistic-concurrency citizen update |
| POST | `/api/v1/cims/citizens/{id}/archive` | `cims.citizens.archive` | Soft archive citizen |
| GET | `/api/v1/cims/households` | `cims.households.view` | DataTables server-side household listing |
| POST | `/api/v1/cims/households` | `cims.households.manage` | Register household and optional head |
| GET | `/api/v1/cims/households/{id}` | `cims.households.view` | Read household, members, and event history |
| PATCH | `/api/v1/cims/households/{id}` | `cims.households.manage` | Update household profile with optimistic concurrency |
| POST | `/api/v1/cims/households/{id}/members` | `cims.households.manage` | Add member |
| POST | `/api/v1/cims/households/{id}/transfer` | `cims.households.transfer` | Transfer citizen into household |
| POST | `/api/v1/cims/households/{id}/archive` | `cims.households.manage` | Archive household and end active memberships |
| GET | `/api/v1/cims/classifications` | `cims.classifications.view` | List active classification values |
| POST | `/api/v1/cims/classifications` | `cims.classifications.manage` | Add a value to an active classification group |
| POST | `/api/v1/cims/citizens/{id}/classifications` | `cims.classifications.manage` | Assign active value as unverified |
| GET | `/api/v1/cims/lookups` | `cims.citizens.view` | Active barangay, classification, and citizen lookups |

Citizen and household update payloads include the `version` value returned by their read endpoint; stale or missing versions are rejected with `409 CONFLICT`.

Non-DataTables responses use:

```json
{"success":true,"data":{},"meta":{"request_id":"...","version":"v1"}}
```

Errors use `success:false`, a stable error code/message, and an HTTP status. List sort columns are selected from server-side allowlists. Public citizen QR verification remains available at `/cims/verify/{token}` when enabled. Citizen portal, appointment, and certificate endpoints have been retired from the registry replacement.
