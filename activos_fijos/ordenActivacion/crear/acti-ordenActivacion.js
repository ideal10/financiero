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
        img: '',
        img2: '',
        activos: [],
        activosGuardar: [],
        unidades: [],
    },

    mounted: function(){

        this.datosIniciales();

        this.unidades[0] = { 
            0: "1",
            1: "Unidad"
        }; 
        this.unidades[1] = { 
            0: "2",
            1: "Juego"
        };
        this.unidades[2] = { 
            0: "3",
            1: "Caja"
        }; 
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

            if (
                this.clase != "" &&
                this. grupo != "" && 
                this.tipo != "" &&
                this.prototipo != "" &&
                this.dependencia != "" &&
                this.ubicacion != "" && 
                this.centroCosto != "" && 
                this.disposicion != ""
            ) {

                const fechaCompra = document.getElementById('fechaCompra').value;
                const fechaActivacion = document.getElementById('fechaActivacion').value;

                if (
                    this.placa != "" && 
                    this.nombreActivo != "" &&
                    this.valorActivo != "" &&
                    this.estadoActivo != "" &&
                    fechaCompra != "" &&
                    fechaActivacion != "" &&
                    this.unidadMedida != ""
                ) {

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
                    9. disposicion
                    10. valor activo
                    11. referencia
                    12. modelo
                    13. serial
                    14. estado de activo
                    15. fecha compra
                    16. fecha activacion
                    17. unidad de medida
                    18. depreciacion en bloque
                    19. meses depreciados*/

                    var temporal = [];
                    var temporalGuardar = [];
                    var bloque;

                    //objeto visible
                    temporal.push(this.placa);
                    temporal.push(this.nombreActivo);
                    temporal.push(this.clase[1]);
                    temporal.push(this.grupo[1]);
                    temporal.push(this.tipo[1]);
                    temporal.push(this.prototipo[1]);
                    temporal.push(this.dependencia[1]);
                    temporal.push(this.ubicacion[1]);
                    temporal.push(this.centroCosto[1]);
                    temporal.push(this.disposicion[1]);
                    temporal.push(this.valorActivo);
                    temporal.push(this.referencia);
                    temporal.push(this.modelo);
                    temporal.push(this.serial);
                    temporal.push(this.estadoActivo);
                    temporal.push(fechaCompra);
                    temporal.push(fechaActivacion);
                    temporal.push(this.unidadMedida[1]);

                    if (this.depreacionBloque == true) {

                        bloque = "Si";
                    }
                    else {
                        bloque = "No";
                    }

                    temporal.push(bloque);
                    temporal.push(this.mesesDepreciados);
                    this.activos.push(temporal);

                    if (this.foto != "") {

                        this.img = "imagenes/foto.png";
                    }
                    else {
                        this.img = "imagenes/nofoto.png";
                    }

                    if (this.fotoFicha != "") {

                        this.img2 = "imagenes/foto.png";
                    }
                    else {
                        this.img2 = "imagenes/nofoto.png";
                    }

                    temporalGuardar.push(this.placa);
                    temporalGuardar.push(this.nombreActivo);
                    temporalGuardar.push(this.clase[0]);
                    temporalGuardar.push(this.grupo[0]);
                    temporalGuardar.push(this.tipo[0]);
                    temporalGuardar.push(this.prototipo[0]);
                    temporalGuardar.push(this.dependencia[0]);
                    temporalGuardar.push(this.ubicacion[0]);
                    temporalGuardar.push(this.centroCosto[0]);
                    temporalGuardar.push(this.disposicion[0]);
                    temporalGuardar.push(this.valorActivo);
                    temporalGuardar.push(this.referencia);
                    temporalGuardar.push(this.modelo);
                    temporalGuardar.push(this.serial);
                    temporalGuardar.push(this.estadoActivo);
                    temporalGuardar.push(fechaCompra);
                    temporalGuardar.push(fechaActivacion);
                    temporalGuardar.push(this.unidadMedida[0]);
                    temporalGuardar.push(this.foto);
                    temporalGuardar.push(this.fotoFicha);
                    this.activosGuardar.push(temporalGuardar);

                    //redirigue a la otra pestaña
                    this.tabgroup1 = 2; 


                    //Limpiar variables
                    this.clase = this.grupo = this.tipo = this.placa = this.nombreActivo = this.prototipo = this.dependencia = this.ubicacion = this.centroCosto = this.disposicion = this.valorActivo = this.referencia = this.modelo = this.serial = this.estadoActivo = this.unidadMedida = temporal = temporalGuardar = this.foto = this.fotoFicha = "";
                    document.getElementById('fechaCompra').value = "";
                    document.getElementById('fechaActivacion').value = "";
                    this.depreacionBloque = true;
                    this.mesesDepreciados = 0;
                }
                else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Falta información',
                        text: 'Placa, nombre, valor, estado, fecha de compra, fecha de activación y unidad de medida'
                    })
                }
            }
            else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Falta información',
                    text: 'Clase, grupo, tipo, prototipo, dependencia, ubicación, centro de costos y disposición del activo'
                })
            }
        },

        eliminarActivoAgregado: function(activo) {


            Swal.fire({
                icon: 'question',
                title: 'Esta seguro que quiere eliminar?',
                showDenyButton: true,
                confirmButtonText: 'Eliminar!',
                denyButtonText: 'Cancelar',
                }).then((result) => {
                if (result.isConfirmed) {

                    var i = this.activos.indexOf( activo );
                    
                    if ( i !== -1 ) {
                        this.activos.splice( i, 1 );
                    }   

                    var x = this.activosGuardar.indexOf( activo );

                    if ( x !== -1 ) {
                        this.activosGuardar.splice( x, 1 );
                    }   
                } 
            })  
        },
    },
});