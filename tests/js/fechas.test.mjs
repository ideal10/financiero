import assert from "node:assert/strict";
import { test } from "node:test";
import { addDays, addMonths, caretAfterDigits, clamp, dateProblem, daysInMonth, fromDayFirst, isWithin, maskDayFirst, monthWeeks, parseIso, toDayFirst, weekday } from "../../assets/js/Components/calendario/fechas.js";

test("a day is read and written day first", () => {
    assert.equal(toDayFirst("2026-12-03"), "03/12/2026");
    assert.equal(fromDayFirst("03/12/2026"), "2026-12-03");
    assert.equal(toDayFirst(null), "");
});

test("what is not a day of the calendar is no date", () => {
    for (const value of ["2026-02-29", "2026-13-01", "2026-04-31", "0026-01-01", "0000-00-00", "2026-1-1", ""]) {
        assert.equal(parseIso(value), null);
    }
    assert.deepEqual(parseIso("2028-02-29"), { year: 2028, month: 2, day: 29 });
    assert.equal(fromDayFirst("31/02/2026"), "");
    assert.equal(fromDayFirst("03/12/20"), "");
});

test("February 2000 has 29 days, which the legacy calendar did not offer", () => {
    assert.equal(daysInMonth(2000, 2), 29);
    assert.ok(monthWeeks(2000, 2).flat().includes("2000-02-29"));
    assert.equal(daysInMonth(1900, 2), 28);
});

test("the slashes are put in while typing", () => {
    assert.deepEqual(["0", "03", "031", "0312", "03122", "03122026", "031220269"].map(maskDayFirst), ["0", "03", "03/1", "03/12", "03/12/2", "03/12/2026", "03/12/2026"]);
    assert.equal(maskDayFirst("3/"), "03");
    assert.equal(maskDayFirst("3/1/2026"), "03/01/2026");
    assert.equal(maskDayFirst("2026-12-03"), "03/12/2026");
    assert.equal(maskDayFirst("ab"), "");
});

test("the caret stays after the same digit", () => {
    assert.equal(caretAfterDigits("03/12/2026", 0), 0);
    assert.equal(caretAfterDigits("03/12/2026", 2), 2);
    assert.equal(caretAfterDigits("03/12/2026", 3), 4);
});

test("moving by months keeps the day or takes the last one", () => {
    assert.equal(addMonths("2026-01-31", 1), "2026-02-28");
    assert.equal(addMonths("2026-12-15", 1), "2027-01-15");
    assert.equal(addMonths("2026-01-15", -1), "2025-12-15");
    assert.equal(addMonths("2028-02-29", -12), "2027-02-28");
    assert.equal(addDays("2026-12-31", 1), "2027-01-01");
});

test("the weeks start on Monday", () => {
    assert.equal(weekday("2026-12-21"), 0);
    assert.equal(weekday("2026-12-27"), 6);

    const weeks = monthWeeks(2026, 12);
    assert.deepEqual(weeks[0], [null, "2026-12-01", "2026-12-02", "2026-12-03", "2026-12-04", "2026-12-05", "2026-12-06"]);
    assert.ok(weeks.every((week) => week.length === 7));
    assert.equal(weeks.flat().filter(Boolean).length, 31);
});

test("the limits are allowed days", () => {
    assert.equal(isWithin("2026-12-10", "2026-12-10", "2026-12-10"), true);
    assert.equal(isWithin("2026-12-11", "", "2026-12-10"), false);
    assert.equal(clamp("2026-12-20", "2026-12-01", "2026-12-10"), "2026-12-10");
    assert.equal(clamp("2026-11-20", "2026-12-01", ""), "2026-12-01");
});

test("a written date says what is wrong with it", () => {
    assert.equal(dateProblem("", "2026-12-01", ""), "");
    assert.equal(dateProblem("10/12/2026", "2026-12-01", "2026-12-31"), "");
    assert.equal(dateProblem("10/12", "", ""), "La fecha está incompleta.");
    assert.equal(dateProblem("31/02/2026", "", ""), "Esa fecha no existe.");
    assert.equal(dateProblem("30/11/2026", "2026-12-01", ""), "Debe ser desde el 01/12/2026.");
    assert.equal(dateProblem("01/01/2027", "", "2026-12-31"), "Debe ser hasta el 31/12/2026.");
});
