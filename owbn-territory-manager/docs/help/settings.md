# Territory Manager Settings

The defaults the importer uses for countries, and the extra places every country list offers.

## Who can use this

Site admins, and the Membership Coordinator, sub-coordinators and staff. Only site admins see **Proposer roles** and **Approver roles**.

## How to get there

wp-admin → **OWBN Territory** → **Settings**.

## The screen

- A note that other sites read the territories through OWBN Core's gateway; site admins also see **Go to OWBN Client Settings**.
- **Import Defaults**
  - **Default Country** - given to an imported row with no country.
  - **Unknown Country Code** - given to an imported country name that can't be matched to a country.
- **Territory changes**
  - **Proposer roles** - the AccessSchema roles, one per line, that may propose changes. Empty means Membership staff and sub-coordinators, who are approvers too, so they change territories directly.
  - **Approver roles** - the roles that may approve them, besides site admins. Empty means the Membership Coordinator, sub-coordinators and staff.
  - **Email for waiting changes** - where a note goes when a change is waiting. Empty uses the Membership office's own address.
- **Custom Country / Location Entries** - places that aren't countries, such as Virtual or Online, each with a **Code** and a **Name**. **+ Add Entry** adds one; **Remove** takes one off. They appear in every country list.
- **Save Changes**.

## Common tasks

### Add a place that isn't a country

1. Under **Custom Country / Location Entries**, click **+ Add Entry**.
2. Give it a short **Code**, such as `VR`, and a **Name**, such as Virtual.
3. Click **Save Changes**.

## Things to know

- **Worldwide** (`WW`) and **Custom/Other** (`ZZ`) are always there.
- Removing a custom entry leaves the territories that use it showing its bare code instead of a name.

## Troubleshooting

- **No Settings page.** It's for site admins and the Membership office.

## Related

- [Import / Export](import-export.md)
- [Editing a Territory](territory-edit.md)
- [OWBN Territory Manager Overview](../overview.md)
