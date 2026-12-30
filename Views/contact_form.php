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
<?php if ($recipient['region_id'] !== null): ?>
    <!-- A custom regional head may omit the default Font Awesome import. -->
    <link rel="stylesheet" href="/assets/fa/css/all.css">
<?php endif; ?>
<style>
    :where(.contact-page) { max-width: 42rem; margin: 1.5rem auto; overflow-wrap: anywhere; }
    :where(.contact-page) textarea { resize: vertical; }
    :where(.contact-page) .capbike { min-width: 0; }
    :where(.contact-page) .capbike label {
        display: inline-flex; align-items: center; gap: .4em;
        padding: .55em; font-size: 1.25rem; cursor: pointer;
    }
    :where(.contact-page) .capbike input { width: 1em; height: 1em; }
    :where(.contact-page) .capbike-error {
        background-color: #fff0f0;
        border: 2px solid #b71c1c;
        color: #222;
    }
    :where(.contact-page) .capbike-error .verror {
        color: #a31515;
        font-weight: bold;
        margin-bottom: .5em;
    }
</style>
<section class="contact-page w3-container w3-card w3-padding-16" aria-labelledby="contact-heading">
    <h2 id="contact-heading">Contact <?= esc($recipient['title']) ?></h2>
    <p><strong><?= esc($recipient['name']) ?></strong>
        <?php if ($recipient['context'] !== ''): ?>
            <br><?= esc($recipient['context']) ?>
        <?php endif; ?>
    </p>
    <?php if ($recipient['description'] !== ''): ?>
        <p><?= esc($recipient['description']) ?></p>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <?php if (isset($errors['form'])): ?>
            <p class="w3-panel w3-pale-red w3-padding" role="alert"><?= esc($errors['form']) ?></p>
        <?php endif; ?>
        <?php foreach ([
            'name' => ['Your name', 'text', 100],
            'email' => ['Your email address', 'email', 254],
            'subject' => ['Subject', 'text', 120],
            'message' => ['Message', 'textarea', 3000],
        ] as $key => [$label, $type, $limit]): ?>
            <p>
                <label for="contact-<?= $key ?>"><?= $label ?></label>
                <?php if ($type === 'textarea'): ?>
                    <textarea rows="7" class="w3-input w3-border" id="contact-message" name="message"
                        maxlength="<?= $limit ?>" required
                        <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="error-message"' : '' ?>><?= esc($fields[$key]) ?></textarea>
                <?php else: ?>
                    <input class="w3-input w3-border" id="contact-<?= $key ?>" name="<?= $key ?>"
                        type="<?= $type ?>" maxlength="<?= $limit ?>" required
                        value="<?= esc($fields[$key], 'attr') ?>"
                        <?php if ($key !== 'subject'): ?>autocomplete="<?= $key ?>"<?php endif; ?>
                        <?php if (isset($errors[$key])): ?>aria-invalid="true" aria-describedby="error-<?= $key ?>"<?php endif; ?>>
                <?php endif; ?>
                <?php if (isset($errors[$key])): ?>
                    <span id="error-<?= $key ?>" class="w3-text-red" role="alert"><?= esc($errors[$key]) ?></span>
                <?php endif; ?>
            </p>
        <?php endforeach; ?>
        <?= $captcha ?>
        <button class="w3-button w3-deep-purple w3-hover-green" type="submit">Send message</button>
    </form>
</section>
