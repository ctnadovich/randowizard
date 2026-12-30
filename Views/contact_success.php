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
    <h2 id="contact-heading">Contact <?= esc($recipient['title']) ?></h2>
    <p><strong><?= esc($recipient['name']) ?></strong>
        <?php if ($recipient['context'] !== ''): ?>
            <br><?= esc($recipient['context']) ?>
        <?php endif; ?>
    </p>
    <p role="status">Message sent</p>
</section>
