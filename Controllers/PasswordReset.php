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
use App\Models\PasswordReset as ResetModel;
use Config\Services;

class PasswordReset extends BaseController
{
    private function protectPage(): void
    {
        $this->response->noCache()->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    private function field(string $name): string
    {
        $value = $this->request->getPost($name);
        return is_string($value) ? $value : '';
    }

    private function allowed(string $purpose, int $capacity, int $seconds): bool
    {
        return service('throttler')->check('reset_' . $purpose . '_' .
            hash('sha256', $this->request->getIPAddress()), $capacity, $seconds);
    }

    public function forgot()
    {
        $this->protectPage();
        $captcha = new Bicycle_captcha(['scope' => 'password_reset']);
        $email = $code = $error = '';
        if (strtoupper($this->request->getMethod()) === 'POST') {
            $start = microtime(true);
            $email = trim($this->field('email'));
            $code = trim($this->field('region'));
            $verified = $captcha->verify($this->request->getPost());
            if (!$this->allowed('attempt', 20, 600)) {
                $error = 'Too many attempts. Please wait a few minutes and try again.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\A[0-9]{1,10}\z/', $code)) {
                $error = 'Enter an email address and a numeric ACP club code.';
            } elseif ($verified) {
                try {
                    if ($this->allowed('request', 5, 600)) {
                        $this->sendLink($email, (int) $code);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Password reset request failed.');
                }
                // Give matches, misses and throttled requests the same response.
                usleep(max(0, 750000 - (int) ((microtime(true) - $start) * 1000000)));
                return $this->message('Check your email',
                    'If the details match an eligible account, a reset link will be sent to its email address. Check your spam folder and use the newest link.');
            }
        }
        $this->viewData += compact('email', 'code', 'error');
        $this->viewData['captcha'] = $captcha->render();
        return $this->load_view(['forgot_password']);
    }

    private function sendLink(string $email, int $region): void
    {
        $model = model(ResetModel::class);
        $user = $model->eligibleUser($email, $region);
        if (!$user || !service('throttler')->check('reset_user_' . $user['id'], 3, 3600)) {
            return;
        }
        $token = $model->issue($user, $region);
        if ($token !== null) {
            $this->notify($user['email'], 'Password reset',
                "Use this link to choose a new password for Randonneuring.org within 30 minutes:\n\n"
                . "https://randonneuring.org/reset_password#$token\n\n"
                . "Only the latest link works, and it can be used once. If you didn't request this, ignore this message.", true);
        }
    }

    public function reset()
    {
        $this->protectPage();
        $error = $token = '';
        if (strtoupper($this->request->getMethod()) === 'POST') {
            if (!$this->allowed('redeem', 20, 600)) {
                return $this->message('Too many attempts', 'Please wait a few minutes before reopening your email link.');
            }
            $token = $this->field('token');
            $password = $this->field('password');
            if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
                return $this->invalidLink();
            }
            if (mb_strlen(trim($password)) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                $error = 'Use at least 8 characters and no more than 72 bytes.';
            } elseif ($password !== $this->field('confirm')) {
                $error = 'The passwords did not match. Enter both again.';
            } else {
                try {
                    $email = model(ResetModel::class)->redeem($token, $password);
                } catch (\Throwable $e) {
                    log_message('error', 'Password reset transaction failed.');
                    return $this->message('Unable to reset password', 'Please reopen your email link and try again later.');
                }
                if ($email === null) {
                    return $this->invalidLink();
                }
                $this->clearSession();
                $this->session->regenerate(true);
                $this->viewData['session'] = ['logged_in' => false];
                $this->notify($email, 'Password changed',
                    "Your Randonneuring.org password has been changed. If you did not do this, contact the Webmaster immediately at https://randonneuring.org/contact/webmaster");
                return $this->message('Password changed', 'Log in with your new password.');
            }
        }
        $this->viewData += compact('error', 'token');
        return $this->load_view(['reset_password']);
    }

    private function invalidLink()
    {
        return $this->message('Invalid or expired link', 'Please request a new password reset link.', true);
    }

    private function message(string $heading, string $text, bool $retry = false)
    {
        $this->viewData += compact('heading', 'text', 'retry');
        return $this->load_view(['password_reset_message']);
    }

    private function notify(string $email, string $subject, string $body, bool $containsLink = false): void
    {
        $webmaster = null;
        try {
            $address = ContactRecipient::resolve('webmaster')->email();
            if (strcasecmp($address, $email) !== 0) {
                $webmaster = $address;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Cannot resolve the webmaster for password reset notifications.');
        }

        // The reset link grants account access. Only copy the confirmation verbatim.
        $this->sendEmail($email, $subject, $body, $containsLink ? null : $webmaster);
        if ($containsLink && $webmaster !== null) {
            $this->sendEmail($webmaster, 'Password reset requested',
                "A password reset was requested for $email. No password has been changed by this request.");
        }
    }

    private function sendEmail(string $email, string $subject, string $body, ?string $bcc = null): void
    {
        try {
            $mail = Services::email(null, false);
            $mail->setMailType('text');
            $mail->setWordWrap(false);
            $mail->setFrom('noreply@randonneuring.org', 'Randonneuring.org');
            $mail->setTo($email);
            if ($bcc !== null) {
                $mail->setBCC($bcc);
            }
            $mail->setSubject('Randonneuring.org ' . $subject);
            $mail->setMessage($body);
            if ($mail->send()) {
                return;
            }
        } catch (\Throwable $e) {
            // Mail diagnostics can include the reset URL.
        }
        log_message('error', 'Password reset email could not be sent.');
    }
}
