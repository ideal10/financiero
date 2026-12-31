import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import vm from "node:vm";

const SOURCE = readFileSync(new URL("../../assets/js/utils/avisos_agenda.js", import.meta.url), "utf8");
const KEY = "agenda-avisos:/avisos:abc";

/** The little of an element that the script uses. */
class Element {
    constructor(tag, page) {
        Object.assign(this, { tag, page, children: [], parent: null, attributes: {}, listeners: {}, className: "", textContent: "" });
    }
    setAttribute(name, value) { this.attributes[name] = value; }
    addEventListener(name, listener) { this.listeners[name] = listener; }
    append(...nodes) { nodes.forEach((node) => { node.parent = this; this.children.push(node); }); }
    remove() {
        if (this.contains(this.page.activeElement)) {
            this.page.activeElement = null;
        }
        this.parent.children.splice(this.parent.children.indexOf(this), 1);
    }
    contains(node) { return node === this || this.children.some((child) => child.contains(node)); }
    beside(step) { return this.parent.children[this.parent.children.indexOf(this) + step] ?? null; }
    get nextElementSibling() { return this.beside(1); }
    get previousElementSibling() { return this.beside(-1); }
    querySelector(tag) { return this.children.find((child) => child.tag === tag) ?? null; }
    focus() { this.page.activeElement = this; }
}

/** Opens a page with these notices kept in the browser. */
function open(notices, { icons = null, answer = null } = {}) {
    const document = { hidden: false, activeElement: null, addEventListener() {} };
    document.body = new Element("body", document);
    document.createElement = (tag) => new Element(tag, document);
    document.createElementNS = (_, tag) => new Element(tag, document);
    document.currentScript = { dataset: { url: "/avisos", user: "abc" } };
    const now = Date.now();
    const state = { asked: answer ? 0 : now, notices: notices.map((notice) => ({ title: "Reunión", detail: "10:00", url: "/agenda", kind: "evento", at: now, ...notice })) };
    const values = new Map([[KEY, JSON.stringify(state)]]);
    const listeners = {};
    const window = { addEventListener: (name, listener) => { listeners[name] = listener; }, ...(icons ? { Stylebook: { icons } } : {}) };
    window.top = window;
    class XMLHttpRequest {
        open() {}
        send() { Object.assign(this, { status: 200, responseText: JSON.stringify({ data: answer }) }).onload(); }
    }
    const localStorage = { getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, value) };
    vm.runInNewContext(SOURCE, { window, document, localStorage, XMLHttpRequest, setInterval: () => 1, clearInterval() {} });
    const box = document.body.children[0];
    return {
        document, box,
        kept: () => JSON.parse(values.get(KEY)).notices.map(({ id }) => id),
        close: (index) => box.children[index].querySelector("button").listeners.click(),
        /** Another tab closed or received some. */
        change: (ids) => {
            values.set(KEY, JSON.stringify({ ...state, notices: ids.map((id) => ({ id, title: id, detail: "", url: "/agenda", kind: "evento", at: now })) }));
            listeners.storage({ key: KEY });
        },
    };
}

test("closing a notice takes only that card away and forgets it", () => {
    const { box, close, kept } = open([{ id: "a" }, { id: "b" }, { id: "c" }]);
    const [first, , third] = box.children;
    close(1);
    assert.equal(box.children.length, 2);
    assert.ok(box.children[0] === first && box.children[1] === third);
    assert.deepEqual(kept(), ["a", "c"]);
});

test("the focus of a closed notice goes to the next one, or to the one before", () => {
    const { document, box, close } = open([{ id: "a" }, { id: "b" }, { id: "c" }]);
    const [first, , third] = box.children;
    box.children[1].querySelector("button").focus();
    close(1);
    assert.ok(document.activeElement === third.querySelector("button"));
    close(1);
    assert.ok(document.activeElement === first.querySelector("button"));
    close(0);
    assert.equal(document.activeElement, null);
});

test("a notice that another tab closes does not take the focus from the page", () => {
    const { document, box, change } = open([{ id: "a" }, { id: "b" }]);
    const field = new Element("input", document);
    field.focus();
    const [, second] = box.children;
    change(["b", "c"]);
    assert.ok(document.activeElement === field);
    assert.ok(box.children[0] === second);
    assert.equal(box.children.length, 2);
});

test("only a page with the stylebook has the icons, each kind its own", () => {
    const notices = [{ id: "a" }, { id: "b", kind: "recordatorio" }, { id: "c", kind: "invitacion" }, { id: "d", kind: "otra" }];
    const drawn = open(notices, { icons: { info: "M1", warning: "M2" } }).box.children;
    assert.deepEqual(drawn.map((card) => card.querySelector("svg").children[0].attributes.d), ["M1", "M2", "M1", "M1"]);
    assert.deepEqual(drawn.map((card) => card.className.match(/ui-tone-\w+/)[0]), ["ui-tone-primary", "ui-tone-warning", "ui-tone-info", "ui-tone-primary"]);
    assert.ok(open(notices).box.children.every((card) => card.querySelector("svg") === null));
});

test("a new notice joins the ones there and only it is announced", () => {
    const { box, kept } = open([{ id: "a" }], { answer: [{ title: "Invitación", detail: "", url: "/agenda", kind: "invitacion" }] });
    assert.deepEqual(box.children.map((card) => card.querySelector("a").children[0].textContent), ["Reunión", "Invitación"]);
    assert.deepEqual([box.attributes.role, box.attributes["aria-atomic"]], ["status", "false"]);
    assert.equal(kept().length, 2);
});
