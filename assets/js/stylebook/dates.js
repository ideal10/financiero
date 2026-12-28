/** Dates in words, in Spanish. */
const { formatDate } = window.Stylebook;

/** "desde el 01/12/2026 hasta el 31/12/2026", with only the limits there are. */
export const dateRange = (from, to) => [from && `desde el ${formatDate(from)}`, to && `hasta el ${formatDate(to)}`].filter(Boolean).join(" ");
