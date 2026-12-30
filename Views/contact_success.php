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
<section class="contact-success w3-container w3-panel w3-pale-green w3-padding-16" aria-labelledby="contact-heading">
    <h2 id="contact-heading">Message sent</h2>
    <p>Thank you. Your message was sent to <strong><?= esc($recipient['name']) ?></strong>
        (<?= esc($recipient['title']) ?>).</p>
    <?php if ($recipient['context'] !== ''): ?>
        <p>Regarding <?= esc($recipient['context']) ?></p>
    <?php endif; ?>
    <p><a href="<?= esc(current_url(), 'attr') ?>">Send another message</a></p>
</section>
