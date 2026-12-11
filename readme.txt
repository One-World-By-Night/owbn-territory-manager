# OWBN Territory Manager

Manages geographic territory assignments for OWBN chronicles and coordinators.

Version: 1.12.0
Deployed to: chronicles.owbn.net

## What It Does

Every OWBN chronicle and coordinator genre has a geographic territory -- the real-world regions where they operate. This plugin stores those assignments and provides admin tools for managing them.

Key features:

- Territory records -- custom post type with country, region, location, detail fields, and linked chronicle/coordinator slugs
- Bulk import -- CSV import with configurable defaults for fast initial population
- Change history -- tracks who changed what and when on each territory (up to 50 entries per record)
- Custom locations -- admin-configurable country/location entries (Virtual, Online, etc.) alongside the standard ISO list
- Dashboard widget -- quick links and last 5 updated territories
- Territory changes -- people holding a proposer role propose adds, edits, removals and imports; approvers (the Membership Coordinator, sub-coordinators and staff by default, and site admins) approve or reject them and edit territories directly; approved changes show in Change History under the proposer, with who approved
- Public directory -- the [owbn_territories] shortcode lists every territory with its claimants, search, filters, sortable columns, paging and a detail dialog
- Data served via owbn-gateway -- territory data flows through the OWBN Client gateway to other sites

## Requirements

- WordPress 5.8+, PHP 7.4+
- owbn-core + owbn-gateway for cross-site data access

## License

GPL-2.0-or-later
