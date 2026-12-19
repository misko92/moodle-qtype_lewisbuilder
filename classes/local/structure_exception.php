<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace qtype_lewisbuilder\local;

/**
 * Thrown when a line of the answer key cannot be used.
 *
 * No Moodle dependencies.
 *
 * @package    qtype_lewisbuilder
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class structure_exception extends \Exception {
    /**
     * Constructor.
     *
     * @param string $errorcode name of a language string, without "key_"
     * @param string $detail the text it is about
     */
    public function __construct(
        /** @var string name of a language string, without "key_" */
        public string $errorcode,
        /** @var string the text it is about */
        public string $detail = ''
    ) {
        parent::__construct("$errorcode: $detail");
    }
}
