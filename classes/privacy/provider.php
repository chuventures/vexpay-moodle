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

namespace paygw_vexpay\privacy;

use core_payment\privacy\paygw_provider;
use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\provider as metadata_provider;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\core_userlist_provider;
use core_privacy\local\request\plugin\provider as request_provider;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: one row per checkout attempt in {paygw_vexpay}, tied to the user who paid.
 *
 * Attempts that became a Moodle payment are exported and deleted with that payment (paygw_provider).
 * Attempts that never did (abandoned or failed checkouts) belong to the user's own context.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements core_userlist_provider, metadata_provider, paygw_provider, request_provider {
    /**
     * What is stored and what is sent to VEX Pay.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_vexpay', [
            'userid' => 'privacy:metadata:paygw_vexpay:userid',
            'component' => 'privacy:metadata:paygw_vexpay:component',
            'itemid' => 'privacy:metadata:paygw_vexpay:itemid',
            'amount' => 'privacy:metadata:paygw_vexpay:amount',
            'currency' => 'privacy:metadata:paygw_vexpay:currency',
            'reference' => 'privacy:metadata:paygw_vexpay:reference',
            'vexpaymentid' => 'privacy:metadata:paygw_vexpay:vexpaymentid',
            'method' => 'privacy:metadata:paygw_vexpay:method',
            'status' => 'privacy:metadata:paygw_vexpay:status',
            'timecreated' => 'privacy:metadata:paygw_vexpay:timecreated',
        ], 'privacy:metadata:paygw_vexpay');
        $collection->add_external_location_link('vexpay', [
            'amount' => 'privacy:metadata:vexpay:amount',
            'description' => 'privacy:metadata:vexpay:description',
            'reference' => 'privacy:metadata:vexpay:reference',
        ], 'privacy:metadata:vexpay');
        return $collection;
    }

    /**
     * Contexts with attempts of a user that are not tied to a Moodle payment.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT ctx.id
               FROM {context} ctx
               JOIN {paygw_vexpay} v ON v.userid = ctx.instanceid AND ctx.contextlevel = :contextlevel
              WHERE v.userid = :userid AND v.paymentid IS NULL",
            ['contextlevel' => CONTEXT_USER, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with unpaid attempts in a user context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            "SELECT userid FROM {paygw_vexpay} WHERE userid = :userid AND paymentid IS NULL",
            ['userid' => $context->instanceid]
        );
    }

    /**
     * Exports a user's unpaid attempts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_user || (int) $context->instanceid !== $userid) {
                continue;
            }
            $records = $DB->get_records_select(
                'paygw_vexpay',
                'userid = :userid AND paymentid IS NULL',
                ['userid' => $userid],
                'id ASC'
            );
            if (!$records) {
                continue;
            }
            writer::with_context($context)->export_data(
                [get_string('gatewayname', 'paygw_vexpay')],
                (object) ['attempts' => array_values(array_map([self::class, 'export_row'], $records))]
            );
        }
    }

    /**
     * Deletes unpaid attempts in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_user) {
            $DB->delete_records_select(
                'paygw_vexpay',
                'userid = :userid AND paymentid IS NULL',
                ['userid' => $context->instanceid]
            );
        }
    }

    /**
     * Deletes a user's unpaid attempts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
                $DB->delete_records_select('paygw_vexpay', 'userid = :userid AND paymentid IS NULL', ['userid' => $userid]);
            }
        }
    }

    /**
     * Deletes unpaid attempts of the approved users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        $userids = array_map('intval', $userlist->get_userids());
        if ($context instanceof \context_user && in_array((int) $context->instanceid, $userids, true)) {
            self::delete_data_for_all_users_in_context($context);
        }
    }

    /**
     * Exports the VEX Pay details of one Moodle payment.
     *
     * @param \context $context
     * @param array $subcontext
     * @param \stdClass $payment
     */
    public static function export_payment_data(\context $context, array $subcontext, \stdClass $payment) {
        global $DB;
        $record = $DB->get_record('paygw_vexpay', ['paymentid' => $payment->id]);
        if (!$record) {
            return;
        }
        $subcontext[] = get_string('gatewayname', 'paygw_vexpay');
        writer::with_context($context)->export_data($subcontext, (object) self::export_row($record));
    }

    /**
     * Deletes the VEX Pay details of the given payments.
     *
     * @param string $paymentsql
     * @param array $paymentparams
     */
    public static function delete_data_for_payment_sql(string $paymentsql, array $paymentparams) {
        global $DB;
        $DB->delete_records_select('paygw_vexpay', "paymentid IN ({$paymentsql})", $paymentparams);
    }

    /**
     * The exported fields of one attempt (no keys, secrets or URLs).
     *
     * @param \stdClass $record
     * @return array<string, mixed>
     */
    private static function export_row(\stdClass $record): array {
        return [
            'reference' => $record->reference,
            'vexpaymentid' => $record->vexpaymentid,
            'amount' => $record->amount,
            'currency' => $record->currency,
            'method' => $record->method,
            'status' => $record->status,
            'timecreated' => transform::datetime($record->timecreated),
        ];
    }
}
