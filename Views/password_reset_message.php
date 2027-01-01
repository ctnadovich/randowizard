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
    <h2><?= esc($heading) ?></h2>
    <p><?= esc($text) ?></p>
    <?php if ($retry): ?><p><a href="/forgot_password">Request a new reset link</a></p><?php endif ?>
    <a href="/login">Return to login</a>
</section>
