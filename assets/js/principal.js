$(document).ready(function(){
    $(".owl-carousel").owlCarousel({
        loop:true,
        margin:10,
        nav:true,
        responsiveClass:true,
        responsive:{
            0:{
                items:1,
                nav:true,
                loop:true
            },
            600:{
                items:1,
                nav:true,
                loop:true
            },
            1000:{
                items:1,
                nav:true,
                loop:true
            }
        }
    });
});
var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
			search: {keyword: ''},
			searchProgram: {keywordProgram: ''},
			searchProduct: {keywordProduct: ''},
			sectores: [],
			programas_subprogramas: [],
			productos: [],
			showModal_programaticoProyectos: false,
			noMember: false,
		};
	},
	mounted(){
	},
	methods: {
		loadContentIntoModal(url) {
			this.showModal_programaticoProyectos = true;
			fetch(url)
			.then(response => response.text())
			.then(html => {
				document.querySelector('.modal-body').innerHTML = html;
			})
			.catch(error => {
				console.error('Error al cargar el contenido:', error);
			});
		},
	}
});