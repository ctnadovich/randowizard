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

namespace App\Controllers;

use App\Libraries\RoleGroceryCrud;

class Settings extends BaseController
{
    protected function requireSuperuser(): void
    {
        if (!$this->isLoggedIn() || !$this->isSuperuser()) {
            http_response_code(403);
            $this->die_message_notrace('Access denied', 'Superuser access is required.');
        }

        $this->response->setHeader('Cache-Control', 'no-store');
    }

    public function settings()
    {
        $this->requireSuperuser();
        $this->viewData['title'] = 'Settings — Randonneuring.org';
        return $this->load_view(['settings']);
    }

    public function contactUsers()
    {
        $this->requireSuperuser();
        $this->viewData['title'] = 'Contact Users — Randonneuring.org';
        $this->viewData['emailLists'] = [
            'All Users' => $this->userModel->emailList(),
            'Primary Regional Contacts' => $this->userModel->emailList(true),
        ];
        return $this->load_view(['settings', 'contact_users']);
    }

    public function roles()
    {
        $this->requireSuperuser();
        $crud = new RoleGroceryCrud();
        if (in_array($crud->getState(), ['insert', 'update', 'delete', 'delete_multiple'], true)
            && (!$this->request->is('post') || !$this->request->isAJAX())) {
            return $this->response->setStatusCode(403)->setBody('Use the Roles editor to make changes.');
        }

        $this->viewData = array_merge($this->viewData, (array) $crud->render());
        $this->viewData['title'] = 'Roles — Randonneuring.org';
        $this->viewData['rolesActive'] = true;
        return $this->load_view(['settings', 'crud_output']);
    }
}
