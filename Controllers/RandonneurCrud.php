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

namespace App\Controllers;

use App\Libraries\GroceryCrud;

class RandonneurCrud extends Settings
{
    public function randonneurs()
    {
        $this->requireSuperuser();
        $crud = new GroceryCrud();
        $state = $crud->getState();
        if (!in_array($state, ['list', 'ajax_list', 'ajax_list_info', 'read', 'edit',
            'update_validation', 'update', 'success'], true)) {
            return $this->response->setStatusCode(403)->setBody('Action unavailable.');
        }
        if (in_array($state, ['update', 'update_validation'], true)
            && (!$this->request->is('post') || !$this->request->isAJAX())) {
            return $this->response->setStatusCode(403)->setBody('Use the Randonneurs editor to make changes.');
        }

        $crud->setTable('randonneur');
        $crud->setSubject('Randonneur', 'Randonneurs');
        $crud->setRead();
        $crud->unsetAdd();
        $crud->unsetClone();
        $crud->unsetDelete();
        $crud->unsetExport();
        $crud->unsetPrint();

        $model = model('Randonneur');
        $rules = $model->getValidationRules();
        $fields = array_keys($rules);
        $grid = ['id_authority', 'rider_id', 'last_name', 'first_name'];
        $crud->columns($grid);
        $crud->readFields(['id', ...$fields, 'created', 'last_changed']);
        $crud->editFields($fields);
        $crud->defaultOrdering('last_name');
        $crud->requiredFields(['id_authority', 'rider_id', 'last_name']);
        $crud->displayAs('id', 'Record ID');
        $crud->setRelation('state_id', 'state', '{fullname}');
        $crud->setRelation('country_id', 'country', '{fullname}');
        $labels = [
            'id_authority' => 'Authority', 'rider_id' => 'Rider ID',
            'state_id' => 'State', 'country_id' => 'Country',
        ];
        $display = static fn($value) => esc((string) $value);
        foreach ($grid as $field) {
            $crud->callbackColumn($field, $display);
        }
        foreach ($rules as $field => $rule) {
            $label = $labels[$field] ?? ucwords(str_replace('_', ' ', $field));
            $crud->displayAs($field, $label);
            if (!in_array($field, ['state_id', 'country_id'], true)) {
                $crud->callbackReadField($field, $display);
            }
            if ($field === 'rider_id' && in_array($state, ['update', 'update_validation'], true)) {
                $id = (int) ($crud->getStateInfo()->primary_key ?? 0);
                $rule = [...explode('|', $rule), static function ($value, $data, &$error) use ($model, $id) {
                    $authority = $data['id_authority'] ?? '';
                    if (!is_string($authority) || !is_string($value)) {
                        return false;
                    }
                    if ($authority === 'RUSA' && !preg_match('/^[1-9][0-9]{0,5}$/D', $value)) {
                        $error = 'Enter a RUSA number from 1 to 999999 without leading zeros.';
                        return false;
                    }
                    $existing = $model->findByIdentity($authority, $value);
                    if ($existing && (int) $existing['id'] !== $id) {
                        $error = 'That authority and rider ID already belong to another record.';
                        return false;
                    }
                    return true;
                }];
            }
            $crud->setRule($field, $label, $rule);
        }

        $crud->callbackUpdate(static function ($state) use ($model, $fields): bool {
            $id = filter_var($state->primaryKeyValue, FILTER_VALIDATE_INT);
            $changes = [];
            foreach ($fields as $field) {
                if (!array_key_exists($field, $state->data)) {
                    continue;
                }
                $value = $state->data[$field];
                if (!is_string($value)) {
                    return false;
                }
                $value = trim($value);
                $changes[$field] = $value === '' && $field !== 'first_name' ? null : $value;
            }
            return $id > 0 && $changes && $model->update($id, $changes);
        });

        $this->viewData = array_merge($this->viewData, (array) $crud->render());
        $this->viewData['title'] = 'Randonneurs — Randonneuring.org';
        $this->viewData['randonneursActive'] = true;
        return $this->load_view(['settings', 'crud_output']);
    }
}
