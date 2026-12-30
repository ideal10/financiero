/** The buttons over a screen whose document changes what can be done. */
import { page } from "./page.js";

const { reactive, watchEffect } = Vue;

/**
 * Leaves in the toolbar only what can be done now. Call it in the setup of the
 * screen; what the user may do at all is asked before, with can().
 *
 * @param {() => Object<string, boolean>} readVisible  by key, also of the ones
 *   inside a menu; the ones it does not name stay, and a menu left empty goes
 */
export function useToolbar(readVisible) {
    const all = [...page.actions];
    page.actions = reactive([...all]);
    watchEffect(() => {
        const visible = readVisible();
        const isVisible = ({ key }) => visible[key] ?? true;
        page.actions.splice(0, Infinity, ...all
            .map((action) => (action.items ? { ...action, items: action.items.filter(isVisible) } : action))
            .filter((action) => isVisible(action) && action.items?.length !== 0));
    });
}
