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
 * Strings for component 'paygw_vexpay', language 'en'.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apikey'] = 'API key';
$string['apikey_help'] = 'Copy it from your VEX Pay portal (Developers > API keys). Test keys contain _test_; use them to try the whole flow without real money.';
$string['backtoitem'] = 'Back to the course';
$string['checkagain'] = 'Check again';
$string['checkouterror'] = 'We could not open the VEX Pay checkout. Please try again in a few minutes.';
$string['error:amount'] = 'This item has no amount to pay.';
$string['error:currency'] = 'VEX Pay only takes payments in US dollars (USD) and bolívares (VES).';
$string['error:delivery'] = 'The order could not be delivered.';
$string['error:keyformat'] = 'This does not look like a VEX Pay API key.';
$string['error:keyrefused'] = 'VEX Pay did not accept this API key. Copy it again from your VEX Pay portal (Developers > API keys).';
$string['error:keyrequired'] = 'To enable VEX Pay, enter the API key of the selected mode.';
$string['error:keyunchecked'] = 'We could not check the key with VEX Pay. Please try again in a few minutes.';
$string['error:livekeyintest'] = 'This is a live key. Put it in the live key field, or use a test key here.';
$string['error:notconfigured'] = 'VEX Pay is not set up for this payment account.';
$string['error:returnlink'] = 'This payment link is not valid.';
$string['error:secretformat'] = 'This does not look like a VEX Pay webhook signing secret.';
$string['error:testkeyinlive'] = 'This is a test key. Put it in the test key field, or use a live key here.';
$string['gatewaydescription'] = 'Pay in bolívares or US dollars on the VEX Pay secure checkout.';
$string['gatewayname'] = 'VEX Pay';
$string['liveapikey'] = 'Live API key';
$string['livewebhooksecret'] = 'Live webhook signing secret';
$string['mode'] = 'Mode';
$string['mode:live'] = 'Live (real payments)';
$string['mode:test'] = 'Test';
$string['mode_help'] = 'Test uses the test key: nothing is charged. Switch to Live when you are ready to take real payments. Each payment keeps the mode it started in.';
$string['paymentcanceled'] = 'You left the VEX Pay checkout without paying. You can try again whenever you like.';
$string['paymentconfirmed'] = 'VEX Pay confirmed your payment. Thank you!';
$string['paymentfailed'] = 'The payment was not completed and the checkout closed. You can try again.';
$string['paymentpending'] = 'We are waiting for VEX Pay to confirm your payment. This page checks again when you reload it; you also get access by yourself once VEX Pay confirms it.';
$string['paymentunderpaid'] = 'Your payment arrived incomplete, so access was not granted. Contact the site to sort it out.';
$string['pluginname'] = 'VEX Pay';
$string['pluginname_desc'] = 'The VEX Pay plugin takes payments in bolívares and US dollars through the VEX Pay hosted checkout. Set the keys in each payment account.';
$string['privacy:metadata:paygw_vexpay'] = 'One row per VEX Pay checkout attempt, so the payment can be followed and the order delivered once.';
$string['privacy:metadata:paygw_vexpay:amount'] = 'The amount charged.';
$string['privacy:metadata:paygw_vexpay:component'] = 'The component of the item paid for.';
$string['privacy:metadata:paygw_vexpay:currency'] = 'The currency of the amount.';
$string['privacy:metadata:paygw_vexpay:itemid'] = 'The item paid for.';
$string['privacy:metadata:paygw_vexpay:method'] = 'The payment method VEX Pay reported.';
$string['privacy:metadata:paygw_vexpay:reference'] = 'The checkout reference sent to VEX Pay.';
$string['privacy:metadata:paygw_vexpay:status'] = 'The payment status VEX Pay reported.';
$string['privacy:metadata:paygw_vexpay:timecreated'] = 'When the checkout was opened.';
$string['privacy:metadata:paygw_vexpay:userid'] = 'The user who pays.';
$string['privacy:metadata:paygw_vexpay:vexpaymentid'] = 'The VEX Pay payment id.';
$string['privacy:metadata:vexpay'] = 'To open the checkout, the plugin sends VEX Pay the amount, the item description and a reference. It does not send the user\'s name or email; the buyer enters their payment details on VEX Pay\'s page.';
$string['privacy:metadata:vexpay:amount'] = 'The amount to pay.';
$string['privacy:metadata:vexpay:description'] = 'The description of the item paid for.';
$string['privacy:metadata:vexpay:reference'] = 'A reference that links the payment to this site.';
$string['returntitle'] = 'VEX Pay payment';
$string['task:checkpayments'] = 'Check VEX Pay payments';
$string['testapikey'] = 'Test API key';
$string['testwebhooksecret'] = 'Test webhook signing secret';
$string['webhooksecret'] = 'Webhook signing secret';
$string['webhooksecret_help'] = 'Optional but recommended. In your VEX Pay portal (Developers > Webhooks) create a webhook with the URL below, then paste its signing secret here, in the field of the same mode. Without it, access is granted when the student comes back from the checkout or at the next scheduled check.';
$string['webhookurl'] = 'Webhook URL';
$string['webhookurl_desc'] = 'Use this URL for the webhook in your VEX Pay portal, with the events {$a->events}.';
