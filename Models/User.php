<?php

//    Randonneuring.org Website Software
//    Copyright (C) 2023 Chris Nadovich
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

class User extends Model
{
    protected $table      = 'user';
    protected $primaryKey = 'id';
    protected $returnType     = 'array';
    protected $allowedFields = ['first','last','email','phone','password_hash'];

    /** Check the whole visible user list, independent of grid filters and pagination. */
    public function hasMissingPhones(?array $userIds): bool
    {
        if ($userIds === []) {
            return false;
        }
        $users = $this->db->table('user');
        if ($userIds !== null) {
            $users->whereIn('id', $userIds);
        }
        return $users->select('id')->where("COALESCE(phone, '') REGEXP '^[[:space:]]*$'", null, false)
            ->get(1)->getRow() !== null;
    }

}
