<?php

//    Randonneuring.org Website Software
//    Copyright (C) 2027 Chris Nadovich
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
<div class="w3-container" style="max-width:64rem;margin:auto">
    <p class="w3-panel w3-pale-yellow w3-leftbar w3-border-amber w3-padding">
        Use the <strong>Bcc</strong> field when sending email to these lists to protect recipients’ privacy.
    </p>
    <?php foreach ($emailLists as $label => $addresses): ?>
        <section class="w3-margin-bottom">
            <h2><?= esc($label) ?> (<?= count($addresses) ?>)</h2>
            <textarea class="w3-input w3-border" aria-label="<?= esc($label, 'attr') ?>"
                      rows="6" readonly spellcheck="false"><?= esc(implode(', ', $addresses)) ?></textarea>
            <button type="button" class="w3-button w3-deep-purple w3-margin-top copy-emails"
                    <?= !$addresses ? 'disabled' : '' ?>>Copy to Clipboard</button>
            <span class="w3-padding-small" role="status"></span>
        </section>
    <?php endforeach ?>
</div>
<script>
document.querySelectorAll('.copy-emails').forEach(button => {
    const list = button.closest('section');
    const field = list.querySelector('textarea');
    const status = list.querySelector('[role="status"]');
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(field.value);
            status.textContent = 'Copied.';
        } catch {
            field.focus();
            field.select();
            status.textContent = 'Addresses selected. Use your device’s Copy command.';
        }
    });
});
</script>
