# Editing a Territory

One territory: the place, who holds it, the chronicles or offices it's linked to, and how it was approved.

## Who can use this

Site admins, and the Membership Coordinator, sub-coordinators and staff.

## How to get there

wp-admin on chronicles.owbn.net → **OWBN Territory** → **All Territories** → click the territory, or **Add New Territory**.

## The screen

- **Title** - left empty on a new territory, it's filled from the countries, region and location when you save, such as "United States > Ohio > Riverside".
- The editor under the title - the approval details: how and when the territory was approved. The directory shows it to everyone.
- **Territory Details**, below the editor. If it's folded away, click **Meta Boxes** at the bottom of the screen.
  - **Countries** - one or more. **Worldwide** is for a territory that isn't tied to one country.
  - **Region** - a state, province or area.
  - **Location** - a city, county or named place.
  - **Detail** - anything narrower, such as a district or a building.
  - **Owner** - the holder's name as shown in the directory: the chronicle or office.
  - **Linked Slugs** - the chronicles and offices the territory belongs to. Type to search.
- **Change History**, in the sidebar on the right - each change to the place, holder or links, newest first, with who made it and when.
- **Revisions** - earlier versions of the title and the approval details.

## Common tasks

### Add a territory

1. Click **Add New Territory**.
2. Fill in **Countries**, **Region** and **Location**, and **Detail** if it needs one.
3. Fill in **Owner** and pick the **Linked Slugs**.
4. Write the approval details in the editor.
5. Click **Publish**.

### Hand a territory to another chronicle

1. Change **Owner** and **Linked Slugs**.
2. Add a line to the approval details saying when and how it moved.
3. Click **Update**.

## Things to know

- A territory is matched on its country, region, location and detail together; two territories shouldn't share all four.
- **Change History** keeps the last 50 changes of a territory.
- The approval details are public.

## Troubleshooting

- **Linked Slugs is a plain text box.** This site has no chronicle or coordinator data to search. Type the slugs, separated by commas, or switch the data on in **OWBN Core** → **Settings**.
- **A country isn't in the list.** Add it under **Custom Country / Location Entries** in [Territory Manager Settings](settings.md).

## Related

- [Territories](territories.md)
- [The Territory Directory](directory.md)
- [Territory Manager Troubleshooting](troubleshooting.md)
