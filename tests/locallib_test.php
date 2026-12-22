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

namespace format_cards;

use context_course;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');
require_once($CFG->dirroot . '/course/format/cards/locallib.php');

/**
 * Tests for the functions in locallib.php.
 *
 * @package    format_cards
 * @copyright  2026 University of Essex
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('format_cards_tidy_orphaned_images')]
#[\PHPUnit\Framework\Attributes\CoversFunction('format_cards_convert_courses')]
final class locallib_test extends \advanced_testcase {
    /**
     * Stores a card image for a section.
     *
     * @param int $contextid
     * @param int $sectionid
     * @return void
     */
    private function add_card_image(int $contextid, int $sectionid): void {
        get_file_storage()->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'format_cards',
            'filearea' => FORMAT_CARDS_FILEAREA_IMAGE,
            'itemid' => $sectionid,
            'filepath' => '/',
            'filename' => 'image.png',
        ], 'image');
    }

    /**
     * Returns the section ids that have a card image.
     *
     * @return int[]
     */
    private function get_sections_with_images(): array {
        global $DB;
        $itemids = $DB->get_fieldset_select(
            'files',
            'itemid',
            "component = 'format_cards' AND filearea = :filearea AND filename <> '.'",
            ['filearea' => FORMAT_CARDS_FILEAREA_IMAGE]
        );
        sort($itemids);
        return array_map('intval', $itemids);
    }

    /**
     * Creates three images: one to keep, one for a deleted section and one for a course in another format.
     *
     * @return int The section id whose image must be kept.
     */
    private function create_images(): int {
        global $DB;
        $generator = $this->getDataGenerator();

        $cards = $generator->create_course(['format' => 'cards', 'numsections' => 2]);
        $cardscontext = context_course::instance($cards->id);
        $keep = get_fast_modinfo($cards)->get_section_info(1)->id;
        $this->add_card_image($cardscontext->id, $keep);

        // An image for a section that no longer exists.
        $deleted = get_fast_modinfo($cards)->get_section_info(2)->id;
        $this->add_card_image($cardscontext->id, $deleted);
        $DB->delete_records('course_sections', ['id' => $deleted]);

        // An image for a course that changed to another format.
        $topics = $generator->create_course(['format' => 'cards', 'numsections' => 1]);
        $this->add_card_image(context_course::instance($topics->id)->id, get_fast_modinfo($topics)->get_section_info(1)->id);
        $DB->set_field('course', 'format', 'topics', ['id' => $topics->id]);

        return $keep;
    }

    /**
     * Without a progress bar, the orphaned images are deleted and the others are kept.
     */
    public function test_tidy_orphaned_images_without_progress_bar(): void {
        $this->resetAfterTest();
        $keep = $this->create_images();
        $this->assertCount(3, $this->get_sections_with_images());

        format_cards_tidy_orphaned_images();

        $this->assertEquals([$keep], $this->get_sections_with_images());
    }

    /**
     * With a progress bar, it is updated once at the start and once per file record.
     */
    public function test_tidy_orphaned_images_with_progress_bar(): void {
        global $DB;
        $this->resetAfterTest();
        $keep = $this->create_images();
        // The function goes through every file record of the area, directory records included.
        $records = $DB->count_records('files', ['component' => 'format_cards', 'filearea' => FORMAT_CARDS_FILEAREA_IMAGE]);

        $progress = $this->getMockBuilder(\progress_bar::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();
        $progress->expects($this->exactly($records + 1))->method('update');

        format_cards_tidy_orphaned_images($progress);

        $this->assertEquals([$keep], $this->get_sections_with_images());
    }

    /**
     * With no images there is nothing to do.
     */
    public function test_tidy_orphaned_images_without_images(): void {
        $this->resetAfterTest();

        format_cards_tidy_orphaned_images();

        $this->assertEquals([], $this->get_sections_with_images());
    }

    /**
     * Creates the courses for the conversion tests.
     *
     * @return int[] Course ids by name: topics1, topics2, weeks and cards.
     */
    private function create_courses_to_convert(): array {
        $generator = $this->getDataGenerator();
        $ids = [];
        foreach (['topics1' => 'topics', 'topics2' => 'topics', 'weeks' => 'weeks', 'cards' => 'cards'] as $name => $format) {
            $ids[$name] = (int) $generator->create_course(['format' => $format, 'shortname' => $name])->id;
        }
        return $ids;
    }

    /**
     * Returns the format of every course, site course included.
     *
     * @return string[] Format by course id.
     */
    private function get_formats(): array {
        global $DB;
        return $DB->get_records_menu('course', null, 'id', 'id, format');
    }

    /**
     * Without filters, every course is converted except the site course and the cards courses.
     */
    public function test_convert_courses_all(): void {
        $this->resetAfterTest();
        $ids = $this->create_courses_to_convert();
        $before = $this->get_formats();
        // A course that fails to convert is reported with mtrace(): trying the site course would print an error.
        $this->expectOutputString('');

        $converted = format_cards_convert_courses();

        sort($converted);
        $this->assertEquals([$ids['topics1'], $ids['topics2'], $ids['weeks']], $converted);
        $formats = $this->get_formats();
        $this->assertEquals($before[SITEID], $formats[SITEID]);
        foreach ($ids as $id) {
            $this->assertEquals('cards', $formats[$id]);
        }
    }

    /**
     * The converted courses use the site defaults for the general section and the card orientation.
     */
    public function test_convert_courses_sets_default_options(): void {
        $this->resetAfterTest();
        $ids = $this->create_courses_to_convert();

        format_cards_convert_courses([$ids['topics1']]);

        $options = course_get_format($ids['topics1'])->get_format_options();
        $this->assertEquals(FORMAT_CARDS_USEDEFAULT, $options['section0']);
        $this->assertEquals(FORMAT_CARDS_USEDEFAULT, $options['cardorientation']);
    }

    /**
     * With course ids, only those courses are converted.
     */
    public function test_convert_courses_by_id(): void {
        $this->resetAfterTest();
        $ids = $this->create_courses_to_convert();

        // The ids come from the command line as strings; a cards course in the list is left alone.
        $converted = format_cards_convert_courses([(string) $ids['topics2'], (string) $ids['weeks'], (string) $ids['cards']]);

        sort($converted);
        $this->assertEquals([$ids['topics2'], $ids['weeks']], $converted);
        $this->assertEquals('topics', $this->get_formats()[$ids['topics1']]);
    }

    /**
     * With a format, only the courses in that format are converted.
     */
    public function test_convert_courses_by_format(): void {
        $this->resetAfterTest();
        $ids = $this->create_courses_to_convert();

        $converted = format_cards_convert_courses([], 'topics');

        sort($converted);
        $this->assertEquals([$ids['topics1'], $ids['topics2']], $converted);
        $this->assertEquals('weeks', $this->get_formats()[$ids['weeks']]);
    }

    /**
     * Course ids and format together must both match.
     */
    public function test_convert_courses_by_id_and_format(): void {
        $this->resetAfterTest();
        $ids = $this->create_courses_to_convert();

        $converted = format_cards_convert_courses([$ids['topics1'], $ids['weeks']], 'topics');

        $this->assertEquals([$ids['topics1']], $converted);
        $formats = $this->get_formats();
        $this->assertEquals('topics', $formats[$ids['topics2']]);
        $this->assertEquals('weeks', $formats[$ids['weeks']]);
    }

    /**
     * The progress bar is updated once per converted course.
     */
    public function test_convert_courses_with_progress_bar(): void {
        $this->resetAfterTest();
        $this->create_courses_to_convert();

        $progress = $this->getMockBuilder(\progress_bar::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();
        $counters = [];
        $messages = [];
        $progress->expects($this->exactly(2))->method('update')
            ->willReturnCallback(function ($done, $total, $message) use (&$counters, &$messages): void {
                $counters[] = "$done/$total";
                $messages[] = $message;
            });

        format_cards_convert_courses([], 'topics', $progress);

        // The courses are not sorted, so only the counters follow a fixed order.
        $this->assertEquals(['1/2', '2/2'], $counters);
        sort($messages);
        $this->assertEquals(['Updated format for topics1', 'Updated format for topics2'], $messages);
    }

    /**
     * When no course matches, nothing changes and the progress bar is not used.
     */
    public function test_convert_courses_without_matches(): void {
        $this->resetAfterTest();
        $this->create_courses_to_convert();
        $before = $this->get_formats();

        $progress = $this->getMockBuilder(\progress_bar::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();
        $progress->expects($this->never())->method('update');

        $this->assertEquals([], format_cards_convert_courses([], 'social', $progress));
        $this->assertEquals($before, $this->get_formats());
    }
}
