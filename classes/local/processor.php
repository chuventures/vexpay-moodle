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

use paygw_vexpay\local\vexcore\ApiError;
use paygw_vexpay\local\vexcore\Client;
use paygw_vexpay\local\vexcore\Contract;
use paygw_vexpay\local\vexcore\Webhook;

/**
 * What the gateway does, without Moodle: opens checkouts, follows payments and delivers orders.
 *
 * The rules (status order, what to report, signatures, references, retries) come from the shared VEX Pay
 * core in local/vexcore; this class maps its decisions onto Moodle's payment API through the port.
 * "Reporting paid" means: record the payment and deliver the order, exactly once.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class processor {
    /** @var callable|null the core client's transport, for tests */
    private $transport;

    /**
     * Constructor.
     *
     * @param port $port
     * @param array $platform plugin::platform($CFG->release): name and version
     * @param string $baseurl VEX Pay API base URL
     * @param callable|null $transport the core client's transport, for tests
     */
    public function __construct(
        /** @var port Moodle, or a fake */
        private readonly port $port,
        /** @var array{name: string, version?: string} the platform in the VexPay-Client header */
        private readonly array $platform,
        /** @var string VEX Pay API base URL */
        private readonly string $baseurl = Client::DEFAULT_BASE_URL,
        ?callable $transport = null
    ) {
        $this->transport = $transport;
    }

    /**
     * A VEX Pay client for one key.
     *
     * @param string $apikey
     * @return Client
     */
    public function client(string $apikey): Client {
        return new Client($apikey, plugin::NAME, plugin::VERSION, $this->platform, $this->baseurl, $this->transport);
    }

    // Settings.

    /**
     * Asks VEX Pay whether it accepts a key.
     *
     * @param string $key
     * @return string|null null when accepted, 'invalid' when refused, 'unreachable' when VEX Pay didn't answer
     */
    public function check_key(string $key): ?string {
        try {
            // An id that never exists: a valid key gets 404, a refused key 401 or 403.
            $this->client($key)->getCheckoutSession('cs_vexpay_moodle_key_check');
            return null;
        } catch (ApiError $e) {
            return match (true) {
                $e->status === 404 => null,
                $e->status === 401 || $e->status === 403 => 'invalid',
                default => 'unreachable',
            };
        } catch (\InvalidArgumentException $e) {
            return 'invalid';
        }
    }

    // Checkout.

    /**
     * Opens (or reuses) the VEX Pay checkout for one payable item and returns its URL.
     *
     * @param array $item accountid, component, paymentarea, itemid, userid, amount (surcharge included),
     *     currency and description
     * @param array $config the account's gateway configuration
     * @param callable $returnurls fn(int $id, string $key): array with the success and cancel URLs
     * @return string the hosted checkout URL
     * @throws checkout_error
     */
    public function start(array $item, array $config, callable $returnurls): string {
        $currency = strtoupper($item['currency']);
        $mode = config::mode($config);
        $key = config::api_key($config, $mode);
        if (!in_array($currency, plugin::CURRENCIES, true)) {
            throw new checkout_error('error:currency');
        }
        if ($key === '' || empty($config['enabled'])) {
            throw new checkout_error('error:notconfigured');
        }
        $amount = round((float) $item['amount'], 2);
        if ($amount <= 0) {
            throw new checkout_error('error:amount');
        }

        $open = $this->port->find_open($item['userid'], $item['component'], $item['paymentarea'], $item['itemid']);
        if (
            $open !== null && $open['checkouturl'] !== null && (int) $open['accountid'] === $item['accountid']
            && $open['mode'] === $mode && $open['currency'] === $currency && abs((float) $open['amount'] - $amount) < 0.005
        ) {
            return (string) $open['checkouturl'];
        }

        $now = $this->port->now();
        $id = $this->port->insert([
            'accountid' => $item['accountid'],
            'component' => $item['component'],
            'paymentarea' => $item['paymentarea'],
            'itemid' => $item['itemid'],
            'userid' => $item['userid'],
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'mode' => $mode,
            'reference' => null,
            'sessionid' => null,
            'checkouturl' => null,
            'vexpaymentid' => null,
            'method' => null,
            'status' => null,
            // Moodle has no pending order to report: the attempt starts as reported pending.
            'reported' => 'pending',
            'closed' => 0,
            'canceled' => 0,
            'followup' => null,
            'syncfailures' => 0,
            'nextsyncat' => 0,
            'alerted' => 0,
            'paymentid' => null,
            'timelastchecked' => $now,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $built = Contract::buildReference(plugin::PREFIX, $this->port->site_tag() . '-' . $id);
        if (!isset($built['reference'])) {
            // Never truncated: a cut reference could match another attempt.
            $this->port->log(sprintf('attempt %d: no reference (%s).', $id, $built['error']));
            $this->port->update($id, ['closed' => 1, 'timemodified' => $now]);
            throw new checkout_error('checkouterror');
        }
        $reference = $built['reference'];
        $this->port->update($id, ['reference' => $reference]);

        $urls = $returnurls($id, $this->return_key($id));
        $params = [
            $currency === 'VES' ? 'amountVes' : 'amountUsd' => $amount,
            'description' => mb_substr($item['description'] !== '' ? $item['description'] : 'Moodle', 0, 200),
            'reference' => $reference,
            'successUrl' => $urls['success'],
            'cancelUrl' => $urls['cancel'],
            'metadata' => [
                'platform' => 'moodle',
                'component' => mb_substr($item['component'], 0, 500),
                'paymentArea' => mb_substr($item['paymentarea'], 0, 500),
                'itemId' => (string) $item['itemid'],
            ],
        ];
        try {
            $session = $this->client($key)->createCheckoutSession($params, $reference);
        } catch (ApiError $e) {
            $this->port->log(sprintf(
                'attempt %d: VEX Pay did not open the checkout (%s, HTTP %d).',
                $id,
                $e->errorClass,
                $e->status
            ));
            $this->port->update($id, ['closed' => 1, 'timemodified' => $now]);
            throw new checkout_error('checkouterror', $e);
        }
        if (!is_string($session['id'] ?? null) || !is_string($session['url'] ?? null)) {
            $this->port->update($id, ['closed' => 1, 'timemodified' => $now]);
            throw new checkout_error('checkouterror');
        }
        $this->port->update($id, ['sessionid' => $session['id'], 'checkouturl' => $session['url'], 'timemodified' => $now]);

        return $session['url'];
    }

    /**
     * The signed key in the buyer's return links, so only those links re-read that attempt.
     *
     * @param int $id
     * @return string
     */
    public function return_key(int $id): string {
        return substr(hash_hmac('sha256', 'return:' . $id, $this->port->site_secret()), 0, 32);
    }

    /**
     * Whether a return link's key is the one for this attempt.
     *
     * @param int $id
     * @param string $key
     * @return bool
     */
    public function is_return_key(int $id, string $key): bool {
        return $key !== '' && $this->port->site_secret() !== '' && hash_equals($this->return_key($id), $key);
    }

    // Following the payment.

    /**
     * One webhook delivery, in the contract's order: bad JSON 400, not ours or unknown 200, bad signature 401,
     * else applied once.
     *
     * @param string $rawbody
     * @param string|null $signature the VexPay-Signature header
     * @return array{http: int, body: array<string, mixed>}
     */
    public function handle_webhook(string $rawbody, ?string $signature): array {
        $result = Webhook::decide($rawbody, $signature, function (string $reference): ?array {
            $row = $this->port->find_by_reference($reference);
            if ($row === null) {
                return null;
            }
            $config = $this->port->gateway_config((int) $row['accountid']);
            $attempt = ['secret' => config::webhook_secret($config, (string) $row['mode']), 'stored' => self::stored($row)];
            if ((int) $row['closed'] === 1) {
                $attempt['sessionClosed'] = true;
            }
            return $attempt;
        }, ['prefixes' => [plugin::PREFIX], 'now' => $this->port->now()]);

        if ($result['outcome'] !== 'applied') {
            return ['http' => $result['http'], 'body' => $result['body']];
        }
        $data = json_decode($rawbody, true)['data'] ?? [];
        $row = $this->port->find_by_reference($result['reference']);
        $sessionid = $data['checkoutSession']['id'] ?? null;
        if ($row === null || (is_string($sessionid) && $row['sessionid'] !== null && $sessionid !== $row['sessionid'])) {
            // Signed for this site but about another checkout of the same reference: nothing to apply.
            return ['http' => 200, 'body' => $result['body']];
        }
        try {
            $this->port->locked((int) $row['id'], function () use ($row, $result, $data): void {
                // Decide again on the row as it is now, inside the lock.
                $fresh = $this->port->find((int) $row['id']) ?? $row;
                $observation = $result['observation'];
                if ((int) $fresh['closed'] === 1 && !isset($observation['sessionClosed'])) {
                    $observation['sessionClosed'] = true;
                }
                $this->apply($fresh, Contract::decideUpdate(self::stored($fresh), $observation), [
                    'vexpaymentid' => is_string($data['paymentId'] ?? null) ? $data['paymentId'] : null,
                    'method' => is_string($data['method'] ?? null) ? $data['method'] : null,
                ]);
            });
        } catch (lock_busy $e) {
            // VEX Pay retries the delivery; the scheduled task catches it otherwise.
            return ['http' => 503, 'body' => ['error' => 'Busy, retry later']];
        }

        return ['http' => $result['http'], 'body' => $result['body']];
    }

    /**
     * Re-reads one attempt from VEX Pay (the buyer's return) and applies any change. Never marks a payment
     * paid by itself: only VEX Pay's answer does.
     *
     * @param int $id
     * @return array<string, mixed>|null the attempt after the check
     */
    public function recheck(int $id): ?array {
        $row = $this->port->find($id);
        if ($row === null) {
            return null;
        }
        try {
            $this->port->locked($id, function () use ($id): void {
                $fresh = $this->port->find($id);
                if ($fresh !== null) {
                    $this->reconcile($fresh);
                }
            });
        } catch (lock_busy $e) {
            // Another check of the same attempt is running; show what is stored.
            return $this->port->find($id);
        }
        return $this->port->find($id);
    }

    /**
     * The scheduled task: re-reads up to plugin::BATCH attempts that have been quiet for plugin::QUIET_SECONDS,
     * and failed deliveries that are due.
     *
     * @return int attempts checked
     */
    public function run_due(): int {
        $now = $this->port->now();
        $rows = $this->port->due($now - plugin::QUIET_SECONDS, $now - plugin::MAX_AGE_SECONDS, $now, plugin::BATCH);
        $checked = 0;
        foreach ($rows as $row) {
            try {
                $this->port->locked((int) $row['id'], function () use ($row): void {
                    $fresh = $this->port->find((int) $row['id']);
                    if ($fresh !== null) {
                        $this->reconcile($fresh);
                    }
                });
                $checked++;
            } catch (lock_busy $e) {
                continue;
            }
        }
        return $checked;
    }

    /**
     * Reads the attempt's session (and its payment) from VEX Pay and applies the change. Call inside the lock.
     *
     * @param array $row
     */
    private function reconcile(array $row): void {
        $now = $this->port->now();
        $key = config::api_key($this->port->gateway_config((int) $row['accountid']), (string) $row['mode']);
        if ($row['sessionid'] === null || $key === '') {
            $this->port->update((int) $row['id'], ['timelastchecked' => $now]);
            return;
        }
        try {
            $client = $this->client($key);
            $session = $client->getCheckoutSession((string) $row['sessionid']);
            $vexpaymentid = is_string($session['paymentId'] ?? null) && $session['paymentId'] !== '' ? $session['paymentId'] : null;
            $payment = $vexpaymentid !== null ? $client->getPayment($vexpaymentid) : null;
        } catch (ApiError | \InvalidArgumentException $e) {
            $detail = $e instanceof ApiError ? sprintf('%s, HTTP %d', $e->errorClass, $e->status) : 'bad key';
            $this->port->log(sprintf('attempt %d: could not read the payment from VEX Pay (%s).', $row['id'], $detail));
            $this->port->update((int) $row['id'], ['timelastchecked' => $now]);
            return;
        }
        $observation = self::observe($session, $payment);
        if ($observation === null) {
            $this->port->update((int) $row['id'], ['timelastchecked' => $now]);
            return;
        }
        $this->apply($row, Contract::decideUpdate(self::stored($row), $observation), [
            'vexpaymentid' => $vexpaymentid,
            'method' => is_string($payment['method'] ?? null) ? $payment['method'] : null,
        ]);
    }

    /**
     * What a read of the session (and its latest payment) tells: the contract's observation, or null while
     * the session is open with no payment yet.
     *
     * @param array $session
     * @param array|null $payment
     * @return array<string, mixed>|null
     */
    public static function observe(array $session, ?array $payment): ?array {
        $sessionstatus = (string) ($session['status'] ?? '');
        $sessionclosed = in_array($sessionstatus, ['paid', 'expired', 'canceled'], true);
        if ($payment !== null && is_string($payment['status'] ?? null) && $payment['status'] !== '') {
            $obs = ['status' => $payment['status'], 'sessionClosed' => $sessionclosed];
            if (($payment['underpaid'] ?? null) === true) {
                $obs['underpaid'] = true;
            }
            if (is_string($payment['cancelReason'] ?? null)) {
                $obs['cancelReason'] = $payment['cancelReason'];
            }
            return $obs;
        }
        return match ($sessionstatus) {
            'expired' => ['status' => 'EXPIRED'],
            'canceled' => ['status' => 'CANCELED', 'sessionClosed' => true],
            default => null,
        };
    }

    /**
     * Applies a core decision once (the caller holds the attempt's lock). A failed delivery is retried by
     * the scheduled task on the core's backoff, and logged once when it gives up.
     *
     * @param array $row
     * @param array $decision
     * @param array $details vexpaymentid and method, both nullable
     */
    private function apply(array $row, array $decision, array $details): void {
        $id = (int) $row['id'];
        $now = $this->port->now();
        if (!$decision['apply']) {
            $this->port->update($id, ['timelastchecked' => $now]);
            return;
        }
        $next = Contract::nextState(self::stored($row), $decision, true);
        $newfollowup = $decision['followUp'] !== null && $decision['followUp'] !== $row['followup'] ? $decision['followUp'] : null;
        $after = [
            'status' => $next['status'],
            'reported' => $next['reported'],
            'closed' => $next['closed'] ? 1 : 0,
            'followup' => $next['followUp'],
            'vexpaymentid' => $details['vexpaymentid'] ?? $row['vexpaymentid'],
            'method' => $details['method'] ?? $row['method'],
            'timelastchecked' => $now,
            'timemodified' => $now,
        ];
        $this->port->update($id, $after);
        if ($decision['report'] === null && $newfollowup === null) {
            return;
        }

        try {
            $this->act(array_merge($row, $after), $decision['report'], $newfollowup);
            if ((int) $row['syncfailures'] > 0) {
                $this->port->update($id, ['syncfailures' => 0, 'nextsyncat' => 0, 'alerted' => 0]);
            }
        } catch (\Throwable $e) {
            $failures = (int) $row['syncfailures'] + 1;
            $retry = Contract::decideRetry($failures, (bool) $row['alerted']);
            $this->port->update($id, [
                // Not reported: the next check decides the same report again.
                'reported' => $row['reported'],
                'followup' => $row['followup'],
                'syncfailures' => $failures,
                'nextsyncat' => $retry['retryInMs'] !== null ? $now + intdiv($retry['retryInMs'], 1000) : 0,
                'alerted' => ((bool) $row['alerted'] || $retry['alert']) ? 1 : 0,
            ]);
            $this->port->log(sprintf('attempt %d: delivery failed (%s).', $id, $e->getMessage()));
            if ($retry['alert']) {
                $this->port->log(sprintf(
                    'attempt %d: gave up after %d tries. Check the payment in your VEX Pay portal and grant access by hand.',
                    $id,
                    $failures
                ));
            }
        }
    }

    /**
     * Carries a report into Moodle.
     *
     * @param array $row the attempt with the new state
     * @param string|null $report pending, paid, failed or refunded
     * @param string|null $followup underpaid or paid_after_cancel, when new
     */
    private function act(array $row, ?string $report, ?string $followup): void {
        $id = (int) $row['id'];
        if ($report === 'paid' && $row['paymentid'] === null) {
            $paymentid = $this->port->deliver($row);
            $this->port->log(sprintf(
                'attempt %d: paid (VEX Pay payment %s), order delivered as payment %d.',
                $id,
                $row['vexpaymentid'] ?? '-',
                $paymentid
            ));
        } else if ($report === 'refunded') {
            $this->port->log(sprintf(
                'attempt %d: VEX Pay reversed payment %s. Access was not removed; remove it by hand if needed.',
                $id,
                $row['vexpaymentid'] ?? '-'
            ));
        }
        if ($followup === 'underpaid') {
            $this->port->log(sprintf(
                'attempt %d: payment %s arrived incomplete; access not granted. Review it in your VEX Pay portal.',
                $id,
                $row['vexpaymentid'] ?? '-'
            ));
        } else if ($followup === 'paid_after_cancel') {
            $this->port->log(sprintf(
                'attempt %d: payment %s arrived for a canceled attempt. Review it in your VEX Pay portal.',
                $id,
                $row['vexpaymentid'] ?? '-'
            ));
        }
    }

    /**
     * The contract's stored attempt of a row.
     *
     * @param array $row
     * @return array<string, mixed>
     */
    private static function stored(array $row): array {
        return [
            'status' => $row['status'],
            'reported' => $row['reported'] ?? 'none',
            'closed' => (int) $row['closed'] === 1,
            'canceled' => (int) $row['canceled'] === 1,
            'followUp' => $row['followup'],
        ];
    }
}
