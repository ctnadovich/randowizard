<?php

//    Randonneuring.org Website Software
//    Copyright (C) 2026 randowizard-harness contributors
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

// Ride options set by the organizer for a region, an event or a single
// control, such as the control proximity radius. A more specific level
// overrides a broader one, option by option. They are published in the event
// JSON (for eBrevet), and other features may read them too.
//
// Each option is stored in its own nullable column, with the option's name,
// on both the region and the event table. NULL means not set, so the broader
// level applies.
//
// This class only works on arrays that have already been fetched; it does
// no database or network access.

class RideOptions
{

	// option name (also the column name) => type
	const OPTIONS = [
		'proximity_radius' => 'radius',          // integer metres, > 0
		'ignore_open_close_times' => 'bool',
		'start_codes_disabled' => 'bool',
	];

	// Options that may also be set on a single control. Start codes apply
	// to the whole ride, so they are set for the region or event only.
	const CONTROL_OPTIONS = ['proximity_radius', 'ignore_open_close_times'];

	// option name => label on the organizer's editing form
	const LABELS = [
		'proximity_radius' => 'Proximity radius (m)',
		'ignore_open_close_times' => 'Ignore open/close times',
		'start_codes_disabled' => 'Disable start codes',
	];

	// Key of the resolved options in the published event JSON.
	const PUBLISHED_KEY = 'ride_options';

	// The joined event row selects event.* and region.*, so a column of the
	// same name in both tables would hide the event's value. select_sql()
	// adds the columns again under these prefixes.
	const REGION_PREFIX = 'region_';
	const EVENT_PREFIX = 'event_';

	// Largest radius a form may save (fits a signed INT column).
	const MAX_RADIUS = 999999999;

	// Form values of a flag: not set (inherit from the broader level), yes, no.
	const FLAG_VALUES = ['' => 'Not set', '1' => 'Yes', '0' => 'No'];

	// Returns a list of problems with $options, empty if all are valid.
	// A null value means "not set" and is not a problem.
	public function validate($options)
	{
		$errors = [];
		if (!is_array($options)) {
			return ['Ride options must be an array.'];
		}
		foreach ($options as $name => $value) {
			$error = $this->option_error($name, $value);
			if ($error !== null) $errors[] = $error;
		}
		return $errors;
	}

	// Per option: the control value if set, else the event value, else the
	// region value. Options set at no level are absent. Invalid entries are
	// ignored at every level, as are control values of options that are not
	// CONTROL_OPTIONS.
	public function resolve($region = [], $event = [], $control = [])
	{
		return array_merge(
			$this->valid_options($region),
			$this->valid_options($event),
			array_intersect_key($this->valid_options($control), array_flip(self::CONTROL_OPTIONS))
		);
	}

	// Adds resolved options to a published event: region and event options on
	// the event itself, control options on the entry of that control only.
	// $control_options is keyed by index into $published['controls'].
	// Nothing is added where no option is set.
	public function publish($published, $region = [], $event = [], $control_options = [])
	{
		$event_options = $this->resolve($region, $event);
		if (!empty($event_options)) {
			$published[self::PUBLISHED_KEY] = $event_options;
		}

		if (is_array($control_options) && isset($published['controls']) && is_array($published['controls'])) {
			foreach ($control_options as $i => $options) {
				if (!array_key_exists($i, $published['controls'])) continue;
				$options = $this->resolve([], [], $options);
				if (!empty($options)) {
					$published['controls'][$i][self::PUBLISHED_KEY] = $options;
				}
			}
		}

		return $published;
	}

	// Options from a database row, reading each option's column under
	// $prefix. NULL, missing and invalid values are not set. The database
	// may return numbers as strings, so "300" and "1"/"0" are accepted.
	public function from_columns($row, $prefix = '')
	{
		$options = [];
		if (!is_array($row)) return $options;
		foreach (self::OPTIONS as $name => $type) {
			$value = $this->column_value($type, $row[$prefix . $name] ?? null);
			if ($value !== null) $options[$name] = $value;
		}
		return $options;
	}

	// Options set by the hashtag attributes of a Ride with GPS control
	// description (Rwgps::parse_description()), for example
	// #proximity_radius=800 #ignore_open_close_times=yes. Attributes that
	// are not CONTROL_OPTIONS, and invalid values, are ignored.
	public function from_attributes($attributes)
	{
		$options = [];
		if (!is_array($attributes)) return $options;
		foreach (self::CONTROL_OPTIONS as $name) {
			if (!array_key_exists($name, $attributes)) continue;
			$value = $this->attribute_value(self::OPTIONS[$name], $attributes[$name]);
			if ($value !== null) $options[$name] = $value;
		}
		return $options;
	}

	// One warning per option attribute with an invalid value, for the
	// route's control warnings.
	public function attribute_warnings($attributes, $controle_num)
	{
		$warnings = [];
		if (!is_array($attributes)) return $warnings;
		foreach (self::CONTROL_OPTIONS as $name) {
			if (!array_key_exists($name, $attributes)) continue;
			$type = self::OPTIONS[$name];
			if ($this->attribute_value($type, $attributes[$name]) !== null) continue;
			$value = is_scalar($attributes[$name]) ? (string)$attributes[$name] : '';
			$expected = ($type == 'bool') ? 'yes or no' : 'a positive whole number of metres';
			$warnings[] = "Invalid value '$value' for attribute '$name' of controle $controle_num; must be $expected.";
		}
		return $warnings;
	}

	// Control options of a route's controls (as Rwgps::extract_controles()
	// returns them), keyed by position in the list, for publish(). Controls
	// with no options are left out.
	public function control_options($controles)
	{
		$control_options = [];
		if (!is_array($controles)) return $control_options;
		$i = 0;
		foreach ($controles as $c) {
			$options = $this->from_attributes($c['attributes'] ?? []);
			if (!empty($options)) $control_options[$i] = $options;
			$i++;
		}
		return $control_options;
	}

	// SQL select list adding the region's and the event's option columns to
	// a query joining the event and region tables, under REGION_PREFIX and
	// EVENT_PREFIX.
	public static function select_sql($event_table = 'event', $region_table = 'region')
	{
		$columns = [];
		foreach (array_keys(self::OPTIONS) as $name) {
			$columns[] = "$event_table.$name as " . self::EVENT_PREFIX . $name;
			$columns[] = "$region_table.$name as " . self::REGION_PREFIX . $name;
		}
		return implode(', ', $columns);
	}

	// The region and event options of a joined event row (see select_sql()),
	// in the form published_edata() reads them.
	public function publish_input($row)
	{
		return [
			'region_ride_options' => $this->from_columns($row, self::REGION_PREFIX),
			'event_ride_options' => $this->from_columns($row, self::EVENT_PREFIX),
		];
	}

	// Field definitions for the editing forms: name (the column), label,
	// type, the allowed form values (null for the radius, a positive whole
	// number) and the validation rules for the Crud's setRule().
	public function form_fields()
	{
		$fields = [];
		foreach (self::OPTIONS as $name => $type) {
			$fields[] = [
				'name' => $name,
				'label' => self::LABELS[$name],
				'type' => $type,
				'values' => ($type == 'bool') ? self::FLAG_VALUES : null,
				'rules' => ($type == 'bool')
					? 'permit_empty|in_list[0,1]'
					: 'permit_empty|is_natural_no_zero|less_than_equal_to[' . self::MAX_RADIUS . ']',
			];
		}
		return $fields;
	}

	// Form value of a stored column value: '' when not set, else the radius
	// or '1'/'0' for a flag.
	public function form_value($name, $value)
	{
		if (!isset(self::OPTIONS[$name])) return '';
		$value = $this->column_value(self::OPTIONS[$name], $value);
		if ($value === null) return '';
		if (is_bool($value)) return $value ? '1' : '0';
		return (string)$value;
	}

	// HTML input for one option on the editing form, posted under the
	// option's column name. A blank value saves as NULL (not set).
	public function field_html($name, $value = null)
	{
		if (!isset(self::OPTIONS[$name])) return '';
		$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
		$value = $this->form_value($name, $value);
		$id = $h('field-' . $name);
		$n = $h($name);
		if (self::OPTIONS[$name] == 'radius') {
			return "<input type='number' min='1' max='" . self::MAX_RADIUS . "' step='1' id='$id' name='$n' value='" . $h($value) . "' class='form-control' />";
		}
		$html = "<select id='$id' name='$n' class='form-control'>";
		foreach (self::FLAG_VALUES as $v => $label) {
			$selected = ((string)$v === $value) ? ' selected' : '';
			$html .= "<option value='" . $h($v) . "'$selected>" . $h($label) . "</option>";
		}
		return $html . "</select>";
	}

	// Text for one option on the read-only view.
	public function field_text($name, $value = null)
	{
		$value = $this->form_value($name, $value);
		if ((self::OPTIONS[$name] ?? null) == 'bool') {
			return self::FLAG_VALUES[$value] ?? '';
		}
		return ($value === '') ? self::FLAG_VALUES[''] : $value;
	}

	// Adds the option fields to a Grocery CRUD editing screen: label,
	// validation, and inputs for add, edit, clone and read.
	public function add_crud_fields($crud)
	{
		foreach ($this->form_fields() as $f) {
			$name = $f['name'];
			$crud->displayAs($name, $f['label']);
			$crud->setRule($name, $f['label'], $f['rules']);
			$crud->callbackAddField($name, fn() => $this->field_html($name));
			$crud->callbackEditField($name, fn($value) => $this->field_html($name, $value));
			$crud->callbackCloneField($name, fn($value) => $this->field_html($name, $value));
			$crud->callbackReadField($name, fn($value) => htmlspecialchars($this->field_text($name, $value), ENT_QUOTES));
		}
		return $crud;
	}

	// A column value as an option value of $type, or null if not set or invalid.
	private function column_value($type, $value)
	{
		if ($value === null) return null;
		if (is_string($value)) {
			$value = trim($value);
			if ($value === '' || !ctype_digit($value)) return null;
			$digits = ltrim($value, '0');
			if (strlen($digits) > 9) return null;
			$value = (int)$digits;
		}
		switch ($type) {
			case 'radius':
				return (is_int($value) && $value > 0) ? $value : null;
			case 'bool':
				if ($value === true || $value === 1) return true;
				if ($value === false || $value === 0) return false;
				return null;
		}
		return null;
	}

	// A control description value as an option value of $type, or null if
	// invalid. A radius is a positive whole number of metres; a flag is
	// yes/no, true/false or 1/0, in any case.
	private function attribute_value($type, $value)
	{
		if (!is_string($value)) return null;
		$value = strtolower(trim($value));
		switch ($type) {
			case 'radius':
				if (!ctype_digit($value)) return null;
				$digits = ltrim($value, '0');
				if ($digits === '' || strlen($digits) > 9) return null;
				return (int)$digits;
			case 'bool':
				if (in_array($value, ['yes', 'true', '1'], true)) return true;
				if (in_array($value, ['no', 'false', '0'], true)) return false;
				return null;
		}
		return null;
	}

	private function valid_options($options)
	{
		$valid = [];
		if (!is_array($options)) return $valid;
		foreach ($options as $name => $value) {
			if ($value === null) continue;
			if ($this->option_error($name, $value) === null) {
				$valid[$name] = $value;
			}
		}
		return $valid;
	}

	private function option_error($name, $value)
	{
		if (!is_string($name) || !array_key_exists($name, self::OPTIONS)) {
			return "Unknown ride option: $name";
		}
		if ($value === null) return null;

		switch (self::OPTIONS[$name]) {
			case 'radius':
				if (!is_int($value) || $value <= 0) {
					return "Ride option $name must be a positive whole number of metres.";
				}
				break;
			case 'bool':
				if (!is_bool($value)) {
					return "Ride option $name must be true or false.";
				}
				break;
		}
		return null;
	}
}
