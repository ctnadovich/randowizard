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

$renderOptions = static function (array $region, $selected = null): void {
    $members = $region['choices'];
    $primary = $members[$region['current']] ?? null;
    $fallback = $primary ? 'Regional Contact — ' . $primary['name'] : 'Regional Contact — NOT SET';
    $options = ['' => ['label' => $fallback, 'errors' => $primary['errors'] ?? ['No primary contact']]];
    foreach ($members as $id => $member) {
        $options[$id] = [
            'label' => $member['name'] . ' <' . $member['email'] . '>',
            'errors' => $member['errors'],
        ];
    }
    if ($selected !== null && !isset($members[$selected])) {
        $options[$selected] = ['label' => 'Previous organizer', 'errors' => ['No longer a regional user']];
    }
    foreach ($options as $id => $option) {
        $label = $option['label'];
        if ($option['errors']) {
            $label .= ' — ' . implode(', ', $option['errors']);
        }
        ?>
        <option value="<?= esc((string) $id, 'attr') ?>"
            <?= (string) $selected === (string) $id ? 'selected' : '' ?>
            <?= $option['errors'] ? 'disabled class="w3-text-grey"' : '' ?>><?= esc($label) ?></option>
        <?php
    }
};
?>
<select id="field-organizer_id" name="organizer_id" class="form-control" style="max-width:100%">
    <?php if (isset($regions[$initialRegion])): ?>
        <?php $renderOptions($regions[$initialRegion], $initialOrganizer); ?>
    <?php else: ?>
        <option disabled selected>Choose a region first</option>
    <?php endif; ?>
</select>
<div id="organizer-warning" class="w3-text-red" role="alert" hidden>
    Choose an eligible organizer or update the contact information in <a href="/profile" target="_blank" rel="noopener">Regional Users</a>.
</div>
<?php foreach ($fixedRegion === null ? $regions : [] as $regionId => $region): ?>
    <?php if ($region['choices']): ?>
        <template id="organizers-<?= (int) $regionId ?>"><?php $renderOptions($region); ?></template>
    <?php endif; ?>
<?php endforeach; ?>
<script>
(function () {
    function init() {
        const region = document.querySelector('select#field-region_id');
        const organizer = document.getElementById('field-organizer_id');
        const warning = document.getElementById('organizer-warning');
        let current = <?= json_encode((string) $initialRegion) ?>;

        function validate() {
            const selected = organizer.options[organizer.selectedIndex];
            const invalid = !selected || selected.disabled;
            organizer.setCustomValidity(invalid ? 'Choose an eligible organizer or regional contact.' : '');
            warning.hidden = (region && !region.value) || !invalid;
        }

        function refresh() {
            if (region.value !== current) {
                current = region.value;
                const template = document.getElementById('organizers-' + current);
                if (template) {
                    organizer.replaceChildren(template.content.cloneNode(true));
                } else {
                    const option = new Option(current ? 'No regional users' : 'Choose a region first', '', true, true);
                    option.disabled = true;
                    organizer.replaceChildren(option);
                }
            }
            validate();
        }

        // Grocery CRUD also resets Chosen after a successful Add.
        organizer.addEventListener('change', validate);
        if (region) {
            window.jQuery(region).on('change chosen:updated', refresh);
            refresh();
        } else {
            validate();
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
