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

use context;
use context_course;
use core_form\dynamic_form;
use format_cards\local\cover;
use moodle_url;

/**
 * "Customise cards" form, opened in a modal from the course page.
 *
 * @package     format_cards
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_form extends dynamic_form {
    /** @var string[][] Course options of each tab. */
    const TABS = [
        'layout' => ['cardorientation', 'section0', 'sectionnavigation', 'sectionnavigationhome', 'subsectionsascards'],
        'content' => ['showsummary', 'showprogress', 'progressformat'],
        'covers' => ['coverstyle', 'coverpalette', 'covercolour'],
        'animations' => ['animations'],
    ];

    /** @var \format_cards|null Format instance, per request. */
    private ?\format_cards $format = null;

    /**
     * The course format.
     *
     * @return \format_cards
     */
    protected function get_format(): \format_cards {
        if ($this->format === null) {
            $format = \core_courseformat\base::instance($this->optional_param('courseid', 0, PARAM_INT));
            if (!$format instanceof \format_cards) {
                throw new \moodle_exception('invalidcourseformat', 'error');
            }
            $this->format = $format;
        }
        return $this->format;
    }

    /**
     * Sections that can be shown as cards (every section but the general one).
     *
     * @return \section_info[]
     */
    protected function get_sections(): array {
        return array_filter($this->get_format()->get_modinfo()->get_section_info_all(), fn($s) => $s->section > 0);
    }

    /**
     * Options of the file manager of the section images.
     *
     * @return array
     */
    protected function image_options(): array {
        return ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => ['web_image']];
    }

    #[\Override]
    protected function get_context_for_dynamic_submission(): context {
        return context_course::instance($this->get_format()->get_courseid());
    }

    #[\Override]
    protected function check_access_for_dynamic_submission(): void {
        require_capability('format/cards:customise', $this->get_context_for_dynamic_submission());
    }

    #[\Override]
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/course/view.php', ['id' => $this->get_format()->get_courseid()]);
    }

    #[\Override]
    public function definition() {
        $mform = $this->_form;
        $format = $this->get_format();
        $options = $format->course_format_options(true);

        $mform->addElement('hidden', 'courseid', $format->get_courseid());
        $mform->setType('courseid', PARAM_INT);

        // Each header becomes a tab (see the format_cards/local/customise module).
        foreach (self::TABS as $tab => $names) {
            $mform->addElement('header', "tab_{$tab}", get_string("customise:tab:{$tab}", 'format_cards'));
            $mform->setExpanded("tab_{$tab}");
            foreach ($names as $name) {
                $option = $options[$name];
                $mform->addElement($option['element_type'], $name, $option['label'], ...($option['element_attributes'] ?? []));
                $mform->setType($name, $option['type']);
                if (!empty($option['help'])) {
                    $mform->addHelpButton($name, $option['help'], $option['help_component']);
                }
            }
            if ($tab === 'covers') {
                $this->add_section_covers();
            }
        }

        // Same rule as format_cards::create_edit_form_elements().
        $hiddenvalues = [FORMAT_CARDS_SHOWPROGRESS_HIDE];
        if (get_config('format_cards', 'showprogress') == FORMAT_CARDS_SHOWPROGRESS_HIDE) {
            $hiddenvalues[] = FORMAT_CARDS_USEDEFAULT;
        }
        $mform->hideIf('progressformat', 'showprogress', 'in', $hiddenvalues);
        $mform->hideIf('covercolour', 'coverpalette', 'neq', FORMAT_CARDS_PALETTE_CUSTOM);
    }

    /**
     * Adds the icon, colour and image of each section.
     *
     * @return void
     */
    protected function add_section_covers(): void {
        $mform = $this->_form;
        $format = $this->get_format();

        // Two versions of the help: the JavaScript shows the one of the chosen cover style.
        $help = \html_writer::span(get_string('customise:sections_help', 'format_cards'), '', ['data-fc-help' => 'icon']) .
            \html_writer::span(get_string('customise:sections_help_noicon', 'format_cards'), '', ['data-fc-help' => 'noicon']);
        $mform->addElement('static', 'sectioncovers', '', $help);
        // The icons of the picker, for the JavaScript.
        $mform->addElement('html', \html_writer::div('', 'd-none', [
            'data-fc-icons' => json_encode(cover::ICONS),
        ]));

        foreach ($this->get_sections() as $section) {
            $id = $section->id;
            $name = $format->get_section_name($section);
            $group = [
                $mform->createElement('text', "s{$id}_icon", get_string('form:section:covericon', 'format_cards'), [
                    'size' => 16,
                    'data-fc-icon' => 1,
                    'placeholder' => get_string('customise:autoicon', 'format_cards'),
                ]),
                $mform->createElement('text', "s{$id}_colour", get_string('form:section:sectioncolour', 'format_cards'), [
                    'size' => 8,
                    'maxlength' => 7,
                    'data-fc-colour' => 1,
                    'placeholder' => get_string('form:section:sectioncolour', 'format_cards'),
                ]),
            ];
            $mform->addGroup($group, "s{$id}", $name, ' ', false);
            $mform->setType("s{$id}_icon", PARAM_ALPHANUMEXT);
            $mform->setType("s{$id}_colour", PARAM_TEXT);

            $mform->addElement(
                'filemanager',
                "s{$id}_image",
                get_string('customise:sectionimage', 'format_cards', $name),
                null,
                $this->image_options()
            );
        }
    }

    #[\Override]
    public function definition_after_data() {
        global $PAGE;
        parent::definition_after_data();
        // Here, not in definition(): the modal only collects the JavaScript required while rendering.
        $PAGE->requires->js_call_amd('format_cards/local/customise', 'enhance', ['#' . $this->_form->getAttribute('id')]);
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // The base colour is only used (and shown) with the custom palette.
        $palette = (int) ($data['coverpalette'] ?? 0) ?: (int) get_config('format_cards', 'coverpalette');
        $basecolour = trim($data['covercolour'] ?? '');
        if ($palette === FORMAT_CARDS_PALETTE_CUSTOM && $basecolour !== '' && cover::normalise_colour($basecolour) === '') {
            $errors['covercolour'] = get_string('customise:invalidcolour', 'format_cards');
        }
        foreach ($this->get_sections() as $section) {
            $id = $section->id;
            $icon = trim($data["s{$id}_icon"] ?? '');
            $colour = trim($data["s{$id}_colour"] ?? '');
            if ($icon !== '' && !cover::is_valid_icon($icon)) {
                $errors["s{$id}"] = get_string('customise:invalidicon', 'format_cards');
            } else if ($colour !== '' && cover::normalise_colour($colour) === '') {
                $errors["s{$id}"] = get_string('customise:invalidcolour', 'format_cards');
            }
        }
        return $errors;
    }

    #[\Override]
    public function set_data_for_dynamic_submission(): void {
        $format = $this->get_format();
        $contextid = $this->get_context_for_dynamic_submission()->id;
        $data = ['courseid' => $format->get_courseid()] + $format->get_format_options();
        foreach ($this->get_sections() as $section) {
            $sectionoptions = $format->get_format_options($section);
            $data["s{$section->id}_icon"] = $sectionoptions['covericon'] ?? '';
            $data["s{$section->id}_colour"] = $sectionoptions['sectioncolour'] ?? '';
            $draftid = null;
            file_prepare_draft_area(
                $draftid,
                $contextid,
                'format_cards',
                FORMAT_CARDS_FILEAREA_IMAGE,
                $section->id,
                $this->image_options()
            );
            $data["s{$section->id}_image"] = $draftid;
        }
        $this->set_data($data);
    }

    #[\Override]
    public function process_dynamic_submission() {
        $format = $this->get_format();
        $data = (array) $this->get_data();

        $courseoptions = array_intersect_key($data, array_flip(array_merge(...array_values(self::TABS))));
        $courseoptions['covercolour'] = cover::normalise_colour($courseoptions['covercolour'] ?? '');
        $changed = $format->update_course_format_options($courseoptions);

        foreach ($this->get_sections() as $section) {
            $id = $section->id;
            $sectiondata = [
                'id' => $id,
                'covericon' => trim($data["s{$id}_icon"] ?? ''),
                'sectioncolour' => cover::normalise_colour($data["s{$id}_colour"] ?? ''),
            ];
            if (isset($data["s{$id}_image"])) {
                // Saved, and resized when too tall, by format_cards::update_section_format_options().
                $sectiondata['image'] = $data["s{$id}_image"];
            }
            $changed = $format->update_section_format_options($sectiondata) || $changed;
        }

        // The images do not count as option changes: always rebuild, so the new covers are shown.
        rebuild_course_cache($format->get_courseid(), true);
        return ['changed' => $changed];
    }
}
