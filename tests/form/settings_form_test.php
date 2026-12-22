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

namespace format_cards\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');

/**
 * Tests of the "Customise cards" form.
 *
 * @package     format_cards
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(settings_form::class)]
final class settings_form_test extends \advanced_testcase {
    /**
     * Submitted data of the form, with the current values.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function form_data(\stdClass $course): array {
        $data = ['courseid' => $course->id] + course_get_format($course)->get_format_options();
        foreach (get_fast_modinfo($course)->get_section_info_all() as $section) {
            if ($section->section > 0) {
                $data["s{$section->id}_icon"] = '';
                $data["s{$section->id}_colour"] = '';
            }
        }
        return $data;
    }

    /**
     * Saving the form stores the course and section options.
     */
    public function test_submission(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $data = $this->form_data($course);
        $data['coverstyle'] = FORMAT_CARDS_COVER_GLASS;
        $data['coverpalette'] = FORMAT_CARDS_PALETTE_CUSTOM;
        $data['covercolour'] = '#ABC';
        $data['animations'] = FORMAT_CARDS_ANIMATIONS_FULL;
        $data['cardorientation'] = FORMAT_CARDS_ORIENTATION_HORIZONTAL;
        $data["s{$section->id}_icon"] = 'rocket';
        $data["s{$section->id}_colour"] = '#E63946';

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertTrue($result['changed']);

        $format = course_get_format($course->id);
        $options = $format->get_format_options();
        $this->assertEquals(FORMAT_CARDS_COVER_GLASS, $options['coverstyle']);
        $this->assertEquals(FORMAT_CARDS_PALETTE_CUSTOM, $options['coverpalette']);
        $this->assertSame('#aabbcc', $options['covercolour']);
        $this->assertEquals(FORMAT_CARDS_ANIMATIONS_FULL, $options['animations']);
        $this->assertEquals(FORMAT_CARDS_ORIENTATION_HORIZONTAL, $options['cardorientation']);
        $sectionoptions = $format->get_format_options($section);
        $this->assertSame('rocket', $sectionoptions['covericon']);
        $this->assertSame('#e63946', $sectionoptions['sectioncolour']);
        // The other section keeps the automatic icon and the palette colour.
        $other = $format->get_format_options(get_fast_modinfo($course)->get_section_info(2));
        $this->assertSame('', $other['covericon']);
        $this->assertSame('', $other['sectioncolour']);
    }

    /**
     * Saving without changes keeps the options as they were.
     */
    public function test_submission_without_changes(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $before = course_get_format($course)->get_format_options();

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($this->form_data($course)));
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();

        $this->assertEquals($before, course_get_format($course->id)->get_format_options());
    }

    /**
     * Invalid icons and colours are rejected, and nothing is saved.
     *
     * @param string $field Field to break: icon, colour or covercolour.
     * @param string $value Invalid value.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_values')]
    public function test_validation(string $field, string $value): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $data = $this->form_data($course);
        $name = $field === 'covercolour' ? 'covercolour' : "s{$section->id}_{$field}";
        $data[$name] = $value;
        $data['coverstyle'] = FORMAT_CARDS_COVER_SOLID;
        $data['coverpalette'] = FORMAT_CARDS_PALETTE_CUSTOM;

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertFalse($form->is_validated());
        $this->assertEquals(FORMAT_CARDS_USEDEFAULT, course_get_format($course->id)->get_format_options()['coverstyle']);
    }

    /**
     * The base colour is hidden without the custom palette, so a wrong value left in it cannot block the form.
     */
    public function test_hidden_base_colour_is_ignored(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $data = $this->form_data($course);
        $data['coverpalette'] = FORMAT_CARDS_PALETTE_RAINBOW;
        $data['covercolour'] = 'blue';

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $options = course_get_format($course->id)->get_format_options();
        $this->assertEquals(FORMAT_CARDS_PALETTE_RAINBOW, $options['coverpalette']);
        $this->assertSame('', $options['covercolour']);
    }

    /**
     * The help of the section covers comes in two versions, one per kind of cover style.
     */
    public function test_section_help_versions(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $html = \core_form\external\dynamic_form::execute(settings_form::class, 'courseid=' . $course->id)['html'];
        $this->assertStringContainsString('data-fc-help="icon"', $html);
        $this->assertStringContainsString('data-fc-help="noicon"', $html);
        $this->assertStringContainsString(get_string('customise:sections_help_noicon', 'format_cards'), $html);
    }

    /**
     * Invalid values of the form.
     *
     * @return array
     */
    public static function invalid_values(): array {
        return [
            'unknown icon' => ['icon', 'nope'],
            'icon with prefix' => ['icon', 'fa-rocket'],
            'colour name' => ['colour', 'red'],
            'css injection' => ['colour', 'red;background:url(x)'],
            'course colour' => ['covercolour', '#12345'],
        ];
    }

    /**
     * Only users with format/cards:customise can use the form.
     *
     * @param string $role
     * @param bool $allowed
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('roles')]
    public function test_access(string $role, bool $allowed): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
        $form = new settings_form(null, null, 'post', '', [], true, ['courseid' => $course->id]);
        if (!$allowed) {
            $this->expectException(\required_capability_exception::class);
        }
        (fn() => $this->check_access_for_dynamic_submission())->call($form);
        $this->assertTrue($allowed);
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

    /**
     * Courses in other formats are refused.
     */
    public function test_other_format(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'topics']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidcourseformat', 'error'));
        new settings_form(null, null, 'post', '', [], true, ['courseid' => $course->id]);
    }

    /**
     * The form rendered by the web service has the tabs, the icons of the picker and its JavaScript.
     */
    public function test_render(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $result = \core_form\external\dynamic_form::execute(settings_form::class, 'courseid=' . $course->id);
        $this->assertFalse($result['submitted']);
        $this->assertStringContainsString('format_cards/local/customise', $result['javascript']);
        foreach (array_keys(settings_form::TABS) as $tab) {
            $this->assertStringContainsString("id_tab_{$tab}", $result['html']);
        }
        $this->assertStringContainsString('data-fc-icons', $result['html']);
        // The general section is not a card.
        $section0 = get_fast_modinfo($course)->get_section_info(0);
        $this->assertStringNotContainsString("s{$section0->id}_icon", $result['html']);
    }

    /**
     * An image uploaded from the form is stored for the section.
     */
    public function test_image_upload(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'cover.png',
        ], file_get_contents(__DIR__ . '/../fixtures/test_image.png'));
        $data = $this->form_data($course);
        $data["s{$section->id}_image"] = $draftid;

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();

        $files = get_file_storage()->get_area_files(
            \context_course::instance($course->id)->id,
            'format_cards',
            FORMAT_CARDS_FILEAREA_IMAGE,
            $section->id,
            'filename',
            false
        );
        $this->assertCount(1, $files);
    }
}
