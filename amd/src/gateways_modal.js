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
 * Sends the buyer to the VEX Pay hosted checkout when they pick VEX Pay in the payment modal.
 *
 * @module     paygw_vexpay/gateways_modal
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/**
 * Opens (or reuses) the checkout on the server and leaves the page for it.
 *
 * The amount and currency come from the payable item on the server, never from the browser. The promise
 * only settles on an error: on success the browser is already on its way to VEX Pay, and the buyer comes
 * back through payment/gateway/vexpay/return.php.
 *
 * @param {string} component Name of the component that the itemId belongs to
 * @param {string} paymentArea The area of the component that the itemId belongs to
 * @param {number} itemId An internal identifier that is used by the component
 * @param {string} description Description of the payment
 * @returns {Promise<string>}
 */
export const process = async(component, paymentArea, itemId, description) => {
    let result;
    try {
        result = await Ajax.call([{
            methodname: 'paygw_vexpay_start_checkout',
            args: {
                component,
                paymentarea: paymentArea,
                itemid: itemId,
                description: description || '',
            },
        }])[0];
    } catch (error) {
        // Moodle shows the rejection as text.
        throw error.message || String(error);
    }

    if (!result.success) {
        throw result.message;
    }

    window.location.href = result.url;

    // Keep the modal open while the browser leaves; never resolve, so Moodle doesn't redirect elsewhere.
    return new Promise(() => null);
};
