/**
 * <app-frame @action="key => …">: what goes around every screen, which is the
 * content: the top bar and the menu, the same ones of the legacy pages
 * (<ui-app-frame> and frame_state.js), the toolbar and the loading. The
 * toolbar says here only the actions the screen has to do; the links go by
 * themselves.
 */
import { useFavorites } from "./favorites.js";
import { findAction, page } from "./page.js";
import { isWaiting } from "./server.js";

const { onMounted, ref, watch } = Vue;
const { FrameState } = window;

/** A quicker answer than this does not show the loading, so it does not flash. */
const LOADING_DELAY = 150;

function useLoading() {
    const isShown = ref(false);
    let clock = null;
    watch(isWaiting, (waiting) => {
        clearTimeout(clock);
        clock = setTimeout(() => { isShown.value = waiting; }, waiting ? LOADING_DELAY : 0);
    });
    return isShown;
}

export const AppFrame = {
    emits: ["action"],
    setup(_props, { emit }) {
        const { actions, options } = page;
        const shell = ref(null);
        onMounted(() => FrameState.attach(shell.value.menu, shell.value.setBadge));
        return {
            ...FrameState.prepare(page.frame),
            actions, options, shell,
            isLoading: useLoading(),
            fold: FrameState.fold,
            closeNotice: FrameState.closeNotice,
            readHelp: FrameState.readHelp,
            ...useFavorites(options),
            onAction(key) {
                if (key === "duplicate") {
                    window.open(window.location.href, "_blank");
                } else if (!findAction(key).href) {
                    emit("action", key);
                }
            },
        };
    },
    template: `
        <ui-app-frame ref="shell" :frame="frame" :folded="folded" :read-help="readHelp" @fold="fold" @close-notice="closeNotice">
            <template #toolbar>
                <ui-toolbar :actions="actions" @action="onAction">
                    <template #end><ui-menu-search :items="options" starred :favorites="favorites" @favorite="toggleFavorite" /></template>
                </ui-toolbar>
            </template>
            <slot />
            <ui-loading :active="isLoading" />
        </ui-app-frame>`,
};
