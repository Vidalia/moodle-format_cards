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

use core_text;
use section_info;

/**
 * Default covers of the sections without an image: colours, icon and style.
 *
 * @package     format_cards
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cover {
    /** @var string[] Colours of the legacy palette, chosen by course id (same as block_myoverview). */
    const LEGACY_COLOURS = [
        '#81ecec', '#74b9ff', '#a29bfe', '#dfe6e9', '#00b894',
        '#0984e3', '#b2bec3', '#fdcb6e', '#fd79a8', '#6c5ce7',
    ];

    /** @var string Brand colour of Boost, used when the theme has none. */
    const DEFAULT_BRAND = '#0f6cbf';

    /** @var string Dark text colour (Boost body colour). */
    const DARK = '#1d2125';

    /** @var string Icon used when no other icon fits. */
    const FALLBACK_ICON = 'layer-group';

    /** @var string[][] Font Awesome Free 6 solid icons of the picker, by category. */
    const ICONS = [
        'education' => ['graduation-cap', 'book', 'book-open', 'book-open-reader', 'book-bookmark', 'chalkboard-user',
            'person-chalkboard', 'school', 'user-graduate', 'pencil', 'pen-to-square', 'pen-ruler', 'highlighter',
            'marker', 'spell-check', 'clipboard-check', 'clipboard-list', 'list-check', 'list-ol', 'note-sticky',
            'bookmark', 'certificate', 'award', 'glasses', 'lightbulb', 'puzzle-piece', 'layer-group'],
        'science' => ['flask', 'microscope', 'atom', 'dna', 'calculator', 'square-root-variable', 'percent', 'infinity',
            'ruler-combined', 'compass-drafting', 'shapes', 'cube', 'cubes', 'brain', 'magnifying-glass', 'chart-line',
            'chart-pie', 'chart-column'],
        'technology' => ['laptop', 'code', 'terminal', 'keyboard', 'database', 'server', 'robot', 'bug',
            'mobile-screen', 'wifi', 'satellite', 'sitemap', 'diagram-project', 'gears', 'gear'],
        'communication' => ['comments', 'comment', 'comment-dots', 'envelope', 'bullhorn', 'newspaper', 'quote-left',
            'language', 'podcast', 'microphone', 'link', 'paperclip'],
        'arts' => ['palette', 'music', 'guitar', 'drum', 'masks-theater', 'camera', 'film', 'video', 'circle-play',
            'headphones', 'image', 'images', 'photo-film', 'paint-roller', 'feather', 'font', 'icons', 'scroll'],
        'people' => ['users', 'user-group', 'people-group', 'handshake', 'hands-clapping', 'face-smile', 'thumbs-up',
            'child', 'baby', 'hand-holding-heart', 'id-card', 'address-book'],
        'nature' => ['leaf', 'tree', 'seedling', 'sun', 'moon', 'cloud', 'bolt', 'fire', 'water', 'mountain', 'recycle',
            'globe', 'earth-americas', 'earth-europe'],
        'places' => ['map', 'map-location-dot', 'location-dot', 'compass', 'route', 'signs-post', 'house', 'building',
            'landmark', 'school-flag', 'store', 'plane', 'car', 'bicycle', 'truck', 'ship', 'anchor', 'rocket'],
        'business' => ['briefcase', 'scale-balanced', 'gavel', 'coins', 'money-bill', 'sack-dollar', 'cart-shopping',
            'hand-holding-dollar', 'chart-line', 'table-list'],
        'health' => ['stethoscope', 'heart-pulse', 'user-doctor', 'heart', 'dumbbell', 'person-running', 'futbol',
            'basketball', 'utensils', 'apple-whole', 'mug-hot'],
        'time' => ['calendar', 'calendar-days', 'clock', 'hourglass-half', 'stopwatch'],
        'symbols' => ['star', 'trophy', 'medal', 'flag', 'flag-checkered', 'circle-check', 'square-check',
            'circle-question', 'circle-info', 'circle-exclamation', 'triangle-exclamation', 'shield-halved', 'lock', 'key',
            'eye', 'wand-magic-sparkles', 'gamepad', 'dice'],
        'tools' => ['wrench', 'hammer', 'screwdriver-wrench', 'toolbox', 'file', 'file-lines', 'file-pdf', 'folder-open',
            'download'],
    ];

    /**
     * Every icon of the picker, without repetitions.
     *
     * @return string[]
     */
    public static function all_icons(): array {
        return array_values(array_unique(array_merge(...array_values(self::ICONS))));
    }

    /**
     * Whether an icon name is one of the picker.
     *
     * @param string $icon Icon name, without the "fa-" prefix.
     * @return bool
     */
    public static function is_valid_icon(string $icon): bool {
        return in_array($icon, self::all_icons(), true);
    }

    /**
     * Normalises a #rgb or #rrggbb colour.
     *
     * @param string $colour
     * @return string The #rrggbb colour in lower case, or '' if it is not valid.
     */
    public static function normalise_colour(string $colour): string {
        $colour = strtolower(trim($colour));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $colour, $m)) {
            return "#{$m[1]}{$m[1]}{$m[2]}{$m[2]}{$m[3]}{$m[3]}";
        }
        return preg_match('/^#[0-9a-f]{6}$/', $colour) ? $colour : '';
    }

    /**
     * Converts a #rrggbb colour to HSL.
     *
     * @param string $hex
     * @return float[] Hue (0-360), saturation and lightness (0-100).
     */
    public static function hex_to_hsl(string $hex): array {
        [$r, $g, $b] = array_map(fn($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;
        if ($d == 0) {
            return [0.0, 0.0, $l * 100];
        }
        $s = $d / (1 - abs(2 * $l - 1));
        if ($max == $r) {
            $h = 60 * fmod(($g - $b) / $d, 6);
        } else if ($max == $g) {
            $h = 60 * (($b - $r) / $d + 2);
        } else {
            $h = 60 * (($r - $g) / $d + 4);
        }
        return [fmod($h + 360, 360), $s * 100, $l * 100];
    }

    /**
     * Converts an HSL colour to #rrggbb.
     *
     * @param float $h Hue, any angle.
     * @param float $s Saturation (0-100).
     * @param float $l Lightness (0-100).
     * @return string
     */
    public static function hsl_to_hex(float $h, float $s, float $l): string {
        $h = fmod(fmod($h, 360) + 360, 360);
        $s = max(0, min(100, $s)) / 100;
        $l = max(0, min(100, $l)) / 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $sector = (int) floor($h / 60);
        [$r, $g, $b] = [[$c, $x, 0], [$x, $c, 0], [0, $c, $x], [0, $x, $c], [$x, 0, $c], [$c, 0, $x]][$sector % 6];
        return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }

    /**
     * Relative luminance of a #rrggbb colour (WCAG 2).
     *
     * @param string $hex
     * @return float
     */
    public static function luminance(string $hex): float {
        [$r, $g, $b] = array_map(function ($i) use ($hex) {
            $v = hexdec(substr($hex, $i, 2)) / 255;
            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, [1, 3, 5]);
        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * White or dark text, whichever contrasts more with the background.
     *
     * @param string $hex Background colour.
     * @return string
     */
    public static function text_on(string $hex): string {
        $l = self::luminance($hex);
        $white = 1.05 / ($l + 0.05);
        $dark = ($l + 0.05) / (self::luminance(self::DARK) + 0.05);
        return $white >= $dark ? '#ffffff' : self::DARK;
    }

    /**
     * Brand colour of the current theme.
     *
     * @return string
     */
    public static function theme_colour(): string {
        global $PAGE;
        $theme = $PAGE->theme->name ?? 'boost';
        $colour = self::normalise_colour((string) get_config('theme_' . $theme, 'brandcolor'));
        return $colour ?: self::DEFAULT_BRAND;
    }

    /**
     * Base colour of a section.
     *
     * @param int $palette One of the FORMAT_CARDS_PALETTE_* constants.
     * @param int $courseid
     * @param int $sectionnum
     * @param string $customcolour Base colour of the course, for the custom palette.
     * @param string $sectioncolour Own colour of the section, which wins over the palette.
     * @return string #rrggbb
     */
    public static function base_colour(
        int $palette,
        int $courseid,
        int $sectionnum,
        string $customcolour = '',
        string $sectioncolour = ''
    ): string {
        $own = self::normalise_colour($sectioncolour);
        if ($own) {
            return $own;
        }
        $legacy = self::LEGACY_COLOURS[$courseid % 10];
        switch ($palette) {
            case FORMAT_CARDS_PALETTE_THEME:
                return self::rotate(self::theme_colour(), $sectionnum);
            case FORMAT_CARDS_PALETTE_RAINBOW:
                // Golden angle: neighbour sections never get similar hues.
                return self::hsl_to_hex(fmod(200 + $sectionnum * 137.508, 360), 62, 52);
            case FORMAT_CARDS_PALETTE_CUSTOM:
                return self::rotate(self::normalise_colour($customcolour) ?: $legacy, $sectionnum);
            default:
                return $legacy;
        }
    }

    /**
     * Variation of a colour for a section: the hue moves 15 degrees per section, in cycles of 8.
     *
     * @param string $hex
     * @param int $sectionnum
     * @return string
     */
    protected static function rotate(string $hex, int $sectionnum): string {
        [$h, $s, $l] = self::hex_to_hsl($hex);
        return self::hsl_to_hex($h + (max(0, $sectionnum - 1) % 8) * 15, $s, $l);
    }

    /**
     * Second colour of the gradient: a deeper tone next to the base colour.
     *
     * @param string $hex
     * @return string
     */
    public static function second_colour(string $hex): string {
        [$h, $s, $l] = self::hex_to_hsl($hex);
        return self::hsl_to_hex($h + 25, min(100, $s + 8), max(15, $l - 14));
    }

    /**
     * Icon suggested by the words of a section name.
     *
     * The words are in the language string cover:keywords (current language and English), as
     * "icon=word,word;icon=word". The first icon with a word in the name wins.
     *
     * @param string $name Section name.
     * @param string[]|null $lists Keyword lists; by default the ones of the current language and English.
     * @return string Icon name, without the "fa-" prefix.
     */
    public static function suggest_icon(string $name, ?array $lists = null): string {
        $text = ' ' . self::simplify($name) . ' ';
        if ($lists === null) {
            $lists = [get_string('cover:keywords', 'format_cards')];
            if (current_language() !== 'en') {
                $lists[] = get_string_manager()->get_string('cover:keywords', 'format_cards', null, 'en');
            }
        }
        foreach ($lists as $list) {
            foreach (explode(';', $list) as $rule) {
                [$icon, $words] = array_pad(explode('=', $rule, 2), 2, '');
                $icon = trim($icon);
                if (!self::is_valid_icon($icon)) {
                    continue;
                }
                foreach (explode(',', $words) as $word) {
                    $word = self::simplify($word);
                    if ($word !== '' && preg_match('/\b' . preg_quote($word, '/') . '/u', $text)) {
                        return $icon;
                    }
                }
            }
        }
        return self::FALLBACK_ICON;
    }

    /**
     * Lower case text without accents, for the keyword search.
     *
     * @param string $text
     * @return string
     */
    protected static function simplify(string $text): string {
        return trim(core_text::strtolower(core_text::specialtoascii(strip_tags($text))));
    }

    /**
     * Template data of the cover of a section without an image.
     *
     * @param \format_cards $format
     * @param section_info $section
     * @return array Style name, colours, icon and section number.
     */
    public static function export(\format_cards $format, section_info $section): array {
        $style = (int) $format->get_format_option('coverstyle');
        $base = self::base_colour(
            (int) $format->get_format_option('coverpalette'),
            (int) $format->get_courseid(),
            (int) $section->section,
            (string) $format->get_format_option('covercolour'),
            (string) $format->get_format_option('sectioncolour', $section)
        );
        $icon = (string) $format->get_format_option('covericon', $section);
        if (!self::is_valid_icon($icon)) {
            $icon = self::suggest_icon($format->get_section_name($section));
        }
        $names = [
            FORMAT_CARDS_COVER_PATTERN => 'pattern',
            FORMAT_CARDS_COVER_GRADIENT => 'gradient',
            FORMAT_CARDS_COVER_GLASS => 'glass',
            FORMAT_CARDS_COVER_SOLID => 'solid',
            FORMAT_CARDS_COVER_NUMBER => 'number',
        ];
        return [
            'style' => $names[$style] ?? 'pattern',
            'colour' => $base,
            'colour2' => self::second_colour($base),
            'textcolour' => self::text_on($base),
            'icon' => 'fa-solid fa-' . $icon,
            'number' => (int) $section->section,
            'isnumber' => $style === FORMAT_CARDS_COVER_NUMBER,
        ];
    }
}
