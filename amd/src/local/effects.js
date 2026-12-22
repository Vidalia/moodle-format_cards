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
 * Animations of the cards: entrance, progress, completion and opening a card.
 *
 * The hover effects are only CSS. Nothing moves when the user prefers reduced motion.
 *
 * @module     format_cards/local/effects
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Delay between two cards entering, in ms. */
const STAGGER = 40;

/** Duration of the opening effect before following the link, in ms. */
const OPENING = 220;

/**
 * Whether the user prefers reduced motion.
 *
 * @returns {Boolean}
 */
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Cards enter one after another, and their progress ring fills, the first time they are visible.
 *
 * @param {HTMLElement} root
 */
const entrance = (root) => {
    const cards = [...root.querySelectorAll('.format-cards-deck > li.card')];
    if (!('IntersectionObserver' in window)) {
        cards.forEach((card) => card.classList.add('format-cards-visible'));
        return;
    }
    root.classList.add('format-cards-entrance');
    let queued = 0;
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            const card = entry.target;
            card.style.setProperty('--fc-delay', `${queued++ * STAGGER}ms`);
            card.classList.add('format-cards-visible');
            observer.unobserve(card);
        });
        queued = 0;
    }, {threshold: 0.1});
    cards.forEach((card) => observer.observe(card));
};

/**
 * Sections completed since the last visit get a short celebration.
 *
 * @param {HTMLElement} root
 */
const celebrate = (root) => {
    const key = `format_cards_completed_${document.body.className.match(/course-(\d+)/)?.[1] ?? 0}`;
    let before = null;
    try {
        before = JSON.parse(window.localStorage.getItem(key) || 'null');
    } catch (e) {
        before = null;
    }
    const now = [...root.querySelectorAll('.format-cards-deck > li.card')]
        .filter((card) => card.querySelector('.section-completion circle.inner.complete'))
        .map((card) => card.dataset.id);
    if (Array.isArray(before)) {
        now.filter((id) => !before.includes(id)).forEach((id) => {
            root.querySelector(`.format-cards-deck > li.card[data-id="${id}"] .section-completion`)
                ?.classList.add('format-cards-celebrate');
        });
    }
    try {
        window.localStorage.setItem(key, JSON.stringify(now));
    } catch (e) {
        // Storage may be full or disabled: the celebration is only decoration.
    }
};

/**
 * Opening a card: the cover grows for a moment before following the link.
 *
 * @param {HTMLElement} root
 */
const opening = (root) => {
    root.addEventListener('click', (e) => {
        const link = e.target.closest('.format-cards-deck > li.card a.card-main-content[href]');
        // Keep the browser behaviour for new tabs, downloads and the restriction button.
        if (!link || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
            || e.target.closest('.section-availability')) {
            return;
        }
        e.preventDefault();
        link.closest('li.card').classList.add('format-cards-opening');
        setTimeout(() => {
            window.location.href = link.href;
        }, OPENING);
    });
    // Coming back with the browser history must not show the card still open.
    window.addEventListener('pageshow', () => {
        root.querySelectorAll('.format-cards-opening').forEach((card) => card.classList.remove('format-cards-opening'));
    });
};

/**
 * Sets up the animations of the course page.
 *
 * @param {String} selector Root element of the course format.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    if (!root || root.dataset.fcEffects) {
        return;
    }
    root.dataset.fcEffects = 1;
    // The restriction popovers live outside the root.
    document.body.classList.add('format-cards-animated-page');
    if (!root.classList.contains('format-cards-animated-full') || reducedMotion()) {
        return;
    }
    entrance(root);
    celebrate(root);
    opening(root);
};
