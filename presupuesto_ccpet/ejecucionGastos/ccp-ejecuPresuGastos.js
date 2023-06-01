var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        
        seccionPresupuestal: [],
        vigenciaGasto: [],

        secPresu: '',
        vigGasto: '',
        medioPago: '',
        cuentaIni: '',
        cuentaFin: '',

        detalles: [],
    },

    mounted: function(){

        this.datosIniciales();

        const vigencia = new Date().getFullYear();
        const mes = new Date().getMonth() + 1; 
        const day = new Date().getDate();

        const mesActual = mes.toString().padStart(2, '0');
        const diaActual = day.toString().padStart(2, '0');

        document.getElementById('fechaIni').value = '01'+'/'+'01'+'/'+vigencia;
        document.getElementById('fechaFin').value = diaActual+'/'+mesActual+'/'+vigencia;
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
            
            await axios.post('presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.php?action=datosIniciales')
            .then((response) => {
                
                app.seccionPresupuestal = response.data.secPresupuestal;
                app.vigenciaGasto = response.data.vigGasto;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                
            });
        },

        traeDatosFormulario: async function() {
            
            var fechaIni = document.getElementById('fechaIni').value;
            var fechaFin = document.getElementById('fechaFin').value;

            if (fechaIni != "" && fechaFin != "") {
                
                this.loading = true;
                
                await axios.post('presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.php?action=datosFormulario&fechaIni='+fechaIni+'&fechaFin='+fechaFin+'&secPresu='+this.secPresu+'&medioPago='+this.medioPago+'&vigGasto='+this.vigGasto+'&cuentaIni='+this.cuentaIni+'&cuentaFin='+this.cuentaFin)
                .then((response) => {
                    
                    app.detalles = response.data.detalles;
                }).catch((error) => {
                    this.error = true;
                    console.log(error)
                }).finally(() => {
                    this.loading = false;
                    
                });
            }
            else {
                Swal.fire("Error", "Debes seleccionar fechas", "warning");
            }
        },
    }
});