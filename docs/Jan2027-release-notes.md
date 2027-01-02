# Randonneuring.org release notes — January 2027

## Before your next event

1. Open **My Profile** and check your phone number. Open **Regional Users**
   to review missing numbers and confirm your region’s primary contact.
2. Open **My Events** and check the organizer for each upcoming event.
   Review the emergency name and phone on your cuesheets and brevet cards.
   Regenerate and republish paperwork if it needs correction.
3. Add all eBrevet riders to the roster before they ride, including preriders.
   Check that each rider’s ID matches the one in the app.

## eBrevet check-ins and finish reports require a roster entry

Randonneuring.org now rejects an eBrevet check-in or finish report unless
the rider is already on that event’s roster. Neither type of report can
add a rider to the roster or overwrite a recorded finish or elapsed time.

If you see **RIDER NOT ON EVENT ROSTER**, check the event and Rider ID in
the app. Ask the organizer to add or correct the roster entry before retrying.
Organizers can use manual entry or upload a complete CSV roster. A CSV upload
can replace existing entries, so include everyone who should remain on the
roster. See the [eBrevet FAQ](https://randonneuring.org/about/ebrevet_faq).

The eBrevet event lists now exclude hidden or canceled events, including
events with multiple status flags, and events without a positive cue version.
Suspended events can remain visible.

## Organizer and regional contact information

- Adding, cloning, or editing a user requires a valid email address and
  phone number. **Regional Users** shows phone numbers and warns about
  missing ones. **My Profile** opens your own record.
- Each region can designate one primary contact in **Regional Users**.
  The selector shows names and email addresses to distinguish people with
  the same name. Incomplete contacts are unavailable for selection.
  The first administrator who claims an unstaffed region through public
  signup becomes its primary contact.
- Each event can name one regional administrator as organizer or use
  **Regional Contact**. The latter follows changes to the regional primary.
  An italicized organizer in the event list indicates this fallback.
- The resolved organizer supplies the emergency contact name and phone
  for paperwork and eBrevet. Correct incomplete contacts before saving or
  cloning events or generating paperwork. Previously distributed copies
  do not update automatically.
- The event editor automatically selects the region for single-region
  administrators. Administrators managing multiple regions see region names.

## Public contact forms

The **CONTACT** tab on regional event lists and individual event pages lets
riders send a message without seeing the recipient’s email address. You can
also share a direct link using your region’s ACP code or the full event code.

| Destination | Example |
| --- | --- |
| Regional primary contact | `https://randonneuring.org/contact/region/905051` |
| Event organizer or regional fallback | `https://randonneuring.org/contact/event/905051-591` |

Forms use the bicycle CAPTCHA and limit message frequency. Replies go to
the sender’s supplied address. Replying from your mailbox normally reveals
your address to the sender.

The About page links to the maintainers and CueWizard support. The general
contact link also appears in the menu after login. See the
[contact guide](README-contact.md) for assignment and troubleshooting details.

## Account recovery and privacy

Use [Forgot your password?](https://randonneuring.org/forgot_password) on
the login page with your login email, regional ACP club code, and bicycle
CAPTCHA. For eligible regional administrators, the newest emailed link
works once and expires after 30 minutes. Resetting a password invalidates
previous logins. Superuser recovery is handled separately.

The webmaster receives a request notice without the reset link and a blind
copy of the successful reset confirmation. The updated
[privacy notice](https://randonneuring.org/PRIVACY.txt) also covers
administrative email, public emergency contact details, contact forms,
and publication of rider check-ins and results.

## Superuser tools

- The Settings gear opens **Roles** for site contact assignments and
  **Contact Users** for copying email lists of all users or primary regional
  contacts. Use Bcc when mailing a list.
- Region filters, search, sorting, and pagination have been updated.
  The RBA column shows the primary contact or **NOT SET**. The SU shortcut
  selects the primary contact or an available regional administrator.

## Still in planning

Public rider self-registration, persistent randonneur profiles, and new
CSV merge and replacement options are design work for a future release.
