# Release Notes

Release notes for the YakShaver CBSubs Sales List component, newest first. Downloads are
on the
[releases page](https://github.com/alexyarmoshko/joomla_com_yscbsubs_saleslist/releases).

## 1.0.0

**Release date:** unreleased

Initial release: a front-end report of completed CBSubs merchandise sales.

### Added

- **Merchandise Sales List menu item type.** Each menu item carries its own plan
  selection and period, so one installed extension serves several reports as several
  menu links.
- **Report of completed, paid sales.** Cancelled and refunded merchandise records, and
  records with no payment recorded, are excluded by the query rather than by a setting,
  and the table's caption states the exclusion so nobody reconciles it against a bank
  statement and concludes it is wrong.
- **Option columns derived from the data.** Plan option sets are not uniform, not even
  within one plan, so the columns are the union of the option keys actually present in
  the result, ordered by first appearance. Column headings can be overridden per key in
  the component's Options.
- **Access restricted by view access level.** The level named in the component's Options
  is enforced on every request, including URLs carrying no menu item id, which Joomla
  core does not cover on its own. Guests are redirected to the login form; logged-in
  users outside the level get a 403.
- **Inclusive period boundaries.** Both dates on the menu item include the whole day
  named. Boundaries are computed in PHP as UTC and bound as parameters; the SQL never
  calls `NOW()`.
- **Optional email address column,** off by default.
- **Reproducible packaging.** Packages are built from an explicit file list with a
  deterministic packager, so a release can be rebuilt from its tag and still hash to the
  `sha256` its update descriptor claims.

## Upgrade Instructions

1. Download the component ZIP for the release you want from the
   [releases page](https://github.com/alexyarmoshko/joomla_com_yscbsubs_saleslist/releases).
2. In Joomla Administrator, go to **System → Install → Extensions**.
3. Upload the ZIP. The installer will upgrade the existing component in place.

No database changes or configuration migration are required for any release to date.
