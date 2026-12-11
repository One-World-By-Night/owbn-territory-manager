# Territory Manager Troubleshooting

Fixes for what goes wrong most with territories: imports, countries, links and the directory.

## Who can use this

Site admins and the Membership office, except the directory entries, which are for anyone.

## How to get there

Most fixes start from wp-admin on chronicles.owbn.net → **OWBN Territory**.

## The screen

Most fixes use the territory's own screen, [Editing a Territory](territory-edit.md), and [Import / Export](import-export.md).

## Common tasks

### Find out who changed a territory

1. Open the territory.
2. Read **Change History** down the side: each change, who made it and when.

### Check a file before importing it

1. On **Import / Export**, tick **Dry run (validate without importing)**.
2. Import the file and read the results.

## Things to know

- The importer updates a territory only when the country, region, location and detail all match; otherwise it adds a new one.
- Other OWbN sites keep a copy of the territories for up to an hour.

## Troubleshooting

- **Linked Slugs is a plain text box.** This site has no chronicle or coordinator data to search. Type the slugs separated by commas, or switch the data on in **OWBN Core** → **Settings**.
- **An import made duplicates.** Their country, region, location or detail differed by a letter. Fix the file and delete the duplicates.
- **Countries came in as Custom/Other.** The importer didn't recognise their names; fix them on each territory.
- **Bulk edit changed nothing.** Tick **Replace existing slugs (uncheck to skip)**.
- **A change isn't on another OWbN site.** That site still has its old copy; its admin can click **Refresh All Cache** under **OWBN Core** → **Settings**.
- **The directory says "The territories could not be loaded."** Reload the page. If it keeps failing, ask the Web team.
- **No OWBN Territory menu.** It's for site admins and the Membership office. Membership staff who don't see it: ask the Web team to check your role.

## Related

- [Editing a Territory](territory-edit.md)
- [Import / Export](import-export.md)
- [The Territory Directory](directory.md)
- [OWBN Territory Manager Overview](../overview.md)
