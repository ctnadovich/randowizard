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

class PasswordReset extends Model
{
    protected $table = 'password_reset';

    private const ELIGIBLE = "SELECT u.id, u.email FROM user u
        JOIN rba a ON a.user_id = u.id
        JOIN region r ON r.id = a.region_id
        WHERE FIND_IN_SET('superuser', COALESCE(u.privilege, '')) = 0";

    public function eligibleUser(string $email, int $region): ?array
    {
        return $this->db->query(self::ELIGIBLE .
            ' AND UPPER(u.email) = UPPER(?) AND r.id = ?', [$email, $region])->getRowArray();
    }

    public function revoke(int $userId): void
    {
        $this->db->query('DELETE FROM password_reset WHERE user_id = ?', [$userId]);
    }

    public function issue(array $user, int $region): ?string
    {
        $this->db->query('DELETE FROM password_reset WHERE expires <= UTC_TIMESTAMP()');
        $token = bin2hex(random_bytes(32));
        return $this->transaction(function () use ($user, $region, $token) {
            // Always lock the account before changing its reset record.
            $account = $this->db->query(self::ELIGIBLE .
                ' AND u.id = ? AND u.email = ? AND r.id = ? FOR UPDATE',
                [$user['id'], $user['email'], $region])->getRowArray();
            if (!$account) {
                return null;
            }
            $this->revoke($user['id']);
            $this->db->query('INSERT INTO password_reset (user_id, token_hash, created, expires)
                VALUES (?, ?, UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE))',
                [$user['id'], hash('sha256', $token)]);
            return $token;
        });
    }

    public function redeem(string $token, string $password): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }
        $digest = hash('sha256', $token);
        $row = $this->db->query('SELECT user_id FROM password_reset
            WHERE token_hash = ? AND expires > UTC_TIMESTAMP()', [$digest])->getRowArray();
        if (!$row) {
            return null;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        return $this->transaction(function () use ($row, $digest, $hash) {
            $user = $this->db->query(self::ELIGIBLE . ' AND u.id = ? FOR UPDATE',
                [$row['user_id']])->getRowArray();
            if (!$user) {
                return null;
            }
            // Another request may have replaced or consumed the token while we waited.
            $this->db->query('DELETE FROM password_reset
                WHERE user_id = ? AND token_hash = ? AND expires > UTC_TIMESTAMP()',
                [$user['id'], $digest]);
            if ($this->db->affectedRows() !== 1) {
                return null;
            }
            $this->db->query('UPDATE user SET password_hash = ? WHERE id = ?', [$hash, $user['id']]);
            return $this->db->affectedRows() === 1 ? $user['email'] : null;
        });
    }

    private function transaction(callable $operation): ?string
    {
        if (!$this->db->transBegin()) {
            throw new \RuntimeException('Cannot start password reset transaction.');
        }
        try {
            $result = $operation();
            if ($result === null || !$this->db->transStatus()) {
                $this->db->transRollback();
                return null;
            }
            if (!$this->db->transCommit()) {
                throw new \RuntimeException('Cannot commit password reset.');
            }
            return $result;
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
}
