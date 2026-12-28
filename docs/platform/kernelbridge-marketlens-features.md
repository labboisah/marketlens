# KernelBridge MarketLens Feature Guide

## Audience and status

This guide documents the KernelBridge catalog keys and current MarketLens entitlement behavior. The catalog is published from `config/entitlement_framework.php`; KernelBridge remains the authority for the values assigned to each subscription.

For purchasable plan SKUs, see [KernelBridge MarketLens Plan Guide](kernelbridge-marketlens-plans.md). For payment, activation-code, and environment setup, see [KernelBridge MarketLens Catalog and Purchase Setup](kernelbridge-marketlens-catalog-setup.md).

## Concepts that must remain separate

| Concept | Example | Authority |
| --- | --- | --- |
| Business industry | Pharmacy, supermarket, hardware store | MarketLens business profile |
| Branch operating modes | Sales, production, services | MarketLens Platform branch configuration |
| Purchased feature entitlement | Plan permits production | KernelBridge subscription/license |
| Branch module policy | Branch override for shareholder module | MarketLens module configuration plus license |
| User permission | User may approve a production action | Business Server or Platform authorization |

`business_type` is an industry/profile field. It is not an operating mode. A KernelBridge plan permits modes at the business/license scope; a branch selects one or more of those permitted modes. A mode is usable only when the license allows it, the branch enables it, the branch/device is active, and the user has permission.

```text
effective operation access
= active license
AND feature entitlement granted
AND branch mode configured
AND active branch/device
AND authenticated user permission
```

Hiding a menu item is not enforcement. Business Server must reject prohibited local API operations; Platform APIs and Monitoring App must filter data by licensed feature, branch mode, user permission, and authorized branch scope.

## Canonical feature keys

Use stable lowercase snake-case keys. The feature key is an API contract, not a display label. KernelBridge plan feature records should return enabled state for boolean features and a value for limits. Missing boolean features must not be interpreted as granted.

| Feature key | Type | Scope | Behavior |
| --- | --- | --- | --- |
| `mode_sales` | Boolean | Business/license | Allows sales mode to be configured on branches |
| `mode_production` | Boolean | Business/license | Allows production mode to be configured on branches |
| `mode_services` | Boolean | Business/license | Allows services mode to be configured on branches |
| `module_shareholders` | Boolean | Business/license | Allows shareholder/ownership management, independent of operating mode |
| `max_branches` | Integer or `unlimited` | Business/license | Maximum active branches associated with the business |
| `max_server_installations` | Integer | Business/license | Maximum active Business Server installations across the licensed business |
| `max_client_app_devices` | Integer | Business/license | Maximum active and pending Business App devices across the licensed business |
| `max_operational_users` | Integer or `unlimited` | Business/license | Optional; do not sell until consistently enforced in Platform and Business Server |

Deployment topology is a separate business-account selection from branch operating modes. The account may select only a deployment mode granted by its active license:

| Deployment mode | Catalog grant | Account behavior |
| --- | --- | --- |
| Single standalone | `marketlens.deployment-mode.single-standalone` | One Business Server installation on one computer; its local application serves authorized operational roles without requiring a separate Business App client |
| Multi-standalone | `marketlens.deployment-mode.multi-standalone` | Multiple independent Business Server installations, each with separate operational data and its own local role-based application |
| Network | `marketlens.deployment-mode.network` | Branch Business Servers can serve authorized Business App clients; only administrators use the Server management interface, and branch/server/client limits continue to apply |

Branding is independent of deployment mode. `marketlens.branding.customization` enables business branding customization (logo, colors, and themes) for supported installations. The grant does not itself configure or propagate branding assets.
Platform settings reject a deployment-mode change unless the active license grants it. New Server activation codes and activation redemption also require the selected mode to remain licensed.

See [Deployment and Business Server Entitlement Requirements](../architecture/deployment-entitlement-enforcement.md) for activation, runtime enforcement, standalone login, network access, and acceptance requirements across the Platform, Business Server, and Business App.

## Published catalog keys

MarketLens publishes module grants as `marketlens.module.<module>` and feature grants as `marketlens.feature.<module>.<feature>`. Revision 3 adds deployment-mode and branding grants alongside these feature groups:

| Module | Feature grants |
| --- | --- |
| `sales-cash` | `sales`, `cashier-shifts`, `customer-debts` |
| `inventory-supply` | `inventory`, `purchases`, `expenses` |
| `production` | `production`, `machines`, `staff-participation`, `materials-and-recipes`, `finished-goods`, `commission-allocation`, `earnings-settlement` |
| `services` | `services`, `service-catalog`, `staff-assignment`, `commission-rules`, `staff-earnings-ledger`, `staff-earnings-settlement`, `inventory-usage` |
| `shareholders` | `shareholders` |
| `monitoring-reporting` | `monitoring`, `reports` |
| `support-integrations` | `api-integration`, `priority-support` |
| `deployment-mode` | `single-standalone`, `multi-standalone`, `network` |
| `branding` | `customization` |

KernelBridge plan administrators assign boolean grants and finite values or `unlimited` to limit keys after `kernelbridge:publish-entitlement-catalog`.

| Catalog key | Unit or period | Scope |
| --- | --- | --- |
| `marketlens.limit.max_branches` | branches | business |
| `marketlens.limit.max_server_installations` | server installations | subscription |
| `marketlens.limit.max_client_app_devices` | active/pending client devices | subscription |
| `marketlens.limit.max_operational_users` | operational users | business |
| `marketlens.limit.max_sales_transactions` | calendar month | business |
| `marketlens.limit.max_production_batches` | calendar month | business |
| `marketlens.limit.max_service_orders` | calendar month | business |
| `marketlens.limit.max_service_commissions` | calendar month | business |
| `marketlens.limit.max_staff_earning_transactions` | calendar month | business |
| `marketlens.limit.max_staff_settlements` | calendar month | business |
| `marketlens.limit.max_purchases` | calendar month | business |
| `marketlens.limit.max_expenses` | calendar month | business |
| `marketlens.limit.max_report_exports` | calendar month | business |

Calendar-month limits use each business's timezone and reset at the first instant of the month. They are not rolling 30-day windows. The Platform Subscription page reports accepted synchronized records by distinct record UUID, plus report exports, for the current calendar month. Production batches, service orders/commissions, staff earnings, and settlements are counted from their synchronized entity records. Missing quota values display as "Not set"; MarketLens does not infer a quota from plan marketing copy.

Platform navigation, granular Production sections, report access, and synchronized Services/Monitoring data are filtered by effective grants. Monthly usage is currently a Platform reporting counter; it does not reject operational writes. Business Server remains the authority for operational writes and must enforce any hard transaction quota before such a quota is sold as a write limit.

## Operating-mode mapping

| Entitlement | Branch configuration | Business Server | Business App | Monitoring App |
| --- | --- | --- | --- | --- |
| `mode_sales` | Branch may include `sales` | Enforce sales, POS, sales-customer, and sales payment operations | Show sales, cashier, and sales-specific customer/payment views | Show sales/payment summaries only for selected branches configured for sales |
| `mode_production` | Branch may include `production` | Enforce production APIs and production-specific inventory/costing operations | Show production workspace only for configured branches | Show production summaries only for configured branches |
| `mode_services` | Branch may include `services` | Enforce service-order, service-payment, and service-earnings APIs | Show service workflows only for configured branches | Show service summaries only for configured branches |

Shared supporting workflows must be mapped intentionally. Product catalog, inventory, and procurement may support sales and production; they should not automatically expose sales transactions on a services-only branch. Document future workflow-to-mode mappings alongside the API contract.

Plan grants are evaluated at the business scope; branch configuration cannot enable an unlicensed module or feature. Namespaced grants (`marketlens.module.*` and `marketlens.feature.*`) take precedence over supported legacy aliases. Explicit `false` denies access, and an inactive/expired license fails closed.

## Shareholders

`module_shareholders` is not a fourth operating mode. It may be sold as an independent capability if KernelBridge supports MarketLens plan changes/add-ons with correct invoice, proration, renewal, refund, and entitlement-update behavior. Otherwise, include it in approved plan variants or all plans. Do not advertise it as a selectable add-on before the purchase flow can grant and remove it safely.

Shareholder permission checks remain separate. A license feature does not grant every user permission to view ownership, approve distributions, or record payments.

## Limit semantics

- `max_branches` counts active MarketLens branches covered by the business subscription. It does not count Server devices.
- `max_server_installations` counts active Server installations/devices. Define replacement, restore, and deactivation rules with KernelBridge before choosing a numeric value.
- `max_client_app_devices` counts active and pending Business App devices. KernelBridge plan limits replace the Platform's legacy local-subscription cap when a linked active license is present.
- The initial seeded limit is one Business App device per plan; administrators can edit each plan's value. A linked but inactive KernelBridge license does not fall back to a local subscription.
- `max_operational_users` counts operational users only if both Platform and Business Server reliably enforce the limit. Do not confuse this with administrative users on the KernelBridge customer portal.
- Define inclusive/exclusive count behavior, archived/suspended branch treatment, grace-period behavior, and over-limit upgrade/recovery flows.

KernelBridge's current license issue command supports `--max-activations`, and the MediFlow precedent binds a license permanently to an installation. For MarketLens, decide whether each Business Server consumes an activation or whether the business-level license claim consumes one activation and KernelBridge issues separate scoped Server credentials. Do not count the Platform claim and a Business Server twice. Until this is resolved, do not configure a public production activation limit.

## Entitlement response requirements

The linked-license response consumed by MarketLens provides:

- Product code and public license/subscription identifiers.
- Current status and subscription expiry/grace timestamps.
- A stable entitlement revision/version.
- The canonical feature flags and limit values above.
- Entitlement values and the feature catalog snapshot forwarded by Platform to activated Business Servers.
- Clear errors for unpaid, expired, suspended, revoked, wrong-product, activation-limit, and invalid-license cases.

The MarketLens Platform normalizes provider grants and exposes an effective entitlement map, selected business deployment mode, and catalog snapshot in activation and status payloads. The selected mode is included at `branch_settings.deployment_mode`; Business Server should refresh it from the Platform status payload and enforce it together with the verified signed entitlement snapshot. Cached Platform entitlement data alone must not grant an operation denied by the signed license. Business Server persists the effective status and returns it from `/api/v1/system/status` for Business App status display. The Business App does not receive KernelBridge credentials. Business Server must not call KernelBridge on every sale or local request.

## Configuration and client credential boundaries

- MarketLens Platform holds the product-scoped KernelBridge server-to-server credential and any webhook verification secret in its secret manager.
- Business Server receives a revocable installation credential through the approved provisioning flow and stores it using the trusted process/secure-storage design.
- Never ship a permanent `KERNELBRIDGE_API_TOKEN` in the Business Server or Business App installer, renderer variables, or customer-readable files.
- The Business App receives the effective entitlement and feature-catalog status snapshot from Business Server, not KernelBridge credentials or direct KernelBridge access.
- Monitoring App connects only to MarketLens Platform and receives authorized branch modes and summaries, never KernelBridge credentials or direct Server access.

## Feature contract acceptance tests

KernelBridge and MarketLens should jointly prove that:

1. A missing feature is denied, not treated as enabled; explicit `false` wins over legacy aliases.
2. A plan that grants a mode does not automatically enable that mode on every branch.
3. A branch mode cannot exceed the license feature set.
4. Server and branch limits count the correct things and honor replacement/archive rules.
5. Shareholder licensing can be enabled independently from operating modes and still requires user permissions.
6. Entitlement changes and payment events refresh MarketLens Platform and Business Server snapshots idempotently, and Business App reads the refreshed status from Business Server.
7. Expiry/revocation is enforced online and offline according to the approved grace policy while preserving business data and recovery operations.
8. A Monitoring user cannot see branches outside their assignment even if the license includes the relevant feature.