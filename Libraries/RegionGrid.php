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

namespace App\Libraries;

use App\Models\RegionCrudModel;

class RegionGrid extends GroceryCrud
{
    public function __construct()
    {
        parent::__construct();
        $this->setModel(new RegionCrudModel());
        $this->defaultOrdering('region_name');
    }

    protected function set_ajax_list_queries($state_info = null)
    {
        // Flexigrid restores previous search and sort keys from cookies.
        $state = clone $state_info;
        // Clearing a search that had no results can submit page zero.
        $state->page = max(1, (int) ($state->page ?? 1));
        $order = $state->order_by ?? [];
        $key = $order[0] ?? null;
        $state->order_by = is_string($key) && isset($this->basic_model->gridFields()[$key])
            ? [$key, ($order[1] ?? '') === 'desc' ? 'desc' : 'asc']
            : ['region_name', 'asc'];

        $search = $state->search ?? [];
        if (is_object($search)) {
            $search = [$search->field ?? 'all' => $search->text];
        }
        $this->basic_model->setSearches($search);
        unset($state->search);
        parent::set_ajax_list_queries($state);
    }
}
