import { addDays, addMonths, clamp, daysInMonth, isWithin, monthWeeks, MONTHS, parseIso, todayIso, toDayFirst, toIso, weekday } from "./fechas.js";

const WEEKDAYS = [["Lu", "Lunes"], ["Ma", "Martes"], ["Mi", "Miércoles"], ["Ju", "Jueves"], ["Vi", "Viernes"], ["Sa", "Sábado"], ["Do", "Domingo"]];
const FIRST_YEAR = 1941;
const YEARS_AHEAD = 10;
const YEARS_SHOWN = 12;
/** Of that grid, the years before the one shown. */
const YEARS_BEFORE = 7;
const COLUMNS = 3;
const LOGO = new URL("../../../../imagenes/ideal10_nombre.svg", import.meta.url).href;
const ICON = '<svg viewBox="0 -960 960 960" aria-hidden="true"><path d="M200-80q-33 0-56.5-23.5T120-160v-560q0-33 23.5-56.5T200-800h40v-80h80v80h320v-80h80v80h40q33 0 56.5 23.5T840-720v560q0 33-23.5 56.5T760-80H200Zm0-80h560v-400H200v400Zm0-480h560v-80H200v80Zm0 0v-80 80Z"/></svg>';

/**
 * A month to choose a day from. The days outside `min` and `max` cannot be
 * chosen. The arrows move by day and week, Page Up and Page Down by month
 * (with Shift, by year), Home and End to the ends of the week. The month and
 * the year open a grid in place of the days. Hoy chooses today from any of them.
 *
 * It is plain JavaScript, not a Vue component, because the pages without Vue 3
 * need it too. Its look is the .calendario section of css/calendario.css.
 *
 * @param {{value: string, min: string, max: string, onChoose: (iso: string) => void, onClose: () => void}} options
 *     dates as YYYY-MM-DD; an empty one is no date or no limit
 * @returns {{element: HTMLElement, focus: () => void}} focus goes to the day the
 *     keyboard is on, once the element is in the page
 */
export function createPanel({ value, min, max, onChoose, onClose }) {
    const today = todayIso();
    const element = document.createElement("div");
    element.className = "calendario";
    element.setAttribute("role", "dialog");
    element.setAttribute("aria-label", "Calendario");

    /** The day the keyboard is on; its month is the one shown. */
    let cursor = clamp(parseIso(value) ? value : today, min, max);
    /** @type {"days"|"months"|"years"} */
    let view = "days";
    /** The view on the screen: only another one comes in with an animation, not each key. */
    let drawnView = view;
    /** The month or year the keyboard is on in its grid. */
    let active = 0;
    let yearsFrom = 0;

    // A date already out of the usual years keeps its own year within reach.
    const firstYear = parseIso(min)?.year ?? Math.min(FIRST_YEAR, parseIso(cursor).year);
    const lastYear = parseIso(max)?.year ?? Math.max(parseIso(today).year + YEARS_AHEAD, parseIso(cursor).year);

    const hasYear = (year) => year >= firstYear && year <= lastYear;
    const hasDays = (year, month) => hasYear(year) && isWithin(toIso({ year, month, day: 1 }), "", max) && isWithin(toIso({ year, month, day: daysInMonth(year, month) }), min, "");

    function canMove(months) {
        const { year, month } = parseIso(addMonths(cursor, months));

        return hasDays(year, month);
    }

    function canTurn(pages) {
        const from = yearsFrom + pages * YEARS_SHOWN;

        return from <= lastYear && from + YEARS_SHOWN > firstYear;
    }

    function show(year, month) {
        cursor = clamp(toIso({ year, month, day: Math.min(parseIso(cursor).day, daysInMonth(year, month)) }), min, max);
    }

    /** Other twelve years; the keyboard goes to one of them that can be chosen. */
    function turn(pages) {
        if (canTurn(pages)) {
            yearsFrom += pages * YEARS_SHOWN;
            active = Math.max(firstYear, Math.min(lastYear, active + pages * YEARS_SHOWN));
        }
    }

    function toggle(grid) {
        const { year, month } = parseIso(cursor);
        view = view === grid ? "days" : grid;
        active = grid === "months" ? month : year;
        yearsFrom = year - YEARS_BEFORE;
    }

    function pick(choice) {
        const { year, month } = parseIso(cursor);
        if (view === "months") {
            show(year, choice);
        } else {
            show(choice, month);
        }
        view = "days";
    }

    const step = (action, amount, title, sign, isEnabled, extra = "") => `<button type="button" data-action="${action}" data-amount="${amount}" title="${title}" aria-label="${title}"${extra}${isEnabled ? "" : " disabled"}>${sign}</button>`;

    const opener = (grid, title, label) => `<button type="button" class="calendario__abrir" data-action="${grid}" title="${title}" aria-label="${title}: ${label}" aria-expanded="${view === grid}">${label}</button>`;

    function navigation() {
        const { year, month } = parseIso(cursor);
        const openers = opener("months", "Elegir el mes", MONTHS[month - 1]) + opener("years", "Elegir el año", year);
        if (view === "years") {
            const wide = ' class="calendario__ancho"';

            return step("turn", -1, "Años anteriores", "&lsaquo;", canTurn(-1), wide) + openers + step("turn", 1, "Años siguientes", "&rsaquo;", canTurn(1), wide);
        }

        return step("move", -12, "Año anterior", "&laquo;", canMove(-12)) + step("move", -1, "Mes anterior", "&lsaquo;", canMove(-1)) + openers + step("move", 1, "Mes siguiente", "&rsaquo;", canMove(1)) + step("move", 12, "Año siguiente", "&raquo;", canMove(12));
    }

    /** Only one day, month or year takes the Tab key: the one the keyboard is on. */
    const position = (isCursor) => (isCursor ? ' tabindex="0" data-cursor' : ' tabindex="-1"');

    function days() {
        const { year, month } = parseIso(cursor);
        const day = (iso) => {
            const classes = [iso === value && "calendario__elegido", iso === today && "calendario__hoy"].filter(Boolean).join(" ");

            return `<button type="button" data-action="choose" data-day="${iso}" class="${classes}" aria-label="${toDayFirst(iso)}" aria-pressed="${iso === value}"${iso === today ? ' aria-current="date"' : ""}${position(iso === cursor)}${isWithin(iso, min, max) ? "" : " disabled"}>${Number(iso.slice(8))}</button>`;
        };

        return `<table class="calendario__dias"><thead><tr>${WEEKDAYS.map(([short, name]) => `<th scope="col" abbr="${name}">${short}</th>`).join("")}</tr></thead><tbody>${monthWeeks(year, month)
            .map((week) => `<tr>${week.map((iso) => `<td>${iso ? day(iso) : ""}</td>`).join("")}</tr>`)
            .join("")}</tbody></table>`;
    }

    function choices() {
        const { year, month } = parseIso(cursor);
        const options = view === "months"
            ? MONTHS.map((label, index) => ({ choice: index + 1, label, isShown: index + 1 === month, isEnabled: hasDays(year, index + 1) }))
            : Array.from({ length: YEARS_SHOWN }, (_, index) => yearsFrom + index).map((label) => ({ choice: label, label, isShown: label === year, isEnabled: hasYear(label) }));

        return `<div class="calendario__opciones" role="group" aria-label="${view === "months" ? "Meses" : "Años"}">${options
            .map(({ choice, label, isShown, isEnabled }) => `<button type="button" data-action="pick" data-choice="${choice}" class="${isShown ? "calendario__elegido" : ""}" aria-pressed="${isShown}"${position(choice === active)}${isEnabled ? "" : " disabled"}>${label}</button>`)
            .join("")}</div>`;
    }

    /** Outside the limits it stays, disabled, and says why. */
    function todayButton() {
        const isEnabled = isWithin(today, min, max);
        const title = isEnabled ? `Elegir hoy, ${toDayFirst(today)}` : "Hoy está fuera de las fechas permitidas";

        return `<button type="button" class="calendario__ir-hoy" data-action="today" title="${title}"${isEnabled ? "" : " disabled"}>Hoy</button>`;
    }

    function focus() {
        element.querySelector("[data-cursor]")?.focus();
    }

    function render() {
        const entry = view === drawnView ? "" : ' class="calendario__entrada"';
        drawnView = view;
        element.innerHTML = `<div class="calendario__encabezado"><span class="calendario__titulo">${ICON} Calendario</span><img class="calendario__logo" src="${LOGO}" alt="IDEAL 10"><div class="calendario__acciones">${todayButton()}<button type="button" class="calendario__cerrar" data-action="close" title="Cerrar" aria-label="Cerrar">&times;</button></div></div>
            <div class="calendario__navegacion">${navigation()}</div><div${entry}>${view === "days" ? days() : choices()}</div>`;
    }

    /** The arrows keep the focus, to press them again, unless they reached the limit. */
    function renderKeeping({ action, amount }) {
        render();
        const button = element.querySelector(`[data-action="${action}"][data-amount="${amount}"]:not(:disabled)`);
        if (button) {
            button.focus();
        } else {
            focus();
        }
    }

    element.addEventListener("click", (event) => {
        const button = event.target.closest("button[data-action]");
        if (!button) {
            return;
        }
        const { action, amount, day, choice } = button.dataset;
        if (action === "close") {
            onClose();
        } else if (action === "choose") {
            onChoose(day);
        } else if (action === "today") {
            onChoose(today);
        } else if (action === "move") {
            cursor = clamp(addMonths(cursor, Number(amount)), min, max);
            renderKeeping(button.dataset);
        } else if (action === "turn") {
            turn(Number(amount));
            renderKeeping(button.dataset);
        } else {
            if (action === "pick") {
                pick(Number(choice));
            } else {
                toggle(action);
            }
            render();
            focus();
        }
    });

    /** @returns {boolean} whether the key moved the day the keyboard is on */
    function moveDay({ key, shiftKey }) {
        const steps = {
            ArrowLeft: () => addDays(cursor, -1),
            ArrowRight: () => addDays(cursor, 1),
            ArrowUp: () => addDays(cursor, -7),
            ArrowDown: () => addDays(cursor, 7),
            Home: () => addDays(cursor, -weekday(cursor)),
            End: () => addDays(cursor, 6 - weekday(cursor)),
            PageUp: () => addMonths(cursor, shiftKey ? -12 : -1),
            PageDown: () => addMonths(cursor, shiftKey ? 12 : 1),
        };
        if (!steps[key]) {
            return false;
        }
        cursor = clamp(steps[key](), min, max);

        return true;
    }

    /** @returns {boolean} whether the key is one of the month and year grids */
    function moveChoice({ key }) {
        if (view === "years" && (key === "PageUp" || key === "PageDown")) {
            turn(key === "PageUp" ? -1 : 1);

            return true;
        }
        const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -COLUMNS, ArrowDown: COLUMNS };
        if (!steps[key]) {
            return false;
        }
        const target = active + steps[key];
        if (view === "months" ? target >= 1 && target <= 12 && hasDays(parseIso(cursor).year, target) : hasYear(target)) {
            active = target;
            if (view === "years" && (target < yearsFrom || target >= yearsFrom + YEARS_SHOWN)) {
                yearsFrom += target < yearsFrom ? -YEARS_SHOWN : YEARS_SHOWN;
            }
        }

        return true;
    }

    /** Tab goes around the calendar, which is not next to its field in the page. */
    function goAround(event) {
        const stops = [...element.querySelectorAll('button:not(:disabled):not([tabindex="-1"])')];
        const [edge, other] = event.shiftKey ? [stops[0], stops.at(-1)] : [stops.at(-1), stops[0]];
        if (document.activeElement === edge) {
            event.preventDefault();
            other.focus();
        }
    }

    element.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            // Leaves the grid first, then the calendar; never the window under it.
            event.preventDefault();
            event.stopPropagation();
            if (view === "days") {
                onClose();
            } else {
                view = "days";
                render();
                focus();
            }
        } else if (event.key === "Tab") {
            goAround(event);
        } else if (event.target.closest("[data-day], [data-choice]") && (view === "days" ? moveDay(event) : moveChoice(event))) {
            event.preventDefault();
            render();
            focus();
        }
    });

    render();

    return { element, focus };
}
