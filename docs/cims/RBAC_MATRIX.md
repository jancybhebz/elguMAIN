# CIMS Role Permissions — Phase 1

Existing role records remain the source of role identity. CIMS does not create or rename roles. The `CimsReferenceSeeder` grants the existing role ID 1 (if present) all Phase 1 action permissions and CIMS menu navigation. Other roles start with no CIMS action grants.

| Permission | Actions |
|---|---|
| `cims.dashboard.view` | View dashboard summaries |
| `cims.citizens.view` | List and view citizen records |
| `cims.citizens.create` | Register citizens |
| `cims.citizens.update` | Edit citizen records |
| `cims.citizens.archive` | Archive citizen records |
| `cims.households.view` | List and view households |
| `cims.households.manage` | Create, update, archive, and manage household membership |
| `cims.households.transfer` | Transfer members and change household head |
| `cims.classifications.view` | View classification assignments and values |
| `cims.classifications.manage` | Add classifications and assign them to citizens |
| `cims.permissions.manage` | Change CIMS action grants for non-administrator roles |
| `cims.audit.view` | View CIMS audit history |

The CIMS permission page cannot remove grants from role ID 1. Navigation grants remain separately controlled through the existing Users → Role Access screen. Every page action and API route checks its CIMS permission on the server, regardless of which buttons are rendered.
