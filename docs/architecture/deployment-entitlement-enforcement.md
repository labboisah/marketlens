# Deployment and Business Server Entitlement Requirements

## Status and scope

This document records the agreed behavior and current implementation status
for enforcing Platform entitlements, supporting a standalone Server
experience, and applying the selected deployment mode during Business Server
activation.

The work spans:

- MarketLens Platform in this repository.
- Business Server in the sibling project `../marketlens-business-server`.
- Business App in the sibling project `../marketlens-business-app`.

The sibling project paths above are relative to the MarketLens repository
root.

The Platform remains the authority for business-account deployment-mode
selection and subscription grants. The Business Server remains the local source
of truth for operations, operational-user authentication, authorization, and
transaction writes.

## Keep these concepts separate

| Concept | Meaning | Authority |
| --- | --- | --- |
| Deployment mode | How Server installations and client computers connect | Platform account setting, bounded by the active license |
| Branch operating mode | Whether a branch operates sales, production, or services | Platform branch settings, bounded by the license |
| Feature entitlement | Whether the license permits a module, feature, or limit | Verified license entitlement snapshot |
| Operational user and role | Which local person may sign in and perform an action | Business Server |
| Client device authorization | Which Business App installation may connect | Business Server device pairing and applicable Platform limits |

Deployment mode must not replace branch-mode, feature, user-permission, or
device-authorization checks.

## User experience and connection policy

| Deployment mode | Business Server desktop interface | Operational users | Business App clients |
| --- | --- | --- | --- |
| `single_standalone` | Full local business application for authorized roles | Named local users, such as admins, cashiers, and managers, can sign in on the Server computer and record transactions | Not required; remote client connections are not allowed |
| `multi_standalone` | Full local business application at each independent installation | Named local users can sign in at their own installation; each installation keeps separate operational data | No client connection or data sharing between independent installations |
| `network` | Server management interface is restricted to authorized Server administrators | Operational users sign in through Business App clients and retain their normal local roles and permissions | Paired and authorized clients may connect to the Server over the branch network |

In network mode, “administrator only” applies to the Server's management
interface. It must not block non-admin operational users from making authorized
requests through the Business Server API from Business App. Server-console
authorization and operational API authorization are distinct surfaces.

Every person must use an individually attributable operational account.
Deployment mode does not imply an operational-user count; any such limit must
be a separate entitlement and enforced independently.

The standalone experience must use the Business Server API for its own
operational requests. It must not bypass Server validation or access SQLite
directly. The Server API should be local-only in standalone modes and available
to authorized Business App clients in network mode.

## Activation and deployment-mode acknowledgement

1. A business selects its deployment mode in Platform settings. The Platform
   rejects a selection not granted by the active license.
2. Activation-code issuance and redemption validate the selected mode and the
   required installation, branch, and device limits.
3. Activation and status refresh provide the selected `deployment_mode`,
   effective entitlement data, entitlement revision, and the business,
   branch, and Server-installation identity. The current Platform contract
   carries the mode as `branch_settings.deployment_mode`; it remains a
   business-account selection, not a branch operating mode.
4. Business Server persists the selected mode with the activated installation
   and verifies the KernelBridge-signed entitlement snapshot, including its
   installation/business/branch binding. Local configuration must not be able
   to grant a mode or feature that the verified license does not grant.
5. Before successful activation, operational writes and remote client access
   remain disabled. The installer cannot grant network access by selecting a
   local setting.
6. Initial activation fails closed when the selected mode is absent, invalid,
   not granted, or inconsistent with the verified entitlement snapshot.
   Thereafter, cached verified state may be used only under the approved
   offline-grace policy. Do not make a KernelBridge request for each local
   transaction.
7. On refresh, the Server updates its effective policy. A mode downgrade must
   disable newly prohibited access, including existing client connections and
   pairing as applicable; it must not silently preserve network access because
   an old local setting says `network`.
8. Mode changes remain governed by the Platform setting and activation
   contract. The Server must not infer the mode from the operating system,
   network address, user choice at startup, or `operating_modes`.

If activation or status refresh omits the selected mode or entitlement
revision, or the verified snapshot omits the matching deployment-mode grant,
treat it as an incompatible or incomplete response rather than defaulting to
`network`.

## Entitlement enforcement requirements

The signed license snapshot is the authority for licensed features. The
Platform's cached `plan_entitlements`, feature catalog, and module settings may
be used for display and branch/business policy, but must not independently
grant access when the signed license denies or omits a required grant.

Business Server must:

- Map the current canonical catalog keys, including
  `marketlens.module.*`, `marketlens.feature.*`,
  `marketlens.deployment-mode.*`, and `marketlens.branding.*`, to the
  applicable Server capabilities. Legacy aliases, if supported during
  migration, must not override an explicit canonical `false`.
- Deny a missing boolean grant; do not treat an unknown or malformed grant as
  enabled.
- Enforce the overall license state, relevant feature grants, deployment
  policy, applicable branch operating mode, active installation/device state,
  and authenticated user's permission at the Server boundary.
- Apply checks to operational writes regardless of whether they originate
  from the standalone Server interface or a Business App client. Hiding a
  menu or filtering the system-status response is not enforcement.
- Enforce installation, branch, and client-device limits at activation/pairing
  boundaries. Do not infer one limit from another or count the Platform
  account and Server installation twice.
- Preserve access to narrowly scoped activation, synchronization, backup, and
  recovery paths needed to resolve blocked or offline installations, without
  exempting operational writes.
- Continue to allow offline operations only while the last verified snapshot
  is within the approved offline-grace period. Expiry, revocation, tampering,
  binding mismatch, and elapsed grace must block prohibited writes.

Effective access to a mode-specific operation is therefore:

```text
active, correctly bound license
AND required signed feature grant
AND selected deployment mode permits this connection surface
AND branch mode/configuration permits the operation (where applicable)
AND active installation/device
AND authenticated local user permission
```

## Cross-project implementation ownership

| Project | Responsibilities |
| --- | --- |
| Platform | Own the business deployment-mode setting; validate grants during settings changes, activation-code issuance/redemption, and refresh; return a consistent mode and entitlement contract |
| Business Server | Verify and persist activated entitlements and mode; enforce grants and connection policy at startup and request time; provide the standalone multi-role interface; restrict the network-mode management interface to administrators |
| Business App | Remain the network client; authenticate operational users through the Server and use its APIs; never receive KernelBridge credentials or write directly to SQLite |

## Acceptance criteria

1. Platform rejects a business-mode selection, activation code, or redemption
   when the corresponding deployment grant is absent or false.
2. A successful Server activation stores the selected mode and a verified
   entitlement snapshot bound to that business, branch, and installation.
   Missing, malformed, tampered, or mismatched entitlement data does not grant
   access. Before activation, remote clients cannot connect.
3. Each licensed module and feature is checked on its operational write path.
   A UI-hidden feature remains denied when called directly through the local
   API; an unlicensed feature remains denied even when branch settings or
   cached module settings enable it.
4. In `single_standalone`, named non-admin operational users can sign in to
   the Server's local application and perform only role-authorized work.
   Business App clients on other computers cannot connect.
5. In `multi_standalone`, installations do not share local operational data
   or accept clients from another standalone installation; installation
   limits are enforced.
6. In `network`, non-admin users cannot sign in to the Server management
   interface, while authorized Business App users can perform permitted work
   through the Server API. Unpaired or over-limit client devices are denied.
7. A mode or entitlement downgrade is reflected after refresh and removes
   prohibited access, including stale network connections where applicable.
   Offline behavior respects the configured grace period.
8. Business Server keeps recovery and synchronization capabilities available
   when operational writes are blocked, without allowing those exemptions to
   become a route to perform business transactions.

Automated tests must cover the Platform entitlement/mode decisions, Server
activation and signed-grant evaluation, each mode's connection and login
policy, and representative operational writes for allowed and denied roles.
The Business App must also be tested against a Server configured for network
mode.

## Implementation status

- The Platform restricts business deployment-mode settings and Business Server
  activation-code issuance/redemption to modes granted by the active license.
- The Business Server persists the Platform-selected mode, validates it during
  activation and subscription refresh, verifies bound KernelBridge entitlement
  snapshots, and checks canonical feature grants at API and permission
  boundaries.
- The Server applies the connection policy to local-console sessions, remote
  API requests, client devices, and Socket.IO sessions. Standalone mode
  includes local POS and service-workstation screens; network mode hides those
  transaction screens and restricts the Server console to administrators.
- The Business App includes its session token and paired device UUID in the
  Socket.IO handshake and revalidates the session after reconnect.

The standalone POS currently supports one immediate cash or non-cash tender
per checkout. Credit sales, split tenders, and the full Business App POS
workflow are not yet exposed by the Server screen; do not bypass the Server's
credit eligibility and ledger rules to add them.

Focused Platform entitlement/activation tests and Business Server
entitlement/deployment/service-workstation tests pass. Full desktop
typecheck/build validation remains blocked by unrelated pre-existing
`forge.config.ts`/production TypeScript errors in Business Server and a syntax
error in the dirty Business App `ProductionPanel.tsx`. Keep those blockers
separate from the deployment-mode implementation and resolve them before
claiming full-project validation.
