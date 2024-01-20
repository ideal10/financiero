const URL = 'planeacion/planCompras/crear/plan-planAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false, 
        modalidades: [],
        productos: [],
        productosCopy: [],
        clasificadoresBienes: [],
        clasificadoresBienesCopy: [],
        clasificadoresServicios: [],
        clasificadoresServiciosCopy: [],
        fuentes: [],
        fuentesCopy: [],
    },

    mounted: function(){

        this.datosIniciales();
    },

    methods: 
    {
        //Desglosar array
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        datosIniciales: async function() {
            
            await axios.post(URL+'?action=datosIniciales')
            .then((response) => {
                
                this.modalidades = response.data.modalidades;
                this.productos = response.data.productos;
                this.productosCopy = response.data.productos;
                this.clasificadoresBienes = response.data.clasificadoresB;
                this.clasificadoresBienesCopy = response.data.clasificadoresB;
                this.clasificadoresServicios = response.data.clasificadoresS;
                this.clasificadoresServiciosCopy = response.data.clasificadoresS;
                this.fuentes = response.data.fuentes;
                this.fuentesCopy = response.data.fuentes;
            });
        },
    },
});