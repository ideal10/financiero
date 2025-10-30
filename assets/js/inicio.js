
var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
            isLoading:false,
		};
	},
	mounted(){
        $(document).ready(function(){
            $(".owl-carousel").owlCarousel({
                loop:true,
                margin:10,
                responsiveClass:true,
                responsive:{
                    0:{
                        items:1,
                        loop:true
                    },
                    600:{
                        items:1,
                        loop:true
                    },
                    1000:{
                        items:1,
                        loop:true
                    }
                }
            });
        });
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