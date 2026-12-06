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

use paygw_vexpay\local\moodle_port;
use paygw_vexpay\local\plugin;
use paygw_vexpay\local\processor;

/**
 * The gateway on a real Moodle: enrolment on payment, paid through a fake VEX Pay API, delivered exactly once.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_vexpay\local\processor
 * @covers     \paygw_vexpay\local\moodle_port
 */
final class processor_test extends \advanced_testcase {
    /** @var array<string, array<string, mixed>> fake VEX Pay checkout sessions */
    private array $sessions = [];

    /** @var array<string, array<string, mixed>> fake VEX Pay payments */
    private array $payments = [];

    /**
     * A processor on this Moodle whose VEX Pay client talks to an in-memory fake.
     *
     * @return processor
     */
    private function processor(): processor {
        $transport = function (string $method, string $url, array $headers, ?string $body): array {
            $path = (string) parse_url($url, PHP_URL_PATH);
            if ($headers['x-api-key'] !== 'vxp_test_moodle_phpunit') {
                return ['status' => 401, 'headers' => [], 'body' => '{"message":"Invalid API key"}'];
            }
            if ($method === 'POST' && $path === '/v1/checkout/sessions') {
                $id = 'cs_' . (count($this->sessions) + 1);
                $this->sessions[$id] = ['id' => $id, 'status' => 'open', 'url' => 'https://pay.vexpay.test/pay/' . $id,
                    'paymentId' => null] + json_decode((string) $body, true);
                return ['status' => 201, 'headers' => [], 'body' => json_encode($this->sessions[$id])];
            }
            if ($method === 'GET' && preg_match('#^/v1/checkout/sessions/(.+)$#', $path, $m) && isset($this->sessions[$m[1]])) {
                return ['status' => 200, 'headers' => [], 'body' => json_encode($this->sessions[$m[1]])];
            }
            if ($method === 'GET' && preg_match('#^/v1/payments/(.+)$#', $path, $m) && isset($this->payments[$m[1]])) {
                return ['status' => 200, 'headers' => [], 'body' => json_encode($this->payments[$m[1]])];
            }
            return ['status' => 404, 'headers' => [], 'body' => '{"message":"Not found"}'];
        };
        return new processor(new moodle_port(), plugin::platform('5.3'), 'https://api.vexpay.test', $transport);
    }

    /**
     * A course with enrolment on payment through a VEX Pay account, and a student.
     *
     * @param string $currency
     * @return array{0: \stdClass, 1: \stdClass, 2: int, 3: int} course, student, enrol instance id, account id
     */
    private function setup_course(string $currency = 'USD'): array {
        global $DB;
        $this->resetAfterTest();
        \core\plugininfo\paygw::enable_plugin('vexpay', 1);
        $generator = $this->getDataGenerator();
        $account = $generator->get_plugin_generator('core_payment')->create_payment_account();
        \core_payment\helper::save_payment_gateway((object) [
            'accountid' => $account->get('id'),
            'gateway' => 'vexpay',
            'enabled' => 1,
            'config' => json_encode([
                'mode' => 'test',
                'testapikey' => 'vxp_test_moodle_phpunit',
                'testwebhooksecret' => 'whsec_moodle_phpunit',
            ]),
        ]);
        $course = $generator->create_course();
        $student = $generator->create_user();
        $studentrole = $DB->get_record('role', ['shortname' => 'student']);
        $instanceid = enrol_get_plugin('fee')->add_instance($course, [
            'customint1' => $account->get('id'),
            'cost' => 25,
            'currency' => $currency,
            'roleid' => $studentrole->id,
        ]);
        return [$course, $student, (int) $instanceid, (int) $account->get('id')];
    }

    /**
     * Opens the checkout as the student would.
     *
     * @param processor $processor
     * @param int $accountid
     * @param int $instanceid
     * @param \stdClass $student
     * @param string $currency
     * @return string
     */
    private function start(
        processor $processor,
        int $accountid,
        int $instanceid,
        \stdClass $student,
        string $currency = 'USD'
    ): string {
        return $processor->start([
            'accountid' => $accountid,
            'component' => 'enrol_fee',
            'paymentarea' => 'fee',
            'itemid' => $instanceid,
            'userid' => (int) $student->id,
            'amount' => 25.0,
            'currency' => $currency,
            'description' => 'Curso',
        ], (new moodle_port())->gateway_config($accountid), fn (int $id, string $key): array => [
            'success' => 'https://campus.example.com/return?id=' . $id,
            'cancel' => 'https://campus.example.com/return?id=' . $id . '&canceled=1',
        ]);
    }

    /**
     * A signed webhook for the newest attempt.
     *
     * @param string $status
     * @return array{0: string, 1: string}
     */
    private function webhook(string $status): array {
        global $DB;
        $rows = $DB->get_records('paygw_vexpay', null, 'id DESC', '*', 0, 1);
        $row = reset($rows);
        $body = json_encode(['type' => 'payment.' . strtolower($status), 'data' => [
            'paymentId' => 'pay_1', 'status' => $status, 'method' => 'PAGO_MOVIL',
            'checkoutSession' => ['id' => $row->sessionid, 'reference' => $row->reference],
        ]]);
        $t = time();
        return [$body, 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $body, 'whsec_moodle_phpunit')];
    }

    public function test_supported_currencies(): void {
        $this->assertSame(['USD', 'VES'], gateway::get_supported_currencies());
    }

    public function test_webhook_enrols_the_student_once(): void {
        global $DB;
        [$course, $student, $instanceid, $accountid] = $this->setup_course();
        $processor = $this->processor();
        // Logged once, although the webhook, its replay, the return and the task all see the payment.
        $this->expectOutputRegex('/^paygw_vexpay: attempt \d+: paid \(VEX Pay payment pay_1\), order delivered as payment \d+\.$/');

        $url = $this->start($processor, $accountid, $instanceid, $student);
        $this->assertSame('https://pay.vexpay.test/pay/cs_1', $url);
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $student));

        [$body, $sig] = $this->webhook('COMPLETED');
        $this->assertSame(200, $processor->handle_webhook($body, $sig)['http']);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $student));
        $this->assertSame(1, $DB->count_records('payments', ['gateway' => 'vexpay', 'userid' => $student->id]));
        $payment = $DB->get_record('payments', ['gateway' => 'vexpay']);
        $this->assertEquals(25, $payment->amount);
        $this->assertSame('USD', $payment->currency);
        $this->assertSame('enrol_fee', $payment->component);

        // Repeated webhook, the return and the scheduled task: still one payment.
        $processor->handle_webhook($body, $sig);
        $this->sessions['cs_1']['status'] = 'paid';
        $this->sessions['cs_1']['paymentId'] = 'pay_1';
        $this->payments['pay_1'] = ['paymentId' => 'pay_1', 'status' => 'COMPLETED', 'method' => 'PAGO_MOVIL'];
        $attempt = $DB->get_record('paygw_vexpay', []);
        $processor->recheck((int) $attempt->id);
        $DB->set_field('paygw_vexpay', 'closed', 0, ['id' => $attempt->id]);
        $DB->set_field('paygw_vexpay', 'timelastchecked', time() - 3600, ['id' => $attempt->id]);
        $processor->run_due();
        $this->assertSame(1, $DB->count_records('payments', ['gateway' => 'vexpay']));
        $this->assertSame(1, $DB->count_records('user_enrolments', ['userid' => $student->id]));
        $this->assertEquals($payment->id, $DB->get_field('paygw_vexpay', 'paymentid', ['id' => $attempt->id]));
    }

    public function test_scheduled_task_delivers_without_a_webhook(): void {
        global $DB;
        [$course, $student, $instanceid, $accountid] = $this->setup_course('VES');
        $processor = $this->processor();
        $this->expectOutputRegex('/paid \(VEX Pay payment pay_9\), order delivered/');
        $this->start($processor, $accountid, $instanceid, $student, 'VES');
        $this->assertSame(25.0, (float) $this->sessions['cs_1']['amountVes']);

        $this->sessions['cs_1']['status'] = 'paid';
        $this->sessions['cs_1']['paymentId'] = 'pay_9';
        $this->payments['pay_9'] = ['paymentId' => 'pay_9', 'status' => 'COMPLETED', 'method' => 'C2P'];
        $DB->set_field('paygw_vexpay', 'timelastchecked', time() - 601, []);

        $this->assertSame(1, $processor->run_due());
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $student));
        $this->assertSame('VES', $DB->get_field('payments', 'currency', ['gateway' => 'vexpay']));
    }

    public function test_bad_signature_and_underpaid_do_not_enrol(): void {
        global $DB;
        [$course, $student, $instanceid, $accountid] = $this->setup_course();
        $processor = $this->processor();
        $this->expectOutputRegex('/payment pay_1 arrived incomplete; access not granted/');
        $this->start($processor, $accountid, $instanceid, $student);

        [$body] = $this->webhook('COMPLETED');
        $this->assertSame(401, $processor->handle_webhook($body, 't=' . time() . ',v1=00')['http']);

        $data = json_decode($body, true);
        $data['data']['underpaid'] = true;
        $raw = json_encode($data);
        $t = time();
        $processor->handle_webhook($raw, 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $raw, 'whsec_moodle_phpunit'));

        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $student));
        $this->assertSame(0, $DB->count_records('payments', ['gateway' => 'vexpay']));
        $this->assertSame('UNDERPAID', $DB->get_field('paygw_vexpay', 'status', []));
    }

    public function test_privacy_exports_and_deletes_with_the_payment(): void {
        global $DB;
        [, $student, $instanceid, $accountid] = $this->setup_course();
        $processor = $this->processor();
        $this->expectOutputRegex('/order delivered/');
        $this->start($processor, $accountid, $instanceid, $student);
        $processor->handle_webhook(...$this->webhook('COMPLETED'));
        $paymentid = (int) $DB->get_field('payments', 'id', ['gateway' => 'vexpay']);

        // Moodle passes a query that selects payment ids.
        \paygw_vexpay\privacy\provider::delete_data_for_payment_sql(
            'SELECT id FROM {payments} WHERE id = :pid',
            ['pid' => $paymentid]
        );
        $this->assertSame(0, $DB->count_records('paygw_vexpay', ['paymentid' => $paymentid]));
    }
}
