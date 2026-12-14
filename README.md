# YakShaver CBSubs Sales List

A Joomla 5 site component that shows what has been bought through Community Builder
Paid Subscriptions ("CBSubs") plans: which item, which options the buyer chose, who
bought it, what they paid, and when.

CBSubs' own listing lives in the administrator, needs an administrator login, shows
every record ever sold with no useful filtering, and renders the buyer's chosen options
as a raw blob. This component puts the same information on an ordinary front-end page,
scoped by menu item and restricted to a view access level, so a trusted
non-administrator can read it.

The report covers **completed, paid sales only**. Its plan picker offers published plans,
and unpublished ones on request, so a report can cover the season in progress or a past
one. It shows what has been ordered, in which sizes and colours, and is not a financial
archive.

There are two menu item types. **Sales List** covers merchandise plans. **Subscription
Sales List** covers subscription plans, with one row for each new subscription, renewal or
upgrade a member paid for.

## Requirements

- Joomla 5.4 or newer
- PHP 8.1 or newer
- Community Builder with CB Paid Subscriptions installed

The component reads the `#__cbsubs_*` tables directly. It links against no Community
Builder code and includes no CB file, which is what keeps a CB upgrade from breaking
it. It creates no database tables of its own and writes nothing: every query is a
`SELECT`.

## Installing

Install the ZIP through **System → Install → Extensions**. The manifest declares
`method="upgrade"`, so installing the same or a newer version again upgrades in place.

## Configuring

Three things must be set, and two of them must agree.

### 1. Choose the view access level

Pick an existing level whose groups match who should see sales figures, or create one
under **Users → Access Levels** and tick the groups it should cover. That is the only
place group membership enters this, and the same place it is managed for every other
item on the site.

Two things about that screen catch people out:

- **A level is an OR-list of groups, and group membership is inherited down the tree.**
  Ticking a group silently grants the level to every group nested beneath it — tick
  "Registered" and you have granted it to the whole site. Tick the specific groups you
  mean.
- **Super Users are not implicitly in any level.** An administrator testing the report
  while logged in as a Super User gets the access-denied page unless their group is
  ticked too, which reads like a broken component rather than a correct refusal.

### 2. Set the component's Options

**System → Global Configuration → YakShaver CBSubs Sales List → Options**, field
"Access Level". Set it to the level chosen above.

This is the **floor**, enforced on every request however it arrives. It exists because
Joomla core enforces a menu item's Access level only when the request carries the
matching `Itemid`; a request to `index.php?option=com_yscbsubs_saleslist&view=sales`
with no `Itemid` passes core untouched, and this is what covers it.

That access level is the only setting the component has. Saving with **Save & Close**
returns to Global Configuration: the component has no administrator screen of its own,
because it owns no tables and there is nothing to manage.

### 3. Create the menu item

**Menus → (a restricted menu) → New**, Menu Item Type **Sales List**. On
the Options tab choose the plans and set the period; both dates are inclusive, and an
empty one means unbounded on that side. The list offers published plans only. Tick
**Show unpublished** to add the others, for example for a report on a past season.

For subscription plans, choose **Subscription Sales List** instead. Its settings are the
same. Viewers get one more filter, **Type**, to show only new subscriptions, renewals or
upgrades. Each plan has its own section, with the plan name above its sales and on its
total.

Then set the item's **Access** field, on the right-hand panel, **to the same level
chosen in step 1**. This is what hides the link from everyone else and what core checks
on a routed request.

> **The component's Options and every menu item must name the same view access level.**
> They are deliberately separate controls. A menu item set more permissively than the
> component's floor shows a link that then refuses the visitor — confusing rather than
> dangerous, but wrong.

Granting a group access later means adding that group to the level under **Users →
Access Levels**. Nothing about the component changes.

On the report page, viewers can narrow those configured plans and dates, clear the
filters back to the menu-item defaults, and page through the result. Viewer input cannot
add a plan or widen either date boundary. Rows are in plan order, then by payment date. The
Sales List has no other order. In the Subscription Sales List, viewers can click **Name** or
**Date** to sort the sales inside each plan. The plans stay in their own order, so a member
who bought two plans appears under both. The subtotals and the final total cover
**the whole filtered list**, not only the page shown. A plan that runs over several pages
has its subtotal once, after its last row, and the total appears once, at the end of the
last page.

## Known behaviour worth knowing before it surprises you

**Unpublishing a plan does not remove it from a report.** Joomla stores the selected plan
ids on the menu item, and the query filters on those ids without consulting the plan's
published state. The plan stays selected when the menu item is edited and saved again,
marked "(unpublished)".

**Automatic subscription renewals are not counted one by one.** When CBSubs charges a
recurring payment, it updates the original payment basket instead of creating a new one.
The Subscription Sales List then shows one row with the latest payment date. Renewals that
members pay for themselves each have their own row.

**Upgrades can be existing members.** CBSubs records a move from one plan to another as an
upgrade, so after a change of plans the Renewal filter alone undercounts returning members.

**Some records are excluded, silently.** Cancelled and refunded records, and records
with no payment recorded against them, never appear at any setting. The page no longer
states this, so anyone reconciling the report against a bank statement has to be told
separately.

## Uninstalling

Uninstall from **Extensions → Manage**. Every `#__cbsubs_*` table is left untouched —
the component owns no tables and deletes none. Uninstalling does remove the component's
Options, including which access level may read the report, so note that level first.
View access levels themselves live in `#__viewlevels` and belong to the site: they and
every group membership survive an uninstall and reinstall.

## Building

Packages are built from an explicit file list with a deterministic packager, so a
release can be rebuilt from its tag and still hash to the `sha256` its update descriptor
claims. `make` runs under a POSIX shell; on Windows use Git Bash specifically, not the
`bash.exe` on the system path, which is the WSL launcher.

```bash
make info
```

Shows the extension name, the version read from the manifest, and the package paths.

```bash
make lint
```

Checks the syntax of every packaged PHP file and the well-formedness of every packaged
XML file plus the update descriptor. Expect exactly `lint: ok`. This is the only
automated gate; there is no test suite.

```bash
make dist_dev
```

Builds a development package under `installation/dev/`, stripping the `<updateservers>`
block so a test install does not register an update server pointing at a release that
does not exist. It prints the archive's entry count, byte size and `sha256`. If it warns
that the packager is missing, stop: the package is being built by `zip` and is not
reproducible.

`make release` tags the current version and `make dist_release` builds the published
package from that tag. Do not run them during development — a tag is not something a
rerun undoes.

## Licence

GNU General Public License version 2 or later. See [LICENSE](LICENSE).
