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

namespace App\Libraries;

/** Explicit event fields keep archived database columns out of forms and writes. */
final class EventGroceryCrud extends GroceryCrud
{
    public function __construct()
    {
        parent::__construct();
        $this->setTable('event');

        $new = [
            'region_id', 'organizer_id', 'sanction', 'name', 'type', 'description',
            'info_url', 'route_url', 'distance', 'gravel_distance', 'start_datetime',
            'start_city', 'start_state_id', 'start_country_id',
        ];
        $existing = [...$new, 'status', 'cue_version'];

        $this->addFields($new);
        $this->cloneFields($new);
        $this->editFields($existing);
        $this->readFields([...$existing, 'created', 'last_changed']);

        $this->setRule('region_id', 'Region', 'required|is_natural_no_zero');
        $this->setRule('organizer_id', 'Organizer', [
            function ($value, $data, &$error) {
                $region = $data['region_id'] ?? null;
                if (!is_scalar($region) || !ctype_digit((string) $region) || (int) $region < 1) {
                    $error = 'Select a region before choosing an organizer.';
                    return false;
                }

                // An omitted edit field would leave the old ID in place, bypassing fallback validation.
                if (!array_key_exists('organizer_id', $data) && in_array($this->getState(), ['update', 'update_validation'], true)) {
                    $error = 'Enter an organizer ID or leave it blank to use the regional contact.';
                    return false;
                }
                $id = $value === '' ? null : $value;
                if ($id !== null && (!is_scalar($id) || !ctype_digit((string) $id)
                    || !in_array((int) $id, model('Rba')->getAuthorizedUsers((int) $region) ?? []))) {
                    $error = 'Choose an organizer who is an administrator for this region.';
                    return false;
                }

                $contact = model('Event')->getOrganizer(['region_id' => $region, 'organizer_id' => $id]);
                $label = $id === null ? 'The regional primary contact' : 'The selected organizer';
                if (!$contact) {
                    $error = $label . ' could not be found. Check Regional Users.';
                    return false;
                }
                if (trim($contact['first'] ?? '') === '' || trim($contact['last'] ?? '') === ''
                    || !filter_var($contact['email'] ?? '', FILTER_VALIDATE_EMAIL)
                    || trim($contact['phone'] ?? '') === '') {
                    $error = $label . ' needs a first and last name, valid email address and emergency phone number. Check Regional Users.';
                    return false;
                }
                return true;
            },
        ]);
    }
}
