# VEX Pay payment gateway for Moodle (paygw_vexpay)

Take course fees in bolívares (VES) or US dollars (USD) through the VEX Pay hosted checkout. Works with every Moodle feature that uses the payment API, such as "Enrolment on payment" (enrol_fee).

- Moodle 4.5 LTS, 5.1, 5.2 and 5.3 LTS. PHP 8.1 or later. Moodle cron must run.
- Beta (0.1.0). Try it with a test key first.

## How it works

1. The student picks VEX Pay in Moodle's payment window and is sent to the VEX Pay checkout. No card or bank data passes through Moodle.
2. VEX Pay confirms the payment by webhook. If a webhook is lost, the student's return to Moodle and the scheduled task "Check VEX Pay payments" (every 5 minutes) read the payment from VEX Pay.
3. Moodle records the payment and grants access exactly once. A late or repeated notification never undoes it.

An incomplete (underpaid) payment does not grant access. Refunds are manual: Moodle's payment API has no refunds, so return the money from your VEX Pay portal and unenrol the student by hand.

## Install and set up

1. Site administration > Plugins > Install plugins: upload the zip. Or unzip it into `payment/gateway/vexpay` (Moodle 5.1 and later: `public/payment/gateway/vexpay`) and visit Site administration > Notifications.
2. Site administration > Plugins > Payment gateways > Manage payment gateways: enable VEX Pay.
3. Site administration > General > Payments > Payment accounts: open the account, click VEX Pay, pick the mode and paste your API keys from the VEX Pay portal (Developers > API keys).
4. Optional, recommended: in the VEX Pay portal create a webhook with the URL shown in the form and the payment events, and paste its signing secret.
5. On a course, add "Enrolment on payment" with that payment account and a fee in USD or VES.

Full guide: https://docs.vexpay.app/moodle

## License

GNU GPL v3 or later. The shared VEX Pay core in `classes/local/vexcore` is MIT (see thirdpartylibs.xml).
