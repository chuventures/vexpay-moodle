<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace paygw_vexpay\local;

/**
 * The gateway configuration of one payment account: mode, a key and a webhook signing secret per mode.
 *
 * Fields (as the account gateway form saves them): mode (test|live), testapikey, liveapikey,
 * testwebhooksecret, livewebhooksecret.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** Modes, in the order the form lists them. */
    public const MODES = ['test', 'live'];

    /**
     * The mode the account takes payments in.
     *
     * @param array $config
     * @return string test or live
     */
    public static function mode(array $config): string {
        return ($config['mode'] ?? 'test') === 'live' ? 'live' : 'test';
    }

    /**
     * The API key of a mode.
     *
     * @param array $config
     * @param string $mode
     * @return string empty when not set
     */
    public static function api_key(array $config, string $mode): string {
        return trim((string) ($config[$mode . 'apikey'] ?? ''));
    }

    /**
     * The webhook signing secret of a mode.
     *
     * @param array $config
     * @param string $mode
     * @return string|null null when not set
     */
    public static function webhook_secret(array $config, string $mode): ?string {
        $secret = trim((string) ($config[$mode . 'webhooksecret'] ?? ''));
        return $secret === '' ? null : $secret;
    }

    /**
     * Whether a key is a test key (VEX Pay test keys carry _test_).
     *
     * @param string $key
     * @return string test or live
     */
    public static function key_mode(string $key): string {
        return str_contains($key, '_test_') || str_starts_with($key, 'test_') ? 'test' : 'live';
    }

    /**
     * Checks the form fields that don't need VEX Pay.
     *
     * @param array $data the submitted form, as an array
     * @return array<string, string> field => paygw_vexpay string id
     */
    public static function validate(array $data): array {
        $errors = [];
        foreach (self::MODES as $mode) {
            $key = self::api_key($data, $mode);
            if ($key !== '' && preg_match('/^[A-Za-z0-9_\-]{10,200}$/', $key) !== 1) {
                $errors[$mode . 'apikey'] = 'error:keyformat';
            } else if ($key !== '' && self::key_mode($key) !== $mode) {
                $errors[$mode . 'apikey'] = $mode === 'live' ? 'error:testkeyinlive' : 'error:livekeyintest';
            }
            $secret = self::webhook_secret($data, $mode);
            if ($secret !== null && preg_match('/^[A-Za-z0-9_\-]{8,200}$/', $secret) !== 1) {
                $errors[$mode . 'webhooksecret'] = 'error:secretformat';
            }
        }
        if (!empty($data['enabled']) && self::api_key($data, self::mode($data)) === '') {
            $errors[self::mode($data) . 'apikey'] = 'error:keyrequired';
        }
        return $errors;
    }
}
