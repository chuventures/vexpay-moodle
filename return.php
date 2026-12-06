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

/**
 * Where the VEX Pay checkout sends the buyer back. Re-reads the payment from VEX Pay; never trusts the URL.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

$id = required_param('id', PARAM_INT);
$key = required_param('key', PARAM_ALPHANUM);
$canceled = optional_param('canceled', 0, PARAM_BOOL);

require_login(null, false);

$processor = \paygw_vexpay\local\moodle_port::processor();
$params = ['id' => $id, 'key' => $key] + ($canceled ? ['canceled' => 1] : []);
$PAGE->set_url(new moodle_url('/payment/gateway/vexpay/return.php', $params));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('returntitle', 'paygw_vexpay'));
$PAGE->set_heading(get_string('returntitle', 'paygw_vexpay'));

if (!$processor->is_return_key($id, $key)) {
    throw new moodle_exception('error:returnlink', 'paygw_vexpay');
}
$row = $processor->recheck($id);
if ($row === null || (int) $row['userid'] !== (int) $USER->id) {
    throw new moodle_exception('error:returnlink', 'paygw_vexpay');
}

$successurl = \core_payment\helper::get_success_url($row['component'], $row['paymentarea'], (int) $row['itemid']);

if ($row['paymentid'] !== null) {
    redirect($successurl, get_string('paymentconfirmed', 'paygw_vexpay'), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($row['followup'] === 'underpaid') {
    $message = get_string('paymentunderpaid', 'paygw_vexpay');
    $type = \core\output\notification::NOTIFY_ERROR;
} else if ($row['reported'] === 'failed') {
    redirect($successurl, get_string('paymentfailed', 'paygw_vexpay'), null, \core\output\notification::NOTIFY_WARNING);
} else if ($canceled && $row['status'] === null) {
    redirect($successurl, get_string('paymentcanceled', 'paygw_vexpay'), null, \core\output\notification::NOTIFY_INFO);
} else {
    $message = get_string('paymentpending', 'paygw_vexpay');
    $type = \core\output\notification::NOTIFY_INFO;
}

echo $OUTPUT->header();
echo $OUTPUT->notification($message, $type, false);
echo html_writer::div(
    $OUTPUT->single_button($PAGE->url, get_string('checkagain', 'paygw_vexpay'), 'get', ['type' => 'primary']) .
    html_writer::link($successurl, get_string('backtoitem', 'paygw_vexpay'), ['class' => 'btn btn-secondary ms-2']),
    'd-flex align-items-center'
);
echo $OUTPUT->footer();
