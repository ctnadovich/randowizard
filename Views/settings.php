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
<nav class="w3-bar w3-black" aria-label="Settings">
    <a class="w3-bar-item w3-button<?= !empty($rolesActive) ? ' w3-dark-grey' : '' ?>"
       href="/settings/roles" <?= !empty($rolesActive) ? 'aria-current="page"' : '' ?>>Roles</a>
    <a class="w3-bar-item w3-button<?= isset($emailLists) ? ' w3-dark-grey' : '' ?>"
       href="/settings/contact_users" <?= isset($emailLists) ? 'aria-current="page"' : '' ?>>CONTACT USERS</a>
    <a class="w3-bar-item w3-button<?= !empty($randonneursActive) ? ' w3-dark-grey' : '' ?>"
       href="/settings/randonneurs" <?= !empty($randonneursActive) ? 'aria-current="page"' : '' ?>>Randonneurs</a>
</nav>
<?php if (!empty($randonneursActive)): ?>
<p>Changing the authority or rider ID affects roster matching. Existing event rosters still use their own copies of rider names.</p>
<?php endif ?>
<?php if (!empty($rolesActive)): ?>
<p>Each role has one contact. Choosing &lt;not set&gt; makes its contact form unavailable.</p>
<script>
// Flexigrid normally sends its delete request by GET.
jQuery.ajaxPrefilter(function (options) {
    if (/\/settings\/roles\/delete(?:_multiple)?(?:\/|$)/.test(options.url)) {
        options.type = 'POST';
    }
});
</script>
<?php endif; ?>
