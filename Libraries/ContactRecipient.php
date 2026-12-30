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
use RuntimeException;

final class ContactRecipient
{
    private string $email;
    private array $details;

    /** Resolve again on POST. Never take a recipient address from the form. */
    public static function resolve(string $destination = 'general', ?string $code = null): self
    {
        if ($destination === 'event') {
            return self::forEvent($code);
        }

        if ($destination === 'region') {
            if (!preg_match('/^[0-9]+$/D', $code ?? '')) {
                throw new InvalidArgumentException('Invalid region code.');
            }
            $region = model('Region')->select('id, region_name')->find($code);
            if (!$region) {
                throw new InvalidArgumentException('Unknown region.');
            }
            return new self(
                model('Rba')->getContactByRegion((int) $region['id']),
                'Regional Contact',
                $region['region_name'],
                (int) $region['id']
            );
        }

        if ($code !== null || $destination === '') {
            throw new InvalidArgumentException('Invalid contact destination.');
        }

        $roles = model('Role');
        $role = $roles->findByRole($destination);
        if (!$role) {
            throw new InvalidArgumentException('Unknown contact role.');
        }
        return new self(
            $roles->getContactByRole($role['role']),
            $role['title'],
            '',
            null,
            $role['description'] ?? ''
        );
    }

    private static function forEvent(?string $code): self
    {
        $events = model('Event');
        // The public code includes the region. Only a valid event can fall back.
        $event = $events->eventByCode($code);
        $user = model('Organizer')->getContactByEvent((int) $event['event_id']);
        $title = 'Event Organizer';
        if ($user === null) {
            $user = model('Rba')->getContactByRegion((int) $event['region_id']);
            $title = 'Regional Contact';
        }

        $context = $events->nameDist($event) . ' (' . $events->getEventCode($event) . ')'
            . ' — ' . $event['region_name'];
        return new self($user, $title, $context, (int) $event['region_id']);
    }

    private function __construct(?array $user, string $title, string $context, ?int $regionId, string $description = '')
    {
        if (!$user || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('No contact is available for this destination.');
        }
        $this->email = $user['email'];
        $this->details = [
            'name' => trim($user['first'] . ' ' . $user['last']),
            'title' => $title,
            'context' => $context,
            'region_id' => $regionId,
            'description' => $description,
        ];
    }

    /** Plain text only. Escape each field in the view. */
    public function viewData(): array
    {
        return $this->details;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function subjectPrefix(): string
    {
        $label = $this->details['title'];
        if ($this->details['context'] !== '') {
            $label .= ' — ' . $this->details['context'];
        }
        return '[Randonneuring.org] [' . str_replace(["\r", "\n"], ' ', $label) . '] ';
    }
}
