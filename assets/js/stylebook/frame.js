/**
 * <app-frame @action="key => …">: what goes around every screen, which is the
 * content: the top bar, the menu, the toolbar and the loading. The toolbar
 * says here only the actions the screen has to do; the links go by themselves.
 */
import { AppearanceDrawer } from "./appearance.js";
import { HelpDrawer } from "./help.js";
import { useFavorites } from "./favorites.js";
import { page } from "./page.js";
import { isWaiting } from "./server.js";
import { rememberOption, useFoldedMenu } from "./sidebar.js";

const { computed, onMounted, ref, watch } = Vue;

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
    components: { AppearanceDrawer, HelpDrawer },
    emits: ["action"],
    setup(_props, { emit }) {
        const { frame, actions } = page;
        const isHelpOpen = ref(false);
        const isAppearanceOpen = ref(false);
        onMounted(() => {
            rememberOption(frame.menu);
            document.querySelector(".ui-sidebar [aria-current]")?.scrollIntoView({ block: "center" });
        });
        return {
            frame, actions, isHelpOpen, isAppearanceOpen,
            isFolded: useFoldedMenu(frame.module.id),
            isLoading: useLoading(),
            ...useFavorites(frame.options),
            userMenu: computed(() => [
                { label: "Mi perfil", icon: "user", href: `${page.url}/administracion/sistema/usuarios/perfil` },
                { key: "appearance", label: "Apariencia", icon: "settings" },
                { divider: true },
                { label: "Cerrar sesión", icon: "logout", href: `${page.url}/auth/logout` },
                ...(frame.version ? [{ heading: frame.version }] : []),
            ]),
            onUserMenu(item) {
                if (item.key === "appearance") {
                    isAppearanceOpen.value = true;
                }
            },
            onAction(key) {
                if (key === "duplicate") {
                    window.open(window.location.href, "_blank");
                } else if (!actions.find((action) => action.key === key).href) {
                    emit("action", key);
                }
            },
        };
    },
    template: `
        <ui-app-layout v-model="isFolded">
            <template #navbar="{ toggle }">
                <ui-navbar menu-toggle help :logo="frame.logo" :home-href="frame.home" :module="frame.module.name" :trail="frame.trail" :entity="frame.entity"
                    :user="frame.user" :user-menu="userMenu" @toggle-menu="toggle" @help="isHelpOpen = true" @user-menu="onUserMenu" />
            </template>
            <template #sidebar><ui-sidebar :items="frame.menu" /></template>
            <template #toolbar>
                <ui-toolbar :actions="actions" @action="onAction">
                    <template #end><ui-menu-search :items="frame.options" starred :favorites="favorites" @favorite="toggleFavorite" /></template>
                </ui-toolbar>
            </template>
            <slot />
            <appearance-drawer v-model="isAppearanceOpen" />
            <help-drawer v-model="isHelpOpen" :module="frame.module.id" />
            <ui-loading :active="isLoading" />
        </ui-app-layout>`,
};
