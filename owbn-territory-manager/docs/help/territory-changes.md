# Territory Changes

Propose changes to territories without being able to make them yourself, and approve or reject what others propose.

## Who can use this

Approvers: the Membership Coordinator, sub-coordinators and staff (or the roles listed under Approver roles in [Territory Manager Settings](settings.md)), and site admins. Proposers: people holding a role listed under Proposer roles who are not approvers. Site admins and approvers change territories directly in [Editing a Territory](territory-edit.md) and [Import / Export](import-export.md); they don't need to propose.

## How to get there

wp-admin on chronicles.owbn.net → **Territory Changes**. Approvers see a number next to it counting the changes waiting.

## The screen

**For proposers**

- **Propose a change** - search for a territory, then **Propose an edit or removal**, or **Add a new territory**.
- **Import / Export** - **Download every territory as CSV**, or upload a CSV or JSON file and **Preview the import**.
- **My proposals** - everything you sent, with its status and, if it wasn't approved, the reason. **Withdraw** takes back one that's still waiting.

**For approvers**

- **Pending changes** - one card per change: who proposed it, their note, and what would change. An edit shows **Now** beside **Proposed** for each field it touches. **Approve** or **Reject**, with an optional note.
- **Decided** - what was approved or rejected, by whom, and why.

## Common tasks

### Propose an edit

1. Search for the territory on **Propose a change** and click **Propose an edit or removal**.
2. Change the fields. Add a reason under **Why (optional)**.
3. Click **Propose this edit**. Nothing changes until an approver approves it, and you get an email with the decision.

### Propose removing a territory

1. Open the territory as above and scroll to **Propose removing this territory**.
2. Add a reason and click **Propose removal**.

### Propose a new territory

1. Click **Add a new territory** and fill in the country, region, location and owner.
2. Leave **Title** empty to have it built from the place, or type your own.
3. Click **Propose this territory**.

### Propose an import

1. Open **Import / Export**, choose the file and the slug behavior, and click **Preview the import**.
2. Read what it would create and update, and any errors or warnings. Fix the file if there are errors.
3. Click **Send for approval**.

### Approve or reject a change

1. Open **Pending changes** and read the card.
2. Click **Approve** to make the change live, or **Reject** (add a note to tell them why).

## Things to know

- A territory takes one waiting proposal from you at a time. Withdraw it, or wait for the decision, before proposing another change to the same territory.
- An approved edit changes only the fields the proposer changed. If someone changed another field in the meantime, that change stays, and the card says when a field changed since it was proposed.
- An approved change appears in the territory's **Change History** under the proposer's name, with who approved it.
- An approved removal moves the territory to the trash, where a site admin can still restore it.
- An import is applied exactly as the preview showed, when it's approved.
- Waiting changes email the Membership office's address, or the address set in [Territory Manager Settings](settings.md). Decisions email the proposer.

## Troubleshooting

- **No Territory Changes menu.** You don't hold a proposer or approver role. Ask the Web team.
- **"That territory is no longer there."** It was removed after the proposal was made. Reject the proposal.
- **Approving an add fails with "already exists".** A territory with the same country, region, location and detail was added in the meantime. Reject it, or propose an edit to the existing one.

## Related

- [Editing a Territory](territory-edit.md)
- [Import / Export](import-export.md)
- [Territory Manager Settings](settings.md)
