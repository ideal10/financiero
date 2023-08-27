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
        valorActivo: '',
        referencia: '',
        modelo: '',
        serial: '',
        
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

        formatearNumero: function() {

            var valor = this.valor;
            const formateado = valor.toLocaleString("en");
            console.log(formateado);
        },

        traeParametros: function(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        datosIniciales: async function() {
            
            await axios.post('activos_fijos/ordenActivacion/crear/acti-ordenActivacion.php?action=datosIniciales')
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

            let idClase = clase;

            if (idClase != "") {

                await axios.post('activos_fijos/reporte_activos/acti-reporteActivosFijos.php?action=buscarGrupos&clase='+idClase)
                .then((response) => {
                    
                    this.grupos = response.data.grupos;
                });
            }
        },

        buscarTipos: async function(clase, grupo) {
            
            let idClase = clase;
            let idGrupo = grupo;

            if (idGrupo != "" && idClase != "") {

                await axios.post('activos_fijos/reporte_activos/acti-reporteActivosFijos.php?action=buscarTipos&clase='+idClase+'&grupo='+idGrupo)
                .then((response) => {
                    
                    this.tipos = response.data.tipos;
                });
            }
        },

        formarPlaca: async function(clase, grupo, tipo) {

            if (clase != '' && grupo != '' && tipo != '') {

                let placa = clase + grupo + tipo;

                await axios.post('activos_fijos/ordenActivacion/crear/acti-ordenActivacion.php?action=armarPlaca&placa='+placa)
                .then((response) => {
                    
                    this.placa = response.data.placa;
                });
            }
        }
    },

    agregarActivo: function() {

        if (this.clase != "" && this.grupo != "" && this.tipo != "" && this.prototipo != "" && this.dependencia != "" && this.ubicacion != "" && this.centroCosto != "" && this.disposicion != "" &&
            this.placa != "" ) {

        }
    },
});