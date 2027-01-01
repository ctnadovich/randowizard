<?php

//    Randonneuring.org Website Software
//    Copyright (C) 2026 Chris Nadovich
//
//    This program is free software: you can redistribute it and/or modify
//    it under the terms of the GNU Affero General Public License as published by
//    the Free Software Foundation, either version 3 of the License, or
//    (at your option) any later version.
//
//    This program is distributed in the hope that it will be useful,
//    but WITHOUT ANY WARRANTY; without even the implied warranty of
//    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
//    GNU Affero General Public License for more details.
//
//    https://randonneuring.org/LICENSE.txt
//
//    You should have received a copy of the GNU Affero General Public License
//    along with this program.  If not, see <https://www.gnu.org/licenses/>.

?>
<section class="w3-container w3-card w3-padding-16" style="max-width:36rem;margin:1.5rem auto">
    <h2>Choose a new password</h2>
    <noscript>Enable JavaScript and reopen the link in your email.</noscript>
    <p id="missing-link" hidden>Open the complete link from your email or <a href="/forgot_password">request a new link</a>.</p>
    <form id="reset-form" method="post" action="/reset_password" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
        <?php if ($error): ?><p role="alert" class="w3-text-red"><?= esc($error) ?></p><?php endif ?>
        <p><label>New password (at least 8 characters)
            <input class="w3-input w3-border" type="password" name="password" autocomplete="new-password" minlength="8" required>
        </label></p>
        <p><label>Confirm new password
            <input class="w3-input w3-border" type="password" name="confirm" autocomplete="new-password" minlength="8" required>
        </label></p>
        <p><button class="w3-button w3-deep-purple" type="submit">Reset password</button></p>
    </form>
    <a href="/login">Return to login</a>
</section>
<script>
(() => {
    // URL fragments stay out of HTTP request logs. Only submit the token with the new password.
    const form = document.getElementById('reset-form');
    const token = form.elements.namedItem('token');
    if (location.hash) {
        token.value = location.hash.slice(1);
        history.replaceState(null, '', location.pathname);
    }
    if (/^[a-f0-9]{64}$/.test(token.value)) {
        form.hidden = false;
    } else {
        document.getElementById('missing-link').hidden = false;
    }
})();
</script>
