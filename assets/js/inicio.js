/*
 * Home page (principal/inicio): the option search, the favourites and the
 * news modal. The options the user may open and their favourites come from
 * the page, in the data-home attribute of .home.
 */
const homeData = JSON.parse(document.querySelector(".home")?.dataset.home || "{}");
const HOME_SEARCH_LIMIT = 20;

/* Lower case without accents, so "tesoreria" finds "Tesorería". */
function homeSearchText(text) {
	return String(text ?? "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
}

var app = new Vue({
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
			isLoading: true,
            objNoticia:{},
			options: (homeData.options || []).map((option) => ({...option, searchText: homeSearchText(option.name + " " + option.module)})),
			favorites: homeData.favorites || [],
			searchQuery: "",
			selectedIndex: 0,
		};
	},
	computed: {
		/* Options whose name or module holds every word typed, at most HOME_SEARCH_LIMIT. */
		searchResults() {
			const words = homeSearchText(this.searchQuery).split(/\s+/).filter(Boolean);
			if (!words.length) {
				return [];
			}
			return this.options.filter((option) => words.every((word) => option.searchText.includes(word))).slice(0, HOME_SEARCH_LIMIT);
		},
	},
	mounted(){
		window.addEventListener("load", () => {
		this.isLoading = false;
		});
		/* "/" outside a field jumps to the search, as in the Vue screens. */
		document.addEventListener("keydown", (event) => {
			const target = event.target;
			const isTyping = target instanceof HTMLElement && (target.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(target.tagName));
			if (event.key === "/" && !isTyping && this.$refs.homeSearch) {
				event.preventDefault();
				this.$refs.homeSearch.focus();
			}
		});
	},
	methods: {
		async loadContentIntoModal(id) {
            const formData = new FormData();
            formData.append("id",id);
            const response = await fetch(base_url+"/General/Inicio/getPublicacion",{method:"POST",body:formData});
            const objData = await response.json();
            this.objNoticia = objData;
            this.$refs.noticiaDescripcion.innerHTML = objData.contenido;
			this.isModalNoticia = true;
		},
		moveSelection(step) {
			const total = this.searchResults.length;
			if (total) {
				this.selectedIndex = (this.selectedIndex + step + total) % total;
			}
		},
		openSelected() {
			const option = this.searchResults[this.selectedIndex];
			if (option) {
				window.location.href = option.url;
			}
		},
		isFavorite(optionId) {
			return this.favorites.some((favorite) => favorite.id === optionId);
		},
		async toggleFavorite(option) {
			const formData = new FormData();
			formData.append("optionId", option.id);
			formData.append("favorite", this.isFavorite(option.id) ? "0" : "1");
			try {
				const response = await fetch(base_url + "/General/Inicio/favorito", {method: "POST", body: formData});
				const result = await response.json();
				if (result.status) {
					this.favorites = result.favorites;
				} else {
					Swal.fire("Favoritos", result.msg, "warning");
				}
			} catch (error) {
				Swal.fire("Favoritos", "No se pudo guardar el favorito. Intente de nuevo.", "error");
			}
		},
	}
});
