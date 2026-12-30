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

$eventPage = $destination === 'event';
$tabs = [
    'General-Info' => 'Overview',
    'GPS-Info' => 'Navigation',
    'Control-Info' => 'Controls',
    'Roster-Info' => 'Roster',
    'Checkin-Info' => 'Check Ins',
];
$base = $eventPage && $onContact ? site_url("event_info/$code") : '';
?>
<nav id="share-nav" class="w3-bar w3-black" style="clear: right;">
    <?php if ($eventPage): ?>
        <?php foreach ($tabs as $id => $label): ?>
            <a class="w3-bar-item w3-button" data-panel="<?= $id ?>"
               href="<?= esc($base . '#tab-' . $id, 'attr') ?>"><?= $label ?></a>
        <?php endforeach; ?>
    <?php else: ?>
        <a class="w3-bar-item w3-button<?= $onContact ? '' : ' w3-dark-grey' ?>"
           <?= $onContact ? '' : 'aria-current="page"' ?>
           href="<?= esc(site_url("regional_events/$code"), 'attr') ?>">EVENTS</a>
    <?php endif; ?>
    <a class="w3-bar-item w3-button<?= $onContact ? ' w3-dark-grey' : '' ?>"
       <?= $onContact ? 'aria-current="page"' : '' ?>
       href="<?= esc(site_url("contact/$destination/$code"), 'attr') ?>">CONTACT</a>
</nav>

<?php if ($eventPage && !$onContact): ?>
<script>
(() => {
    const tabs = Array.from(document.querySelectorAll('#share-nav [data-panel]'));
    function showPanel() {
        const active = tabs.find(tab => tab.hash === location.hash) || tabs[0];
        for (const tab of tabs) {
            const selected = tab === active;
            const panel = document.getElementById(tab.dataset.panel);
            if (panel) panel.style.display = selected ? 'block' : 'none';
            tab.classList.toggle('w3-dark-grey', selected);
            if (selected) tab.setAttribute('aria-current', 'location');
            else tab.removeAttribute('aria-current');
        }
    }
    // The event panels follow this bar in the document.
    document.addEventListener('DOMContentLoaded', showPanel);
    window.addEventListener('hashchange', showPanel);
})();
</script>
<?php endif; ?>
