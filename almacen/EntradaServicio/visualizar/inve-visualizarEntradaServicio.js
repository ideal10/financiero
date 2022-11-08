var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        tabgroup1:'1',

        //cabecera
        consecutivo: '',
        descripcion: '',
        fecha: '',
        estilo: '',

        //gestion rp
        rp: '',
        fechaRP: '',
        descripcionRP: '',
        valorRP: '',
        valorGuardado: '',
        estado: '',
        detallesRP: [],
        datosCab: [],
        //articulos
        detalleArticulo: [],
    },

    mounted: function(){

        this.traeDatosFormulario();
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

        traeDatosFormulario: async function() {

            const consecutivo = this.traeParametros('cod');
            
            await axios.post('almacen/EntradaServicio/visualizar/inve-visualizarEntradaServicio.php?action=datosFormulario&conse='+consecutivo)
            .then((response) => {
                
                app.datosCab = response.data.datosCab;
                app.detallesRP = response.data.datosDet;
                app.detalleArticulo = response.data.articulos;
                
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                
                this.consecutivo = consecutivo;
                this.fecha = this.datosCab[0];
                this.descripcion = this.datosCab[1];
                this.rp = this.datosCab[2];
                this.descripcionRP = this.datosCab[6];
                this.fechaRP = this.datosCab[5];
                this.valorRP = this.datosCab[7];
                this.valorGuardado = this.datosCab[3];

                if (this.datosCab[4] == 'S') {
                    this.estado = 'ACTIVO';
                    this.estilo = "background-color:#009900; color:#fff;";
                }
                else if (this.datosCab[4] == 'R') {
                    this.estado = 'REVERSADO';
                    this.estilo = "background-color:#aa0000; color:#fff;";
                }
            });
        }
    }
});