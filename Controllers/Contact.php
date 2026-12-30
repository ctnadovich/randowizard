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

use App\Libraries\Bicycle_captcha;
use App\Libraries\ContactRecipient;
use CodeIgniter\Security\Exceptions\SecurityException;
use Config\Services;

class Contact extends BaseController
{
    public function index(string $destination = 'general', ?string $code = null)
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        $method = strtoupper($this->request->getMethod());
        if (!in_array($method, ['GET', 'POST'], true)) {
            return $this->response->setHeader('Allow', 'GET, POST')->setStatusCode(405);
        }

        // CSRF is not enabled globally. Verify here, once, for contact POSTs.
        if ($method === 'POST') {
            try {
                Services::security()->verify($this->request);
            } catch (SecurityException $e) {
                return $this->problem(403, 'The form has expired. Reload the page and try again.');
            }
        }

        try {
            $recipient = ContactRecipient::resolve($destination, $code);
        } catch (\Exception $e) {
            return $this->problem(404, 'No contact is available for this destination.');
        }

        $scope = 'contact_' . hash('sha256', serialize([$destination, $code, $recipient->email()]));
        $this->viewData['recipient'] = $recipient->viewData();
        $regionId = $this->viewData['recipient']['region_id'];
        $this->viewData['title'] = esc('Contact ' . $this->viewData['recipient']['title']);
        $views = [];
        if ($regionId !== null) {
            // Keep event navigation even when delivery falls back to the region.
            $views[] = ['tab_bar', ['destination' => $destination, 'code' => $code, 'onContact' => true]];
        }
        if ($method === 'GET' && $this->session->getFlashdata('contact_sent') === $scope) {
            $views[] = 'contact_success';
            return $this->load_view($views, $regionId);
        }

        $captcha = new Bicycle_captcha(['scope' => $scope]);
        $fields = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        if ($method === 'POST') {
            $post = $this->request->getPost();
            $validCaptcha = $captcha->verify($post);
            foreach ($fields as $key => $default) {
                $fields[$key] = is_string($post[$key] ?? null) ? trim($post[$key]) : '';
            }

            $validation = Services::validation(null, false);
            $validation->setRules([
                'name' => 'required|max_length[100]',
                'email' => 'required|max_length[254]|valid_email',
                'subject' => 'required|max_length[120]',
                'message' => 'required|max_length[3000]',
            ]);
            $validation->run($fields);
            $errors = $validation->getErrors();
            foreach (['name', 'email', 'subject'] as $key) {
                if (preg_match('/[\x00-\x1F\x7F]/', $fields[$key])) {
                    $errors[$key] = 'Enter a single line without control characters.';
                }
            }

            if ($validCaptcha && !$errors) {
                $key = 'contact_' . hash('sha256', $this->request->getIPAddress());
                if (!service('throttler')->check($key, 5, 600)) {
                    $this->response->setStatusCode(429);
                    $errors['form'] = 'Too many messages. Please wait before trying again.';
                } elseif ($this->sendMessage($recipient, $fields)) {
                    return redirect()->to(current_url(), 303)->withCookies()->with('contact_sent', $scope);
                } else {
                    $this->response->setStatusCode(503);
                    $errors['form'] = 'Your message could not be sent. Please try again later.';
                }
            }
            $this->viewData['errors'] = $errors;
        } elseif ($this->isLoggedIn()) {
            $member = $this->userModel->select('first, last, email')->find($this->getMemberID());
            if ($member) {
                $fields['name'] = trim($member['first'] . ' ' . $member['last']);
                $fields['email'] = $member['email'];
            }
        }

        $this->viewData['fields'] = $fields;
        $this->viewData['captcha'] = $captcha->render();
        $views[] = 'contact_form';
        return $this->load_view($views, $regionId);
    }

    private function sendMessage(ContactRecipient $recipient, array $fields): bool
    {
        try {
            $mail = Services::email(null, false);
            $mail->setMailType('text');
            $mail->setFrom('noreply@randonneuring.org', 'Randonneuring.org');
            $mail->setTo($recipient->email());
            $mail->setReplyTo($fields['email'], $fields['name']);
            $mail->setSubject($recipient->subjectPrefix() . $fields['subject']);
            $mail->setMessage($fields['message'] . "\n\nFrom: " . $fields['name'] . ' <' . $fields['email'] . '>');
            if ($mail->send()) {
                return true;
            }
        } catch (\Exception $e) {
            log_message('error', 'Contact mail failed with ' . get_class($e));
            return false;
        }
        log_message('error', 'Contact mail transport rejected the message.');
        return false;
    }

    private function problem(int $status, string $text)
    {
        $this->response->setStatusCode($status);
        $this->viewData['title'] = 'Contact';
        return $this->load_view([['message', ['severity' => 'Contact', 'text' => $text]]]);
    }
}
