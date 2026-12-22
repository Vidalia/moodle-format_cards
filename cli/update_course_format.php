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
 * CLI script to update the format for multiple courses to format_cards
 *
 * @package     format_cards
 * @copyright   2024 University of Essex
 * @author      John Maydew <jdmayd@essex.ac.uk>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');

global $CFG;

require_once("$CFG->libdir/clilib.php");
require_once("$CFG->dirroot/course/format/cards/locallib.php");

[$options, $unrecognized] = cli_get_params(
    [
        'help' => false,
        'course' => '',
        'course-format' => '',
    ],
    [
        'h' => 'help',
    ]
);

if ($options["help"]) {
    echo <<<help
Converts courses (either a set or all courses) to use format_cards

Options:
 -h, --help             Show this help text
     --course           Comma separated list of course ID's to convert
     --course-format    Only convert courses in this format

Example:
sudo -u www-data /usr/bin/php update_course_format.php --course=1,4,32
sudo -u www-data /usr/bin/php update_course_format.php --course-format=topics
help;

    exit(0);
}

$progress = new progress_bar();
$progress->create();

format_cards_convert_courses(
    $options['course'] ? explode(',', $options['course']) : [],
    $options['course-format'],
    $progress
);
