<?php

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
