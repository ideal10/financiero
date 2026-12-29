/** The buttons over a screen whose document changes what can be done. */
import { page } from "./page.js";

const { reactive, watchEffect } = Vue;

/**
 * Leaves in the toolbar only what can be done now. Call it in the setup of the
 * screen; what the user may do at all is asked before, with can().
 *
 * @param {() => Object<string, boolean>} readVisible  by key; the ones it does not name stay
 */
export function useToolbar(readVisible) {
    const all = [...page.actions];
    page.actions = reactive([...all]);
    watchEffect(() => {
        const visible = readVisible();
        page.actions.splice(0, Infinity, ...all.filter(({ key }) => visible[key] ?? true));
    });
}
