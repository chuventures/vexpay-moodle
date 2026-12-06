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

namespace paygw_vexpay\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_payment\helper;
use paygw_vexpay\local\checkout_error;
use paygw_vexpay\local\moodle_port;
use paygw_vexpay\local\plugin;

/**
 * Opens (or reuses) the VEX Pay hosted checkout for one payable item of the current user.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_checkout extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Component'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area in the component'),
            'itemid' => new external_value(PARAM_INT, 'An identifier for payment area in the component'),
            'description' => new external_value(PARAM_TEXT, 'What is being paid for', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Creates the checkout session; the amount and currency come from the payable, never from the browser.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string $description
     * @return array{success: bool, url: string, message: string}
     */
    public static function execute(string $component, string $paymentarea, int $itemid, string $description = ''): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'description' => $description,
        ]);
        self::validate_context(\context_system::instance());

        $payable = helper::get_payable($params['component'], $params['paymentarea'], $params['itemid']);
        $currency = $payable->get_currency();
        $surcharge = helper::get_gateway_surcharge(plugin::GATEWAY);
        $amount = helper::get_rounded_cost($payable->get_amount(), $currency, $surcharge);

        // Enabled only when both the payment account and its VEX Pay gateway are.
        $config = (new moodle_port())->gateway_config((int) $payable->get_account_id());

        try {
            $url = moodle_port::processor()->start([
                'accountid' => (int) $payable->get_account_id(),
                'component' => $params['component'],
                'paymentarea' => $params['paymentarea'],
                'itemid' => $params['itemid'],
                'userid' => (int) $USER->id,
                'amount' => $amount,
                'currency' => $currency,
                'description' => trim(strip_tags($params['description'])),
            ], $config, static function (int $id, string $key): array {
                $base = new \moodle_url('/payment/gateway/vexpay/return.php', ['id' => $id, 'key' => $key]);
                $cancel = new \moodle_url($base, ['canceled' => 1]);
                return ['success' => $base->out(false), 'cancel' => $cancel->out(false)];
            });
        } catch (checkout_error $e) {
            return ['success' => false, 'url' => '', 'message' => get_string($e->stringid, 'paygw_vexpay')];
        }

        return ['success' => true, 'url' => $url, 'message' => ''];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the checkout is open'),
            'url' => new external_value(PARAM_URL, 'The VEX Pay hosted checkout URL'),
            'message' => new external_value(PARAM_TEXT, 'Why the checkout could not be opened'),
        ]);
    }
}
