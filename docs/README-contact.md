# Contact forms on Randonneuring.org

Each public contact URL identifies a role, region, or event. The server looks up
one recipient in the member database. Visitors see the person's name and the
context of the inquiry. The form never exposes the recipient's email address or
asks the sender to choose among administrators.

## Which form to link to

| Destination | Public URL | How the recipient is chosen |
| --- | --- | --- |
| General inquiries | `/contact` or `/contact/general` | User assigned to the `general` role |
| Other site roles | `/contact/webmaster`, `/contact/wizard`, `/contact/ebrevet` | User assigned to the matching role key |
| Region | `/contact/region/905051` | Primary contact for that ACP region code |
| Event | `/contact/event/905051-591` | Designated organizer, or the event's regional primary contact if unassigned |

Use the full public event code, including the region and hyphen. Link to the
event form even when the regional contact handles the event. This preserves
the event title, code, navigation, and email subject context. The same URL
will reach a newly assigned organizer without changing the link.

The forms are public. The hamburger menu shows the general role title after
login. The About page also offers a public link to the maintainers. The
regional events and event information pages use the CONTACT tab.

## Assigning contacts

### Site roles

The [role model](../Models/Role.php) looks up `role.role` and follows
`role.user_id` to `user.id`. Superusers can open **Settings → Roles**
(`/settings/roles`) to manage these assignments. The contact selector lists
users across all regions by name and email. A first name, last name and
valid email address are required. A phone number is optional for role contacts.
Choose **&lt;not set&gt;** to clear the assignment without deleting the role.

Keep the role key stable because it forms part of the public URL. Change
`title` and `description` to update the public wording. The form prefixes
the title with “Contact”. The keys `region` and `event` are reserved for
the other two kinds of destination.

A user may hold several roles. Assigning a role grants no administrative
privileges, and superuser status does not make someone a recipient. If the
assigned user is deleted, the foreign key sets `role.user_id` to NULL.
The form is unavailable until someone is assigned. There is no fallback to
another role.

### Regional primary contacts

Open **Regional Users** (`/profile`), find the region's primary contact
selector, choose an eligible administrator, and save. Regional administrators
manage their own regions. Superusers can manage all regions. The selector
shows names and email addresses to distinguish people with the same name.
Disabled choices explain what information needs correction.

An [RBA membership](../Models/Rba.php) grants administrative access to a
region. Only the membership with `rba.contact_enable = 1` receives its public
inquiries. Keeping this flag on the membership lets a person administer
several regions and serve as contact for only some of them.

[Public registration](../Controllers/Home.php) designates the first
administrator when they claim an unstaffed region. Adding another administrator
through Regional Users leaves the designation alone. A sole administrator
does not become the fallback automatically at lookup time.

The generated `contact_marker` and unique `one_contact_per_region` index
allow **at most one** primary contact. They allow zero. The save handler
locks the region's memberships, checks authorization and eligibility again,
and rejects a stale selection if another administrator changed the primary
in the meantime. Existing incomplete assignments remain visible until
corrected or replaced.

### Event organizers

In **My Events**, use **Organizer** on Add, Edit, or Clone. Single-region
administrators get their region automatically. For other administrators,
changing the region reloads its candidates and resets the selection to
regional fallback.

| Selection | Stored in `event.organizer_id` | If the regional primary changes |
| --- | --- | --- |
| Regional Contact | NULL | The event follows the new primary |
| A named regional administrator | That user's ID | The event keeps the named organizer |

These choices have different effects even when they show the same person.
The grid italicizes inherited names. The Read action shows the resolved
name, email, and phone. Edit and Clone preserve the original selection
unless the region changes.

[Event::getOrganizer()](../Models/Event.php) uses regional fallback **only
when the ID is NULL**. An incomplete designated organizer must be corrected
or replaced. Silently switching people could send riders to the wrong
emergency contact. Deleting a designated user sets the ID to NULL through
the foreign key. Removing the regional primary can leave fallback events
without a contact. No other administrator is selected arbitrarily.

One organizer per event keeps responsibility clear and makes a separate
organizer table unnecessary. The same person handles public inquiries and
serves as the emergency contact on rider paperwork.

## Eligibility, paperwork, and eBrevet

[User::contactErrors() and User::isValidContact()](../Models/User.php)
check first and last name, email syntax, and phone format. Phone numbers
accept common international formats with 7–15 digits, excluding an optional
international dialing prefix of `00`. The check rejects obvious placeholders
but cannot establish reachability. Regional membership is checked separately.

- **Email delivery** requires a resolved user with a valid email address.
  A missing phone alone does not prevent someone from receiving inquiries.
- **New regional selections and event saves** require complete contact
  details. [EventGroceryCrud](../Libraries/EventGroceryCrud.php) checks the
  selected region and membership on the server, including for clones.
- **Paperwork** uses [EventProcessor](../Controllers/EventProcessor.php) to
  supply `organizer_name` and `organizer_phone` to the cuesheet and brevet
  card generators. Incomplete contact information blocks generation and
  cuesheet publication. The legacy `event.emergency_contact` and
  `event.emergency_phone` columns remain in the [schema](schema.sql) for
  reference. The forms and output generators ignore them.
- **eBrevet** uses those same two output keys. [EventLister](../Controllers/EventLister.php)
  excludes hidden and canceled events, including combined statuses, and
  events with a zero or NULL cue version. Suspension alone does not hide an
  event. Missing contact details produce a warning and `UNKNOWN` for missing
  values. They do not remove an otherwise eligible event from the feed.

After changing an organizer, regional primary, name, or phone, check the
published paperwork for affected rides. Existing PDF and CSV files retain
their old contents until republished. Contact changes alone may not trigger
a stale-paperwork warning.

## Request handling and troubleshooting

1. [Routes](../Config/Routes.php) send GET and POST requests to
   [Contact::index()](../Controllers/Contact.php).
   [ContactRecipient](../Libraries/ContactRecipient.php) resolves the
   destination on both requests. Unknown destinations, mismatched event
   codes, missing assignments, and unusable recipient email addresses
   return HTTP 404. Check the assignment before investigating mail delivery.
2. The [form](../Views/contact_form.php) and [confirmation](../Views/contact_success.php)
   share the site's default styling. Region and event forms support regional
   layout overrides and retain the [navigation tabs](../Views/tab_bar.php).
   Signed-in users get their sender name and email prefilled.
3. POST requires a CSRF token, valid sender fields, and a session-bound
   [bicycle CAPTCHA](../Libraries/Bicycle_captcha.php). The challenge is
   scoped to the destination and recipient. If the recipient changes while
   a form is open, reload the form and solve the new challenge. The IP
   throttle applies after validation and CAPTCHA success. Failed CAPTCHA
   attempts do not consume that allowance.
4. CodeIgniter sends plain text from `noreply@randonneuring.org` with the
   sender's address in Reply-To and a destination prefix on the subject.
   Success redirects to confirmation. A transport failure returns HTTP 503.
   If confirmation appears but mail never arrives, check the recipient
   address and the mail server's queue and delivery logs. Local acceptance
   does not guarantee delivery.
