const URL = 'activos_fijos/ordenActivacion/crear/acti-ordenActivacion.php';
const URLSECOND = "activos_fijos/reporte_activos/acti-reporteActivosFijos.php";
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        movimiento: 1,
        tabgroup1: 1,
        origenes: [],
        origen: '',
        clases: [],
        clase: '',
        prototipos: [],
        prototipo: '',
        dependencias: [],
        dependencia: '',
        ubicaciones: [],
        ubicacion: '',
        centroCostos: [],
        centroCosto: '',
        disposiciones: [],
        disposicion: '',
        codigoOrden: '',
        grupos: [],
        grupo: '',
        tipos: [],
        tipo: '',
        estadoActivo: '',
        nombreActivo: '',
        valorActivo: 0,
        valorActivoLocal: 0,
        referencia: '',
        modelo: '',
        serial: '',
        depreacionBloque: true,
        mesesDepreciados: 0,
        foto: [],
        fotoFicha: [],
        unidadMedida: '',
        placa: '',
        valor: "",
        activos: [],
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
                
                this.origenes = response.data.origenes;
                this.clases = response.data.clases;
                this.prototipos = response.data.prototipos;
                this.dependencias = response.data.dependencias;
                this.ubicaciones = response.data.ubicaciones;
                this.centroCostos = response.data.centroCostos;
                this.disposiciones = response.data.disposiciones;
                this.codigoOrden = response.data.codigoOrden;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                
            });
        },

        buscaGrupos: async function(clase) {

            this.grupo = "";
            this.tipo = "";
            this.placa = "";

            let idClase = clase;

            if (idClase != "") {

                await axios.post(URLSECOND+'?action=buscarGrupos&clase='+idClase)
                .then((response) => {
                    
                    this.grupos = response.data.grupos;
                });
            }
        },

        buscarTipos: async function(clase, grupo) {
            
            this.tipo = "";
            this.placa = "";

            let idClase = clase;
            let idGrupo = grupo;

            if (idGrupo != "" && idClase != "") {

                await axios.post(URLSECOND+'?action=buscarTipos&clase='+idClase+'&grupo='+idGrupo)
                .then((response) => {
                    
                    this.tipos = response.data.tipos;
                });
            }
        },

        formarPlaca: async function(clase, grupo, tipo) {

            if (clase != '' && grupo != '' && tipo != '') {

                let placa = clase + grupo + tipo;

                await axios.post(URL+'?action=armarPlaca&placa='+placa)
                .then((response) => {
                    
                    this.placa = response.data.placa;
                });

                var resultado;
                var text = this.placa;
                const data = this.activos;

                resultado = text.slice(6, 10);
                resultado++;

                resultado = resultado.toString().padStart(4, '0');

                for(let i=0; i <= this.activos.length-1; i++) {
    
                    resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});

                    if (resultado.length != 0) {

                        text = text.slice(6, 10);
                        text++;

                        text = placa+text.toString().padStart(4, 0);
                    }
                }

                this.placa = text;
            }
        },

        obtenerFoto: async function(e) {

            let file = e.target.files[0];
            this.foto = file;
        },

        obtenerFicha: async function(e) {

            let file = e.target.files[0];
            this.fotoFicha = file;
        },

        agregarActivo: function() {

            // if (
            //     this.clase != "" &&
            //     this. grupo != "" && 
            //     this.tipo != "" &&
            //     this.prototipo != "" &&
            //     this.dependencia != "" &&
            //     this.ubicacion != "" && 
            //     this.centroCosto != "" && 
            //     this.disposicion != ""
            // ) {

                const fechaCompra = document.getElementById('fechaCompra').value;
                const fechaActivacion = document.getElementById('fechaActivacion').value;

                // if (
                //     this.placa != "" && 
                //     this.nombreActivo != "" &&
                //     this.valorActivo != "" &&
                //     this.estadoActivo != "" &&
                //     fechaCompra != "" &&
                //     fechaActivacion != "" &&
                //     this.unidadMedida != ""
                // ) {

                    /* 
                    orden de array
                    0. Placa 
                    1. Nombre
                    2. clase
                    3. grupo
                    4. tipo
                    5. prototipo
                    6. dependencia
                    7. ubicacion 
                    8. cc
                    9. disposicion*/

                    var temporal = [];

                    temporal.push(this.placa);
                    temporal.push(this.nombreActivo);
                    temporal.push(this.clase);
                    temporal.push(this.grupo);
                    temporal.push(this.tipo);
                    temporal.push(this.prototipo);
                    temporal.push(this.dependencia);
                    temporal.push(this.ubicacion);
                    temporal.push(this.centroCosto);
                    temporal.push(this.disposicion);
                    temporal.push(this.valorActivo);
                    temporal.push(this.referencia);
                    temporal.push(this.modelo);
                    temporal.push(this.serial);
                    temporal.push(this.estadoActivo);
                    temporal.push(fechaCompra);
                    temporal.push(fechaActivacion);
                    temporal.push(this.unidadMedida);
                    temporal.push(this.depreacionBloque);
                    temporal.push(this.mesesDepreciados);
                    this.activos.push(temporal);
                    this.tabgroup1 = 2; 

                    this.clase = this.grupo = this.tipo = this.placa = this.nombreActivo = this.prototipo = this.dependencia = this.ubicacion = this.centroCosto = this.disposicion = this.valorActivo = this.referencia = this.modelo = this.serial = this.estadoActivo = this.unidadMedida = "";
                    document.getElementById('fechaCompra').value = "";
                    document.getElementById('fechaActivacion').value = "";
                    this.depreacionBloque = true;
                    this.mesesDepreciados = 0;
            //     }
            //     else {
            //         Swal.fire({
            //             icon: 'warning',
            //             title: 'Falta información',
            //             text: 'Placa, nombre, valor, estado, fecha de compra, fecha de activación y unidad de medida'
            //         })
            //     }
            // }
            // else {
            //     Swal.fire({
            //         icon: 'warning',
            //         title: 'Falta información',
            //         text: 'Clase, grupo, tipo, prototipo, dependencia, ubicación, centro de costos y disposición del activo'
            //     })
            // }
        },
    },
});