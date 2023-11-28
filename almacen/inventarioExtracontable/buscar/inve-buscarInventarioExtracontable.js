const URL = 'almacen/inventarioExtracontable/buscar/inve-buscarInventarioExtracontable.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        showArticulos: false,
        listaArticulos: [],
        totalValores: 0,
        terceros: [],
        terceroscopy: [],
        tercero: '',
        showModalResponsables: false,
        searchCedula: '',
        dependencias: [],
        dependencia: '',
        nomTercero: '',
        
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

        traeParametros: function(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        datosIniciales: async function() {
            
            await axios.post(URL+'?action=datosIniciales')
            .then((response) => {
            
                this.terceros = response.data.terceros;
                this.terceroscopy = response.data.terceros;
                this.dependencias = response.data.dependencias;
            });
        },

        despliegaModalTerceros: function() {

            this.showModalResponsables = true;
        },

        filtroCedulaResponsable: async function () {

            const data = this.terceroscopy;
            var text = this.searchCedula;
            var resultado = [];

            resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});

            this.terceros = resultado;
        },

        seleccionaResponsable: function(documento, nombre) {

            if ((documento != "" && documento != null) && (nombre != "" && nombre != null)) {

                this.tercero = documento;
                this.nomTercero = nombre;
                this.showModalResponsables = false;
            }
        },

        buscarInventario: async function() {

            var formData = new FormData();
            formData.append("documento", this.tercero);
            formData.append("dependencia", this.dependencia);

            await axios.post(URL+'?action=buscaInventario', formData).then((response) => {
                
                this.listaArticulos = response.data.articulos;
            });
        },

        visualizar: function(articulo) {

            const x = "inve-editarInventarioExtracontable?id="+articulo[0];
            window.open(x, '_blank');
            window.focus();
        },
    },
});