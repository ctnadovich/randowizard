<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Single-use vehicle challenge for CodeIgniter 3 POST forms.
 * See assets/doc/architecture/README-bicycle-captcha.md.
 */
class Bicycle_captcha
{
    const SESSION_KEY = 'bicycle_captcha';
    const MAX_PENDING = 20;
    const ID_FIELD = 'bicycle_captcha_id';
    const PICKS_FIELD = 'bicycle_captcha_picks';

    private $ci;
    private $last_error = '';
    private $options = [
        'count' => 8,
        'probability' => 50,
        'expiration' => 1800,
        'label' => 'Select all bicycles',
        'error' => 'Please select all the bicycles and only the bicycles.',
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

        $this->ci =& get_instance();
        $this->ci->load->library('session');
    }

    /** Register a named callable on the scalar ID, since CI validates arrays per element. */
    public function set_rules()
    {
        $this->ci->load->library('form_validation');
        $this->ci->form_validation->set_rules(
            self::ID_FIELD, 'Bicycles',
            [['bicycle_check', [$this, 'verify']]],
            ['bicycle_check' => $this->escape($this->options['error'])]
        );
    }

    private function pending()
    {
        $pending = $this->ci->session->userdata(self::SESSION_KEY);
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
        $html = '<fieldset class="capbike"><legend>'.$this->escape($this->options['label']).'</legend>';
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
        $this->ci->session->set_userdata(self::SESSION_KEY, array_slice($pending, -self::MAX_PENDING, null, true));
        return $html.'</fieldset>';
    }

    /** Verify the current POST once, either directly or via CI Form Validation. */
    public function verify($value = null)
    {
        $this->last_error = $this->options['error'];
        $id = $this->ci->input->post(self::ID_FIELD);
        if (!is_string($id) || ($value !== null && $value !== $id)) {
            return false;
        }

        $pending = $this->pending();
        if (!isset($pending[$id]) || $pending[$id]['scope'] !== $this->options['scope']) {
            return false;
        }

        // Consume on either outcome. Other tabs retain their own challenges.
        $expected = $pending[$id]['expected'];
        unset($pending[$id]);
        $this->ci->session->set_userdata(self::SESSION_KEY, $pending);

        $picks = $this->ci->input->post(self::PICKS_FIELD);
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
