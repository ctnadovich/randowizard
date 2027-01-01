# Event registration plan

Design handoff, January 1, 2027. This project is in planning. The proposed schema
and registration flow have not been implemented.

The goal is a public page where a rider can register for a specific event,
complete the applicable waiver, and appear once on the roster. Regions that
manage registration elsewhere must still be able to maintain their rosters
manually or by CSV.

**Two design discussions are still open.** Decide how riders maintain private
contact information ([section 10](#10-contact-information-maintenance)) and how
registration integrates with electronic waivers
([section 14](#14-electronic-waivers)). Neither workflow is settled.

In this document, **agreed** records a design decision, **proposed** identifies
a recommendation for review, and **open** marks a question still to resolve.
Descriptions of current behavior refer to the application and schema at the
time of writing.

## 1. Scope and vocabulary

**Agreed.** Keep these responsibilities separate.

| Entity | Responsibility |
| --- | --- |
| Existing `user` | Site administrators and organizers. Keep the name, accounts, login, and privileges unchanged. |
| Existing `rusa` | Local cache of RUSA membership data. The existing model can also query RUSA in real time. |
| New `randonneur` | Persistent identity and private contact details of a person who rides. |
| Revised `roster` | One person's participation in one event, how they entered, and their result. |
| Existing `waiver` | Participant signing sessions and the record of a completed waiver. |
| Registration | The process of joining an event. Whether it needs a separate persistent record is open. |

An administrator may also ride. Do not combine these identities based on an
email address. Public signup should not require an administrator account.
The design assumes physical check-in and issuance of a brevet card at the
start. Online identification primarily prevents mistakes, omissions, and abuse.

## 2. When to offer registration

**Agreed.** Give organizers an independent enable switch and a cutoff expressed
in days before the scheduled start. Fractional days are allowed. Do not add
another event status tag. Disabling registration preserves the configured cutoff.

| Proposed event column | Suggested definition | Meaning |
| --- | --- | --- |
| `allow_registration` | `TINYINT(1) NOT NULL DEFAULT 0` | The organizer opts in to registration on this site. |
| `registration_cutoff` | `DECIMAL(6,3) NOT NULL DEFAULT 0.000` | Nonnegative days before the start. Zero closes at the start. |

Reject a missing event, a disabled event, or any event whose status set
contains `hidden`, `canceled`, or `suspended`, including combinations. Use
[Event::statusQ()](../Models/Event.php). A suspended event may remain visible.
Do not reveal details of a hidden event.

Compute the closing instant from the event start in its configured timezone.
For example, a cutoff of 0.5 closes a Saturday 7 AM event on Friday at 7 PM
when there is no clock change. At or after closing, including after the start,
do not offer the rider form. A missing or invalid start time should also block
registration. Check availability again before accepting a submission and
before adding the rider, including after any waiver step.

**Proposed.** Default existing events and clones to disabled. Retain the cutoff
when cloning. Show both fields together on event add, edit, clone, and read.
Define rounding and daylight-saving behavior for fractional days before coding.
Keep this registration closing time distinct from the **finish cutoff** used
to check membership.

## 3. Rider identification

**Agreed.** Require RUSA number, first name, last name, and the existing
[Bicycle CAPTCHA](../Libraries/Bicycle_captcha.php). City, state, and country
are possible future inputs. Do not require them now.

| Match | Action |
| --- | --- |
| Exact number and both names | Proceed without a separate confirmation page. |
| Small, plausible set of candidates | Require an explicit choice, even for one near match. Offer a way to start over. |
| Missing input, no good match, inconsistent identity, or excessive ambiguity | Do not register. Explain the RUSA membership requirement and offer a retry. |

Use about five candidates as the upper bound. Do not turn disambiguation
into a membership directory. Only show public membership details needed to
distinguish candidates. Never use private `randonneur` contact data in matches
or suggestions. After selection, verify the specific candidate server-side.

**Open.** Define normalization, acceptable typos and nicknames, and the
boundary between a mistyped number and conflicting identities. Test these
against real naming patterns before choosing thresholds. A public membership
match alone cannot establish control of a private contact record.

## 4. RUSA eligibility and duplicates

**Agreed.** Every public self-registrant must be a RUSA member. This rule does
not remove existing support for non-RUSA rosters maintained by organizers.

Use exactly the check in [EventsCrud::vet_roster()](../Controllers/EventsCrud.php),
with the resolved member's RUSA number and canonical surname.

```php
$cutoff = $this->eventModel->getCutoffDatetime($event);
$status = $rusaModel->rusa_status_at_date($rusa_id, $last_name, $cutoff);
```

A string indicates failure. Valid membership must cover the finish cutoff.
Keep the existing expiration interpretation and cutoff algorithm, including
their current differences from the finish control calculations in
[Controletimes](../Libraries/Controletimes.php). Do not substitute the event
start date or registration deadline.

[Rusa::query_rusa_id()](../Models/Rusa.php) falls back to the live API when
the cache lacks the member or does not establish eligibility through the
requested time. Account for new members and recent renewals during identity
resolution. A cache miss alone cannot justify rejection. The vetting result
provides expiration and lookup source, so retain the resolved name separately.

Leave the `Rusa` model and its bulk refresh mechanism unchanged. Do not write
individual lookup results to `rusa`. A verified new member can go directly
into `randonneur`. Distinguish a required renewal from an unknown identity.
Plan for temporary API outages. Some existing API error paths raise
`E_USER_ERROR`, so verify graceful handling before public rollout.

Reject a duplicate regardless of how the existing roster entry was created.
Leave its source, result, comments, and related records intact. Enforce
uniqueness in the database as well as checking in the application.

## 5. Persistent randonneur identity

**Agreed.** Create `randonneur` with an auto-incrementing `id`. Keep the
external membership number separate. There must be no foreign key to the
membership cache. A lapse in membership must never erase an identity or result.

**Proposed field groups**

| Purpose | Columns |
| --- | --- |
| Internal identity | `id` primary key |
| Membership | `rusa_id` unique, nullable to accommodate non-RUSA riders |
| Name | `first_name`, `last_name` |
| Private contact | `email`, `phone` |
| Mailing address | `address`, `city`, `state`, `postal_code`, `country` |
| Emergency contact | `emergency_contact`, `emergency_phone` |
| Record history | `created`, `last_changed` |

Use InnoDB and utf8mb4. Allow incomplete contact records for migrated and
organizer-entered riders. Email need not be unique. Do not assume a shared
name or email identifies one person. RUSA membership eligibility remains
the responsibility of the membership lookup.

## 6. Roster redesign

**Agreed.** Replace repeated rider names with a foreign key from
`roster.randonneur_id` to `randonneur.id`. Preserve the roster row ID,
event association, result, elapsed time, comment, and timestamps. Enforce a
unique key on `(event_id, randonneur_id)`. Do not cascade deletion of a
person into historical results.

The [current schema](schema.sql) uses MyISAM for `roster`. Convert it to
InnoDB to enforce foreign keys and support transactional imports. Retire
`first_name` and `last_name` from the roster after migration. Retire or
repurpose the existing `rider_id` only after external identifier mapping is
settled. Never silently reinterpret old numbers as auto-incremented IDs.

**Agreed registration methods**

| `registration_method` | Assigned by | Access to private contact information through this entry |
| --- | --- | --- |
| `legacy` | Historical migration | No |
| `manual` | Administrative roster editor | No |
| `csv` | CSV importer | No |
| `online` | Completed public self-registration | Eligible, subject to event authorization and consent policy |

Assign the method in trusted application code. Exclude it from editable CRUD
fields and CSV input. A later import must never promote an entry to `online`.
A future API may warrant its own method when implemented.

## 7. Historical migration

**Proposed sequence.** Prepare a report and review exceptions before changing
the production schema. Preserve a recoverable copy of the original data.

1. Inventory roster entries by region and numbering system. Partition RUSA
   and non-RUSA entries before interpreting rider numbers.
2. For RUSA entries, create one minimal record per distinct RUSA number found
   on rosters. Prefer the cached membership name, then a usable roster name
   from this or another event for the same verified number. Flag conflicting
   or missing identities. Do not import the entire membership cache.
3. Preserve independent non-RUSA identities. Resolve numbering scope and
   collisions before merging anyone. Never merge on name alone.
4. Backfill `randonneur_id` and mark existing roster rows `legacy`. Leave
   unknown contact details empty. Review unresolved rows individually.
5. Compare original and migrated counts by event, results, elapsed times,
   check-ins, and exports. Check for duplicates and lost or unmatched IDs.
6. Switch all readers and writers together or use a staged compatibility
   period. Enforce the final keys and remove redundant columns only after
   verification and a rollback review.

An initial read-only inventory found 3,956 roster rows in RUSA regions. Only
839 contained both names. Seven lacked a matching cached membership record,
and only one of those seven contained both names. Repeat the inventory before
migration. These counts describe rows, not necessarily distinct people.

## 8. Privacy and authorization

**Agreed.** A roster entry by itself does not grant contact access. A private
lookup must establish both that the requester is the event organizer or an
authorized administrator for that event's region, and that the specific
event/randonneur roster entry qualifies for sharing through online signup.
Never grant access across events based on a registration elsewhere.

Keep public roster queries, normal CSV/results exports, eBrevet responses,
and rider identification pages limited to appropriate public fields. Explicitly
select fields. Do not pass private records to views and hide them with CSS.
Manual entry and upload may create minimal identities but cannot expose or
overwrite existing private contact details.

**Open.** Decide what disclosure or affirmative consent is required, how long
organizers retain access, and whether later contact edits are visible to
earlier events. Record the decision in the registration UI and `PRIVACY.txt`.
A source flag records how a row was created. Public names and membership
numbers alone cannot prove who submitted the form. Address the risk of an
organizer using public signup to obtain someone else's cached information
before enabling disclosure.

## 9. Public registration flow

**Proposed URL:** `/event_registration/<event_code>`, using the public
`<ACP club code>-<local event ID>` convention. The existing `/register` route
creates administrator accounts. Follow the event page's regional branding
and navigation conventions.

1. Check event availability before offering the form.
2. Identify the rider, handle disambiguation, and check eligibility and duplicates.
3. Look up the persistent identity. For missing or incomplete contact data,
   request a complete set of details without prefilling any private values.
   For a complete record, skip collection without displaying even a masked
   address or sending stored details to the browser.
4. Complete the applicable waiver workflow once its design is agreed.
5. Recheck the event and rider requirements, add one online roster entry,
   and show confirmation with links to event information, roster, and contact.

Use CSRF protection, rate limiting, server-side validation, and short-lived
state for multi-step forms. Handle retries, expired forms, and simultaneous
submissions. Keep abandoned signups out of published participation and results.
Confirmation email, cancellation, capacity, and waiting lists remain open.

## 10. Contact information maintenance

**Open for discussion.** The rules for collecting a first set of contact
details and skipping complete records do not settle who can change them.

- Which fields define completeness, and how do we validate international
  addresses and phone numbers?
- When is a new submission saved? How do we prevent a partial record's
  existing private values from being overwritten by an unverified person?
- How can a returning rider review, correct, or refresh their information?
  How do we handle a changed or inaccessible mailbox?
- Should event staff see current data or an event-specific snapshot? What
  retention, deletion, and emergency contact policies apply?

A single-use link emailed to the address on file is one option. The existing
[password recovery controller](../Controllers/PasswordReset.php) illustrates
a possible pattern. No profile link, password system, or email verification
policy has been selected for randonneurs.

## 11. Manual roster management

Keep [RosterCrud](../Controllers/RosterCrud.php) for organizers. Resolve an
existing randonneur or create a minimal record from public identity fields.
Use `manual` for new entries. Preserve the source on edits. Protect the
underlying identity, existing results, and waiver history when removing or
correcting a roster entry. Define how corrections affect historical names
now that the roster will no longer store its own copy.

## 12. CSV reconciliation

**Agreed.** Support both partial uploads and complete replacement lists.
Use mutually exclusive radio buttons and show a preview before committing.
The current [roster upload](../Controllers/EventsCrud.php) removes existing
non-finish rows before inserting the file. This can erase unrelated entries.

**Proposed modes.** The table describes existing riders absent from the file.
Retain the current protection for recorded finishes in every mode.

| Mode | Legacy | Manual | CSV | Online |
| --- | --- | --- | --- | --- |
| Merge (suggested default) | Keep | Keep | Keep | Keep |
| Replace previous CSV entries | Keep | Keep | Remove | Keep |
| Replace non-online entries | Remove | Remove | Remove | Keep |

Retain matching entries and their original methods, results, comments, and
waiver associations. New entries receive `csv`. Resolve or create minimal
randonneur identities without writing private fields. A full replacement
including online riders was discussed. Leave it out unless explicitly approved.

Validate the whole input before changing any roster. Show totals for additions,
retained and protected riders, removals, and final size. Identify proposed
removals by public name and number. Offer confirm and cancel. Recheck
authorization and detect roster changes since preview. Require a fresh
preview if the proposed changes differ. Apply changes transactionally.
Decide how to protect other recorded results, check-ins, and empty uploads.

## 13. Shared roster management and future API

**Agreed.** Put shared logic in a proposed `Libraries/RosterManager.php`.
Keep CSV parsing, HTTP requests, browser sessions, HTML, and eventual JSON
parsing outside this library. Pass in normalized rows, event context, an
authorized operation, and an explicit reconciliation mode.

Suggested operations are `validate()`, `preview()`, and `apply()`. Return
structured results that callers can render. Share identity resolution,
duplicate handling, provenance rules, and transactional writes with manual
entry and public registration where applicable. Preserve differences in
eligibility policy between public signup and externally managed rosters.

**Deferred until requested.** Do not build JSON routes, authentication,
payload formats, or an API client now. A future remote registration service
should be able to submit a complete list or incremental additions through
the same reconciliation logic.

## 14. Electronic waivers

**Open for discussion.** Read the [waiver architecture](waiver-system.md)
and [S3 archival plan](s3-archival-plan.md) before deciding how to integrate.
Preserve the external [waiver API contract](../README_WAIVER_API.md).

The local [WaiverContext::buildLocalContextData()](../Libraries/WaiverContext.php)
currently needs a roster row to obtain the participant name. Registration
would ideally establish waiver completion before publishing the roster row.
This dependency must be resolved. One possibility is to build the local
waiver context from a verified randonneur and a pending registration. A
separate registration table has not been approved.

For local RUSA events, `waiver.participant_id` has represented the RUSA
number as a string. External callers can supply other identifiers. Do not
substitute `randonneur.id` or reinterpret existing signed documents. Preserve
the immutable event and participant snapshots and protect session URLs.

[Waiver::finalize()](../Controllers/Waiver.php) currently stores the PDF and
metadata locally before conditionally completing a session. The S3 plan
would require verified archival of both objects and a recorded archive
before completion. That plan is pending. Use authoritative session status
for any completion check. A browser redirect or callback alone proves nothing.

Questions for the waiver discussion include applicability by region, paper
or minor rider alternatives, previously signed waivers, changes to event
time or template, and resume behavior after expiration. Decide what happens
when registration closes during signing, archival fails, or signing succeeds
but roster insertion fails. Preserve the signed record and support recovery
without duplicate registrations. Decide whether S3 is a launch prerequisite.

## 15. Compatibility checklist

- Inventory all uses of `rider_id`, including [Roster](../Models/Roster.php),
  [Checkin](../Models/Checkin.php), [EventProcessor](../Controllers/EventProcessor.php),
  roster CRUD, upload, vetting, results exports, and waiver creation.
- Keep external eBrevet rider numbers and existing check-ins consistent.
  Resolve non-RUSA external IDs before dropping any legacy identifier.
- Replace identity lookups that currently inner join `rusa`. A missing cache
  record must not hide a participant. Decide the source of country data for
  the foreign-rider flag in RUSA results when location is unavailable.
- Verify public rosters, rider counts, sign-in sheets, brevet cards, waiver
  paperwork, JSON feeds, and results against the same migrated events.
- Keep public names and results separate from private contact queries.
  Review [contact system conventions](README-contact.md) for organizer lookup.

## 16. Proposed implementation stages

1. Resolve the identifier mapping and migration exceptions. Discuss contact
   maintenance and waiver integration before finalizing the schema.
2. Prepare reviewed SQL, backups, rehearsal checks, and rollback steps.
   Coordinate the database migration separately from application edits.
3. Introduce the identity model and adapt roster readers, writers, and
   exports. Test historical results and non-RUSA events before retiring fields.
4. Implement shared roster management, manual entry, CSV preview and apply.
   Test replacement modes, rollback, and simultaneous edits.
5. Add organizer registration controls and build rider identification and
   eligibility checks with registration disabled by default.
6. Implement the agreed privacy and waiver workflows. Test end to end before
   enabling public signup. Update the privacy notice and organizer documentation.

## 17. Decisions before rollout

The highest priorities are the two open discussions in sections 10 and 14,
the non-RUSA identifier mapping, and review of unresolved historical identities.
Confirm CSV deletion policy, matching thresholds, and the public route before
implementation. Defer JSON API work until requested.

Test at minimum a last-minute RUSA join, recent renewal, expiry before finish,
ambiguous and conflicting names, duplicate simultaneous requests, unavailable
events, cross-region privacy, mixed-source CSV replacement, and an interrupted
waiver. No migration or deployment is authorized by this document.
