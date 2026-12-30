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

namespace App\Models;

use CodeIgniter\Model;

class Role extends Model
{
    use SelectsContactUser;

    protected $table = 'role';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['role', 'title', 'description', 'user_id'];

    public function findByRole(string $role): ?array
    {
        return $this->where('role', $role)->first();
    }

    public function getContactByRole(string $role): ?array
    {
        return $this->selectContactUser('role.user_id')
            ->where('role.role', $role)
            ->first();
    }
}
