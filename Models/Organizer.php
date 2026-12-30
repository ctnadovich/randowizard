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

class Organizer extends Model
{
    use SelectsContactUser;

    protected $table = 'organizer';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['event', 'user', 'contact_enable'];

    /** List all organizers, including those not designated as public contacts. */
    public function getUsersByEvent(int $eventId): array
    {
        return $this->select('user.id, user.first, user.last, user.email')
            ->join('user', 'user.id = organizer.user')
            ->where('organizer.event', $eventId)
            ->orderBy('user.last, user.first, user.id')
            ->findAll();
    }

    public function getContactByEvent(int $eventId): ?array
    {
        return $this->selectContactUser('organizer.user')
            ->where('organizer.event', $eventId)
            ->where('organizer.contact_enable', 1)
            ->first();
    }
}
