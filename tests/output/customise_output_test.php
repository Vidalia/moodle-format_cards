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

namespace format_cards\output;

use format_cards\local\cover;
use format_cards\output\courseformat\content;
use format_cards\output\courseformat\content\section\header;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');

/**
 * Tests of the covers, the animations and the "Customise cards" button in the course page.
 *
 * @package     format_cards
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(header::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(content::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('format_cards_extend_navigation_course')]
final class customise_output_test extends \advanced_testcase {
    /**
     * Template data of the header of a section.
     *
     * @param \stdClass $course
     * @param int $sectionnum
     * @return \stdClass
     */
    protected function export_header(\stdClass $course, int $sectionnum): \stdClass {
        global $PAGE;
        // The images are cached by course id, and the ids repeat between tests.
        (new \ReflectionProperty(header::class, 'images'))->setValue(null, []);
        $format = course_get_format($course->id);
        $header = new header($format, $format->get_modinfo()->get_section_info($sectionnum));
        return $header->export_for_template($PAGE->get_renderer('format_cards'));
    }

    /**
     * Template data of the course page.
     *
     * @param \stdClass $course
     * @return \stdClass
     */
    protected function export_content(\stdClass $course): \stdClass {
        global $PAGE;
        if ($PAGE->course->id != $course->id) {
            $PAGE->set_url('/course/view.php', ['id' => $course->id]);
            $PAGE->set_course($course);
        }
        $content = new content(course_get_format($course->id));
        return $content->export_for_template($PAGE->get_renderer('format_cards'));
    }

    /**
     * With the default options the card keeps the pattern of before 1.7, in the same colour.
     */
    public function test_default_cover_is_unchanged(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $data = $this->export_header($course, 1);

        $pattern = new \core_geopattern();
        $pattern->setColor(cover::LEGACY_COLOURS[$course->id % 10]);
        $pattern->patternbyid(get_fast_modinfo($course)->get_section_info(1)->id);
        $this->assertSame($pattern->datauri(), $data->image);
        $this->assertObjectNotHasProperty('cover', $data);
    }

    /**
     * The other styles give a generated cover instead of an image.
     */
    public function test_generated_cover(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        course_get_format($course)->update_course_format_options(['coverstyle' => FORMAT_CARDS_COVER_GRADIENT]);
        $data = $this->export_header($course, 1);

        $this->assertSame('gradient', $data->cover['style']);
        $this->assertObjectNotHasProperty('image', $data);
    }

    /**
     * An uploaded image always wins over the cover.
     */
    public function test_image_wins_over_cover(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        course_get_format($course)->update_course_format_options(['coverstyle' => FORMAT_CARDS_COVER_GLASS]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'format_cards',
            'filearea' => FORMAT_CARDS_FILEAREA_IMAGE,
            'itemid' => $section->id,
            'filepath' => '/',
            'filename' => 'cover.png',
        ], 'image');

        $data = $this->export_header($course, 1);
        $this->assertStringContainsString('/format_cards/image/' . $section->id . '/cover.png', $data->image);
        $this->assertObjectNotHasProperty('cover', $data);
    }

    /**
     * The course page: no extra class by default, the animation classes when enabled.
     */
    public function test_content_animations(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);

        $data = $this->export_content($course);
        $this->assertSame('', $data->rootclasses);
        $this->assertSame('', $data->animations);

        course_get_format($course)->update_course_format_options(['animations' => FORMAT_CARDS_ANIMATIONS_FULL]);
        $data = $this->export_content($course);
        $this->assertSame('full', $data->animations);
        $this->assertSame('format-cards-animated format-cards-animated-full', $data->rootclasses);
    }

    /**
     * The "Customise cards" button is only for the users who can customise.
     *
     * @param string $role
     * @param bool $allowed
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('roles')]
    public function test_customise_button(string $role, bool $allowed): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));

        $data = $this->export_content($course);
        $this->assertSame($allowed, $data->cancustomise);
        $this->assertSame($allowed, $data->customisebutton);
        $this->assertSame($allowed, !empty($data->customisedefaults));
    }

    /**
     * The link of the course menu is only for the users who can customise, and only in cards courses.
     *
     * @param string $role
     * @param bool $allowed
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('roles')]
    public function test_navigation_link(string $role, bool $allowed): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        foreach (['cards' => $allowed, 'topics' => false] as $format => $expected) {
            $course = $generator->create_course(['format' => $format]);
            $this->setUser($generator->create_and_enrol($course, $role));
            $navigation = \navigation_node::create('root');
            format_cards_extend_navigation_course($navigation, $course, \context_course::instance($course->id));
            $node = $navigation->get('format_cards_customise');
            $this->assertSame($expected, $node !== false, "{$format} {$role}");
            if ($node) {
                $this->assertSame('1', $node->action->get_param('fccustomise'));
            }
        }
    }

    /**
     * Roles and whether they can customise the cards.
     *
     * @return array
     */
    public static function roles(): array {
        return [
            'editing teacher' => ['editingteacher', true],
            'teacher' => ['teacher', false],
            'student' => ['student', false],
        ];
    }
}
