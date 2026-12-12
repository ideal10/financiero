/*
 * Home page (principal/inicio): the favourite options and the news modal.
 * The favourites come from the page, in the data-home attribute of .home;
 * they are pinned with the star of the toolbar search and change through
 * setOptionFavorite() and its "option-favorites" event (css/programas.js).
 */
const homeData = JSON.parse(document.querySelector(".home")?.dataset.home || "{}");

var app = new Vue({
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
			isLoading: true,
            objNoticia:{},
			favorites: homeData.favorites || [],
		};
	},
	mounted(){
		window.addEventListener("load", () => {
		this.isLoading = false;
		});
		document.addEventListener("option-favorites", (event) => {
			this.favorites = event.detail;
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
		unpinFavorite(option) {
			setOptionFavorite(option.id, false);
		},
	}
});
