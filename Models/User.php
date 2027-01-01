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

    /** Validate a single dialable number without imposing a particular country's format. */
    private static function phoneError($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return 'Missing phone number';
        }
        $phone = str_replace(' ', '', $value);
        // Allow a leading +, digit groups and one parenthesized area code.
        if (strlen($value) > 64 || substr_count($phone, '(') > 1
            || !preg_match('/^\+?(?:[0-9]|\([0-9]+\))(?:[.-]?(?:[0-9]|\([0-9]+\)))*$/D', $phone)) {
            return 'Use digits, spaces, parentheses, periods, hyphens and an optional leading + for the phone number.';
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '+') && $digits[0] === '0') {
            return 'Enter a country code after + without a leading zero.';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return 'Enter a phone number with 7 to 15 digits.';
        }
        if (preg_match('/^([0-9])\1+$/', $digits) || in_array($digits, ['1234567890', '0123456789', '9876543210', '0987654321'], true)) {
            return 'Enter a phone number other than a placeholder.';
        }
        return null;
    }

    public static function phoneRules(): array
    {
        return ['required', 'max_length[64]', static function ($value, $data, &$error) {
            $error = self::phoneError($value);
            return $error === null;
        }];
    }

    /** Site roles receive email and do not require an emergency phone. */
    public static function roleContactErrors(array $user): array
    {
        $errors = [];
        foreach (['first' => 'first name', 'last' => 'last name', 'email' => 'email address'] as $field => $label) {
            if (trim($user[$field] ?? '') === '') {
                $errors[$field] = 'Missing ' . $label;
            }
        }
        if (!isset($errors['email']) && !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email address';
        }
        return $errors;
    }

    /** Emergency contact eligibility only. Regional authorization is checked separately. */
    public static function contactErrors(array $user): array
    {
        $errors = self::roleContactErrors($user);
        $phoneError = self::phoneError($user['phone'] ?? null);
        if ($phoneError !== null) {
            $errors['phone'] = rtrim($phoneError, '.');
        }
        return $errors;
    }

    public static function isValidContact(array $user): bool
    {
        return self::contactErrors($user) === [];
    }

    public function emailList(bool $primaryOnly = false): array
    {
        $query = $this->db->table('user')->distinct()->select('TRIM(user.email) AS address', false);
        if ($primaryOnly) {
            $query->join('rba', 'rba.user_id = user.id')->where('rba.contact_enable', 1);
        }
        $rows = $query->where('user.email !=', '')->orderBy('address')->get()->getResultArray();
        return array_column($rows, 'address');
    }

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
        foreach ($users->select('phone')->get()->getResultArray() as $user) {
            if (self::phoneError($user['phone']) !== null) {
                return true;
            }
        }
        return false;
    }

}
