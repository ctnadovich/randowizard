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

final class RoleGroceryCrud extends GroceryCrud
{
    // These contact URLs are linked from the application.
    private const SITE_ROLES = ['general', 'webmaster', 'wizard', 'ebrevet'];
    private array $contacts = [];

    public function __construct()
    {
        parent::__construct();
        $this->setTable('role');
        $this->setSubject('Role', 'Roles');
        $this->setRead();
        $fields = ['role', 'title', 'description', 'user_id'];
        $this->columns($fields);
        $this->fields($fields);
        $this->defaultOrdering('role');
        $this->displayAs('user_id', 'Contact');
        $this->requiredFields(['role', 'title']);

        $members = model('User')->select('id, first, last, email')
            ->orderBy('last')->orderBy('first')->orderBy('email')->findAll();
        foreach ($members as $member) {
            $this->contacts[$member['id']] = [
                'name' => trim($member['first'] . ' ' . $member['last']),
                'email' => $member['email'],
                'errors' => User::roleContactErrors($member),
            ];
        }

        $this->callbackColumn('user_id', fn($id) => $this->contactName($id));
        $this->callbackReadField('user_id', fn($id) => $this->contactName($id));
        $this->callbackAddField('user_id', fn() => $this->contactSelect(null));
        $this->callbackEditField('user_id', fn($id) => $this->contactSelect($id));
        $this->setRule('user_id', 'Contact', [
            function ($id, $data, &$error) {
                if ($id === '' || (is_scalar($id) && ctype_digit((string) $id)
                    && isset($this->contacts[$id]) && !$this->contacts[$id]['errors'])) {
                    return true;
                }
                $error = 'Choose a contact with a first name, last name and valid email address, or clear the assignment.';
                return false;
            },
        ]);

        $editing = in_array($this->getState(), ['edit', 'update', 'update_validation'], true);
        $id = $editing ? (int) ($this->getStateInfo()->primary_key ?? 0) : 0;
        $key = $id ? (model('Role')->find($id)['role'] ?? '') : '';
        if (in_array($key, self::SITE_ROLES, true)) {
            $this->editFields(['title', 'description', 'user_id']);
        }
        $this->setRule('role', 'Role', [
            'required', 'max_length[64]', 'regex_match[/^[a-z][a-z0-9_-]*$/D]',
            'not_in_list[event,region]', "is_unique[role.role,id,$id]",
        ], [
            'regex_match' => 'Start the role with a lowercase letter. Use lowercase letters, digits, underscores or hyphens.',
            'not_in_list' => 'The event and region paths are reserved.',
        ]);
        $this->setRule('title', 'Title', 'required|max_length[128]');
        $this->callbackBeforeDelete(static function ($state) {
            $key = model('Role')->find($state->primaryKeyValue)['role'] ?? '';
            return !in_array($key, self::SITE_ROLES, true);
        });

        foreach (['role', 'title', 'description'] as $field) {
            $this->callbackColumn($field, static fn($value) => esc((string) $value));
            $this->callbackReadField($field, static fn($value) => esc((string) $value));
        }
        $this->callbackEditField('description', static fn($value) =>
            '<textarea id="field-description" name="description" class="form-control">' . esc((string) $value) . '</textarea>');
    }

    private function contactName($id): string
    {
        $member = $this->contacts[$id] ?? null;
        if (!$member) {
            return '&lt;not set&gt;';
        }
        $name = esc($member['name']);
        return $member['errors'] ? $name . ' — ' . esc(implode(', ', $member['errors'])) : $name;
    }

    private function contactSelect($selected): string
    {
        $html = '<select id="field-user_id" name="user_id" class="form-control">'
            . '<option value="">&lt;not set&gt;</option>';
        foreach ($this->contacts as $id => $member) {
            $label = $member['name'] . ' <' . $member['email'] . '>';
            $attributes = (int) $selected === $id ? ' selected' : '';
            if ($member['errors']) {
                $attributes .= ' disabled class="w3-text-grey"';
                $label .= ' — ' . implode(', ', $member['errors']);
            }
            $html .= '<option value="' . (int) $id . '"' . $attributes . '>' . esc($label) . '</option>';
        }
        return $html . '</select>';
    }
}
