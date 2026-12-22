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

namespace format_cards\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/cards/lib.php');

/**
 * Tests of the default covers.
 *
 * @package     format_cards
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(cover::class)]
final class cover_test extends \advanced_testcase {
    /**
     * Valid colours are normalised and the rest are rejected.
     */
    public function test_normalise_colour(): void {
        $this->assertSame('#aabbcc', cover::normalise_colour('#ABC'));
        $this->assertSame('#0f6cbf', cover::normalise_colour(' #0F6CBF '));
        $this->assertSame('', cover::normalise_colour('red'));
        $this->assertSame('', cover::normalise_colour('#12345'));
        $this->assertSame('', cover::normalise_colour('url(x)'));
        $this->assertSame('', cover::normalise_colour(''));
    }

    /**
     * Converting to HSL and back gives the same colour.
     */
    public function test_hsl_round_trip(): void {
        foreach (['#0f6cbf', '#81ecec', '#e63946', '#000000', '#ffffff', '#7b2cbf', '#dfe6e9'] as $colour) {
            [$h, $s, $l] = cover::hex_to_hsl($colour);
            $this->assertSame($colour, cover::hsl_to_hex($h, $s, $l), $colour);
        }
    }

    /**
     * The text colour is the one with more contrast.
     */
    public function test_text_on(): void {
        $this->assertSame('#ffffff', cover::text_on('#0f6cbf'));
        $this->assertSame('#ffffff', cover::text_on('#1d2125'));
        $this->assertSame(cover::DARK, cover::text_on('#fdcb6e'));
        $this->assertSame(cover::DARK, cover::text_on('#ffffff'));
    }

    /**
     * Base colour of each palette.
     */
    public function test_base_colour(): void {
        $this->resetAfterTest();
        // The classic palette: one colour per course, the same as before 1.7.
        foreach ([1, 2, 7] as $section) {
            $this->assertSame(cover::LEGACY_COLOURS[23 % 10], cover::base_colour(FORMAT_CARDS_PALETTE_LEGACY, 23, $section));
        }
        // The own colour of the section wins over any palette.
        foreach ([FORMAT_CARDS_PALETTE_LEGACY, FORMAT_CARDS_PALETTE_THEME, FORMAT_CARDS_PALETTE_RAINBOW] as $palette) {
            $this->assertSame('#e63946', cover::base_colour($palette, 23, 4, '', '#E63946'));
        }
        // An invalid own colour is ignored.
        $this->assertSame(cover::LEGACY_COLOURS[3], cover::base_colour(FORMAT_CARDS_PALETTE_LEGACY, 23, 4, '', 'red'));
        // Theme and custom palettes start with their colour in the first section and then change.
        set_config('brandcolor', '#7b2cbf', 'theme_boost');
        $this->assertSame('#7b2cbf', cover::base_colour(FORMAT_CARDS_PALETTE_THEME, 23, 1));
        $this->assertNotSame('#7b2cbf', cover::base_colour(FORMAT_CARDS_PALETTE_THEME, 23, 2));
        $this->assertSame('#198754', cover::base_colour(FORMAT_CARDS_PALETTE_CUSTOM, 23, 1, '#198754'));
        // Without a valid colour, the custom palette uses the classic one.
        $this->assertSame(cover::LEGACY_COLOURS[3], cover::base_colour(FORMAT_CARDS_PALETTE_CUSTOM, 23, 1, 'nope'));
        // Rainbow: neighbour sections never share a colour.
        $colours = array_map(fn($n) => cover::base_colour(FORMAT_CARDS_PALETTE_RAINBOW, 23, $n), range(1, 12));
        $this->assertCount(12, array_unique($colours));
    }

    /**
     * The icon is suggested by the words of the section name.
     */
    public function test_suggest_icon(): void {
        $this->assertSame('clipboard-check', cover::suggest_icon('Final exam'));
        $this->assertSame('comments', cover::suggest_icon('Discussion forum'));
        $this->assertSame('circle-play', cover::suggest_icon('<b>Video</b> lessons'));
        $this->assertSame('flag', cover::suggest_icon('Welcome!'));
        $this->assertSame(cover::FALLBACK_ICON, cover::suggest_icon('Topic 3'));
        // Whole words only at the start: "flag" does not come from "unwelcome".
        $this->assertSame(cover::FALLBACK_ICON, cover::suggest_icon('Unwelcome'));
    }

    /**
     * Spanish names, accents included, also get an icon.
     */
    public function test_suggest_icon_spanish(): void {
        global $CFG;
        $lists = [];
        foreach (['es', 'en'] as $lang) {
            $string = [];
            include($CFG->dirroot . "/course/format/cards/lang/{$lang}/format_cards.php");
            $lists[] = $string['cover:keywords'];
        }
        $this->assertSame('clipboard-check', cover::suggest_icon('Evaluación parcial', $lists));
        $this->assertSame('book-open', cover::suggest_icon('LECTURAS de la semana', $lists));
        $this->assertSame('screwdriver-wrench', cover::suggest_icon('Taller práctico', $lists));
        $this->assertSame('comments', cover::suggest_icon('Foro de discusión', $lists));
        // Titles written without accents still match keywords with accents.
        $this->assertSame('flag', cover::suggest_icon('Introduccion al curso', $lists));
        $this->assertSame('screwdriver-wrench', cover::suggest_icon('Practica dirigida', $lists));
        // English words still work in a Spanish course.
        $this->assertSame('circle-play', cover::suggest_icon('Video', $lists));
        $this->assertSame(cover::FALLBACK_ICON, cover::suggest_icon('Unidad 3', $lists));
    }

    /**
     * Every icon of the picker and of the keywords exists in the Font Awesome shipped with Moodle.
     */
    public function test_icons_exist(): void {
        global $CFG;
        $variables = file_get_contents($CFG->dirroot . '/theme/boost/scss/fontawesome/_variables.scss');
        $icons = cover::all_icons();
        foreach (['en', 'es', 'es_co'] as $lang) {
            $string = [];
            include($CFG->dirroot . "/course/format/cards/lang/{$lang}/format_cards.php");
            foreach (explode(';', $string['cover:keywords']) as $rule) {
                $icon = explode('=', $rule)[0];
                $this->assertTrue(cover::is_valid_icon($icon), "{$lang}: {$icon}");
            }
        }
        foreach ($icons as $icon) {
            $this->assertStringContainsString("\$fa-var-{$icon}:", $variables, $icon);
        }
        $this->assertFalse(cover::is_valid_icon('nope'));
        $this->assertFalse(cover::is_valid_icon('fa-solid fa-book'));
    }

    /**
     * Template data of a section, with the course and section options.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 2]);
        $format = course_get_format($course);
        $section = $format->get_modinfo()->get_section_info(1);

        // Defaults: the pattern of before 1.7, in the classic colour.
        $data = cover::export($format, $section);
        $this->assertSame('pattern', $data['style']);
        $this->assertSame(cover::LEGACY_COLOURS[$course->id % 10], $data['colour']);

        $format->update_course_format_options(['coverstyle' => FORMAT_CARDS_COVER_NUMBER]);
        $format->update_section_format_options(['id' => $section->id, 'covericon' => 'rocket', 'sectioncolour' => '#e63946']);
        $format = course_get_format($course->id);
        $section = $format->get_modinfo()->get_section_info(1);
        $data = cover::export($format, $section);
        $this->assertSame('number', $data['style']);
        $this->assertTrue($data['isnumber']);
        $this->assertSame(1, $data['number']);
        $this->assertSame('#e63946', $data['colour']);
        $this->assertSame('fa-solid fa-rocket', $data['icon']);
        $this->assertSame('#ffffff', $data['textcolour']);

        // A stored icon that is not in the list is never output: the suggestion is used.
        $format->update_section_format_options(['id' => $section->id, 'covericon' => 'x" onclick="alert(1)']);
        $format = course_get_format($course->id);
        $data = cover::export($format, $format->get_modinfo()->get_section_info(1));
        $this->assertSame('fa-solid fa-' . cover::FALLBACK_ICON, $data['icon']);
    }

    /**
     * The site defaults apply to the courses left on "Use default".
     */
    public function test_export_site_default(): void {
        $this->resetAfterTest();
        set_config('coverstyle', FORMAT_CARDS_COVER_GLASS, 'format_cards');
        $course = $this->getDataGenerator()->create_course(['format' => 'cards', 'numsections' => 1]);
        $format = course_get_format($course);
        $this->assertSame('glass', cover::export($format, $format->get_modinfo()->get_section_info(1))['style']);
    }
}
