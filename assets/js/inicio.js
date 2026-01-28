var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
			isLoading: true,
            objNoticia:{},
		};
	},
	mounted(){
		window.addEventListener("load", () => {
		this.isLoading = false;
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
	}
});