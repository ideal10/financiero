const URL = 'servicios_publicos/prescripcion/crear/serv-crearPrescripcion.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        showUsuarios: false,
        dataUsu: [],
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

        showModalUsu: function() {

            this.showUsuarios = true;
        },

        datosIniciales: async function() {
            
            await axios.post(URL+'?action=datosIni')
            .then((response) => {
                this.dataUsu = response.data.datosUsu;
            });
        },

        selecUsu: async function(cod) {

            await axios.post(URL+'?action=searchUsu&cod='+cod)
            .then((response) => {
                console.log(response.data);
            });
        }
    },
});