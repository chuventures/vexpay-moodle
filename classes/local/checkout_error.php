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

/**
 * The checkout can't be opened; the message is the id of a paygw_vexpay string shown to the buyer.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class checkout_error extends \RuntimeException {
    /**
     * Constructor.
     *
     * @param string $stringid a string of paygw_vexpay, e.g. checkouterror
     * @param \Throwable|null $previous
     */
    public function __construct(
        /** @var string the paygw_vexpay string to show */
        public readonly string $stringid,
        ?\Throwable $previous = null
    ) {
        parent::__construct($stringid, 0, $previous);
    }
}
