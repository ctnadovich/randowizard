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

class Rba extends Model
{
    use SelectsContactUser;

    protected $table      = 'rba';
    protected $primaryKey = 'id';
    protected $returnType     = 'array';
    protected $allowedFields = ['region_id', 'user_id', 'contact_enable'];

    public function hasRBA($region_id)
    {
        $rbas = $this->where('region_id', $region_id)->findAll();
        return count($rbas) > 0 ? true : false;
    }

    public function getAuthorizedRegions($user_id)
    {
        $this->where('user_id', $user_id);
        return $this->findColumn('region_id');
    }

    public function deleteRBAUser($user_id)
    {
        $this->where('user_id', $user_id);
        return $this->delete();
    }

    public function insertRBAforRegion($user_id, $region_id){
        $this->insert(compact('user_id','region_id'));
    }


    public function getAuthorizedRegionObjects($user_id)
    {
        $this->select('rba.region_id as club_acp_code, region.*, state.code as state_code');
        $this->join('region', 'rba.region_id=region.id');
        // $this->join('tz', 'region.event_timezone_id=tz.id');
        $this->join('state', 'region.state_id=state.id');
        // $this->join('country', 'region.country_id=country.id');
        $this->where('user_id', $user_id);
        return $this->findAll();
    }

    public function getAuthorizedUsers($region_id){
        $this->where('region_id', $region_id);
        return $this->findColumn('user_id');
    }

    public function getAuthorizedUserObjects($region_id){
        $this->select('user_id, user.*');
        $this->join('user', 'rba.user_id=user.id');
       $this->where('region_id', $region_id);
        return $this->findAll();
    }

    /** An empty region list grants no access. Only superusers pass null. */
    public function regionalContactChoices(?array $regionIds): array
    {
        if ($regionIds === []) {
            return [];
        }

        $query = $this->db->table('region')
            ->select('region.id, region.region_name, region.club_name, rba.user_id, rba.contact_enable, user.first, user.last, user.email, user.phone')
            ->join('rba', 'rba.region_id = region.id', 'left')
            ->join('user', 'user.id = rba.user_id', 'left')
            ->orderBy('region.region_name, region.id, user.last, user.first, user.id');
        if ($regionIds !== null) {
            $query->whereIn('region.id', $regionIds);
        }

        $regions = [];
        foreach ($query->get()->getResultArray() as $row) {
            $id = $row['id'];
            $regions[$id] ??= [
                'name' => $row['region_name'],
                'club' => $row['club_name'],
                'current' => 0,
                'choices' => [],
            ];
            if ($row['contact_enable']) {
                $regions[$id]['current'] = (int) $row['user_id'];
            }
            if ($row['user_id'] !== null) {
                $regions[$id]['choices'][$row['user_id']] = [
                    'name' => trim($row['first'] . ' ' . $row['last']),
                    'email' => $row['email'] ?? '',
                    'errors' => User::contactErrors($row),
                ];
            }
        }
        return $regions;
    }

    public function setRegionalContact(int $regionId, int $userId, int $previous, int $actor, bool $superuser): bool
    {
        if (!$this->db->transBegin()) {
            throw new \RuntimeException('Could not start contact update.');
        }
        try {
            // Recheck membership under lock, including the submitting administrator.
            $rows = $this->db->query(
                'SELECT r.user_id, r.contact_enable, u.first, u.last, u.email, u.phone FROM rba r
                 JOIN region g ON g.id = r.region_id
                 LEFT JOIN user u ON u.id = r.user_id
                 WHERE r.region_id = ? FOR UPDATE', [$regionId]
            )->getResultArray();
            $current = 0;
            $eligible = false;
            $authorized = $superuser;
            foreach ($rows as $row) {
                $member = (int) $row['user_id'];
                if ($member === $actor && $row['email'] !== null) {
                    $authorized = true;
                }
                if ($row['contact_enable']) {
                    $current = $member;
                }
                if ($member === $userId && User::isValidContact($row)) {
                    $eligible = true;
                }
            }
            if (!$authorized || !$eligible || $current !== $previous) {
                $this->db->transRollback();
                return false;
            }

            // Clear first to respect the unique contact index. Never change membership.
            if ($current !== $userId) {
                $this->db->table('rba')->where(['region_id' => $regionId, 'contact_enable' => 1])
                    ->update(['contact_enable' => 0]);
                $this->db->table('rba')->where(['region_id' => $regionId, 'user_id' => $userId])
                    ->update(['contact_enable' => 1]);
                if (!$this->db->transStatus() || $this->db->affectedRows() !== 1) {
                    throw new \RuntimeException('Could not set the regional contact.');
                }
            }
            if (!$this->db->transCommit()) {
                throw new \RuntimeException('Could not commit contact update.');
            }
            return true;
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    public function getContactByRegion(int $regionId): ?array
    {
        return $this->selectContactUser('rba.user_id')
            ->select('user.phone')
            ->where('rba.region_id', $regionId)
            ->where('rba.contact_enable', 1)
            ->first();
    }
}
