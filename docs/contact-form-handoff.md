# Randonneuring.org contact forms — project handoff

Last reviewed 2026-12-30. The regional selector is implemented in My Profile. The owner favors inviting the seven regions to select their own contact. No invitations or provisional assignments have been made by Codex.

## Start here

Read `AGENTS.md` and check Git status before editing. This is a live CodeIgniter 4 application. The repository root is `ci/app`, and paths below are relative to it. Preserve existing edits, including the public webmaster link in `Views/about.php`. Use the existing AGPL header on new PHP files. This document records plans and does not authorize production changes.

The owner wants to avoid polling every region, keep public inquiries going to one person, and let authorized regional administrators correct the choice. Start with a read-only preview of the remaining regions. Do not repeat the completed single-RBA update or automatically email administrators.

## What already works

- The owner manually assigned the general, webmaster, wizard and ebrevet roles. The owner confirmed delivery to a working mailbox. The earlier timeout was downstream of the application. Domain forwarding is a separate future task.
- `Controllers/Contact.php` handles GET and POST, CSRF, validation, single-use Bicycle CAPTCHA, send throttling, CI4 mail and the confirmation redirect. From is noreply@randonneuring.org. Reply-To is the visitor's validated address. Keep recipient addresses out of rendered pages.
- `Config/Routes.php` is ignored by Git. The live installation has separate GET and POST entries for `/contact(:any)` targeting `Contact::index$1`. Check these when deploying elsewhere.
- `Libraries/ContactRecipient.php` resolves the destination on both GET and POST. `Views/contact_form.php` and `Views/contact_success.php` use `BaseController::load_view()`. Role pages use the default W3.CSS layout. Region and event pages pass the club code for regional style, header and footer overrides, including event fallback.
- The signed-in hamburger menu links to `/contact` using the general role's stored title. The About page links to `/contact/webmaster` for everyone. Use stored titles and descriptions for role forms. The heading may prefix the title with “Contact”. Avoid invented destination labels.

## Routing and data model

See `docs/schema.sql` for definitions. It contains no assignment data. All recipients come from the member table, `user`. Contact designation is independent of privileges.

| Destination | Lookup and fallback |
|---|---|
| `/contact` or `/contact/<role>` | Default role is general. `Role::getContactByRole()` uses nullable `role.user_id`. Missing or unassigned roles produce an error. The old contact table was removed. |
| `/contact/region/<ACP club code>` | `Rba::getContactByRegion()` finds the enabled RBA for this region. No designated contact is an error. |
| `/contact/event/<public event code>` | Use `Event::eventByCode()` with the compound code, e.g. `905106-123`. `Organizer::getContactByEvent()` uses the resolved event ID. If no organizer is enabled, use the event's regional contact. Invalid events never fall back. |

The shared `Models/SelectsContactUser.php` trait selects id, first, last and email. Preserve all administrative assignments when changing a contact. In both rba and organizer, contact_enable defaults to 0. Never write the generated contact_marker. Unique indexes enforce at most one enabled contact per region or event. Zero is allowed.

## Regional contacts for manual review

The live database on 2026-12-30 showed 103 regions. All 27 regions with one RBA had an enabled contact. The 69 regions without an RBA need an administrator before a contact can be designated. The remaining seven regions had 33 RBA assignments and no designated contact.

| ACP code | Region | Club | RBAs |
|---|---|---|---:|
| 921005 | Boston, MA | New England Randonneurs | 9 |
| 932007 | Central/Western, NY | Finger Lakes Randonneurs | 4 |
| 905014 | Davis, CA | Davis Bike Club | 2 |
| 670844 | Grand Est, France | Randonneurs de Strasbourg | 2 |
| 905051 | Los Angeles, CA | Pacific Coast Highway Randonneurs | 10 |
| 937020 | Portland, OR | Oregon Randonneurs | 2 |
| 905106 | Santa Cruz, CA | Santa Cruz Randonneurs | 4 |

After logging in, go to My Profile → Primary regional contact, choose an administrator for the region and click Save primary contact. Recheck assignments before making changes and preserve any designations made since this snapshot. The organizer table was last reported empty, so event inquiries also depend on regional contacts.

## Option 3 — Automatic provisional designation with self-service correction

Keep this as a fallback for unresolved regions if the owner chooses it. The self-service correction interface remains useful for manually selected contacts too.

1. Preview the remaining gaps with the query below. Include regions with no RBA. Check for missing members and unusable addresses. The role of primary correspondent cannot be inferred reliably from administrative access.
2. For each region with multiple RBAs and no enabled contact, propose the lowest `rba.id` as a deterministic initial choice. This is the earliest surviving assignment by ID, not proof of seniority or official RBA status. Do not use the lowest user ID. Flag invalid candidates and regions with no administrators for manual review. Preserve every existing designation.
3. Prepare a separate, reviewable SQL script for the owner. Recheck eligibility at execution time, update only the chosen rows, report changes and remaining gaps, and verify a second run changes nothing. Keep any list of changed row IDs needed for rollback outside the public repository. Do not run a production update without explicit authorization.
4. Make the current designation prominent in Region Manager. Give authorized regional RBAs and superusers a member selector and a way to change the contact. Explain that this person receives regional inquiries and event inquiries without a designated organizer. Warn when no contact is assigned. This lets regions correct the initial choices without a mass outreach campaign.
5. The current schema stores the active choice only. There is no provisional status. Treat “provisional” as the initial selection policy. If confirmed versus unconfirmed status is needed, discuss it before changing the schema.

### Read-only preview

The candidate is a suggestion only. The left joins keep regions with no administrators visible. Check delivery addresses privately before assigning anyone.

```sql
SELECT reg.id AS region_id, reg.region_name,
       COALESCE(a.assignments, 0) AS rba_count,
       candidate.id AS candidate_rba_id, candidate.user_id,
       u.first, u.last,
       CASE WHEN candidate.id IS NULL THEN 'No RBA'
            WHEN u.id IS NULL THEN 'Missing member'
            WHEN TRIM(u.email) = '' THEN 'Missing email'
            ELSE 'Review candidate' END AS review
FROM region reg
LEFT JOIN (
    SELECT region_id, COUNT(*) AS assignments,
           MIN(id) AS candidate_id, MAX(contact_enable) AS enabled
    FROM rba GROUP BY region_id
) a ON a.region_id = reg.id
LEFT JOIN rba candidate ON candidate.id = a.candidate_id
LEFT JOIN user u ON u.id = candidate.user_id
WHERE COALESCE(a.enabled, 0) = 0
ORDER BY reg.region_name, reg.id;
```

The owner created a SELECT/SHOW VIEW account. Read-only access worked on 2026-12-30 after the session permissions changed. Recheck access before claiming live results. If blocked, give the owner a short SQL file in /tmp to run. Keep passwords, private contact details and raw member records out of Git.

## Remaining implementation order

1. **Regional designation.** Browser-test My Profile at `/profile#regional-contacts`. The selector lives in `Controllers/MemberCrud.php`, `Views/regional_contacts.php` and `Models/Rba.php`. Keep the CSRF-protected POST route `/profile/contact` above the profile wildcard when deploying the ignored `Config/Routes.php`. Regional administrators can choose among eligible members of their own regions. Superusers see all regions. Check that the selected contact persists and missing contacts are flagged after a member is removed.
2. **Public links.** Add regional and event contact links to the shareable pages, starting with `Views/regional_events.php` and the view list in `Controllers/EventInfo.php`. Use the public event code even on fallback. Check custom regional layouts. Review the legacy `/info/contact/wizard` link in `Views/cue_wizard.php`. Document the new URLs in the About page's shareable pages section.
3. **Role CRUD.** Superusers only. Manage role key, title, description and assigned member with a dropdown. Flag unassigned roles. Reserve region and event for the special routes and protect existing public role URLs from accidental breakage.
4. **Organizer CRUD.** Follow existing Grocery CRUD conventions. Allow superusers and RBAs authorized for the event's region to assign or remove multiple organizers and select at most one public contact. Show regional fallback when none is enabled. Check event ownership on every write. Organizer assignments confer no administrative rights. This can wait until regional fallback works.
5. **Verification and documentation.** Test direct regional delivery, organizer delivery, fallback, missing contacts, invalid event codes, reassignment between GET and POST, custom regional layouts, and unauthorized cross-region changes. Use a controlled mailbox with permission. Confirm recipient addresses stay private. Update administrator instructions. The local Git-ignored `docs/README-captcha-security-suggestions.md` contains deferred anti-abuse ideas. Failed CAPTCHA attempts are currently unlimited.
