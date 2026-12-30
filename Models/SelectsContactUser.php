<?php

namespace App\Models;

trait SelectsContactUser
{
    /** Limit public contact lookups to member identity and delivery fields. */
    protected function selectContactUser(string $memberColumn)
    {
        return $this->select('user.id, user.first, user.last, user.email')
            ->join('user', 'user.id = ' . $memberColumn);
    }
}
