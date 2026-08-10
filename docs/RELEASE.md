# Release Notes

Release notes for the YakShaver CBSubs Sales List component, newest first. Downloads are
on the
[releases page](https://github.com/alexyarmoshko/joomla_com_yscbsubs_saleslist/releases).

## 0.1.0

**Release date:** unreleased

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
