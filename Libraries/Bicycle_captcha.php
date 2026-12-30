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

use InvalidArgumentException;

/**
 * Single-use vehicle challenge for CodeIgniter 4 POST forms.
 * Call verify() once per submission, independently of field validation.
 * Render a fresh challenge whenever the form is redisplayed.
 */
class Bicycle_captcha
{
    const SESSION_KEY = 'bicycle_captcha';
    const MAX_PENDING = 20;
    const ID_FIELD = 'bicycle_captcha_id';
    const PICKS_FIELD = 'bicycle_captcha_picks';

    private $session;
    private $last_error = '';
    private $options = [
        'count' => 8,
        'probability' => 50,
        'expiration' => 1800,
        'label' => 'Select all bicycles',
        'error' => 'Verification failed. Try again with the new pictures below.',
        'scope' => 'default',
    ];

    public function __construct($config = [])
    {
        $this->options = array_replace($this->options, $config);
        $o = $this->options;
        if (!is_int($o['count']) || $o['count'] < 2 || $o['count'] > 64
            || !is_int($o['probability']) || $o['probability'] < 0 || $o['probability'] > 100
            || !is_int($o['expiration']) || $o['expiration'] < 1) {
            throw new InvalidArgumentException('Invalid bicycle CAPTCHA count, probability or expiration.');
        }
        foreach (['label', 'error', 'scope'] as $key) {
            if (!is_string($o[$key]) || trim($o[$key]) === '') {
                throw new InvalidArgumentException("Invalid bicycle CAPTCHA option: $key");
            }
        }

        $this->session = session();
    }

    private function pending()
    {
        $pending = $this->session->get(self::SESSION_KEY);
        $now = time();
        return array_filter(is_array($pending) ? $pending : [], function ($entry) use ($now) {
            return $entry['expires'] > $now;
        });
    }

    private function escape($text)
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Return a fresh fieldset, including any error from the preceding verification. */
    public function render()
    {
        $id = bin2hex(random_bytes(16));
        $count = $this->options['count'];
        $others = ['car', 'truck', 'plane', 'rocket', 'taxi', 'space-shuttle'];
        // Reserve two distinct positions so neither "none" nor "all" can be correct.
        $bike = random_int(0, $count - 1);
        $other = ($bike + random_int(1, $count - 1)) % $count;
        $expected = [];
        $class = $this->last_error === '' ? 'capbike' : 'capbike capbike-error';
        $html = '<fieldset class="'.$class.'"><legend>'.$this->escape($this->options['label']).'</legend>';
        if ($this->last_error !== '') {
            $html .= '<div class="verror" role="alert">'.$this->escape($this->last_error).'</div>';
        }
        $html .= '<input type="hidden" name="'.self::ID_FIELD.'" value="'.$id.'">';
        for ($i = 0; $i < $count; $i++) {
            $value = 'v'.$i;
            if ($i === $bike || ($i !== $other && random_int(1, 100) <= $this->options['probability'])) {
                $icon = 'bicycle';
                $expected[] = $value;
            } else {
                $icon = $others[random_int(0, count($others) - 1)];
            }
            $html .= '<label><input type="checkbox" name="'.self::PICKS_FIELD.'[]" value="'.$value.'"'
                .' aria-label="'.str_replace('-', ' ', $icon).'">'
                .'<i class="fas fa-'.$icon.'" aria-hidden="true"></i></label> ';
        }

        $pending = $this->pending();
        $pending[$id] = [
            'scope' => $this->options['scope'],
            'expires' => time() + $this->options['expiration'],
            'expected' => $expected,
        ];
        $this->session->set(self::SESSION_KEY, array_slice($pending, -self::MAX_PENDING, null, true));
        return $html.'</fieldset>';
    }

    /** Verify the current POST or an explicitly supplied CI4 getPost() array. */
    public function verify(?array $post = null): bool
    {
        $this->last_error = $this->options['error'];
        $post ??= service('request')->getPost();
        $id = $post[self::ID_FIELD] ?? null;
        if (!is_string($id)) {
            return false;
        }

        $pending = $this->pending();
        if (!isset($pending[$id]) || $pending[$id]['scope'] !== $this->options['scope']) {
            return false;
        }

        // Consume on either outcome. Other tabs retain their own challenges.
        $expected = $pending[$id]['expected'];
        unset($pending[$id]);
        $this->session->set(self::SESSION_KEY, $pending);

        $picks = $post[self::PICKS_FIELD] ?? null;
        if (!is_array($picks) || count($picks) !== count($expected)) {
            return false;
        }
        foreach ($picks as $pick) {
            if (!is_string($pick)) {
                return false;
            }
        }
        sort($picks, SORT_STRING);
        sort($expected, SORT_STRING);
        if ($picks !== $expected) {
            return false;
        }

        $this->last_error = '';
        return true;
    }

    /** Plain text for callers providing their own error presentation. */
    public function error()
    {
        return $this->last_error;
    }
}
