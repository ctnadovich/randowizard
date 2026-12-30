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
    #ajax_list .field-sorting[rel="events"],
    #ajax_list .field-sorting[rel="api_key"] {
        pointer-events: none;
        cursor: default;
    }
</style>
<?= $output ?>
<script>
(() => {
    // Set up the region search before Flexigrid restores its saved selection.
    const fields = document.querySelector('#filtering_form #search_field');
    if (!fields) return;
    fields.querySelectorAll('option[value="events"], option[value="api_key"]').forEach(option => option.remove());
    fields.add(new Option('All fields', 'all', true, true), 0);

    // Run before Flexigrid's submit handler, including its cookie-restored requests.
    $(fields.form).on('submit', function () {
        if (fields.selectedIndex < 0) fields.value = 'all';
        const last = this.querySelector('.last-page-number');
        if (last && last.textContent === '0') last.textContent = '1';
    });
})();
</script>
