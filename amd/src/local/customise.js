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
 * "Customise cards" modal: opens the form and adds tabs, icon and colour pickers and a live preview to it.
 *
 * @module     format_cards/local/customise
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalForm from 'core_form/modalform';
import {getString, getStrings} from 'core/str';

/** Same values as format_cards\local\cover. */
const LEGACY = ['#81ecec', '#74b9ff', '#a29bfe', '#dfe6e9', '#00b894', '#0984e3', '#b2bec3', '#fdcb6e', '#fd79a8', '#6c5ce7'];
const DARK = '#1d2125';
const STYLES = {1: 'pattern', 2: 'gradient', 3: 'glass', 4: 'solid', 5: 'number'};
// Values of lib.php: FORMAT_CARDS_COVER_*, FORMAT_CARDS_PALETTE_CUSTOM, FORMAT_CARDS_SHOWPROGRESS_SHOW
// and FORMAT_CARDS_SECTIONNAVIGATION_TOP/BOTH.
const ICON_STYLES = [2, 3, 4];
const PALETTE_CUSTOM = 4;
const SHOWPROGRESS_SHOW = 1;
const NAVIGATION_WITH_HOME = [2, 4];

let courseId = 0;
let siteDefaults = {};

/**
 * #rrggbb of a #rgb or #rrggbb colour.
 *
 * @param {String} value
 * @returns {String} The colour, or '' if it is not valid.
 */
const hex6 = (value) => {
    value = (value || '').trim().toLowerCase();
    if (/^#[0-9a-f]{3}$/.test(value)) {
        return '#' + [...value.slice(1)].map((c) => c + c).join('');
    }
    return /^#[0-9a-f]{6}$/.test(value) ? value : '';
};

/**
 * HSL of a #rrggbb colour.
 *
 * @param {String} hex
 * @returns {Number[]}
 */
const toHsl = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    const l = (max + min) / 2;
    const d = max - min;
    if (!d) {
        return [0, 0, l * 100];
    }
    const s = d / (1 - Math.abs(2 * l - 1));
    let h;
    if (max === r) {
        h = 60 * (((g - b) / d) % 6);
    } else if (max === g) {
        h = 60 * ((b - r) / d + 2);
    } else {
        h = 60 * ((r - g) / d + 4);
    }
    return [(h + 360) % 360, s * 100, l * 100];
};

/**
 * #rrggbb of an HSL colour.
 *
 * @param {Number} h
 * @param {Number} s
 * @param {Number} l
 * @returns {String}
 */
const toHex = (h, s, l) => {
    h = ((h % 360) + 360) % 360;
    s = Math.max(0, Math.min(100, s)) / 100;
    l = Math.max(0, Math.min(100, l)) / 100;
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = l - c / 2;
    const [r, g, b] = [[c, x, 0], [x, c, 0], [0, c, x], [0, x, c], [x, 0, c], [c, 0, x]][Math.floor(h / 60) % 6];
    return '#' + [r, g, b].map((v) => Math.round((v + m) * 255).toString(16).padStart(2, '0')).join('');
};

/**
 * Relative luminance (WCAG 2).
 *
 * @param {String} hex
 * @returns {Number}
 */
const luminance = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => {
        const v = parseInt(hex.slice(i, i + 2), 16) / 255;
        return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

/**
 * White or dark text, whichever contrasts more.
 *
 * @param {String} hex
 * @returns {String}
 */
const textOn = (hex) => {
    const l = luminance(hex);
    return 1.05 / (l + 0.05) >= (l + 0.05) / (luminance(DARK) + 0.05) ? '#ffffff' : DARK;
};

/**
 * Colour of a section with the 15 degrees per section rotation of the palettes.
 *
 * @param {String} hex
 * @param {Number} num Section number.
 * @returns {String}
 */
const rotate = (hex, num) => {
    const [h, s, l] = toHsl(hex);
    return toHex(h + (Math.max(0, num - 1) % 8) * 15, s, l);
};

/**
 * Base colour of a section (same rules as cover::base_colour()).
 *
 * @param {Number} palette
 * @param {Number} num
 * @param {String} custom
 * @param {String} own
 * @returns {String}
 */
const baseColour = (palette, num, custom, own) => {
    if (hex6(own)) {
        return hex6(own);
    }
    const legacy = LEGACY[courseId % 10];
    const theme = hex6(getComputedStyle(document.documentElement).getPropertyValue('--bs-primary')) || '#0f6cbf';
    switch (palette) {
        case 2:
            return rotate(theme, num);
        case 3:
            return toHex((200 + num * 137.508) % 360, 62, 52);
        case 4:
            return rotate(hex6(custom) || legacy, num);
        default:
            return legacy;
    }
};

/**
 * Turns the header fieldsets of the form into tabs.
 *
 * @param {HTMLFormElement} form
 */
const makeTabs = (form) => {
    const fieldsets = [...form.querySelectorAll('fieldset[id^="id_tab_"]')];
    if (fieldsets.length < 2 || form.querySelector('.format-cards-tabs')) {
        return;
    }
    const tabs = document.createElement('ul');
    tabs.className = 'nav nav-tabs format-cards-tabs mb-3';
    tabs.setAttribute('role', 'tablist');
    const show = (index) => fieldsets.forEach((fieldset, i) => {
        fieldset.hidden = i !== index;
        const link = tabs.children[i].firstChild;
        link.classList.toggle('active', i === index);
        link.setAttribute('aria-selected', i === index ? 'true' : 'false');
        link.tabIndex = i === index ? 0 : -1;
    });
    fieldsets.forEach((fieldset, i) => {
        const legend = fieldset.querySelector('legend');
        legend?.classList.add('visually-hidden');
        // The tab replaces the collapsible header of the section.
        const toggler = fieldset.querySelector('.ftoggler');
        if (toggler?.parentElement !== fieldset) {
            toggler?.parentElement.classList.add('d-none');
        }
        fieldset.querySelectorAll('.collapse').forEach((c) => c.classList.add('show'));
        fieldset.setAttribute('role', 'tabpanel');
        const item = document.createElement('li');
        item.className = 'nav-item';
        item.setAttribute('role', 'presentation');
        const link = document.createElement('button');
        link.type = 'button';
        link.className = 'nav-link';
        link.id = fieldset.id + '_tab';
        link.setAttribute('role', 'tab');
        link.setAttribute('aria-controls', fieldset.id);
        link.textContent = legend?.textContent.trim() ?? '';
        link.addEventListener('click', () => show(i));
        link.addEventListener('keydown', (e) => {
            const move = {ArrowRight: 1, ArrowLeft: -1}[e.key];
            if (move) {
                const next = (i + move + fieldsets.length) % fieldsets.length;
                show(next);
                tabs.children[next].firstChild.focus();
            }
        });
        fieldset.setAttribute('aria-labelledby', link.id);
        item.appendChild(link);
        tabs.appendChild(item);
    });
    fieldsets[0].before(tabs);
    form.querySelector('.collapsible-actions')?.classList.add('d-none');
    // After a failed validation, open the first tab with an error.
    const error = fieldsets.findIndex((f) => f.querySelector('.is-invalid')
        || [...f.querySelectorAll('.form-control-feedback')].some((e) => e.textContent.trim()));
    show(Math.max(0, error));
};

/**
 * Adds a native colour picker next to a colour text field (both stay in sync).
 *
 * @param {HTMLInputElement} input
 * @param {String} label
 */
const addColourPicker = (input, label) => {
    if (input.dataset.fcEnhanced) {
        return;
    }
    input.dataset.fcEnhanced = 1;
    const picker = document.createElement('input');
    picker.type = 'color';
    picker.className = 'form-control form-control-color format-cards-colourpicker';
    picker.setAttribute('aria-label', label);
    const sync = () => {
        picker.value = hex6(input.value) || '#000000';
        picker.classList.toggle('is-empty', !hex6(input.value));
    };
    picker.addEventListener('input', () => {
        input.value = picker.value;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        sync();
    });
    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
    input.before(picker);
    input.classList.add('format-cards-colourinput');
    input.closest('.fitem')?.classList.add('format-cards-inline');
    sync();
};

/**
 * Adds an icon preview and a searchable icon panel to an icon text field.
 *
 * @param {HTMLInputElement} input
 * @param {Object} icons Icons by category.
 * @param {Object} s Strings.
 */
const addIconPicker = (input, icons, s) => {
    if (input.dataset.fcEnhanced) {
        return;
    }
    input.dataset.fcEnhanced = 1;
    input.readOnly = true;
    input.classList.add('format-cards-iconinput');

    const preview = document.createElement('span');
    preview.className = 'format-cards-iconpreview';
    preview.setAttribute('aria-hidden', 'true');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-secondary btn-sm';
    button.textContent = s.choose;
    button.setAttribute('aria-expanded', 'false');

    const panel = document.createElement('div');
    panel.className = 'format-cards-iconpanel card card-body p-2 mt-2';
    panel.hidden = true;
    const cats = Object.keys(icons);
    panel.innerHTML = `
        <div class="d-flex gap-2 mb-2">
            <input type="search" class="form-control form-control-sm" placeholder="${s.search}" aria-label="${s.search}">
            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" data-fc-auto>${s.auto}</button>
        </div>
        <div class="format-cards-iconcats mb-2">
            ${cats.map((c) => `<button type="button" class="btn btn-sm btn-outline-primary" data-fc-cat="${c}">`
                + `${s['cat_' + c]}</button>`).join('')}
        </div>
        <div class="format-cards-icongrid" role="listbox" aria-label="${s.icons}"></div>`;
    const search = panel.querySelector('input[type="search"]');
    const grid = panel.querySelector('.format-cards-icongrid');
    let category = cats[0];

    const sync = () => {
        preview.innerHTML = input.value ? `<i class="fa-solid fa-${input.value}"></i>` : '<i class="fa-solid fa-wand-magic"></i>';
    };
    const choose = (icon) => {
        input.value = icon;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        sync();
        panel.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        button.focus();
    };
    const render = () => {
        const text = search.value.trim().toLowerCase();
        const list = text
            ? [...new Set(Object.values(icons).flat())].filter((i) => i.includes(text))
            : icons[category];
        panel.querySelectorAll('[data-fc-cat]').forEach((b) => b.classList.toggle('active', !text && b.dataset.fcCat === category));
        grid.innerHTML = list.map((icon) => `<button type="button" class="btn btn-light format-cards-iconoption" role="option"
            aria-selected="${icon === input.value}" title="${icon}" aria-label="${icon}" data-fc-icon-option="${icon}">
            <i class="fa-solid fa-${icon}" aria-hidden="true"></i></button>`).join('');
    };

    button.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        button.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
        if (!panel.hidden) {
            render();
            search.focus();
        }
    });
    search.addEventListener('input', render);
    panel.addEventListener('click', (e) => {
        const cat = e.target.closest('[data-fc-cat]');
        if (cat) {
            category = cat.dataset.fcCat;
            search.value = '';
            render();
            return;
        }
        if (e.target.closest('[data-fc-auto]')) {
            choose('');
            return;
        }
        const option = e.target.closest('[data-fc-icon-option]');
        if (option) {
            choose(option.dataset.fcIconOption);
        }
    });
    panel.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.stopPropagation();
            panel.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            button.focus();
        }
    });

    input.before(preview);
    input.after(button);
    const item = input.closest('.fitem');
    item?.classList.add('format-cards-inline');
    // At the end of the section group, so the panel takes the full width below the icon and the colour.
    (item?.parentElement ?? input.parentNode).appendChild(panel);
    sync();
};

/**
 * Live preview: a copy of the first cards of the page, updated with the values of the form.
 *
 * @param {HTMLFormElement} form
 * @param {String} title
 */
const addPreview = (form, title) => {
    const cards = [...document.querySelectorAll('.format-cards-deck > li.card')].slice(0, 3);
    if (!cards.length || form.querySelector('.format-cards-preview')) {
        return;
    }
    const wrapper = document.createElement('div');
    wrapper.className = 'format-cards-preview border rounded p-2 mb-3';
    wrapper.setAttribute('aria-hidden', 'true');
    wrapper.innerHTML = `<div class="small text-muted mb-2">${title}</div><ul class="format-cards-deck dashboard-card-deck"></ul>`;
    const deck = wrapper.querySelector('ul');
    const copies = cards.map((card) => {
        const copy = card.cloneNode(true);
        copy.removeAttribute('id');
        copy.querySelectorAll('a').forEach((a) => {
            a.removeAttribute('href');
            a.tabIndex = -1;
        });
        copy.querySelectorAll('[id]').forEach((e) => e.removeAttribute('id'));
        const image = copy.querySelector('.card-img-top');
        // Uploaded images are kept: only the covers change.
        copy.dataset.fcHasImage = image && !image.classList.contains('format-cards-cover')
            && !/data:image\/svg/.test(image.getAttribute('style') || '') ? 1 : '';
        deck.appendChild(copy);
        return copy;
    });
    form.prepend(wrapper);

    const value = (name) => form.querySelector(`[name="${name}"]`)?.value ?? '';
    const option = (name) => Number(value(name)) || Number(siteDefaults[name]) || 0;
    const update = () => {
        const orientation = option('cardorientation');
        const style = STYLES[option('coverstyle')] || 'pattern';
        const palette = option('coverpalette');
        copies.forEach((copy) => {
            copy.classList.toggle('card-horizontal', orientation === 2);
            copy.classList.toggle('card-square', orientation === 3);
            const sectionid = copy.dataset.id;
            const num = Number(copy.dataset.number);
            const icon = value(`s${sectionid}_icon`) || copy.dataset.fcAutoIcon || 'layer-group';
            const current = copy.querySelector('.card-img-top');
            if (copy.dataset.fcHasImage) {
                return;
            }
            const colour = baseColour(palette, num, value('covercolour'), value(`s${sectionid}_colour`));
            const [h, s, l] = toHsl(colour);
            const cover = document.createElement('div');
            cover.className = `card-img-top format-cards-cover format-cards-cover-${style}`;
            cover.style.setProperty('--fc-c1', colour);
            cover.style.setProperty('--fc-c2', toHex(h + 25, Math.min(100, s + 8), Math.max(15, l - 14)));
            cover.style.setProperty('--fc-fg', textOn(colour));
            cover.innerHTML = style === 'number'
                ? `<span class="format-cards-cover-numeral">${num}</span>`
                : `<span class="format-cards-cover-icon"><i class="fa-solid fa-${icon}"></i></span>`;
            current.replaceWith(cover);
        });
    };
    // Icon suggested by the server for the sections without an own icon.
    copies.forEach((copy) => {
        const icon = copy.querySelector('.format-cards-cover-icon i')?.className.match(/fa-solid fa-([a-z0-9-]+)/);
        if (icon) {
            copy.dataset.fcAutoIcon = icon[1];
        }
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
};

/**
 * Enhances the form, once it is in the modal.
 *
 * @param {String} selector Form selector.
 */
export const enhance = (selector) => enhanceForm(document.querySelector(selector));

/**
 * Enhances a form element.
 *
 * @param {HTMLFormElement|null} form
 */
const enhanceForm = async(form) => {
    if (!form || form.dataset.fcEnhanced) {
        return;
    }
    form.dataset.fcEnhanced = 1;
    const icons = JSON.parse(form.querySelector('[data-fc-icons]')?.dataset.fcIcons || '{}');
    const cats = Object.keys(icons);
    const keys = ['customise:colourpicker', 'customise:choose', 'customise:search', 'customise:autoicon', 'customise:icons',
        'customise:preview', ...cats.map((c) => 'iconcat:' + c)];
    const values = await getStrings(keys.map((key) => ({key, component: 'format_cards'})));
    const s = {colour: values[0], choose: values[1], search: values[2], auto: values[3], icons: values[4], preview: values[5]};
    cats.forEach((c, i) => {
        s['cat_' + c] = values[6 + i];
    });
    form.querySelectorAll('[data-fc-colour]').forEach((input) => addColourPicker(input, s.colour));
    form.querySelectorAll('[data-fc-icon]').forEach((input) => addIconPicker(input, icons, s));
    addPreview(form, s.preview);
    makeTabs(form);
    toggleRelevant(form);
};

/**
 * Shows only the fields that change something with the chosen options, also when they are left on "Use default".
 *
 * @param {HTMLFormElement} form
 */
const toggleRelevant = (form) => {
    const option = (name) => Number(form.querySelector(`[name="${name}"]`)?.value) || Number(siteDefaults[name]) || 0;
    const item = (name) => form.querySelector(`[name="${name}"]`)?.closest('.fitem');
    const show = (element, visible) => {
        if (element) {
            element.hidden = !visible;
        }
    };
    const update = () => {
        show(item('covercolour'), option('coverpalette') === PALETTE_CUSTOM);
        show(item('progressformat'), option('showprogress') === SHOWPROGRESS_SHOW);
        // The link to the course page is part of the navigation at the top of the section.
        show(item('sectionnavigationhome'), NAVIGATION_WITH_HOME.includes(option('sectionnavigation')));
        // Pattern and number covers have no icon: only the colour and the image of each section are used.
        const icons = ICON_STYLES.includes(option('coverstyle'));
        form.querySelectorAll('[data-fc-icon]').forEach((input) => {
            const icon = input.closest('.fitem');
            show(icon, icons);
            const panel = icon?.parentElement?.querySelector('.format-cards-iconpanel');
            if (panel && !icons) {
                panel.hidden = true;
            }
        });
        form.querySelectorAll('[data-fc-help]').forEach((help) => show(help, (help.dataset.fcHelp === 'icon') === icons));
    };
    form.addEventListener('change', update);
    update();
};

/**
 * Opens the form.
 *
 * @param {HTMLElement|null} returnFocus
 */
const open = (returnFocus = null) => {
    const form = new ModalForm({
        formClass: 'format_cards\\form\\settings_form',
        args: {courseid: courseId},
        modalConfig: {title: getString('customise', 'format_cards'), large: true},
        saveButtonText: getString('savechanges'),
        returnFocus,
    });
    form.addEventListener(form.events.FORM_SUBMITTED, () => window.location.reload());
    // The form is drawn again after a server validation error: enhance every new copy.
    form.addEventListener(form.events.LOADED, () => {
        const root = form.modal.getRoot()[0];
        new MutationObserver(() => enhanceForm(root.querySelector('form:not([data-fc-enhanced])')))
            .observe(root, {childList: true, subtree: true});
    });
    form.show();
};

/**
 * Listens to the "Customise cards" buttons.
 *
 * @param {Number} courseid
 * @param {Boolean} autoopen Open the form now (the link of the course menu adds fccustomise=1 to the URL).
 * @param {Object} defaults Site defaults of the options, for the preview of "Use default".
 */
export const init = (courseid, autoopen, defaults = {}) => {
    courseId = courseid;
    siteDefaults = defaults;
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="format-cards-customise"]');
        if (button) {
            e.preventDefault();
            open(button);
        }
    });
    if (autoopen) {
        // Remove the parameter, so reloading the page does not open the form again.
        const url = new URL(window.location.href);
        url.searchParams.delete('fccustomise');
        window.history.replaceState(null, '', url);
        open();
    }
};
