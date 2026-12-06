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

namespace paygw_vexpay;

use paygw_vexpay\local\config;
use paygw_vexpay\local\moodle_port;
use paygw_vexpay\local\plugin;

/**
 * The VEX Pay payment gateway: buyers pay on VEX Pay's hosted checkout.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /**
     * The currencies VEX Pay's hosted checkout accepts.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return plugin::CURRENCIES;
    }

    /**
     * The VEX Pay fields of a payment account.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('select', 'mode', get_string('mode', 'paygw_vexpay'), [
            'test' => get_string('mode:test', 'paygw_vexpay'),
            'live' => get_string('mode:live', 'paygw_vexpay'),
        ]);
        $mform->setDefault('mode', 'test');
        $mform->addHelpButton('mode', 'mode', 'paygw_vexpay');

        foreach (config::MODES as $mode) {
            $mform->addElement('passwordunmask', $mode . 'apikey', get_string($mode . 'apikey', 'paygw_vexpay'));
            $mform->setType($mode . 'apikey', PARAM_ALPHANUMEXT);
            $mform->addHelpButton($mode . 'apikey', 'apikey', 'paygw_vexpay');

            $mform->addElement('passwordunmask', $mode . 'webhooksecret', get_string($mode . 'webhooksecret', 'paygw_vexpay'));
            $mform->setType($mode . 'webhooksecret', PARAM_ALPHANUMEXT);
            $mform->addHelpButton($mode . 'webhooksecret', 'webhooksecret', 'paygw_vexpay');
        }

        $webhookurl = (new \moodle_url('/payment/gateway/vexpay/webhook.php'))->out(false);
        $mform->addElement(
            'static',
            'webhookurl',
            get_string('webhookurl', 'paygw_vexpay'),
            \html_writer::tag('code', s($webhookurl)) . \html_writer::div(
                get_string('webhookurl_desc', 'paygw_vexpay', [
                'events' => implode(', ', plugin::WEBHOOK_EVENTS),
                ]),
                'form-text text-muted'
            )
        );
    }

    /**
     * Checks the fields, and the key of the chosen mode with VEX Pay when the gateway is enabled.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors form errors (passed by reference)
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        $values = (array) $data;
        foreach (config::validate($values) as $field => $stringid) {
            $errors[$field] = get_string($stringid, 'paygw_vexpay');
        }
        if (!empty($values['enabled']) && !isset($errors[config::mode($values) . 'apikey'])) {
            $mode = config::mode($values);
            $problem = moodle_port::processor()->check_key(config::api_key($values, $mode));
            if ($problem === 'invalid') {
                $errors[$mode . 'apikey'] = get_string('error:keyrefused', 'paygw_vexpay');
            } else if ($problem === 'unreachable') {
                $errors[$mode . 'apikey'] = get_string('error:keyunchecked', 'paygw_vexpay');
            }
        }
        if (!empty($values['enabled']) && $errors !== [] && !isset($errors['enabled'])) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
