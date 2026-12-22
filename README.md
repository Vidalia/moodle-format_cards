# Moodle Cards format
A format which displays sections of your courses as cards with images, similar to `format_grid` or `format_tiles`.
The cards format is an extension of the default Topics format to make it easier to maintain.

## Features
- Large cards with user configurable background images
- Responsive cards scale down for mobile devices 
- Choose between horizontal and vertical cards, or square grids
- Cards can display a user's completion progress for each section
- Default covers for the sections without an image: geometric pattern, gradient, glass, solid colour or
  section number, with the classic, theme, rainbow or a custom colour palette
- An icon for each cover (Font Awesome, already in Moodle), chosen by the teacher or suggested from the section name
- Optional animations (subtle or full), off for users who prefer reduced motion
- A "Customise cards" button on the course page, for the teachers who can edit, with tabs and a live preview

## Customise cards
Teachers with the `format/cards:customise` capability (editing teachers and managers by default) see a
"Customise cards" button above the cards, and a "Customise cards" link in the course "More" menu. The form changes,
without leaving the course page:
- Layout: card orientation, general section, section navigation and subsections.
- Content: section summary and progress.
- Covers: style, colours, and the icon, colour and image of each section.
- Animations: none, subtle or full.

The form only shows the fields that change something with the chosen options: the section icons only with a cover
style that has an icon (gradient, glass or solid colour), the base colour only with the custom palette, the progress
format only when the progress is shown, and the home link only with navigation at the top of the section.

The site defaults of every option are in Site administration > Plugins > Course formats > Cards format. After an
upgrade every course looks as before: the classic pattern, the classic colours and no animations.

## Installation
The cards format requires Moodle 5.0 to 5.2 (PHP 8.2 or later; Moodle 5.2 needs PHP 8.3 or later).

You must still have the default topics format (`format_topics`) installed on your site. There are no special installation steps, just
install as you would any other plugin.

### Install from Moodle.org
- Download .zip file from https://moodle.org/plugins/format_cards
- Navigate to `/moodle/root/course/format`
- Extract the .zip to the current directory
- Go to your Moodle admin control panel, or `php /moodle/root/admin/cli/upgrade.php`

### Install with Composer
- Navigate to `/moodle/root/`
- `composer require vidalia/moodle-format_cards`

### Install from git
- Navigate to your Moodle root folder
- `git clone https://github.com/Vidalia/moodle-format_cards.git course/format/cards`
- Make sure that user:group ownership and permissions are correct
- Go to your Moodle admin control panel, or `php /moodle/root/admin/cli/upgrade.php`

### Install from .zip
- Download .zip file from GitHub
- Navigate to `/moodle/root/course/format`
- Extract the .zip to the current directory
- Rename the `moodle-format_cards-master` directory to `cards`
- Go to your Moodle admin control panel, or `php /moodle/root/admin/cli/upgrade.php`
