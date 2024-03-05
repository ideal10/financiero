const URL = 'activos_fijos/retirarActivo/crear/acti-retirarActivo.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,

        activos: [],
        activo: [],
        activoscopy: [],
        searchActivos: '',
        showModalActivos: false,
    },

    mounted: function(){

        this.datosIni();
    },

    methods: 
    {        
        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        datosIni: async function() {

            await axios.post(URL+'?action=datosIni')
            .then((response) => {
                console.log(response.data);
                this.activos = response.data.activos;
                this.activoscopy = response.data.activos;
            });
        },

        despliegaModalActivos: function() {

            this.showModalActivos = true;
        },

        filtroActivos: async function() {

            const data = this.activoscopy;
            var text = this.searchActivos;
            var resultado = [];

            resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});

            this.activos = resultado;
        },

        selecActivo: function(activo) {

            this.activo[0] = activo[0];
            this.activo[1] = activo[1];
            this.activo[2] = activo[10];
            this.activo[3] = activo[2];
            this.activo[4] = activo[3];
            this.activo[5] = activo[4];
            this.activo[6] = activo[5];
            this.activo[7] = activo[6];
            this.activo[8] = activo[7];
            this.activo[9] = activo[8];
            this.activo[10] = activo[9];
            this.showModalActivos = false;
        },
    },
});