# Bicycle CAPTCHA for CodeIgniter 3

Add a “Select all bicycles” challenge to a standard HTML POST form. The
library renders the controls, keeps the answer in the session and checks
the submitted selections.

To install, place `Bicycle_captcha.php` in your CodeIgniter application's
`libraries/` directory (normally `application/libraries/`). Existing forms
stay unchanged until you add the challenge to them.

## Example implementation

The [contact form example](./bicycle-captcha-example/) provides two public
forms with separate CAPTCHA scopes. The controller selects the recipient
on the server. The visitor's email goes in Reply-To.

1. Install the library and dependencies described below. Copy these files
   into the corresponding directories under your application's `application/`
   directory, removing only the trailing `.example`. If you already have a
   contact controller or views, merge the relevant code instead of overwriting them.
   - [controllers/Contact.php.example](./bicycle-captcha-example/controllers/Contact.php.example)
   - [config/contact.php.example](./bicycle-captcha-example/config/contact.php.example)
   - [views/contact_form.php.example](./bicycle-captcha-example/views/contact_form.php.example)
   - [views/contact_success.php.example](./bicycle-captcha-example/views/contact_success.php.example)
2. In the installed `config/contact.php`, replace the example organization,
   sender and recipients. Set `icon_css` to your Font Awesome stylesheet path
   relative to the site's base URL. Keep real addresses and credentials out
   of the public example files.
3. Configure CI's Email library in your application for your mail transport.
   Use a test mailbox or mail catcher during setup. The example uses
   `form_open()` to include CI's CSRF token when protection is enabled.
4. Visit `index.php/contact` and `index.php/contact/webmaster` under your
   site URL, omitting `index.php/` if URL rewriting is enabled. Verify that
   each message goes to the configured recipient. A successful send means
   the mail transport accepted the message. If sending fails, the form
   retains the visitor's entries and displays a fresh challenge.

## Dependencies

- CodeIgniter 3 with the Input and Session libraries. Configure a working
  session driver and cookies. The component loads Session itself.
- PHP 7.0 or later for `random_bytes()` and `random_int()`. Use a PHP version
  compatible with your CI installation.
- CI Form Validation with named callable rules for the `set_rules()` integration.
  Direct verification works without Form Validation.
- Font Awesome Free 5 solid icons or compatible styles and fonts.
  The required icons are bicycle, car, truck, plane, rocket,
  taxi and space-shuttle, all using the `fas fa-…` classes.

No other packages or services are needed. CI4 uses different
library and session APIs and would need an adapter.

If your page layout already loads compatible icons, no asset changes are
needed. Otherwise, include the Font Awesome stylesheet in the page head
using your application's usual asset management process. If you host the
fonts yourself, preserve the relative paths between the stylesheet and
the web fonts and include the distribution's license.

Check that all icons appear before enabling validation. The library loads
no stylesheets. Optional styling can target `fieldset.capbike`,
`.capbike label` and `.capbike .verror`.

## Using CI Form Validation

In the controller, load the component before sending any output so CI can
open the session. Register the rule on POST before calling `run()`.

```php
public function inquiry()
{
    $this->load->helper(['form', 'url']);
    $this->load->library('form_validation');
    $this->load->library('bicycle_captcha', ['scope' => 'inquiry']);

    if ($this->input->method() === 'post') {
        $this->form_validation->set_rules('message', 'Message', 'trim|required');
        $this->bicycle_captcha->set_rules();

        if ($this->form_validation->run()) {
            // Process the validated message here, then show confirmation.
            $this->load->view('inquiry_success');
            return;
        }
    }

    $this->load->view('inquiry');
}
```

In `application/views/inquiry.php`, use the host layout for the page header
and footer. The empty form action posts back to the current URL.

```php
<?= form_open() ?>
    <label for="message">Message</label>
    <?= form_error('message') ?>
    <textarea id="message" name="message"><?= set_value('message') ?></textarea>

    <?= $this->bicycle_captcha->render() ?>
    <button type="submit">Send</button>
<?= form_close() ?>
```

Render once inside each form. The returned HTML includes the legend, any
CAPTCHA error, the hidden ID and labeled checkboxes. A global
`validation_errors()` summary will also include the CAPTCHA error.
No controller callback is needed.

## Direct verification

For a controller with its own validation flow, load the library as above and
call `verify()` once on POST. It reads CI Input directly. Choose one validation
path per submission because verification consumes the challenge.

```php
if ($this->input->method() === 'post' && $this->bicycle_captcha->verify()) {
    // Continue with the application's other checks.
}
```

On failure, redisplay the form using `render()` in the same request.
`error()` returns the last error as plain text, or an empty string after
success. Escape it if displaying it separately in HTML.

## Options

Pass an associative array as the second argument to
`$this->load->library('bicycle_captcha', $options)` on the first load.
Use the same settings on display and submission.

| Option | Default | Meaning |
| --- | --- | --- |
| `count` | 8 | Integer from 2 to 64 icons |
| `probability` | 50 | Integer percentage from 0 to 100 for each unreserved position |
| `expiration` | 1800 | Positive integer lifetime in seconds |
| `scope` | `default` | Server-chosen form identifier |
| `label` | Select all bicycles | Fieldset legend |
| `error` | Please select all the bicycles and only the bicycles. | Message for any failed check |

Use nonempty plain strings for the last three options. Invalid values raise
`InvalidArgumentException`. Assign different scopes to unrelated endpoints
to prevent accepting a challenge issued for another form. CI reuses an
already loaded library instance within a request.

## How it works

1. Each `render()` creates a random 128-bit ID. Two distinct random positions
   guarantee at least one bicycle and one other vehicle. The remaining
   positions use the configured probability.
2. The library stores the expected checkbox values, scope and expiry under
   the session key `bicycle_captcha`, indexed by ID. Separate tabs can submit
   independently. Rendering drops expired entries and retains the newest
   20 challenges across all scopes.
3. The browser posts `bicycle_captcha_id` and `bicycle_captcha_picks[]`.
   Reserve these names for the library. CI validates arrays element by
   element, so the named rule runs on the scalar ID and reads the complete
   selection from POST. Use standard form POST data with this integration.
4. Verification requires a live ID in the same session and scope. It consumes
   that challenge before comparing selections. Order is irrelevant. Missing,
   extra, duplicate or malformed selections fail. Expired, unknown and
   previously used IDs fail too.
5. Redisplay a fresh challenge after any validation failure, even if only
   another field failed. Keep pages containing challenges out of page caches.

This is a lightweight filter for automated submissions. Icon classes and
accessible labels identify the vehicles in the HTML, so software can infer
the answers. Keep CSRF protection, application validation and any rate
limits in place.

## Integration checks

- Submit exactly the bicycles, then try omitting one or selecting a car.
- Submit with no selections and confirm a fresh challenge and error appear.
- Fail another required field and retry with the newly displayed challenge.
- Open two tabs and submit each independently. Replaying either POST should fail.
- Check the expired-session path and confirm the form can be retried.
