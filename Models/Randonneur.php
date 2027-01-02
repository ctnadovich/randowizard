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

namespace App\Models;

class Randonneur extends \CodeIgniter\Model
{
    protected $table = 'randonneur';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_authority', 'rider_id', 'first_name', 'last_name', 'email', 'phone',
        'address', 'city', 'state_id', 'postal_code', 'country_id',
        'emergency_contact', 'emergency_phone',
    ];
    protected $validationRules = [
        'id_authority' => 'required|max_length[64]|regex_match[/^[!-~]+$/D]',
        'rider_id' => 'required|max_length[64]|regex_match[/^[!-~]+$/D]',
        'first_name' => 'permit_empty|max_length[255]',
        'last_name' => 'required|max_length[255]',
        'email' => 'permit_empty|max_length[255]|valid_email',
        'phone' => 'permit_empty|max_length[64]',
        'address' => 'permit_empty|max_length[255]',
        'city' => 'permit_empty|max_length[128]',
        'state_id' => 'permit_empty|is_natural_no_zero|is_not_unique[state.id]',
        'postal_code' => 'permit_empty|max_length[32]',
        'country_id' => 'permit_empty|is_natural_no_zero|is_not_unique[country.id]',
        'emergency_contact' => 'permit_empty|max_length[255]',
        'emergency_phone' => 'permit_empty|max_length[64]',
    ];

    // External IDs are strings scoped to RUSA or a particular region.
    public function findByIdentity(string $authority, string $riderId): ?array
    {
        return $this->select('id, id_authority, rider_id, first_name, last_name')
            ->where(['id_authority' => $authority, 'rider_id' => $riderId])
            ->first();
    }
}
