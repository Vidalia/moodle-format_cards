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
use stored_file;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');

/**
 * Tests for the format_cards course format class.
 *
 * @package    format_cards
 * @copyright  2026 University of Essex
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_cards::class)]
final class format_cards_test extends \advanced_testcase {
    /**
     * Creates a course in the cards format.
     *
     * @param int $numsections
     * @return \stdClass
     */
    private function create_cards_course(int $numsections = 2): \stdClass {
        return $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => $numsections]);
    }

    /**
     * Stores a JPEG image of the given size as the card image of a section.
     *
     * @param \stdClass $course
     * @param int $sectionid
     * @param int $width
     * @param int $height
     * @param string $filename
     * @return stored_file
     */
    private function add_card_image(
        \stdClass $course,
        int $sectionid,
        int $width,
        int $height,
        string $filename = 'image.jpg'
    ): stored_file {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagejpeg($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return get_file_storage()->create_file_from_string([
            'contextid' => context_course::instance($course->id)->id,
            'component' => 'format_cards',
            'filearea' => FORMAT_CARDS_FILEAREA_IMAGE,
            'itemid' => $sectionid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Returns the card images of a section.
     *
     * @param \stdClass $course
     * @param int $sectionid
     * @return stored_file[]
     */
    private function get_card_images(\stdClass $course, int $sectionid): array {
        $files = get_file_storage()->get_area_files(
            context_course::instance($course->id)->id,
            'format_cards',
            FORMAT_CARDS_FILEAREA_IMAGE,
            $sectionid,
            'itemid, filepath, filename',
            false
        );
        return array_values($files);
    }

    /**
     * Images taller than the maximum height are scaled down and stored as PNG.
     */
    public function test_resize_card_image_scales_down_tall_images(): void {
        $this->resetAfterTest();
        $course = $this->create_cards_course();
        $section = get_fast_modinfo($course)->get_section_info(1);
        $this->add_card_image($course, $section->id, 600, 1000, 'photo.jpg');

        course_get_format($course)->resize_card_image($section);

        $images = $this->get_card_images($course, $section->id);
        $this->assertCount(1, $images);
        $this->assertEquals('photo.png', $images[0]->get_filename());
        $this->assertEquals('image/png', $images[0]->get_mimetype());
        $info = $images[0]->get_imageinfo();
        $this->assertEquals(FORMAT_CARDS_IMAGE_MAXHEIGHT, $info['height']);
        $this->assertEquals(300, $info['width']);
    }

    /**
     * Images that are not taller than the maximum height are kept as they are.
     */
    public function test_resize_card_image_keeps_small_images(): void {
        $this->resetAfterTest();
        $course = $this->create_cards_course();
        $section = get_fast_modinfo($course)->get_section_info(1);
        $original = $this->add_card_image($course, $section->id, 800, FORMAT_CARDS_IMAGE_MAXHEIGHT, 'small.jpg');

        course_get_format($course)->resize_card_image($section->id);

        $images = $this->get_card_images($course, $section->id);
        $this->assertCount(1, $images);
        $this->assertEquals('small.jpg', $images[0]->get_filename());
        $this->assertEquals($original->get_contenthash(), $images[0]->get_contenthash());
    }

    /**
     * A section without an image is left alone.
     */
    public function test_resize_card_image_without_image(): void {
        $this->resetAfterTest();
        $course = $this->create_cards_course();
        $section = get_fast_modinfo($course)->get_section_info(1);

        course_get_format($course)->resize_card_image($section);

        $this->assertCount(0, $this->get_card_images($course, $section->id));
    }

    /**
     * Deleting a course deletes its section breaks, and only those.
     */
    public function test_delete_format_data_removes_section_breaks(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('format_cards');
        $course = $this->create_cards_course(3);
        $othercourse = $this->create_cards_course(3);
        $generator->create_break(['courseid' => $course->id, 'section' => 2, 'name' => 'Break A']);
        $generator->create_break(['courseid' => $course->id, 'section' => 3, 'name' => 'Break B']);
        $generator->create_break(['courseid' => $othercourse->id, 'section' => 2, 'name' => 'Other break']);

        delete_course($course, false);

        $this->assertCount(0, section_break::get_breaks_for_course($course->id));
        $this->assertCount(1, section_break::get_breaks_for_course($othercourse->id));
    }

    /**
     * Duplicating a section copies its card image and keeps the original.
     */
    public function test_duplicate_section_copies_card_image(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->create_cards_course();
        $section = get_fast_modinfo($course)->get_section_info(1);
        $image = $this->add_card_image($course, $section->id, 100, 100);

        $newsection = course_get_format($course)->duplicate_section($section);

        $this->assertNotEquals($section->id, $newsection->id);
        $copies = $this->get_card_images($course, $newsection->id);
        $this->assertCount(1, $copies);
        $this->assertEquals($image->get_filename(), $copies[0]->get_filename());
        $this->assertEquals($image->get_contenthash(), $copies[0]->get_contenthash());
        $this->assertCount(1, $this->get_card_images($course, $section->id));
    }

    /**
     * Duplicating a section without an image creates no image.
     */
    public function test_duplicate_section_without_image(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->create_cards_course();
        $section = get_fast_modinfo($course)->get_section_info(1);

        $newsection = course_get_format($course)->duplicate_section($section);

        $this->assertCount(0, $this->get_card_images($course, $newsection->id));
    }

    /**
     * Highlighting a section sets the course marker, and section number 0 removes it.
     */
    public function test_set_course_marker(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->create_cards_course(3);

        \format_cards::set_course_marker($course->id, 2);
        $this->assertEquals(2, $DB->get_field('course', 'marker', ['id' => $course->id]));

        \format_cards::set_course_marker($course->id, 3);
        $this->assertEquals(3, $DB->get_field('course', 'marker', ['id' => $course->id]));

        \format_cards::set_course_marker($course->id, 0);
        $this->assertEquals(0, $DB->get_field('course', 'marker', ['id' => $course->id]));
    }
}
