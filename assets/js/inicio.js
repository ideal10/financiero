
var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
			isModalNoticia: false,
            isLoading:false,
		};
	},
	mounted(){
        const vueObject = this;
        Vue.nextTick(async function(){
            vueObject.setCarousel();
        }.bind(vueObject));
	},
	methods: {
		loadContentIntoModal(id) {
            console.log(id);
			this.isModalNoticia = true;
			fetch("plan-mostrainformacion.php?idinfo="+id)
			.then(response => response.text())
			.then(html => {
				document.querySelector('.modal-body').innerHTML = html;
			})
			.catch(error => {
				console.error('Error al cargar el contenido:', error);
			});
		},
        setCarousel:function(){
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
        }
	}
});