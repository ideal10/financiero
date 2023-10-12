const URL = 'almacen/salidaTraslado/crear/inve-salidaActivosFijos.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        movimiento: 1,

        consecutivo: '',
        descripcion: '',
        bodega: '',
        bodegas: [],
        cc: '',
        centrocostos: [],
        codArticulo: '',
        nomArticulo: '',
        canBodega: '',
        canSalida: '',
        unidadMedida: '',
        valorUnidad: '',
        valorTotal: '',
        showArticulos: false,
        articulos: [],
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
                
                this.centrocostos = response.data.cc;
                this.bodegas = response.data.bodegas;
                this.consecutivo = response.data.consecutivo;
            });
        },

        ventanaArticulo: async function() {

            if (this.bodega != '' && this.cc != '') {
                this.loading = true;
                await axios.post('vue/inve-salidaDirecta.php?action=listaArticulos&bodega='+this.bodega+'&cc='+this.cc)
                .then((response) => {
                    this.articulos = response.data.articulos;
                    this.loading = false;
                    this.showArticulos = true;
                });     
            }
            else {
                Swal.fire("Error", "Debes seleccionar la bodega y centro de costos", "error");
            }
        },

        seleccionarArticulo: function(articulo) {

            this.valorTotal = "";
            this.canSalida = "";
            this.codArticulo = articulo[0];
            this.nomArticulo = articulo[1];
            this.canBodega = articulo[3];
            this.unidadMedida = articulo[4];
            this.valorUnidad = articulo[7];
            this.showArticulos = false;
        },

        validaCantidadSalida: function(disponible, numero) {

            const cantidadDisponible = disponible;
            const cantidadSalida = numero;

            if ((cantidadSalida > cantidadDisponible) || (cantidadSalida <= 0)) {
                Swal.fire("Error", "Cantidad ingresada erronea", "error");
                this.canSalida = "";
                this.valorTotal = "";
            }
            else {
                this.valorTotal = this.canSalida * this.valorUnidad;
            }
        },

        guardar: function() {

            var fecha = document.getElementById('fechaRegistro').value;

            if (this.codArticulo != "" && this.nomArticulo != "" && this.canBodega != "" && this.canSalida != "" && this.unidadMedida != "" && this.valorUnidad != "" && this.valorTotal != "" && this.consecutivo != "" && this.descripcion != "") {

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
                        formData.append("bodega", this.bodega);
                        formData.append("cc", this.cc);
                        formData.append("codArticulo", this.codArticulo);
                        formData.append("cantidad", this.canSalida);
                        formData.append("valorUnitario", this.valorUnidad);
                        formData.append("valorTotal", this.valorTotal);
                        formData.append("unidadMedida", this.unidadMedida);

                        axios.post(URL + '?action=guardar', formData)
                        .then((response) => {
                            
                            console.log(response.data);
                            // if(response.data.insertaBien){
                            //     Swal.fire({
                            //         position: 'top-end',
                            //         icon: 'success',
                            //         title: 'La orden de activación ha sido guardada con exito',
                            //         showConfirmButton: false,
                            //         timer: 1500
                            //     }).then((response) => {
                            //         app.redireccionar();
                            //     });
                            // }
                            // else{
                            
                            //     Swal.fire(
                            //         'Error!',
                            //         'No se pudo guardar.',
                            //         'error'
                            //     );
                            // }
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
    },
});