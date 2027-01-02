# Event registration TODO

Use this checklist to track open questions alongside the
[event registration plan](event-registration-plan.md). Record decisions in
the plan and check off each item when resolved. The first four topics are
in the recommended discussion order because they may affect the schema.

## Priority discussions

### 1. Randonneur name corrections

- [ ] Define how to correct spelling and handle legitimate name changes.
- [ ] Decide how to reconcile changes in authoritative RUSA records.
- [ ] Determine who can correct a regional identity and how to record the change.
- [ ] Decide how corrections affect names displayed in historical results.

### 2. Private contact information maintenance

- [ ] Identify required and optional fields, including emergency contact details.
- [ ] Define when information is saved and how incomplete records are completed safely.
- [ ] Decide how returning riders can review and update information without exposing it during signup.
- [ ] Evaluate passwordless management links and recovery when the stored email address is inaccessible.
- [ ] Decide how riders will be reminded to keep emergency contacts current.

### 3. Privacy and consent

- [ ] Specify what the organizer and regional administrators may see for an online registration.
- [ ] Choose the consent wording and decide what evidence of consent to retain.
- [ ] Address impersonation through public signup before releasing cached contact information.
- [ ] Define how long access lasts, how long data is retained, and whether past events see later edits.
- [ ] Document the agreed practices in `PRIVACY.txt`.

### 4. Electronic waiver integration

Review the [waiver system](waiver-system.md) and [S3 archival plan](s3-archival-plan.md).

- [ ] Resolve how to start a waiver before publishing the rider on the roster.
- [ ] Decide whether pending signups need a separate `registration` table.
- [ ] Define handling of previously signed waivers, abandoned attempts, retries, cancellations, and expired sessions.
- [ ] Decide what happens if registration closes during signing or roster insertion fails after signing.
- [ ] Address paper waivers, minors, and changes to event details or waiver templates.
- [ ] Decide whether verified S3 archival is required before registration launches.

## Migration and implementation decisions

### 5. Historical data migration

- [ ] Plan the initial population of `randonneur` from existing rosters and membership records.
- [ ] Review missing names, conflicting identities, reused codes, and zero-valued rider IDs.
- [ ] Plan the conversion of `roster` to InnoDB and migration to `randonneur_id`.
- [x] Agree on linking each check-in to one [roster entry](event-registration-plan.md#check-ins-belong-to-roster-entries) with `ON DELETE RESTRICT`. This design decision awaits implementation.
- [ ] Reconcile orphaned check-ins and verify the mapping from legacy event/rider pairs before dropping the old columns.
- [ ] Migrate check-in readers and writers, enforce unique `(roster_id, control_number)`, and test single and bulk deletion safeguards.
- [ ] Define backup, rollback, and verification steps to preserve results and check-ins.

### 6. Online rider identification

- [ ] Set matching thresholds for typos, nicknames, spelling variations, and conflicting inputs.
- [ ] Define candidate ranking and the limit for interactive disambiguation.
- [ ] Decide how to handle live RUSA API failures, including recent joins and renewals.

### 7. CSV roster reconciliation

- [x] Finalize the [three modes](event-registration-plan.md#preview-and-reconciliation). **Merge with existing roster** is the default.
- [x] Protect online registrations and riders with any event check-in or recorded result in every mode.
- [x] Reject empty and header-only uploads. Keep deliberate roster clearing separate.

Remaining implementation and tests

- [ ] Implement all three modes and test the default, protected entries (including preriders), and empty-file rejection.
- [ ] Implement the [section 12 error report](event-registration-plan.md#validation-error-report) with row numbers, IDs, both surnames when available, and all detected reasons. Test that any error blocks preview and saves nothing.
- [ ] Implement preview, confirm, and cancel in every mode. Test that changes since preview require fresh confirmation.

### 8. International rider ID compatibility

- [ ] Define allowed characters, case sensitivity, and maximum code length for regional identifiers.
- [ ] Resolve eBrevet compatibility before recommending alphanumeric or zero-padded frame numbers. The [app settings](https://github.com/ctnadovich/ebrevet/blob/main/lib/app_settings.dart) validate Rider ID as numeric, while [reports](https://github.com/ctnadovich/ebrevet/blob/main/lib/report.dart) carry a string. [PostCheckin](../Controllers/PostCheckin.php) checks for a nonempty ID, but both `checkin.rider_id` and `roster.rider_id` are currently integers.
- [ ] Regression-test the existing eBrevet roster requirement after migration. Reject unlisted riders before any writes, including prerides and finish-only reports.
- [ ] Test the full path from app settings and printed start codes through upload, check-in lookup, and results. Verify that `017`, `17`, and `SPRING2027-017` remain distinct where supported. Decide how to handle older clients.
- [ ] Check compatibility with waivers, CSV, and results exports.
- [ ] Test preservation of leading zeros and separation of identical codes issued by different authorities.

### 9. Registration lifecycle

- [ ] Decide whether to send confirmation emails and what to include.
- [ ] Define withdrawals, cancellations, and re-registration.
- [ ] Decide whether to support capacity limits and waiting lists.
- [ ] Define handling of event rescheduling and existing registrations.

### 10. Public registration interface

- [ ] Confirm the public URL and placement of links on event and regional pages.
- [ ] Specify regional styling, navigation, and confirmation pages.
- [ ] Define registration status and error messages, including unavailable events.

### 11. Event-specific registration questions

Discuss the [expected need for event-specific questions](event-registration-plan.md#event-specific-registration-questions) before finalizing the schema.

- [ ] Decide how organizers configure questions such as T-shirt size and meal preference, including choices and required answers.
- [ ] Determine when first-time and returning riders answer questions and how they can revise answers.
- [ ] Decide how to store answers per registration and handle withdrawals, re-registration, and retention.
- [ ] Define access to individual answers and how organizers obtain totals for ordering.

### 12. Registration fees and payments

- [ ] Decide later whether the site should handle payments at all. Leave payment flows out of the current design discussion.

## Deliberately deferred

- JSON roster management API until requested. Keep reconciliation logic reusable.
- Public online registration for non-RUSA organizations.
- Additional national membership verification models.
