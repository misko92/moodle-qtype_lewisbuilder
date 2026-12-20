// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * The board where Lewis structures are drawn, and finished drawings.
 *
 * A drawing is {a: [[element, x, y, lone pairs, formal charge], ...], b: [[atom, atom, order], ...], q: charge of the ion}.
 *
 * @module     qtype_lewisbuilder/board
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const WIDTH = 600;
const HEIGHT = 360;
const EDGE = 40;
const ATOM = 20;
const PAIR = 27;
const REACH = 32;
const APART = 60;
const SKELETON = {width: 800, height: 420, length: 78, bonds: {C: 4, N: 3, O: 2, F: 1, Cl: 1, Br: 1, I: 1}};
const FONT = 'Arial, Helvetica, sans-serif';
const VALUES = {el: 0, x: 1, y: 2, pairs: 3, formal: 4};

const el = (name, attributes, parent) => {
    const node = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.entries(attributes).forEach(([k, v]) => node.setAttribute(k, v));
    parent.append(node);
    return node;
};

// Symbols of two letters are wider.
const pairDistance = (symbol) => PAIR + (symbol.length - 1) * 6;

const signed = (n) => n === 0 ? '0' : (Math.abs(n) > 1 ? Math.abs(n) : '') + (n > 0 ? '+' : '−');

const limit = (n, min, max) => Math.max(min, Math.min(max, n));

/**
 * Directions for the lone pairs of an atom, in degrees: as far as possible from the bonds and from each other.
 *
 * @param {Object} drawing
 * @param {number} i the atom
 * @param {number} extra places for other things, after the lone pairs
 * @returns {number[]}
 */
const pairDirections = (drawing, i, extra = 0) => {
    const [, x, y, pairs] = drawing.a[i];
    const bonds = drawing.b.filter((b) => b[0] === i || b[1] === i).map((b) => {
        const other = drawing.a[b[0] === i ? b[1] : b[0]];
        return Math.atan2(other[VALUES.y] - y, other[VALUES.x] - x) * 180 / Math.PI;
    });
    const gap = (p, q) => Math.abs(((p - q) % 360 + 540) % 360 - 180);
    const nearest = (angle, list) => Math.min(180, ...list.map((other) => gap(angle, other)));
    const out = [];
    while (out.length < pairs + extra) {
        let best = null;
        // Start at the top, so that a tie goes there.
        for (let angle = -90; angle < 270; angle += 15) {
            const score = nearest(angle, bonds.concat(out)) + nearest(angle, out) / 1000;
            if (!best || score > best.score + 1e-6) {
                best = {angle, score};
            }
        }
        out.push(best.angle);
    }
    return out;
};

/**
 * Draws a skeleton: every atom with the hydrogen atoms that are left out, like CH3.
 *
 * @param {Element} svg
 * @param {Object} drawing
 * @param {number|null} chosen the atom a bond starts from
 * @returns {Element[]} the atoms
 */
const paintSkeleton = (svg, drawing, chosen = null) => {
    svg.replaceChildren();
    const labels = drawing.a.map(([symbol], i) => {
        const used = drawing.b.reduce((n, b) => n + (b[0] === i || b[1] === i ? b[2] : 0), 0);
        const hydrogens = Math.max(0, SKELETON.bonds[symbol] - used);
        const half = 4 + symbol.length * 8 + (hydrogens ? 8 : 0) + (hydrogens > 1 ? 5 : 0);
        return {symbol, hydrogens, half};
    });
    drawing.b.forEach(([i, j, order]) => {
        const [p, q] = [drawing.a[i], drawing.a[j]];
        const [dx, dy] = [q[1] - p[1], q[2] - p[2]];
        const length = Math.hypot(dx, dy) || 1;
        const [ux, uy] = [dx / length, dy / length];
        // The line starts where it leaves the label.
        const inset = (half) => Math.min(half / Math.max(Math.abs(ux), 0.01), 15 / Math.max(Math.abs(uy), 0.01), length / 2.6);
        const [from, to] = [inset(labels[i].half), inset(labels[j].half)];
        for (let k = 0; k < order; k++) {
            const side = (k - (order - 1) / 2) * 7;
            el('line', {
                x1: p[1] + ux * from - uy * side, y1: p[2] + uy * from + ux * side,
                x2: q[1] - ux * to - uy * side, y2: q[2] - uy * to + ux * side,
                stroke: 'currentColor', 'stroke-width': 2.6, 'stroke-linecap': 'round',
            }, svg);
        }
    });
    return drawing.a.map(([, x, y], i) => {
        const {symbol, hydrogens} = labels[i];
        const g = el('g', {}, svg);
        el('circle', {cx: x, cy: y, r: REACH, fill: i === chosen ? '#0f5ea8' : 'transparent', 'fill-opacity': 0.25}, g);
        const text = el('text', {x, y, dy: '0.36em', 'text-anchor': 'middle', 'font-size': 22, 'font-family': FONT,
            fill: 'currentColor'}, g);
        // HO on the left end of a chain, OH everywhere else.
        const bond = drawing.b.find((b) => b[0] === i || b[1] === i);
        const isleft = symbol === 'O' && hydrogens === 1 && bond && drawing.a[bond[0] === i ? bond[1] : bond[0]][1] - x > 20;
        el('tspan', {}, text).textContent = isleft ? 'HO' : symbol + (hydrogens ? 'H' : '');
        if (hydrogens > 1) {
            el('tspan', {dy: 5, 'font-size': 15}, text).textContent = hydrogens;
        }
        return g;
    });
};

/**
 * Where a new atom goes when it is attached to an atom of a skeleton: on with the zigzag, or away from the other bonds.
 *
 * @param {Object} drawing
 * @param {number} i the atom
 * @returns {number[]|null} the place, or null if there is no room
 */
const freePlace = (drawing, i) => {
    const [, x, y] = drawing.a[i];
    const directions = drawing.b.filter((b) => b[0] === i || b[1] === i).map((b) => {
        const other = drawing.a[b[0] === i ? b[1] : b[0]];
        return Math.atan2(other[2] - y, other[1] - x) * 180 / Math.PI;
    });
    if (!directions.length) {
        // The first bond goes up to the right, so that the chain zigzags from left to right.
        directions.push(90);
    }
    const gap = (p, q) => Math.abs(((p - q) % 360 + 540) % 360 - 180);
    const fits = (values, size) => Math.max(...values) - Math.min(...values) <= size - 2 * EDGE;
    let best = null;
    for (let angle = -30; angle < 330; angle += 30) {
        const radians = angle * Math.PI / 180;
        const place = [Math.round(x + SKELETON.length * Math.cos(radians)), Math.round(y + SKELETON.length * Math.sin(radians))];
        const room = Math.min(120, ...drawing.a.map((a) => Math.hypot(a[1] - place[0], a[2] - place[1])));
        if (room < 45 || !fits([...drawing.a.map((a) => a[1]), place[0]], SKELETON.width)
                || !fits([...drawing.a.map((a) => a[2]), place[1]], SKELETON.height)) {
            continue;
        }
        // 120 degrees from the bond is best, which makes a zigzag. Around more bonds, as far from all of them as possible.
        const apart = Math.min(180, ...directions.map((d) => gap(angle, d)));
        const score = 120 - Math.abs(120 - apart) + 10 * Math.abs(Math.cos(radians)) + room / 20;
        if (!best || score > best.score + 0.01) {
            best = {score, place};
        }
    }
    return best && best.place;
};

/**
 * Draws a structure.
 *
 * @param {Element} svg
 * @param {Object} drawing
 * @param {number|null} chosen the atom a bond starts from
 * @returns {Element[]} the atoms
 */
const paint = (svg, drawing, chosen = null) => {
    svg.replaceChildren();
    drawing.b.forEach(([i, j, order]) => {
        const [p, q] = [drawing.a[i], drawing.a[j]];
        const [dx, dy] = [q[1] - p[1], q[2] - p[2]];
        const length = Math.hypot(dx, dy) || 1;
        const [ux, uy] = [dx / length, dy / length];
        const inset = Math.min(ATOM, length / 3);
        for (let k = 0; k < order; k++) {
            const side = (k - (order - 1) / 2) * 8;
            el('line', {
                x1: p[1] + ux * inset - uy * side, y1: p[2] + uy * inset + ux * side,
                x2: q[1] - ux * inset - uy * side, y2: q[2] - uy * inset + ux * side,
                stroke: 'currentColor', 'stroke-width': 3, 'stroke-linecap': 'round',
            }, svg);
        }
    });
    const atoms = drawing.a.map(([symbol, x, y, , formal], i) => {
        const g = el('g', {}, svg);
        el('circle', {cx: x, cy: y, r: REACH, fill: i === chosen ? '#0f5ea8' : 'transparent', 'fill-opacity': 0.25}, g);
        el('text', {
            x, y, 'text-anchor': 'middle', dy: '0.36em', 'font-size': 28, 'font-family': 'Arial, Helvetica, sans-serif',
            fill: 'currentColor',
        }, g).textContent = symbol;
        pairDirections(drawing, i).forEach((degrees) => {
            const angle = degrees * Math.PI / 180;
            [-6, 6].forEach((side) => el('circle', {
                cx: x + pairDistance(symbol) * Math.cos(angle) - side * Math.sin(angle),
                cy: y + pairDistance(symbol) * Math.sin(angle) + side * Math.cos(angle),
                r: 3.4, fill: 'currentColor',
            }, g));
        });
        if (formal) {
            // In a ring, so that it does not look like the charge of the ion, and where there is no bond.
            const angle = pairDirections(drawing, i, 1).pop() * Math.PI / 180;
            const [cx, cy] = [x + 38 * Math.cos(angle), y + 38 * Math.sin(angle)];
            el('circle', {cx, cy, r: 11, fill: 'none', stroke: 'currentColor', 'stroke-width': 1.2}, g);
            el('text', {
                x: cx, y: cy, 'text-anchor': 'middle', dy: '0.36em', 'font-size': 15,
                'font-family': 'Arial, Helvetica, sans-serif', fill: 'currentColor',
            }, g).textContent = signed(formal);
        }
        return g;
    });
    if (drawing.q && drawing.a.length) {
        const xs = drawing.a.map((a) => a[1]);
        const ys = drawing.a.map((a) => a[2]);
        const [left, right] = [Math.min(...xs) - 46, Math.max(...xs) + 46];
        const [top, bottom] = [Math.min(...ys) - 46, Math.max(...ys) + 46];
        [[left, 10], [right, -10]].forEach(([x, hook]) => el('path', {
            d: `M${x + hook} ${top}H${x}V${bottom}H${x + hook}`, fill: 'none', stroke: 'currentColor', 'stroke-width': 2.5,
        }, svg));
        el('text', {
            x: right + 6, y: top + 10, 'font-size': 24, 'font-family': 'Arial, Helvetica, sans-serif', fill: 'currentColor',
        }, svg).textContent = signed(drawing.q);
    }
    return atoms;
};

/**
 * Shows a finished drawing.
 *
 * @param {string} id of the element that holds it
 */
export const show = (id) => {
    const root = document.getElementById(id);
    if (!root || root.firstChild) {
        return;
    }
    const drawing = JSON.parse(root.dataset.drawing);
    const svg = el('svg', {'aria-hidden': 'true'}, root);
    const xs = drawing.a.map((a) => a[1]);
    const ys = drawing.a.map((a) => a[2]);
    // Trimmed to the structure, but small ones are not blown up.
    const skeleton = root.dataset.skeleton;
    const width = Math.max(skeleton ? 560 : 340, Math.max(...xs) - Math.min(...xs) + (skeleton ? 110 : 170));
    const height = Math.max(130, Math.max(...ys) - Math.min(...ys) + 120);
    const x = (Math.max(...xs) + Math.min(...xs) - width) / 2;
    const y = (Math.max(...ys) + Math.min(...ys) - height) / 2;
    svg.setAttribute('viewBox', `${x} ${y} ${width} ${height}`);
    (skeleton ? paintSkeleton : paint)(svg, drawing);
};

/**
 * Starts a board.
 *
 * @param {string} id
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root || root.dataset.ready) {
        return;
    }
    root.dataset.ready = '1';
    const input = root.querySelector('input[type=hidden]');
    const region = (name) => root.querySelector(`[data-region="${name}"]`);
    const skeleton = Boolean(root.dataset.skeleton);
    const [boardWidth, boardHeight] = skeleton ? [SKELETON.width, SKELETON.height] : [WIDTH, HEIGHT];
    const svg = el('svg', {viewBox: `0 0 ${boardWidth} ${boardHeight}`, role: 'group', 'aria-label': root.dataset.boardlabel},
        region('board'));
    const history = [];
    let drawing = {a: [], b: [], q: 0};
    let tool = '';
    let chosen = null;
    let drag = null;

    try {
        drawing = Object.assign(drawing, JSON.parse(input.value));
    } catch (e) {
        // Nothing has been drawn yet.
    }

    const refresh = () => {
        (skeleton ? paintSkeleton : paint)(svg, drawing, chosen).forEach((g, i) => {
            const a = drawing.a[i];
            const bonds = drawing.b.filter((b) => b[0] === i || b[1] === i)
                .map((b) => drawing.a[b[0] === i ? b[1] : b[0]][0] + ' ×' + b[2]).join(', ');
            g.setAttribute('tabindex', '0');
            g.setAttribute('role', 'button');
            g.setAttribute('aria-label', root.dataset.atomlabel.replace('{element}', a[0]).replace('{pairs}', a[3])
                .replace('{formal}', signed(a[4])).replace('{bonds}', bonds || '0'));
        });
        if (region('count')) {
            region('count').textContent = 2 * drawing.a.reduce((n, a) => n + a[3], 0)
                + 2 * drawing.b.reduce((n, b) => n + b[2], 0);
        }
        if (region('charge')) {
            region('charge').textContent = signed(drawing.q);
        }
    };

    const store = () => {
        input.value = drawing.a.length ? JSON.stringify(drawing) : '';
        // The quiz saves the attempt when it sees this.
        input.dispatchEvent(new Event('change', {bubbles: true}));
        refresh();
    };

    /**
     * Makes a change that can be undone.
     *
     * @param {Function} edit
     */
    const change = (edit) => {
        const before = JSON.stringify(drawing);
        edit();
        if (JSON.stringify(drawing) !== before) {
            history.push(before);
            store();
        } else {
            refresh();
        }
    };

    const atomAt = (x, y, reach = REACH) => {
        let best = null;
        drawing.a.forEach((a, i) => {
            const d = Math.hypot(a[1] - x, a[2] - y);
            if (d <= reach && (best === null || d < best.d)) {
                best = {i, d};
            }
        });
        return best ? best.i : null;
    };

    const bondAt = (x, y) => {
        let best = null;
        drawing.b.forEach(([i, j], k) => {
            const [p, q] = [drawing.a[i], drawing.a[j]];
            const [dx, dy] = [q[1] - p[1], q[2] - p[2]];
            const t = limit(((x - p[1]) * dx + (y - p[2]) * dy) / (dx * dx + dy * dy || 1), 0, 1);
            const d = Math.hypot(p[1] + t * dx - x, p[2] + t * dy - y);
            if (d < 18 && (!best || d < best.d)) {
                best = {k, d};
            }
        });
        return best ? best.k : null;
    };

    const isFree = (x, y) => drawing.a.every((a) => Math.hypot(a[1] - x, a[2] - y) >= APART);

    const addAtom = (symbol, x, y) => change(() => {
        if (drawing.a.length < 30) {
            const place = [limit(x, EDGE, boardWidth - EDGE), limit(y, EDGE, boardHeight - EDGE)];
            drawing.a.push([symbol, ...place.map(Math.round), 0, 0]);
        }
    });

    /**
     * Attaches a new atom to an atom of a skeleton. If it does not fit on the board, the whole drawing moves over.
     *
     * @param {string} symbol
     * @param {number} i
     */
    const attach = (symbol, i) => change(() => {
        const place = drawing.a.length < 30 ? freePlace(drawing, i) : null;
        if (!place) {
            return;
        }
        drawing.a.push([symbol, ...place, 0, 0]);
        drawing.b.push([i, drawing.a.length - 1, 1]);
        [[1, boardWidth], [2, boardHeight]].forEach(([k, size]) => {
            const values = drawing.a.map((a) => a[k]);
            const move = Math.max(0, EDGE - Math.min(...values)) - Math.max(0, Math.max(...values) - size + EDGE);
            drawing.a.forEach((a) => {
                a[k] += move;
            });
        });
    });

    const cycleBond = (k) => change(() => {
        drawing.b[k][2] = drawing.b[k][2] % 3 + 1;
    });

    const join = (i, j) => {
        const k = drawing.b.findIndex((b) => b[0] === Math.min(i, j) && b[1] === Math.max(i, j));
        chosen = null;
        if (k >= 0) {
            cycleBond(k);
        } else {
            change(() => drawing.b.push([Math.min(i, j), Math.max(i, j), 1]));
        }
    };

    const removeAtom = (i) => change(() => {
        drawing.a.splice(i, 1);
        drawing.b = drawing.b.filter((b) => b[0] !== i && b[1] !== i)
            .map((b) => [b[0] - (b[0] > i ? 1 : 0), b[1] - (b[1] > i ? 1 : 0), b[2]]);
    });

    const isOnPair = (i, x, y) => pairDirections(drawing, i).some((degrees) => Math.hypot(
        drawing.a[i][1] + pairDistance(drawing.a[i][0]) * Math.cos(degrees * Math.PI / 180) - x,
        drawing.a[i][2] + pairDistance(drawing.a[i][0]) * Math.sin(degrees * Math.PI / 180) - y
    ) < 11);

    const addTo = (i, value, step, min, max) => change(() => {
        drawing.a[i][value] = limit(drawing.a[i][value] + step, min, max);
    });

    /**
     * Uses the tool on an atom.
     *
     * @param {number} i
     */
    const useOnAtom = (i) => {
        if (tool.startsWith('atom:') && skeleton) {
            attach(tool.slice(5), i);
        } else if (tool.startsWith('atom:')) {
            change(() => {
                drawing.a[i][VALUES.el] = tool.slice(5);
            });
        } else if (tool === 'bond') {
            if (chosen !== null && chosen !== i) {
                join(chosen, i);
            } else {
                chosen = chosen === i ? null : i;
                refresh();
            }
        } else if (tool === 'pair') {
            addTo(i, VALUES.pairs, 1, 0, 4);
        } else if (tool === 'plus') {
            addTo(i, VALUES.formal, 1, -4, 4);
        } else if (tool === 'minus') {
            addTo(i, VALUES.formal, -1, -4, 4);
        } else if (tool === 'erase') {
            removeAtom(i);
        }
    };

    const choose = (name) => {
        tool = name;
        chosen = null;
        root.querySelectorAll('[data-tool]').forEach((b) => {
            b.setAttribute('aria-pressed', b.dataset.tool === name ? 'true' : 'false');
            if (b.dataset.tool === name) {
                region('help').textContent = b.title;
            }
        });
        refresh();
    };

    const place = (e) => {
        const p = new DOMPoint(e.clientX, e.clientY).matrixTransform(svg.getScreenCTM().inverse());
        return [p.x, p.y];
    };

    /**
     * Uses the tool where the board was tapped.
     *
     * @param {number} x
     * @param {number} y
     */
    const tap = (x, y) => {
        // Lone pairs are erased one at a time.
        const near = atomAt(x, y, PAIR + 17);
        if (tool === 'erase' && !skeleton && near !== null && isOnPair(near, x, y)) {
            addTo(near, VALUES.pairs, -1, 0, 4);
            return;
        }
        const k = bondAt(x, y);
        // The middle of a short bond can be within reach of its atoms.
        const i = atomAt(x, y, k === null ? REACH : ATOM);
        if (i !== null) {
            useOnAtom(i);
        } else if (k !== null && tool === 'bond') {
            cycleBond(k);
        } else if (k !== null && tool === 'erase') {
            change(() => drawing.b.splice(k, 1));
        } else if (tool.startsWith('atom:') && isFree(x, y)) {
            addAtom(tool.slice(5), x, y);
        }
    };

    svg.addEventListener('pointerdown', (e) => {
        if (!e.isPrimary || e.button) {
            return;
        }
        e.preventDefault();
        const [x, y] = place(e);
        drag = {from: atomAt(x, y), x, y, before: JSON.stringify(drawing), moved: false};
        svg.setPointerCapture(e.pointerId);
    });

    svg.addEventListener('pointermove', (e) => {
        if (!drag || !e.isPrimary) {
            return;
        }
        const [x, y] = place(e);
        drag.moved = drag.moved || Math.hypot(x - drag.x, y - drag.y) > 12;
        if (!drag.moved || drag.from === null) {
            return;
        }
        const a = drawing.a[drag.from];
        if (tool === 'move') {
            a[1] = Math.round(limit(x, EDGE, boardWidth - EDGE));
            a[2] = Math.round(limit(y, EDGE, boardHeight - EDGE));
            refresh();
        } else if (tool === 'bond') {
            refresh();
            el('line', {x1: a[1], y1: a[2], x2: x, y2: y, stroke: '#0f5ea8', 'stroke-width': 3, 'stroke-dasharray': '6 6'}, svg);
        }
    });

    svg.addEventListener('pointercancel', () => {
        if (drag) {
            drawing = JSON.parse(drag.before);
            drag = null;
            refresh();
        }
    });

    svg.addEventListener('pointerup', (e) => {
        if (!drag || !e.isPrimary) {
            return;
        }
        const {from, before, moved} = drag;
        const [x, y] = place(e);
        drag = null;
        if (tool === 'move') {
            if (JSON.stringify(drawing) !== before) {
                history.push(before);
                store();
            }
            return;
        }
        if (tool === 'bond' && moved && from !== null) {
            const to = atomAt(x, y, REACH + 12);
            if (to !== null && to !== from) {
                join(from, to);
            } else {
                refresh();
            }
            return;
        }
        tap(x, y);
    });

    svg.addEventListener('keydown', (e) => {
        const i = [...svg.querySelectorAll('g[tabindex]')].indexOf(e.target);
        const steps = {ArrowLeft: [-20, 0], ArrowRight: [20, 0], ArrowUp: [0, -20], ArrowDown: [0, 20]};
        if (i < 0 || !(e.key === 'Enter' || e.key === ' ' || steps[e.key])) {
            return;
        }
        e.preventDefault();
        if (steps[e.key]) {
            change(() => {
                drawing.a[i][1] = limit(drawing.a[i][1] + steps[e.key][0], EDGE, boardWidth - EDGE);
                drawing.a[i][2] = limit(drawing.a[i][2] + steps[e.key][1], EDGE, boardHeight - EDGE);
            });
        } else {
            useOnAtom(i);
        }
        svg.querySelectorAll('g[tabindex]')[Math.min(i, drawing.a.length - 1)]?.focus();
    });

    const actions = {
        undo: () => {
            if (history.length) {
                drawing = JSON.parse(history.pop());
                chosen = null;
                store();
            }
        },
        clear: () => {
            chosen = null;
            change(() => {
                drawing = {a: [], b: [], q: 0};
            });
        },
        less: () => change(() => {
            drawing.q = limit(drawing.q - 1, -4, 4);
        }),
        more: () => change(() => {
            drawing.q = limit(drawing.q + 1, -4, 4);
        }),
    };

    root.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) {
            return;
        }
        if (button.dataset.action) {
            actions[button.dataset.action]();
            return;
        }
        choose(button.dataset.tool);
        // From the keyboard (no mouse click), an atom goes to the next free place.
        if (e.detail === 0 && tool.startsWith('atom:')) {
            const spots = [boardHeight / 2, boardHeight / 2 - 90, boardHeight / 2 + 90]
                .flatMap((y) => [300, 210, 390, 120, 480].map((x) => [x, y]));
            const spot = spots.find(([x, y]) => isFree(x, y));
            if (spot) {
                addAtom(tool.slice(5), ...spot);
            }
        }
    });

    choose(root.querySelector('[data-tool]').dataset.tool);
};
