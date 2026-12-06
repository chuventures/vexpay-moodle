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

namespace paygw_vexpay\task;

use paygw_vexpay\local\moodle_port;

/**
 * Re-reads open VEX Pay payments that have been quiet for 10 minutes, and retries failed deliveries,
 * so a lost webhook never leaves a paid student without access.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_payments extends \core\task\scheduled_task {
    /**
     * Name shown in the scheduled tasks page.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:checkpayments', 'paygw_vexpay');
    }

    /**
     * Runs one batch.
     */
    public function execute(): void {
        $checked = moodle_port::processor()->run_due();
        mtrace('paygw_vexpay: checked ' . $checked . ' payment(s).');
    }
}
