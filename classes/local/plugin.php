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
 * Fixed values of the VEX Pay gateway.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plugin {
    /** Name in the VexPay-Client header. */
    public const NAME = 'vexpay-moodle';

    /** Plugin version, same as version.php $plugin->release and the VERSION file. */
    public const VERSION = '0.1.1';

    /** Prefix of every checkout reference this plugin creates. */
    public const PREFIX = 'mdl_';

    /** Gateway name in Moodle (payment/gateway/vexpay). */
    public const GATEWAY = 'vexpay';

    /** Currencies VEX Pay's hosted checkout accepts: amountUsd or amountVes. */
    public const CURRENCIES = ['USD', 'VES'];

    /** Events the merchant subscribes the webhook to. */
    public const WEBHOOK_EVENTS = [
        'payment.pending',
        'payment.completed',
        'payment.failed',
        'payment.canceled',
        'payment.reversed',
    ];

    /** An open attempt is re-read by the scheduled task once it has been quiet this long. */
    public const QUIET_SECONDS = 600;

    /** Attempts re-read per scheduled task run. */
    public const BATCH = 50;

    /** Open attempts older than this are no longer re-read (the checkout session expired long ago). */
    public const MAX_AGE_SECONDS = 30 * 86400;

    /** Seconds to wait for another process holding the same attempt. */
    public const LOCK_SECONDS = 20;

    /**
     * The platform part of the VexPay-Client header.
     *
     * @param string $release Moodle's $CFG->release, e.g. "4.5.2+ (Build: 20250221)"
     * @return array{name: string, version?: string}
     */
    public static function platform(string $release): array {
        $version = preg_match('/^([0-9][0-9A-Za-z.+-]{0,31})/', trim($release), $m) === 1 ? $m[1] : null;
        return $version === null ? ['name' => 'moodle'] : ['name' => 'moodle', 'version' => $version];
    }
}
