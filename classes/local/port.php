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
 * Everything the processor needs from Moodle. moodle_port is the real one; the standalone tests use a fake.
 *
 * An attempt row is an array with the columns of {paygw_vexpay}: id, accountid, component, paymentarea,
 * itemid, userid, amount, currency, mode, reference, sessionid, checkouturl, vexpaymentid, method, status,
 * reported, closed, canceled, followup, syncfailures, nextsyncat, alerted, paymentid, timelastchecked,
 * timecreated, timemodified.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface port {
    /**
     * Unix time.
     *
     * @return int
     */
    public function now(): int;

    /**
     * A secret of this site, for return links (stored once in the plugin config).
     *
     * @return string
     */
    public function site_secret(): string;

    /**
     * A short id of this site, so references from two Moodle sites on one VEX Pay account never meet.
     *
     * @return string 8 lowercase hex characters
     */
    public function site_tag(): string;

    /**
     * The VEX Pay configuration of a payment account (keys, secrets, mode, enabled).
     *
     * @param int $accountid
     * @return array<string, mixed> empty when the account has no VEX Pay gateway
     */
    public function gateway_config(int $accountid): array;

    /**
     * One attempt by id.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array;

    /**
     * One attempt by its checkout reference.
     *
     * @param string $reference
     * @return array<string, mixed>|null
     */
    public function find_by_reference(string $reference): ?array;

    /**
     * The newest attempt of a user for an item that is still open (session not closed, not paid).
     *
     * @param int $userid
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @return array<string, mixed>|null
     */
    public function find_open(int $userid, string $component, string $paymentarea, int $itemid): ?array;

    /**
     * Inserts an attempt.
     *
     * @param array $row without id
     * @return int the new id
     */
    public function insert(array $row): int;

    /**
     * Updates columns of an attempt.
     *
     * @param int $id
     * @param array $fields
     */
    public function update(int $id, array $fields): void;

    /**
     * Attempts the scheduled task re-reads: open ones quiet since $quietbefore (not older than $createdafter),
     * and failed deliveries that are due.
     *
     * @param int $quietbefore
     * @param int $createdafter
     * @param int $now
     * @param int $limit
     * @return list<array<string, mixed>>
     */
    public function due(int $quietbefore, int $createdafter, int $now, int $limit): array;

    /**
     * Runs $fn while holding the lock of one attempt, so the webhook, the buyer's return and the task never
     * apply the same change twice.
     *
     * @param int $id
     * @param callable $fn
     * @return mixed what $fn returns
     * @throws lock_busy when the lock can't be taken in time
     */
    public function locked(int $id, callable $fn): mixed;

    /**
     * Records the payment in Moodle and delivers the order (core_payment save_payment + deliver_order), all
     * in one transaction that also stores the Moodle payment id on the attempt. Throws when anything fails;
     * then nothing is kept.
     *
     * @param array $row
     * @return int the Moodle payment id
     */
    public function deliver(array $row): int;

    /**
     * Writes a line to the site's log (never a key or a secret).
     *
     * @param string $message
     */
    public function log(string $message): void;
}
