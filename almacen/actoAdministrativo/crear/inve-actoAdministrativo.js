const URL = 'almacen/actoAdministrativo/crear/inve-actoAdministrativo.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        movimiento: '',
        motivo: '',
        consecutivo: '',
        descripcion: '',
        codArticulo: '',
        nomArticulo: '',
        cantidad: '',
        unidadMedida: '',
        valorUnidad: '',
        valorTotal: '',
        showArticulos: false,
        articulos: [],
        articuloscopy: [],
        searchArticulo: '',
        listaArticulos: [],
        totalValores: 0,
        bodega: '',
        bodegas: [],
        cc: '',
        centrocostos: [],
        terceros: [],
        terceroscopy: [],
        ciudad: '',
        lugar: '',
        tercero: '',
        nomTercero: '',
        showModalResponsables: false,
        searchCedula: '',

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
                    
                this.bodegas = response.data.bodegas;
                this.centrocostos = response.data.cc;
                this.articulos = response.data.articulos;
                this.articuloscopy = response.data.articulos;
                this.terceros = response.data.terceros;
                this.terceroscopy = response.data.terceros;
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

        despliegaModalArticulos: function() {

            this.showArticulos = true;
        },

        filtroArticulos: async function() {

            const data = this.articuloscopy;
            var text = this.searchArticulo;
            var resultado = [];

            resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});

            this.articulos = resultado;
        },

        seleccionarArticulo: function(cod, nom, unidad) {

            if ((cod != "" && cod != null) && (nom != "" && nom != null) && (unidad != "" && unidad != null)) {

                this.codArticulo = cod;
                this.nomArticulo = nom;
                this.unidadMedida = unidad;
                this.showArticulos = false;
            } 
        },

        guardar: function() {

            var fecha = document.getElementById('fechaRegistro').value;

            if (this.listaArticulos.length != 0 && this.totalValores != "" && this.consecutivo != "" && this.descripcion != "" && fecha != "") {

                Swal.fire({
                    icon: 'question',
                    title: 'Esta seguro que quiere guardar?',
                    showDenyButton: true,
                    confirmButtonText: 'Guardar!',
                    denyButtonText: 'Cancelar',
                    }).then((result) => {
                    if (result.isConfirmed) {

                        var formData = new FormData();

                        formData.append("consecutivo", this.consecutivo);
                        formData.append("fecha", fecha);
                        formData.append("descripcion", this.descripcion);
                        formData.append("total", this.totalValores);

                        for(let i=0; i <= this.listaArticulos.length-1; i++) {

                            const val = Object.values(this.listaArticulos[i]).length-1;
    
                            for(let x = 0; x <= val; x++) {
                                formData.append("listaArticulos["+i+"][]", Object.values(this.listaArticulos[i])[x]);
                            }
                        }

                        axios.post(URL + '?action=guardar', formData)
                        .then((response) => {
                            
                            // console.log(response.data);
                            if(response.data.insertaBien == 1){
                                Swal.fire({
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'La salida ha sido guardada con exito',
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then((response) => {
                                    this.redireccionar();
                                });
                            }
                            else{
                            
                                Swal.fire(
                                    'Error!',
                                    'No se pudo guardar.',
                                    'error'
                                );
                            }
                        });
                    } 
                })  
            }
            else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Falta información',
                    text: 'Falta información para poder guardar'
                })
            }
        },

        redireccionar: function () {

            location.href = "inve-salidaActivosFijos";
        },
    },
});