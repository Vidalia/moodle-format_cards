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
use context_module;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');

/**
 * Tests for the global functions in lib.php.
 *
 * @package    format_cards
 * @copyright  2026 University of Essex
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('format_cards_pluginfile')]
final class lib_test extends \advanced_testcase {
    /** @var \stdClass Course in the cards format */
    private \stdClass $course;

    /** @var context_course Course context */
    private context_course $context;

    /** @var int Section that has the card image */
    private int $sectionid;

    /**
     * Creates a cards course with a card image on section 1.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $this->context = context_course::instance($this->course->id);
        $this->sectionid = get_fast_modinfo($this->course)->get_section_info(1)->id;
        get_file_storage()->create_file_from_string([
            'contextid' => $this->context->id,
            'component' => 'format_cards',
            'filearea' => FORMAT_CARDS_FILEAREA_IMAGE,
            'itemid' => $this->sectionid,
            'filepath' => '/',
            'filename' => 'image.png',
        ], 'card image content');
    }

    /**
     * Calls format_cards_pluginfile() as pluginfile.php does, without ending the script.
     *
     * @param \context $context
     * @param string $filearea
     * @param array $args
     * @return void
     */
    private function serve(\context $context, string $filearea, array $args): void {
        $levels = ob_get_level();
        try {
            format_cards_pluginfile($this->course, null, $context, $filearea, $args, false, ['dontdie' => true]);
        } finally {
            // The file sending closes the output buffers PHPUnit opened: open them again.
            while (ob_get_level() < $levels) {
                ob_start();
            }
        }
    }

    /**
     * An enrolled user passes the access checks and the file is sent.
     *
     * The content itself cannot be checked here: readfile() writes it straight to the output, after closing every
     * output buffer. Each of the other cases throws an exception before anything is sent.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_pluginfile_serves_image_to_enrolled_user(): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);

        // Any access or lookup failure throws, so reaching the end is the check.
        $this->expectNotToPerformAssertions();
        $this->serve($this->context, FORMAT_CARDS_FILEAREA_IMAGE, [$this->sectionid, 'image.png']);
    }

    /**
     * A user who is not logged in does not get the image.
     */
    public function test_pluginfile_requires_login(): void {
        $this->setUser(0);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('redirecterrordetected', 'error'));
        $this->serve($this->context, FORMAT_CARDS_FILEAREA_IMAGE, [$this->sectionid, 'image.png']);
    }

    /**
     * A user who is not enrolled in the course does not get the image.
     */
    public function test_pluginfile_requires_course_access(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('redirecterrordetected', 'error'));
        $this->serve($this->context, FORMAT_CARDS_FILEAREA_IMAGE, [$this->sectionid, 'image.png']);
    }

    /**
     * Other file areas are not served.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_pluginfile_rejects_other_file_areas(): void {
        $this->setAdminUser();

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('filenotfound', 'error'));
        $this->serve($this->context, 'other', [$this->sectionid, 'image.png']);
    }

    /**
     * Only the course context is served.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_pluginfile_rejects_other_contexts(): void {
        $this->setAdminUser();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('filenotfound', 'error'));
        $this->serve(context_module::instance($page->cmid), FORMAT_CARDS_FILEAREA_IMAGE, [$this->sectionid, 'image.png']);
    }

    /**
     * A file that does not exist is not found.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function test_pluginfile_missing_file(): void {
        $this->setAdminUser();

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('filenotfound', 'error'));
        $this->serve($this->context, FORMAT_CARDS_FILEAREA_IMAGE, [$this->sectionid, 'missing.png']);
    }
}
