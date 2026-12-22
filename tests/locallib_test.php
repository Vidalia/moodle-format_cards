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
}
