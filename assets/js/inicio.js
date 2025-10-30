
var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
            isLoading:false,
		};
	},
	methods: {
		async loadContentIntoModal(id) {
            const formData = new FormData();
            formData.append("id",id);
            const response = await fetch(base_url+"/General/Inicio/getPublicacion",{method:"POST",body:formData});
            const objData = await response.json();
            document.querySelector(".modal-body").innerHTML = objData.contenido;
			this.isModalNoticia = true;
		},
	}
});