# Event registration plan

Design handoff, January 1, 2027. This project is in planning. The proposed schema
and registration flow have not been implemented.

The goal is a public page where a rider can register for a RUSA event,
complete the applicable waiver, and appear once on the roster. Regions that
manage registration elsewhere must still be able to maintain their rosters
manually or by CSV.

**Open discussions.** Decide how to correct established rider names
([section 5](#5-persistent-randonneur-identity)), how riders maintain private
contact information ([section 10](#10-contact-information-maintenance)) and how
registration integrates with electronic waivers
([section 14](#14-electronic-waivers)).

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

**Agreed.** Public self-registration is limited to RUSA events. There is no
universal rider number across countries. Defer public signup for non-RUSA
events and preserve their manual and CSV roster workflows.

**Agreed eligibility test.** Follow roster vetting and check the organizing
region with `hasOption($club_acp_code, 'rusa')`. All events under the
Randonneurs USA umbrella require RUSA membership, whether sanctioned by
ACP, RM, or RUSA. The `event.sanction` field affects printing formats and
time calculations. It plays no part in identifying riders or determining
which membership system applies.

**Proposed UI.** Hide the enable switch for ineligible events. Enforce the
regional restriction on the server, including direct requests.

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

**Agreed.** Label the public identifier field **RUSA Number** (or **RUSA #**
where space is limited). Require it along with first name, last name, and the
existing [Bicycle CAPTCHA](../Libraries/Bicycle_captcha.php). It identifies
`rusa.rusa_id`, never the internal `randonneur.id`. Validate the submitted
text before numeric conversion. Accept only ASCII decimal digits representing
1 through 999999 with no leading zeros (PHP pattern `/\A[1-9][0-9]{0,5}\z/`).
This syntax rule applies to RUSA numbers only.

City, state, and country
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

**Open for online signup.** Define acceptable typos, nicknames, and the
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

### Two identifier scopes

**Agreed.** The external identity is the pair `(id_authority, rider_id)`.
Enforce a composite unique key on those two non-null columns. Derive the
authority from the event's organizing region on the server.

| Scope | Authority | Who ensures consistent assignment |
| --- | --- | --- |
| National | `RUSA` for every region with the `rusa` option | Randonneurs USA assigns one membership number across all its regions. |
| Regional | `REGION-<region.id>` for each other region | The region assigns codes consistently across all its events. |

Store the external code as text. For RUSA, store the canonical decimal
membership number in `randonneur.rider_id`. A separate `randonneur.rusa_id`
would duplicate it. For regional codes, preserve leading zeros and allow
alphanumeric identifiers. The exact visible ASCII character set and
case-sensitivity of codes are open. Treat codes as strings throughout import,
lookup, and export.

Only RUSA currently provides national membership checks and public signup.
Another national organization could later supply its own syntax, cache,
and eligibility rules. For regional identities, collect only the code and
name. Do not collect private contact information or run RUSA vetting.

### Identifier conflicts in manual entry and CSV uploads

For a regional authority, apply these rules across all its events, including
when an entry has since been removed from an event roster. For CSV uploads,
a name match in this table means a surname match under section 12. A
different first name alone cannot trigger a conflict.

| Submitted identity | Action |
| --- | --- |
| New code within this authority | Create a minimal randonneur, even if another code has the same name. |
| Existing code and matching name | Reuse the existing randonneur. |
| Existing code and conflicting name | Reject the manual entry or entire upload before changing the roster. Report the code and conflict. |
| Same code in a different authority | Resolve independently. Never link people across authorities by code or name alone. |

For example, after a region assigns `XYZ123` to John Doe, it cannot assign
`XYZ123` to Jane Smith in a later event. John Doe under `ABC123` is a
separate record. There is no reliable way to infer that the two Johns are
the same person.

**Organizer guidance for the upload form and documentation.** A rider code
must always refer to the same cyclist within your region. If you reuse frame
numbers, prefix each number with a unique event code, for example
`SPRING2027-017`. Each new code creates an independent identity, so results
under different codes will not be combined automatically. There is no
event-only identifier scope.

### Canonical names

**Agreed.** Trim leading and trailing whitespace. Preserve the authority's
capitalization, punctuation, internal spaces, and international characters
for storage and display. Normalize only for comparison.

| Source of identity | Canonical first and last names |
| --- | --- |
| RUSA | Use the verified RUSA record, including a live lookup for a new member. |
| New regional code | The first accepted submission establishes both names. An omitted first name stays blank. |
| Existing regional code | Keep the names already stored in `randonneur`, even if the new file supplies a previously omitted first name. |

Tell regional organizers on the upload form and in the documentation that
the first upload establishes the recorded name, including capitalization.
Recommend supplying a first name when known. Subsequent uploads cannot
correct or complete an established name.

**Open for discussion.** Decide how to authorize spelling corrections and
genuine name changes, reconcile later changes in RUSA records, and handle
the effect on historical results.

**Proposed field groups**

| Purpose | Columns |
| --- | --- |
| Internal identity | `id` primary key |
| External identity | `id_authority VARCHAR(64)`, `rider_id VARCHAR(64)`, unique as a pair |
| Name | `first_name`, `last_name` |
| Private contact | `email`, `phone` |
| Mailing address | `address`, `city`, `state_id`, `postal_code`, `country_id` |
| Emergency contact | `emergency_contact`, `emergency_phone` |
| Record history | `created`, `last_changed` |

Use nullable, indexed integer references to `state.id` and `country.id`.
Follow the regional editor's lookup convention. Both lookup tables currently
use MyISAM, so validate these references in the application. The state list
covers US states and DC and includes an XX (Not USA) entry. Handling other
countries' provinces remains an address design question.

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
`first_name`, `last_name`, and `rider_id` from the roster after migration
and verification. Obtain all three through `randonneur_id`. Never silently
reinterpret old external codes as auto-incremented IDs.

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

### Check-ins belong to roster entries

**Agreed.** Replace `checkin.event_id` and `checkin.rider_id` with a single
non-null `checkin.roster_id` referencing `roster.id` with `ON DELETE RESTRICT`.
Enforce uniqueness on `(roster_id, control_number)`. A roster entry cannot
be deleted while any check-in references it. Preserve the existing roster
row ID when reconciling CSV entries.

Keep the eBrevet JSON fields unchanged. Resolve the public event code and
the rider code under that event's authority to an existing roster entry.
Use its internal ID for check-ins. Reject an unmatched report before writing
anything. Retrieve event and rider information through the roster. Waivers
retain their independent participant and event snapshots.

## 7. Historical migration

**Proposed sequence.** Prepare a report and review exceptions before changing
the production schema. Preserve a recoverable copy of the original data.

1. Inventory roster entries by region and numbering system. Partition RUSA
   and non-RUSA entries before interpreting rider numbers.
2. For RUSA entries, create one minimal record per distinct RUSA number found
   on rosters. Prefer the cached membership name, then a usable roster name
   from this or another event for the same verified number. Flag conflicting
   or missing identities. Do not import the entire membership cache.
3. Map non-RUSA codes within each regional authority. Flag conflicting
   names, possible frame number reuse, and codes whose original formatting
   was lost in integer storage. Review zero IDs separately, especially for
   RUSA. Never combine unknown riders into a single identity.
4. Backfill `randonneur_id` and mark existing roster rows `legacy`. Leave
   unknown contact details empty. Review unresolved rows individually.
5. Before retiring either legacy ID, backfill `checkin.roster_id` by matching
   the original `(event_id, rider_id)` pair to `roster.id`. Report orphaned
   check-ins and review them individually. Preserve unresolved records until
   a disposition is agreed. Verify every mapped control before enforcing
   the non-null foreign key and replacing the old indexes.
6. Compare original and migrated counts by event, results, elapsed times,
   check-ins, and exports. Check for duplicates and lost or unmatched IDs.
7. Switch all readers and writers together or use a staged compatibility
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

### Event-specific registration questions

**Expected need, open for discussion.** Organizers may need a T-shirt size,
meal preference, or other information for a particular ride. A returning
rider with complete contact information should still see the questions
for that event. Keep these answers separate from reusable contact details
in `randonneur`. A meal choice for one ride should not carry over to another.

Discuss how organizers define questions and choices, which answers are
required, when riders can revise them, and how organizers retrieve responses
or totals for ordering. Decide who can see individual answers and when to
delete them. Consider how to associate answers with a registration before
settling the schema, including what happens if a rider withdraws.

**Payments remain undecided.** Event-specific questions can be useful
whether or not the site ever handles payments. Payment flows are outside
the current design discussion.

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

Reject manual deletion of a roster entry with any check-ins and explain
why. For bulk deletion, preflight the entire selection and identify protected
riders before deleting anything. Use a transaction to prevent partial deletion.

## 12. CSV reconciliation

**Agreed.** Support both partial uploads and complete replacement lists.
Use mutually exclusive radio buttons and show a preview before committing.
The current [roster upload](../Controllers/EventsCrud.php) removes existing
non-finish rows before inserting the file. This can erase unrelated entries.

### CSV identity checks

**Agreed for both national and regional uploads.** Require a rider ID and
a nonblank last name on every row. First name is optional even for a new
regional rider. Ignore first names when matching. Public self-registration
still requires both names for disambiguation and abuse prevention.

1. Resolve the exact rider ID within the event's identification authority.
   Reject duplicate IDs in the file. Never search for a similar ID or
   substitute a different rider based on a name.
2. Use the surname as an error check. For RUSA, retain the existing
   membership and surname vetting. For an established regional code,
   compare against the recorded surname using the same
   [Rusa::last_name_mismatchq()](../Models/Rusa.php) algorithm. A new
   regional code has no prior surname to compare against.
3. For comparison only, lowercase both surnames and strip everything
   except ASCII letters a through z. Reject if either comparison string
   is empty or the Levenshtein distance exceeds one. This existing rule
   rejects even identical surnames containing no ASCII letters. No new
   transliteration scheme is planned.
4. On acceptance, use the canonical names from section 5. For example,
   if ID 1234 belongs to Robert SMITH, a CSV row containing Bob SMYTH
   passes the surname check and the recorded name remains Robert SMITH.
5. Accumulate errors across the file and identify affected records and
   rider IDs. One surname mismatch rejects the entire upload in every
   mode. Leave the roster and randonneur records unchanged. The organizer
   corrects the file and uploads it again. No override, recovery dialog,
   or interactive disambiguation is offered for CSV uploads.

### Validation error report

**Agreed.** Any validation error stops the entire import before the preview.
Report all detectable errors in one pass so the organizer can correct the
file in one edit. Show file-level problems such as missing columns separately.
For each failed record, show the CSV row number (header is row 1), rider ID,
submitted surname, authoritative surname when available, and each reason
the row failed. Preserve the original spelling of both names side by side,
as Sarah requested in [issue #64](https://github.com/ctnadovich/randowizard/issues/64).
Use the RUSA name for national IDs and the existing regional name for regional
IDs. Never display private contact details.

Example for a RUSA upload with a June 5, 2027 finish cutoff, using fictional data.

| CSV row | Rider ID | Submitted surname | RUSA surname | Reason |
| --- | --- | --- | --- | --- |
| 4 | 12345 | Smith Jr. | Smith | Surnames differ by more than one edit after normalization. Check the number and surname. |
| 8 | 23456 | Jones | Brown | Surname mismatch. Membership also expires May 31, 2027, before the event finish cutoff. |
| 11 | 34567 | Patel | — | No RUSA member found for this number. |
| 15 | 45678 | Chen | Chen | Duplicate rider ID, first submitted on row 6. |

Distinguish missing or malformed IDs, missing surnames, names with no letters
left after normalization, and membership lookup outages. If eligibility
could not be checked, tell the organizer to retry. Do not infer a membership
failure from an unavailable service. Do not guess which spelling is correct
or why two names differ.

End the report with an explicit statement that no changes were saved.
Require a corrected upload or retry. There is no option to approve a
mismatch or import only the valid rows.

### Preview and reconciliation

**Agreed.** Only a successfully validated file proceeds to the preview.
Require explicit confirmation in every mode, including merge. Canceling
leaves the roster and randonneur records unchanged.

**Agreed modes.** Preselect **Merge with existing roster**. Replacement
requires an explicit selection. Reject empty files and files containing
only headers or blank lines. Deliberate roster clearing is a separate
administrative operation.

Every mode preserves online registrations and any rider with a check-in
or recorded result for this event, including preride check-ins, finishes,
active status, DNS, DNF, and all DNQ outcomes. These protections override
the table below, which applies to riders absent from the uploaded file.

| Mode | Legacy | Manual | CSV | Online |
| --- | --- | --- | --- | --- |
| Merge with existing roster (default) | Keep | Keep | Keep | Keep |
| Replace previous CSV entries | Keep | Keep | Remove | Keep |
| Replace all non-online entries | Remove | Remove | Remove | Keep |

Retain matching entries and their original methods, results, comments, and
waiver associations. New entries receive `csv`. Resolve or create minimal
randonneur identities without writing private fields.

Validate the whole input before changing any roster. Show totals for additions,
retained and protected riders, removals, and final size. Identify proposed
removals by public name and number. Offer confirm and cancel. Recheck
authorization and detect roster changes since preview. Require a fresh
preview if the proposed changes differ. Apply changes transactionally.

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

- Preserve the existing eBrevet requirement in [PostCheckin](../Controllers/PostCheckin.php).
  A rider must already be on the specific event roster before any control or
  result is saved. An upload cannot create a roster entry, confer consent,
  or replace a recorded finish. Keep this check when resolving external
  rider codes to internal randonneur IDs.
- Inventory all uses of `rider_id`, including [Roster](../Models/Roster.php),
  [Checkin](../Models/Checkin.php), [EventProcessor](../Controllers/EventProcessor.php),
  roster CRUD, upload, vetting, results exports, and waiver creation.
- Keep external eBrevet rider numbers and existing check-ins consistent.
  Audit check-in lookups by `roster_id`, numeric CSV validation, and
  waiver character restrictions before promising support for arbitrary
  regional codes. Preserve the external code at each interface.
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

The highest priorities are the open discussions in sections 5, 10, and 14
and review of unresolved historical identities.
Confirm online matching thresholds and the public
route before implementation. Defer JSON API work until requested.

Test at minimum a last-minute RUSA join, recent renewal, expiry before finish,
ambiguous and conflicting names, duplicate simultaneous requests, unavailable
events, direct signup attempts for non-RUSA events, cross-region privacy,
mixed-source CSV replacement, and an interrupted waiver. Test regional code
reuse across events, cross-region collisions, and leading zeros. No migration or deployment is authorized by this document.
