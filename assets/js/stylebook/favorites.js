/** The options the user marks with a star in the search of the menu. */
import { server } from "./server.js";

const { ref } = Vue;
const home = server("General/Inicio");

/** @param {{id: number, href: string, favorite: boolean}[]} options */
export function useFavorites(options) {
    const favorites = ref(options.filter((option) => option.favorite).map((option) => option.href));
    return {
        favorites,
        async toggleFavorite(option) {
            const answer = await home.post("favorito", { optionId: option.id, favorite: favorites.value.includes(option.href) ? "0" : "1" }, { quiet: true });
            if (answer.status) {
                favorites.value = answer.favorites.map(({ url }) => url);
            } else {
                window.Stylebook.toast.warning(answer.msg);
            }
        },
    };
}
