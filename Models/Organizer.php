<?php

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
