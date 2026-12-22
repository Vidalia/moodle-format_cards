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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * The cover, palette and animation options survive a backup and restore.
 *
 * @package     format_cards
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_cards::class)]
final class backup_cover_test extends \advanced_testcase {
    /**
     * Backs up a course and restores it as a new course.
     *
     * @param \stdClass $course
     * @return int Id of the new course.
     */
    protected function backup_and_restore(\stdClass $course): int {
        global $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->execute_plan();
        $backupid = $bc->get_backupid();
        $bc->destroy();

        $newid = \restore_dbops::create_new_course('Restored', 'restored', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newid;
    }

    /**
     * Course and section options of the covers are restored.
     */
    public function test_backup_restore_keeps_covers(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $format = course_get_format($course);
        $format->update_course_format_options([
            'coverstyle' => FORMAT_CARDS_COVER_GLASS,
            'coverpalette' => FORMAT_CARDS_PALETTE_CUSTOM,
            'covercolour' => '#7b2cbf',
            'animations' => FORMAT_CARDS_ANIMATIONS_SUBTLE,
        ]);
        $section = $format->get_modinfo()->get_section_info(2);
        $format->update_section_format_options(['id' => $section->id, 'covericon' => 'rocket', 'sectioncolour' => '#e63946']);

        $newid = $this->backup_and_restore($course);

        $newformat = course_get_format($newid);
        $options = $newformat->get_format_options();
        $this->assertEquals(FORMAT_CARDS_COVER_GLASS, $options['coverstyle']);
        $this->assertEquals(FORMAT_CARDS_PALETTE_CUSTOM, $options['coverpalette']);
        $this->assertSame('#7b2cbf', $options['covercolour']);
        $this->assertEquals(FORMAT_CARDS_ANIMATIONS_SUBTLE, $options['animations']);
        $sectionoptions = $newformat->get_format_options($newformat->get_modinfo()->get_section_info(2));
        $this->assertSame('rocket', $sectionoptions['covericon']);
        $this->assertSame('#e63946', $sectionoptions['sectioncolour']);
        $first = $newformat->get_format_options($newformat->get_modinfo()->get_section_info(1));
        $this->assertSame('', $first['covericon']);
    }
}
