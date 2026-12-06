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

use core_payment\account;
use core_payment\helper;

/**
 * The processor's port onto Moodle: the {paygw_vexpay} table, payment accounts, locks and core_payment.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class moodle_port implements port {
    /** Table of payment attempts. */
    private const TABLE = 'paygw_vexpay';

    /**
     * The processor wired to this Moodle site.
     *
     * @return processor
     */
    public static function processor(): processor {
        global $CFG;
        $baseurl = get_config('paygw_vexpay', 'apibaseurl');
        // Only for testing against a local fake API; not shown in any settings page.
        $baseurl = is_string($baseurl) && $baseurl !== '' ? $baseurl : vexcore\Client::DEFAULT_BASE_URL;
        return new processor(new self(), plugin::platform((string) $CFG->release), $baseurl);
    }

    /**
     * Unix time.
     *
     * @return int
     */
    public function now(): int {
        return time();
    }

    /**
     * Secret for return links, created on first use.
     *
     * @return string
     */
    public function site_secret(): string {
        $secret = get_config('paygw_vexpay', 'returnsecret');
        if (!is_string($secret) || strlen($secret) < 32) {
            $secret = bin2hex(random_bytes(32));
            set_config('returnsecret', $secret, 'paygw_vexpay');
        }
        return $secret;
    }

    /**
     * Short id of this site.
     *
     * @return string
     */
    public function site_tag(): string {
        global $CFG;
        return substr(sha1((string) ($CFG->siteidentifier ?? $CFG->wwwroot)), 0, 8);
    }

    /**
     * The VEX Pay configuration of a payment account.
     *
     * @param int $accountid
     * @return array<string, mixed>
     */
    public function gateway_config(int $accountid): array {
        try {
            $account = new account($accountid);
        } catch (\Throwable $e) {
            return [];
        }
        $gateway = $account->get_gateways(false)[plugin::GATEWAY] ?? null;
        if ($gateway === null) {
            return [];
        }
        return $gateway->get_configuration() + ['enabled' => (bool) $gateway->get('enabled') && (bool) $account->get('enabled')];
    }

    /**
     * One attempt by id.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['id' => $id]);
        return $record ? (array) $record : null;
    }

    /**
     * One attempt by reference.
     *
     * @param string $reference
     * @return array<string, mixed>|null
     */
    public function find_by_reference(string $reference): ?array {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['reference' => $reference]);
        return $record ? (array) $record : null;
    }

    /**
     * The newest open attempt of a user for an item.
     *
     * @param int $userid
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @return array<string, mixed>|null
     */
    public function find_open(int $userid, string $component, string $paymentarea, int $itemid): ?array {
        global $DB;
        $records = $DB->get_records_select(
            self::TABLE,
            "userid = :userid AND component = :component AND paymentarea = :paymentarea AND itemid = :itemid
                AND closed = 0 AND paymentid IS NULL AND sessionid IS NOT NULL",
            ['userid' => $userid, 'component' => $component, 'paymentarea' => $paymentarea, 'itemid' => $itemid],
            'id DESC',
            '*',
            0,
            1
        );
        $record = reset($records);
        return $record ? (array) $record : null;
    }

    /**
     * Inserts an attempt.
     *
     * @param array $row
     * @return int
     */
    public function insert(array $row): int {
        global $DB;
        return (int) $DB->insert_record(self::TABLE, (object) $row);
    }

    /**
     * Updates an attempt.
     *
     * @param int $id
     * @param array $fields
     */
    public function update(int $id, array $fields): void {
        global $DB;
        $DB->update_record(self::TABLE, (object) (['id' => $id] + $fields));
    }

    /**
     * Attempts due for the scheduled task.
     *
     * @param int $quietbefore
     * @param int $createdafter
     * @param int $now
     * @param int $limit
     * @return list<array<string, mixed>>
     */
    public function due(int $quietbefore, int $createdafter, int $now, int $limit): array {
        global $DB;
        $records = $DB->get_records_select(
            self::TABLE,
            "(closed = 0 AND sessionid IS NOT NULL AND timelastchecked <= :quietbefore AND timecreated >= :createdafter)
                OR (nextsyncat > 0 AND nextsyncat <= :now)",
            ['quietbefore' => $quietbefore, 'createdafter' => $createdafter, 'now' => $now],
            'timelastchecked ASC, id ASC',
            '*',
            0,
            $limit
        );
        return array_values(array_map(static fn ($r): array => (array) $r, $records));
    }

    /**
     * Runs $fn holding the attempt's lock.
     *
     * @param int $id
     * @param callable $fn
     * @return mixed
     */
    public function locked(int $id, callable $fn): mixed {
        $factory = \core\lock\lock_config::get_lock_factory('paygw_vexpay');
        $lock = $factory->get_lock('attempt_' . $id, plugin::LOCK_SECONDS);
        if (!$lock) {
            throw new lock_busy('attempt ' . $id);
        }
        try {
            return $fn();
        } finally {
            $lock->release();
        }
    }

    /**
     * Records the payment and delivers the order in one transaction.
     *
     * @param array $row
     * @return int
     */
    public function deliver(array $row): int {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        try {
            $current = $DB->get_field(self::TABLE, 'paymentid', ['id' => $row['id']], MUST_EXIST);
            if ($current !== null) {
                // Delivered already (another process got here first): never deliver twice.
                $transaction->allow_commit();
                return (int) $current;
            }
            $paymentid = helper::save_payment(
                (int) $row['accountid'],
                (string) $row['component'],
                (string) $row['paymentarea'],
                (int) $row['itemid'],
                (int) $row['userid'],
                (float) $row['amount'],
                (string) $row['currency'],
                plugin::GATEWAY
            );
            $DB->set_field(self::TABLE, 'paymentid', $paymentid, ['id' => $row['id']]);
            $delivered = helper::deliver_order(
                (string) $row['component'],
                (string) $row['paymentarea'],
                (int) $row['itemid'],
                $paymentid,
                (int) $row['userid']
            );
            if (!$delivered) {
                throw new \moodle_exception('error:delivery', 'paygw_vexpay');
            }
            $transaction->allow_commit();
            return $paymentid;
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
    }

    /**
     * Writes a line to the PHP error log (and the task output when running in cron).
     *
     * @param string $message
     */
    public function log(string $message): void {
        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            mtrace('paygw_vexpay: ' . $message);
        } else {
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
            error_log('paygw_vexpay: ' . $message);
        }
    }
}
