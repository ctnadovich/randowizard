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
<style>
    .recovery .capbike { min-width: 0; }
    .recovery .capbike label { display: inline-flex; gap: .4em; padding: .55em; font-size: 1.25rem; cursor: pointer; }
    .recovery .capbike-error { background: #fff0f0; border: 2px solid #b71c1c; }
    .recovery .verror { color: #a31515; font-weight: bold; }
</style>
<section class="recovery w3-container w3-card w3-padding-16" style="max-width:36rem;margin:1.5rem auto">
    <h2>Forgot your password?</h2>
    <p>Enter your login email address and the ACP club code for a region you administer.</p>
    <?php if ($error): ?><p role="alert" class="w3-text-red"><?= esc($error) ?></p><?php endif ?>
    <form method="post" action="/forgot_password">
        <?= csrf_field() ?>
        <p><label>Email address
            <input class="w3-input w3-border" type="email" name="email" autocomplete="username" required value="<?= esc($email, 'attr') ?>">
        </label></p>
        <p><label>ACP club code
            <input class="w3-input w3-border" name="region" inputmode="numeric" pattern="[0-9]{1,10}" required value="<?= esc($code, 'attr') ?>">
        </label></p>
        <?= $captcha ?>
        <p><button class="w3-button w3-deep-purple" type="submit">Email reset link</button></p>
    </form>
    <a href="/login">Return to login</a>
</section>
