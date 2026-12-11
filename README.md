# OWBN Territory Manager

Manages geographic territory assignments for OWBN chronicles and coordinators.

**Version:** 1.12.0
**Deployed to:** chronicles.owbn.net

## What It Does

Every OWBN chronicle and coordinator genre has a geographic territory — the real-world regions where they operate. This plugin stores those assignments and provides admin tools for managing them.

Key features:

- **Territory records** — custom post type with country, region, location, detail fields, and linked chronicle/coordinator slugs
- **Bulk import** — CSV import with configurable defaults for fast initial population
- **Change history** — tracks who changed what and when on each territory (up to 50 entries per record)
- **Custom locations** — admin-configurable country/location entries (Virtual, Online, etc.) alongside the standard ISO list
- **Dashboard widget** — quick links and last 5 updated territories
- **Territory changes** — people holding a proposer role propose adds, edits, removals and imports; approvers (the Membership Coordinator, sub-coordinators and staff by default, and site admins) approve or reject them and edit territories directly; approved changes show in Change History under the proposer, with who approved
- **Public directory** — the `[owbn_territories]` shortcode lists every territory with its claimants, search, Country / Region / Claimed-by filters, sortable columns, paging and a detail dialog
- **Data served via owbn-gateway** — territory data flows through the OWBN Client gateway to other sites

## The public directory

Put `[owbn_territories]` on a page (`per_page` sets the rows per page, 25 by default, 5 to 100).

- One row per territory. Claimants are chronicle and coordinator names that link to their detail pages (owbn-core's configured detail pages when set, otherwise `/chronicle-detail/` and `/coordinator-detail/`). A row with no claimant slug whose owner name equals a chronicle's or coordinator's own name is attributed to it.
- Search matches the place and the claimants. Region choices follow the chosen country. Territory and Claimed by sort from the header buttons, or from a Sort by list on a phone, where each row becomes a card.
- Selecting a territory opens a dialog with the full place, claimants, last-updated date and the approval details as written. The address carries `#territory-ID`, so a dialog can be shared. Escape, the backdrop and the close button dismiss it.
- The data comes from two read-only public routes: `GET /wp-json/owbn-tm/v1/directory` (the compact list, cached until any territory is saved, trashed or deleted) and `GET /wp-json/owbn-tm/v1/directory/<id>` (one published territory). Neither returns the change history or the user who last edited a record. Both send `Cache-Control: no-store` so a page cache never serves an old copy.

## Requirements

- WordPress 5.8+, PHP 7.4+
- owbn-core + owbn-gateway for cross-site data access; owbn-core's chronicle and coordinator lists name the claimants in the directory

## License

GPL-2.0-or-later
