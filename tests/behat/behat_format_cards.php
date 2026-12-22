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
 * Behat data generator for format_cards.
 *
 * @package    format_cards
 * @copyright  2024 University of Essex
 * @author     John Maydew {@email jdmayd@essex.ac.uk}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class behat_format_cards extends behat_base {

    /**
     * Add the "section card" named selector
     *
     * @return behat_component_named_selector[]
     */
    public static function get_exact_named_selectors(): array {
        return [
            new behat_component_named_selector('card', [

                // Search for a card by its section title.
                "//li[contains(@class, 'dashboard-card')][@data-for='section']".
                "[.//h3[@class='card-title'][contains(., %locator%)]]",

                // Or search for a card by its position.
                "//li[contains(@class, 'dashboard-card')][@data-for='section'][@data-sectionid=%locator%]",
            ]),
        ];
    }
}
