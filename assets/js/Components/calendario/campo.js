import { caretAfterDigits, dateProblem, fromDayFirst, maskDayFirst, parseIso, toDayFirst } from "./fechas.js";
import { createPanel } from "./panel.js";

/**
 * The date fields of the new interface. The views keep writing
 * <input type="date">; every one inside an element marked data-calendario (all
 * of #myapp, see Vistas/Templates/headerAdmin.php) becomes a text field that
 * shows and takes dd/mm/aaaa in any browser, whatever its language, but still
 * reads and writes its value property as YYYY-MM-DD, so v-model, :value and
 * the scripts that read .value work unchanged. Fields are converted when they
 * enter the page, including those Vue renders later.
 *
 * Its icon, or Alt and the down arrow, opens the calendar (panel.js). min and
 * max are the limits, as in a date field: the days outside cannot be chosen,
 * and a date typed outside them, incomplete or that does not exist is said
 * under the field.
 *
 * data-calendario="no" keeps the browser's field. The legacy pages still use
 * css/calendario.js.
 */
const DATE_FIELDS = 'input[type="date"], input[data-fc-date]';
/** At the right of the field, where css/calendario.css draws the icon. */
const ICON_WIDTH = 32;
const MARGIN = 4;
const nativeValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, "value");

/** What is written in each converted field, and whether the user already left it. */
const fields = new WeakMap();
/** The message under each field that has a problem. */
const notices = new Map();
/** The open calendar: its field, its place in the page and its panel. */
let open = null;

const textOf = (field) => nativeValue.get.call(field);

/** A limit that is not a date is no limit, as in a date field. */
const limitOf = (field, name) => (parseIso(field.getAttribute(name)) ? field.getAttribute(name) : "");

function isMarked(field) {
    const marked = field.closest("[data-calendario]");

    return marked !== null && marked.dataset.calendario !== "no";
}

function removeNotice(field) {
    const notice = notices.get(field);
    if (notice) {
        notice.remove();
        notices.delete(field);
        field.removeAttribute("aria-invalid");
        if (field.getAttribute("aria-describedby") === notice.id) {
            field.removeAttribute("aria-describedby");
        }
    }
}

/** Says what is wrong with the date once the user has left the field. */
function review(field) {
    const problem = fields.get(field).wasLeft ? dateProblem(textOf(field), limitOf(field, "min"), limitOf(field, "max")) : "";
    if (!problem) {
        removeNotice(field);

        return;
    }
    if (!notices.has(field)) {
        const notice = document.createElement("span");
        notice.className = "fecha-aviso";
        notice.id = `${field.id || "fecha"}-aviso`;
        notice.setAttribute("role", "alert");
        field.after(notice);
        notices.set(field, notice);
        field.setAttribute("aria-invalid", "true");
        if (!field.hasAttribute("aria-describedby")) {
            field.setAttribute("aria-describedby", notice.id);
        }
    }
    notices.get(field).textContent = problem;
}

function convert(field) {
    if (fields.has(field) || !isMarked(field)) {
        return;
    }
    const value = textOf(field);
    fields.set(field, { wasLeft: false });
    field.setAttribute("data-fc-date", "");
    field.type = "text";
    field.maxLength = 10;
    field.inputMode = "numeric";
    field.autocomplete = "off";
    if (!field.hasAttribute("placeholder")) {
        field.placeholder = "dd/mm/aaaa";
    }
    Object.defineProperty(field, "value", {
        configurable: true,
        get() {
            return fromDayFirst(textOf(this));
        },
        set(iso) {
            nativeValue.set.call(this, toDayFirst(iso));
            review(this);
        },
    });
    field.value = value;
}

function convertIn(node) {
    if (node.matches(DATE_FIELDS)) {
        convert(node);
    }
    node.querySelectorAll(DATE_FIELDS).forEach(convert);
}

/** Under the field, or over it when it does not fit; never out of the window. */
function locate() {
    const { field, element } = open;
    const anchor = field.getBoundingClientRect();
    const { offsetWidth: width, offsetHeight: height } = element;
    const below = anchor.bottom + MARGIN;
    const above = anchor.top - height - MARGIN;
    const top = below + height > window.innerHeight && above >= 0 ? above : Math.min(below, window.innerHeight - height - MARGIN);

    element.style.top = `${Math.max(MARGIN, top)}px`;
    element.style.left = `${Math.max(MARGIN, Math.min(anchor.left, window.innerWidth - width - MARGIN))}px`;
}

function onOutside(event) {
    if (!open.field.contains(event.target) && !open.element.contains(event.target)) {
        close(false);
    }
}

function close(returnsFocus = true) {
    if (!open) {
        return;
    }
    const { field, element } = open;
    document.removeEventListener("mousedown", onOutside, true);
    window.removeEventListener("scroll", locate, true);
    window.removeEventListener("resize", locate);
    element.remove();
    open = null;
    if (returnsFocus) {
        field.focus();
    }
}

/** As a change by the user: input is what v-model listens to; change, what @change does. */
function choose(field, iso) {
    if (iso !== field.value) {
        field.value = iso;
        field.dispatchEvent(new Event("input", { bubbles: true }));
        field.dispatchEvent(new Event("change", { bubbles: true }));
    }
    close();
}

function openCalendar(field) {
    if (field.disabled || field.readOnly) {
        return;
    }
    close(false);
    const { element, focus } = createPanel({
        value: field.value,
        min: limitOf(field, "min"),
        max: limitOf(field, "max"),
        onChoose: (iso) => choose(field, iso),
        onClose: close,
    });
    open = { field, element };
    document.body.append(element);
    document.addEventListener("mousedown", onOutside, true);
    window.addEventListener("scroll", locate, true);
    window.addEventListener("resize", locate);
    locate();
    focus();
}

document.addEventListener("click", (event) => {
    const field = event.target;
    if (!fields.has(field) || event.clientX < field.getBoundingClientRect().right - ICON_WIDTH) {
        return;
    }
    if (open?.field === field) {
        close();
    } else {
        openCalendar(field);
    }
}, true);

document.addEventListener("keydown", (event) => {
    if (event.altKey && event.key === "ArrowDown" && fields.has(event.target)) {
        event.preventDefault();
        openCalendar(event.target);
    }
}, true);

/** In the capture phase, so v-model reads the masked text. */
document.addEventListener("input", (event) => {
    const field = event.target;
    if (!fields.has(field)) {
        return;
    }
    const text = textOf(field);
    const masked = maskDayFirst(text);
    if (masked !== text) {
        const caret = field.selectionStart;
        const position = caret >= text.length ? masked.length : caretAfterDigits(masked, text.slice(0, caret).replace(/\D/g, "").length);
        nativeValue.set.call(field, masked);
        field.setSelectionRange(position, position);
    }
    fields.get(field).wasLeft = false;
    review(field);
}, true);

let isPressing = false;
document.addEventListener("pointerdown", () => (isPressing = true), true);
["pointerup", "pointercancel"].forEach((name) => document.addEventListener(name, () => (isPressing = false), true));

/**
 * The message moves what is under it, such as the button of a search. If the
 * field is left by pressing that button, it waits for the click to reach it.
 */
document.addEventListener("focusout", ({ target: field }) => {
    if (!fields.has(field)) {
        return;
    }
    const leave = () => {
        if (document.activeElement !== field) {
            fields.get(field).wasLeft = true;
            review(field);
        }
    };
    if (isPressing) {
        document.addEventListener("pointerup", () => setTimeout(leave), { once: true, capture: true });
    } else {
        setTimeout(leave);
    }
});

/** Vue may add fields, take away the one whose calendar is open, or change a limit. */
function onPageChange(records) {
    for (const { type, target, addedNodes } of records) {
        if (type === "attributes") {
            if (fields.has(target)) {
                review(target);
            }
        } else {
            addedNodes.forEach((node) => node.nodeType === Node.ELEMENT_NODE && convertIn(node));
        }
    }
    if (open && !open.field.isConnected) {
        close(false);
    }
    for (const field of notices.keys()) {
        if (!field.isConnected) {
            removeNotice(field);
        }
    }
}

convertIn(document.body);
new MutationObserver(onPageChange).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["min", "max"] });
