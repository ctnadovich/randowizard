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

use App\Models\User;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Explicit event fields keep archived database columns out of forms and writes. */
final class EventGroceryCrud extends GroceryCrud
{
    private ?array $contacts = null;

    /** Only superusers pass null for unrestricted regional access. */
    public function __construct(private ?array $regionIds)
    {
        parent::__construct();
        $this->setTable('event');

        $columns = ['event_code'];
        $fixedRegion = null;
        $regionFilter = null;
        if ($regionIds !== null) {
            // Grocery CRUD applies the grid filter separately from individual record loads.
            if (in_array($this->getState(), ['read', 'edit', 'clone', 'update_validation', 'update'], true)) {
                $eventId = $this->getStateInfo()->primary_key ?? null;
                if (!$eventId || !model('Event')->whereIn('region_id', $regionIds)->select('id')->find($eventId)) {
                    throw PageNotFoundException::forPageNotFound();
                }
            }
            $ids = implode(',', array_map('intval', $regionIds)) ?: 'NULL';
            $this->where("event.region_id IN ($ids)");
            $regionFilter = "region.id IN ($ids)";
            if (count($regionIds) === 1) {
                $fixedRegion = (int) reset($regionIds);
            }
        }
        if ($fixedRegion !== null) {
            $this->fieldType('region_id', 'hidden', $fixedRegion);
        } else {
            $columns[] = 'region_id';
            $this->displayAs('region_id', 'Region');
            $this->setRelation('region_id', 'region', '{region_name}', $regionFilter);
        }
        $this->columns([...$columns, 'name', 'distance', 'start_datetime', 'organizer_id',
            'status', 'event_info', 'riders', 'route', 'cue_version', 'generate']);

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

        $this->displayAs('organizer_id', 'Organizer');
        $this->callbackColumn('organizer_id', fn($id, $row) => $this->organizerLabel($id, $row));
        $this->callbackReadField('organizer_id', fn($id, $key, $field, $row) => $this->organizerLabel($id, $row, true));
        $selector = fn($id, $key, $field, $row = null) => view('event_organizer', [
            'regions' => $this->contacts(),
            'initialRegion' => $fixedRegion ?? $row->region_id ?? null,
            'fixedRegion' => $fixedRegion,
            'initialOrganizer' => $id,
        ], ['saveData' => false]);
        $this->callbackAddField('organizer_id', $selector);
        $this->callbackEditField('organizer_id', $selector);
        $this->callbackCloneField('organizer_id', $selector);

        $this->setRule('region_id', 'Region', 'required|is_natural_no_zero');
        $this->setRule('organizer_id', 'Organizer', [
            function ($value, $data, &$error) {
                $region = $data['region_id'] ?? null;
                if (!is_scalar($region) || !ctype_digit((string) $region) || (int) $region < 1
                    || ($this->regionIds !== null && !in_array((int) $region, $this->regionIds))) {
                    $error = 'Select a region before choosing an organizer.';
                    return false;
                }

                // An omitted edit field would leave the old ID in place, bypassing fallback validation.
                if (!array_key_exists('organizer_id', $data) && in_array($this->getState(), ['update', 'update_validation'], true)) {
                    $error = 'Choose an eligible organizer or regional contact.';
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
                $errors = User::contactErrors($contact);
                if ($errors) {
                    $error = $label . ' is incomplete. ' . implode('. ', $errors) . '. Check Regional Users.';
                    return false;
                }
                return true;
            },
        ]);
    }

    private function contacts(): array
    {
        return $this->contacts ??= model('Rba')->regionalContactChoices($this->regionIds);
    }

    private function organizerLabel($id, $row, bool $read = false): string
    {
        $region = $this->contacts()[$row->region_id] ?? null;
        $member = $region['choices'][$id ?? $region['current'] ?? 0] ?? null;
        if (!$member) {
            return '<span class="w3-text-red">NOT SET</span>';
        }
        $name = esc($member['name'] ?: 'NOT SET');
        if ($id === null) {
            $name = '<em title="Regional contact">' . $name . '</em>';
        }
        if ($read) {
            $contact = model('Event')->getOrganizer((array) $row);
            $name = ($id === null ? 'Regional contact — ' : '') . $name;
            $name .= '<br>' . esc($member['email']) . '<br>' . esc($contact['phone'] ?? '');
        }
        if ($member['errors']) {
            $name .= ' <span class="w3-text-red">' . esc(implode(', ', $member['errors'])) . '</span>';
        }
        return $name;
    }
}
