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

use CodeIgniter\Database\RawSql;

class RegionCrudModel extends GroceryCrudModel
{
    private const RBA_LABEL = "CASE WHEN assignment.contact_enable = 1
        THEN TRIM(CONCAT(member.first, ' ', member.last)) ELSE 'NOT SET' END";

    private array $searches = [];

    public function gridFields(): array
    {
        return [
            $this->_unique_field_name('state_id') => $this->_unique_join_name('state_id') . '.fullname',
            'region_name' => 'region.region_name',
            'club_name' => 'region.club_name',
            'event_timezone_name' => 'region.event_timezone_name',
            'administrator' => self::RBA_LABEL,
        ];
    }

    public function setSearches(array $searches): void
    {
        $this->searches = $searches;
    }

    // Use the same single assignment for the grid and the pagination count.
    // The fallback member is an SU target only, never a public contact.
    private function prepareRegionList(): void
    {
        $this->builder->join('rba AS assignment', 'assignment.id = (
            SELECT candidate.id FROM rba AS candidate
            JOIN user AS account ON account.id = candidate.user_id
            WHERE candidate.region_id = region.id
            ORDER BY candidate.contact_enable DESC, candidate.id ASC LIMIT 1
        )', 'left', false);
        $this->builder->join('user AS member', 'member.id = assignment.user_id', 'left');

        $fields = $this->gridFields();
        foreach ($this->searches as $key => $term) {
            if (!is_string($term) || $term === '') {
                continue;
            }
            // CI4 binds the text but leaves LIKE wildcards intact (ESCAPE '!').
            $term = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $columns = isset($fields[$key]) ? [$fields[$key]] : $fields;
            // Group the alternatives inside the existing region and access filters.
            $this->builder->groupStart();
            foreach ($columns as $column) {
                $this->builder->orLike(new RawSql($column), $term);
            }
            $this->builder->groupEnd();
        }
    }

    public function get_list()
    {
        $this->prepareRegionList();
        $this->builder->select(self::RBA_LABEL . ' AS administrator', false);
        $this->builder->select('member.id AS su_id, member.first AS su_first, member.last AS su_last');
        return parent::get_list();
    }

    public function get_total_results()
    {
        $this->prepareRegionList();
        return parent::get_total_results();
    }

    public function order_by($order_by, $direction)
    {
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        if ($order_by === 'administrator') {
            // Keep unassigned regions last in both directions. Do not sort by fallback names.
            $this->builder->orderBy('COALESCE(assignment.contact_enable, 0)', 'DESC', false);
            foreach (['last', 'first'] as $part) {
                $this->builder->orderBy("IF(assignment.contact_enable = 1, member.$part, NULL)", $direction, false);
            }
        } else {
            $this->builder->orderBy($this->gridFields()[$order_by] ?? 'region.region_name', $direction);
        }
        $this->builder->orderBy('region.id', 'ASC');
    }
}
