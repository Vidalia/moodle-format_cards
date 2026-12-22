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

/**
 * Language strings
 *
 * @package     format_cards
 * @copyright   2024 University of Essex
 * @author      John Maydew <jdmayd@essex.ac.uk>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addsections'] = 'Add card';
$string['cards:customise'] = 'Customise the cards from the course page';
$string['cover:keywords'] = 'clipboard-check=exam,quiz,test,assessment,evaluation;comments=forum,discussion,debate;circle-play=video,recording,lecture;book-open=reading,bibliography,book;screwdriver-wrench=workshop,practice,lab,practical;flag=introduction,welcome,getting started;lightbulb=project,idea;flag-checkered=conclusion,closing,final,wrap-up;calendar-days=schedule,calendar,week;users=group,team,collaborative;trophy=challenge,competition;file-lines=assignment,task,homework;circle-question=faq,questions,help;award=certificate,certification';
$string['currentsection'] = 'This card';
$string['customise'] = 'Customise cards';
$string['customise:autoicon'] = 'Automatic';
$string['customise:choose'] = 'Choose';
$string['customise:colourpicker'] = 'Colour picker';
$string['customise:icons'] = 'Icons';
$string['customise:invalidcolour'] = 'Enter a colour in hexadecimal format, for example #0f6cbf.';
$string['customise:invalidicon'] = 'Choose an icon from the list.';
$string['customise:preview'] = 'Preview';
$string['customise:search'] = 'Search icons';
$string['customise:sectionimage'] = 'Image of "{$a}"';
$string['customise:sections_help'] = 'Icon and colour of the cover of each section. Leave them empty to use the automatic icon (chosen from the section name) and the palette colour. An uploaded image always replaces the cover.';
$string['customise:sections_help_noicon'] = 'Colour of the cover of each section. Leave it empty to use the palette colour. An uploaded image always replaces the cover. To choose an icon, use a cover style with icon.';
$string['customise:tab:animations'] = 'Animations';
$string['customise:tab:content'] = 'Content';
$string['customise:tab:covers'] = 'Covers';
$string['customise:tab:layout'] = 'Layout';
$string['deletesection'] = 'Delete';
$string['editcard'] = 'Edit';
$string['editimage:resizefailed'] = 'Failed to resize the selected image. The card will use the image at it\'s original size. You can try re-uploading the image later.';
$string['editsection'] = 'Edit settings';
$string['editsectionname'] = 'Edit card name';
$string['form:course:animations'] = 'Animations';
$string['form:course:animations:full'] = 'Full';
$string['form:course:animations:none'] = 'None';
$string['form:course:animations:subtle'] = 'Subtle';
$string['form:course:animations_help'] = 'Subtle: the cards rise on hover and the restriction popover fades in. Full: also the cards enter one after another, the progress ring fills, completed sections celebrate and the card grows when opened. Nothing moves for users who prefer reduced motion.';
$string['form:course:cardorientation'] = 'Card orientation';
$string['form:course:cardorientation:horizontal'] = 'Horizontal';
$string['form:course:cardorientation:square'] = 'Square';
$string['form:course:cardorientation:vertical'] = 'Vertical';
$string['form:course:covercolour'] = 'Base colour';
$string['form:course:covercolour_help'] = 'Colour of the "Custom colour" palette, in hexadecimal format (for example #0f6cbf). Each section gets a variation of it.';
$string['form:course:coverpalette'] = 'Cover colours';
$string['form:course:coverpalette:custom'] = 'Custom colour';
$string['form:course:coverpalette:legacy'] = 'Classic (one colour per course)';
$string['form:course:coverpalette:rainbow'] = 'A different colour per section';
$string['form:course:coverpalette:theme'] = 'Theme colours';
$string['form:course:coverpalette_help'] = 'Colours of the covers of the sections without an image. Classic keeps the colour used before version 1.7.';
$string['form:course:coverstyle'] = 'Cover style';
$string['form:course:coverstyle:glass'] = 'Glass';
$string['form:course:coverstyle:gradient'] = 'Gradient with icon';
$string['form:course:coverstyle:number'] = 'Section number';
$string['form:course:coverstyle:pattern'] = 'Geometric pattern';
$string['form:course:coverstyle:solid'] = 'Solid colour with icon';
$string['form:course:coverstyle_help'] = 'Cover of the sections without an image. The geometric pattern is the cover used before version 1.7.';
$string['form:course:progressformat'] = 'Display progress as';
$string['form:course:progressformat:count'] = 'A count of items';
$string['form:course:progressformat:percentage'] = 'A percentage';
$string['form:course:section0'] = 'General section';
$string['form:course:section0:allpages'] = 'Show on all pages, including individual sections';
$string['form:course:section0:coursepage'] = 'Only show on the main course page';
$string['form:course:section0_help'] = 'The general section is the first section in your course, which usually contains the course\'s announcements page. You can choose to have this visible either only on the course\'s main page, on top of the card deck, or visible on the main page and each individual section page.';
$string['form:course:sectionnavigation'] = 'Section navigation';
$string['form:course:sectionnavigation:both'] = 'Both';
$string['form:course:sectionnavigation:bottom'] = 'Bottom only';
$string['form:course:sectionnavigation:none'] = 'None';
$string['form:course:sectionnavigation:top'] = 'Top only';
$string['form:course:sectionnavigation_help'] = 'Section navigation appears when viewing an individual card and can display buttons at the top or bottom of the page to aide in navigation.';
$string['form:course:sectionnavigationhome'] = 'Home link';
$string['form:course:sectionnavigationhome:hide'] = 'Hidden';
$string['form:course:sectionnavigationhome:show'] = 'Shown';
$string['form:course:sectionnavigationhome_help'] = 'Show a course homepage link in the section navigation. No effect unless the top section navigation is visible';
$string['form:course:showprogress'] = 'Section progress';
$string['form:course:showprogress:description'] = 'Whether to display progress within each section on the card';
$string['form:course:showprogress:hide'] = 'Hidden';
$string['form:course:showprogress:show'] = 'Shown';
$string['form:course:showsummary'] = 'Section summary';
$string['form:course:showsummary:hide'] = 'Hidden';
$string['form:course:showsummary:show'] = 'Shown';
$string['form:course:showsummary_help'] = 'Whether to show the section summary on cards';
$string['form:course:subsectionsascards'] = 'Subsections';
$string['form:course:subsectionsascards:activity'] = 'Show as collapsible sections';
$string['form:course:subsectionsascards:cards'] = 'Show as cards';
$string['form:course:usedefault'] = 'Default ({$a})';
$string['form:section:covericon'] = 'Icon';
$string['form:section:sectioncolour'] = 'Colour';
$string['gotosection'] = 'Go to section {$a}';
$string['hidefromothers'] = 'Hide';
$string['iconcat:arts'] = 'Arts and media';
$string['iconcat:business'] = 'Business';
$string['iconcat:communication'] = 'Communication';
$string['iconcat:education'] = 'Education';
$string['iconcat:health'] = 'Health and sport';
$string['iconcat:nature'] = 'Nature';
$string['iconcat:people'] = 'People';
$string['iconcat:places'] = 'Places and transport';
$string['iconcat:science'] = 'Science';
$string['iconcat:symbols'] = 'Symbols';
$string['iconcat:technology'] = 'Technology';
$string['iconcat:time'] = 'Time';
$string['iconcat:tools'] = 'Tools and files';
$string['image'] = 'Image';
$string['newsectionname'] = 'New name for card {$a}';
$string['noactivities'] = 'No activities';
$string['page-course-view-topics'] = 'Any course main page in topics format';
$string['page-course-view-topics-x'] = 'Any course page in topics format';
$string['plugin_description'] = "The course is divided into customisable sections that are displayed as cards.";
$string['pluginname'] = "Cards format";
$string['pluginname_help'] = "Course format which displays sections as bootstrap cards";
$string['privacy:metadata'] = 'The Card format plugin does not store any personal data.';
$string['section0name'] = 'General';
$string['section:break'] = 'Section break';
$string['section:break:add'] = 'Add section break here';
$string['section:break:edit'] = 'Edit section break';
$string['section:break:marker'] = '(Section break)';
$string['section:break:remove'] = 'Remove section break';
$string['section:completion:count'] = '{$a->completed}/{$a->total}';
$string['section:completion:percentage'] = '{$a->percentage}%';
$string['section:default'] = 'Card {$a}';
$string['sectionname'] = 'Card';
$string['settings:defaults'] = 'Defaults';
$string['settings:defaults:description'] = 'Set the default value for new courses using the cards format';
$string['settings:name'] = 'Cards format settings';
$string['showfromothers'] = 'Show';
