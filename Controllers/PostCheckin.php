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

namespace App\Controllers;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeZone;
use Psr\Log\LoggerInterface;

class PostCheckin extends EventProcessor
{


	public function initController(
		RequestInterface $request,
		ResponseInterface $response,
		LoggerInterface $logger
	) {
		parent::initController($request, $response, $logger);
	}


	////////////////////////////////////////////////////////////
	// 
	// CHECK IN
	//

	public function post_checkin($club_acp_code = null)
	{

		$status = 'OK';
		$rider_id = '?';
		$event_code = '?';

		try {

			$club = $this->regionModel->getClub($club_acp_code);
			if (empty($club)) {
				throw new \Exception("NO SUCH CLUB");
			}

			$d = $this->request->getJSON(true);

			if (empty($d)) throw new \Exception('NO DATA');

			if (
				empty($d['event_id']) || empty($d['app_version']) ||
				sizeof(explode('-', $d['event_id'])) != 2 ||
				empty($d['rider_id']) ||
				empty($d['start_style']) ||
				empty($d['timestamp']) ||
				empty($d['signature'])
			) {
				throw new \Exception('MISSING PARAMETER');
			}


			$app_version = $d['app_version'];
			$event_code = $d['event_id'];  // Global Event identifier Club-LEI
			$rider_id = $d['rider_id'];
			// Match only decimal IDs while the roster and check-in columns are INT.
			if ((!is_string($rider_id) && !is_int($rider_id))
				|| !preg_match('/\A0*[1-9][0-9]*\z/', (string) $rider_id)) {
				throw new \Exception('INVALID RIDER ID');
			}

			$timestamp = $d['timestamp'];   // TODO compare with check in time
			$signature = $d['signature'];
			$start_style = $d['start_style'];


			if (false == $this->is_acceptable_version($app_version))
				throw new \Exception("UPDATE APP. SERVER NEEDS v{$this->minimum_app_version}");

			$correct_signature = $this->make_signature($d, $club['epp_secret']);
			if ($signature != $correct_signature){
				 // $pt = "$timestamp-$event_code-$rider_id-???????";
				 throw new \Exception("INVALID DATA: ");
			}

			if (0 == preg_match('/^(\d+)-(\d+)$/', $event_code, $m)) {
				throw new \Exception('INVALID EVENT ID');
			}

			list($all, $json_club_code, $local_event_id) = $m;
			// list($json_club_code, $json_local_event_id) = explode('-', $json_event_id);

			if ($club_acp_code != $json_club_code) throw new \Exception('INCONSISTENT PARAMETERS');

			// The local event ID is the primary key into events. As such, 
			// the club code is an unecessary constraint. That being said, 
			// if the club code isn't correct for the selected event, the
			// overconstrained search will reveal this. 

			$event = $this->eventModel->getEvent($club_acp_code, $local_event_id);

			if (empty($event)) {
				throw new \Exception("NO SUCH EVENT");
			}

			// Require this event's roster entry before writing any controls or results.
			$entry = $this->rosterModel->get_record($local_event_id, $rider_id);
			if (!$entry) {
				throw new \Exception('RIDER NOT ON EVENT ROSTER');
			}

			if(key_exists('control_index', $d)) 
			  $checkin_control_index=$d['control_index'];
			else
			  $checkin_control_index=-1;  // result upload, not at controletimes


			//  Maybe someday have checkins at places other than controls
			//
			// 			if(empty($d['control_index'])){
			// 				$notes[]="Check In between controls.";
			// 			}

			$preride = ($start_style == "preRide");

			if (key_exists('comment', $d) && !empty($d['comment']))
				$comment = $d['comment'];
			else
				$comment = "";

			if (key_exists('outcome', $d)) $outcome = $d['outcome'];

			if (
				isset($outcome) && is_array($outcome) &&
				array_key_exists('overall_outcome', $outcome) &&
				array_key_exists('check_in_times', $outcome) &&
				is_array($outcome['check_in_times'])
			) {
				$overall_outcome = $outcome['overall_outcome'];
				$check_in_times = $outcome['check_in_times'];

				if(array_key_exists('check_in_comments', $outcome))
				  $check_in_comments = $outcome['check_in_comments'];
				else
				  $check_in_comments = [];

				$this->checkinModel->record(
					$local_event_id,
					$rider_id,
					$checkin_control_index,
					$check_in_times,
					$check_in_comments,
					($preride) ? 1 : 0,
					$comment,
					$d
				);

				if ($entry['result'] !== 'finish') {
					$this->rosterModel->record_result(
						$local_event_id, $rider_id, $overall_outcome, $d['finish_elapsed_time'] ?? null
					);
				}
			} else {
				throw new \Exception('NO OUTCOMES');
			}
		} catch (\Exception $e) {
			$status = $e->GetMessage();
		}

		$response = ['status' => $status, 'event_id' => $event_code, 'rider_id' => $rider_id];
		$this->emit_json($response);
	}

	private function make_signature($d, $epp_secret)
	{
		extract($d);
		$plaintext = "$timestamp-$event_id-$rider_id-$epp_secret";
		$ciphertext = hash('sha256', $plaintext);
		return strtoupper(substr($ciphertext, 0, 8));
	}

	private function is_acceptable_version($ver)
	{
		list($a, $b, $c) = explode('.', $ver);
		list($ar, $br, $cr) = explode('.', $this->minimum_app_version);

		if ((int)$a > (int)$ar) return true;
		if ((int)$a < (int)$ar) return false;
		if ((int)$b > (int)$br) return true;
		if ((int)$b < (int)$br) return false;
		if ((int)$c >= (int)$cr) return true;

		return false;
	}
}
