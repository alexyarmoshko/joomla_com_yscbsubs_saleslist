# Release Notes

Release notes for the YakShaver CBSubs Sales List component, newest first. Downloads are
on the
[releases page](https://github.com/alexyarmoshko/joomla_com_yscbsubs_saleslist/releases).

## 0.2.1

**Release date:** 2026-12-14

Makes the Subscription Sales List easier to read and lets viewers sort it.

### Added

- **Sorting in the Subscription Sales List.** Click Name or Date to sort the sales inside
  each plan, and click again to reverse the order. Plans keep their own order.

### Changed

- **One section per plan in the Subscription Sales List.** The plan name is now a heading
  above its sales and appears on the plan's total, instead of on every row. "Valid to" has
  its own column, and dates no longer break over two lines. The last row is now called
  "Grand total".

### Fixed

- **Apply goes to the first page, in both reports.** Clicking Apply on a later page used to
  stay on that page of the new result.

## 0.2.0

**Release date:** 2026-12-13

Adds a subscription sales report and lets reports cover unpublished plans.

### Added

- **Subscription Sales List menu item type.** Lists completed payments for subscription
  plans, one row for each new subscription, renewal or upgrade a member paid for. Each row
  shows the type and the date the subscription is valid to. Viewers can filter by type.
- **Show unpublished checkbox.** The plan picker offers published plans by default. Tick
  the box to choose unpublished ones too, for example for a report on a past season.

### Changed

- **Totals cover the whole list.** Subtotals and the total used to count only the rows on
  the current page. Each plan's subtotal now covers the whole plan and appears once, after
  its last row. The total appears once, at the end of the last page.
- **Subtotals are kept per plan.** Plans that share a name no longer share a subtotal.

### Fixed

- **Saving a menu item after its plans were unpublished.** The plans were missing from the
  picker, so Joomla refused to save the item. Plans already selected now stay selected,
  marked "(unpublished)".
- **Options page title.** It showed an untranslated language key.

### Known limitation

- Automatic recurring payments update the original CBSubs basket, so they appear in the
  Subscription Sales List as one row with the latest payment date.

## 0.1.0

**Release date:** 2026-08-10

Initial release: a front-end report of completed CBSubs merchandise sales.

### Added

- **Merchandise Sales List menu item type.** Each menu item carries its own plan
  selection and period, so one installed extension serves several reports as several
  menu links.
- **Report of completed, paid sales.** Cancelled and refunded merchandise records, and
  records with no payment recorded, are excluded by the query rather than by a setting,
  so they never appear in the report.
- **Invoice-style item options.** Each sale's chosen options appear as labelled lines
  beneath the item name, following the plan's option order while retaining historic or
  otherwise unknown choices recorded with the sale.
- **Access restricted by view access level.** The level named in the component's Options
  is enforced on every request, including URLs carrying no menu item id, which Joomla
  core does not cover on its own. Guests are redirected to the login form; logged-in
  users outside the level get a 403.
- **Inclusive period boundaries.** Both dates on the menu item include the whole day
  named. Boundaries are computed in PHP as UTC and bound as parameters; the SQL never
  calls `NOW()`.
- **Reproducible packaging.** Packages are built from an explicit file list with a
  deterministic packager, so a release can be rebuilt from its tag and still hash to the
  `sha256` its update descriptor claims.

## Upgrade Instructions

1. Download the component ZIP for the release you want from the
   [releases page](https://github.com/alexyarmoshko/joomla_com_yscbsubs_saleslist/releases).
2. In Joomla Administrator, go to **System → Install → Extensions**.
3. Upload the ZIP. The installer will upgrade the existing component in place.

No database changes or configuration migration are required for any release to date.
