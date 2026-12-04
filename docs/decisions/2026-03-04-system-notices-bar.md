# System notices bar (central announcements + billing warning)

## Context

Cloud tenants need a global information strip for operator messages (for example
scheduled maintenance) and for complimentary access that is about to end.
Self-hosted installs must not depend on a central database. Fiscal domain code
must stay free of `cloud.enabled` / `tenant()` checks.

## Decision

- Store global announcements in the Cloud central database table `announcements`
  (owned and migrated by `fatturino-cloud`).
- Fatturino reads active rows from the central connection at a Cloud edge
  (`CentralAnnouncementReader` + `SystemNoticeCollector` +
  `ShareSystemNotices` middleware), with a short cache and fail-soft empty
  results.
- Share a neutral `$systemNotices` list into the authenticated app shell.
  The layout renders `x-shell.system-notices` without Cloud gates.
- Billing warning: when `cloud.billing.status` is neither `active` nor
  `comped`, and `access_until` is within the next 14 days (and still in the
  future), show a dismissible warning with CTA to `cloud.billing_url`.

## Consequences

- Publishing an announcement is instant for tenants (cache TTL ~60s); no
  per-tenant sync job.
- Schema contract is cross-repo: Fatturino must not migrate central tables.
  Missing table or central outage yields no announcements; billing notices from
  local config still work.
- Expired entitlement remains a hard 402 via `EnforceCloudEntitlement`; the bar
  is for pre-expiry complimentary windows and operator info only.
