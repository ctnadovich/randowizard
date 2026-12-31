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
<?php if ($contactRegions || $contactNotice): ?>
<section id="regional-contacts" class="w3-container w3-margin-bottom">
    <h2>Regional Users</h2>
    <p>Add or edit possible organizers/RBA users for this region. Adding 
        someone gives them full access to the region on this site. Deleting them revokes access. 
        A valid email address and phone number must be specified for all users.</p>
        <h3>Primary Contact</h3><p>
        One user must be specified as </b>primary contact</b>. Usually this is the 
        actual RBA of the region. This primary user will receive messages entered
        into the regional contact form, and will be the fallback contact for any event 
        without a specified organizer.</p>
    <?php if ($contactNotice): ?>
        <p role="status" class="w3-panel w3-padding <?= $contactNotice['saved'] ? 'w3-pale-green' : 'w3-pale-red' ?>">
            <?= esc($contactNotice['message']) ?> (ACP <?= (int) $contactNotice['region'] ?>)
        </p>
    <?php endif; ?>
    <?php
    $available = array_filter($contactRegions, static fn($region) => !empty($region['choices']));
    $unavailable = array_diff_key($contactRegions, $available);
    ?>
    <?php if ($unavailable): ?>
        <details class="w3-panel w3-pale-yellow w3-padding">
            <summary><?= count($unavailable) ?> with no administrator</summary>
            <p>Assign an administrator before choosing a contact.</p>
            <ul>
                <?php foreach ($unavailable as $id => $region): ?>
                    <li><?= esc($region['name']) ?> (ACP <?= (int) $id ?>)</li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
    <?php if (count($available) > 3): ?>
        <details <?= $contactNotice ? 'open' : '' ?>>
        <summary class="w3-padding w3-light-grey">Choose contacts by region (<?= count($available) ?>)</summary>
    <?php endif; ?>
    <?php foreach ($available as $id => $region): ?>
        <?php
        $current = $region['current'];
        $primary = $region['choices'][$current] ?? null;
        $hasEligible = in_array([], array_column($region['choices'], 'errors'), true);
        ?>
        <form action="<?= esc(site_url('profile/contact'), 'attr') ?>" method="post" class="w3-panel w3-border w3-padding">
            <?= csrf_field() ?>
            <input type="hidden" name="region_id" value="<?= (int) $id ?>">
            <input type="hidden" name="previous" value="<?= (int) $current ?>">
            <label for="primary-<?= (int) $id ?>">
                <strong><?= esc($region['name']) ?> (ACP <?= (int) $id ?>)</strong>
                <?= esc($region['club']) ?>
            </label>
            <?php if (!$primary): ?>
                <p class="w3-text-red">No available primary contact</p>
            <?php elseif ($primary['errors']): ?>
                <p class="w3-text-red">Current contact <?= esc($primary['name'] ?: $primary['email']) ?> — <?= esc(implode(', ', $primary['errors'])) ?></p>
            <?php endif; ?>
            <?php if (!$hasEligible): ?>
                <p>Complete an administrator's contact information in Regional Users before saving.</p>
            <?php endif; ?>
            <div class="w3-section">
                <select id="primary-<?= (int) $id ?>" name="user_id" required class="w3-select w3-border" style="max-width: 40em">
                    <?php if (!$primary || $primary['errors']): ?>
                        <option value="" selected disabled>Choose an administrator</option>
                    <?php endif; ?>
                    <?php foreach ($region['choices'] as $userId => $member): ?>
                        <?php
                        $label = $member['name'] ?: 'User #' . $userId;
                        if ($member['email'] !== '') {
                            $label .= ' <' . $member['email'] . '>';
                        }
                        if ($member['errors']) {
                            $label .= ' — ' . implode(', ', $member['errors']);
                        }
                        ?>
                        <option value="<?= (int) $userId ?>"
                            <?php if ($member['errors']): ?>disabled class="w3-text-grey"
                            <?php elseif ($current === (int) $userId): ?>selected
                            <?php endif; ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w3-button w3-blue" <?= $hasEligible ? '' : 'disabled' ?>>Save primary contact</button>
            </div>
        </form>
    <?php endforeach; ?>
    <?php if (count($available) > 3): ?>
        </details>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($missingPhones): ?>
    <p class="w3-container w3-text-red" role="alert">Some users are missing contact phone numbers.</p>
<?php endif; ?>
    <h3>All Organizer/RBA Users</h3>

