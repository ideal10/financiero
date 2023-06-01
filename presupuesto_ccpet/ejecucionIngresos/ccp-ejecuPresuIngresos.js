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
        showCuentas: false,
        cuentas: [],
        searchCuenta: {keywordCuenta: ''},
        opc: '',
        cuentaIni: '',
        cuentaFin: '',

        detalles: [],
    },

    mounted: function(){

        this.datosIniciales();

        const vigencia = new Date().getFullYear();
        let today = new Date();
 
        // `getDate()` devuelve el día del mes (del 1 al 31)
        let day = today.getDate();
        
        // `getMonth()` devuelve el mes (de 0 a 11)
        let month = today.getMonth() + 1;

        
        // `getFullYear()` devuelve el año completo
        let year = today.getFullYear();
        
        // muestra la fecha de hoy en formato `MM/DD/YYYY`
        console.log(`${month}/${day}/${year}`);

        let dayFormat = day.toString().padStart(2, '0');
        let monthFormat = month.toString().padStart(2, '0');

        document.getElementById('fechaIni').value = '01'+'/'+'01'+'/'+vigencia;
        document.getElementById('fechaFin').value = `${dayFormat}/${monthFormat}/${year}`;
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
            
            await axios.post('presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php?action=datosIniciales')
            .then((response) => {
                
                app.seccionPresupuestal = response.data.secPresupuestal;
                app.vigenciaGasto = response.data.vigGasto;
                app.cuentas = response.data.cuentas;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                
            });
        },

        despliegaModalCuenta: async function(opc) {

            this.opc = opc;
            this.showCuentas = true;
        },

        searchMonitorCuenta: async function() {

            var keywordCuenta = app.toFormData(this.searchCuenta);
            
            await axios.post('presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php?action=filtrarCuenta', keywordCuenta)
            .then((response) => {
                
                app.cuentas = response.data.cuentas;
            });
        },

        seleccionaCuenta: async function(datos) {

            if (this.opc == '1') {
                this.cuentaIni = datos;
            }
            else if (this.opc == '2') {
                this.cuentaFin = datos;
            }

            this.searchCuenta = '';
            this.showCuentas = false;
        },

        traeDatosFormulario: async function() {
            
            var fechaIni = document.getElementById('fechaIni').value;
            var fechaFin = document.getElementById('fechaFin').value;

            if (fechaIni != "" && fechaFin != "") {
                
                this.loading = true;

                await axios.post('presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php?action=datosFormulario&fechaIni='+fechaIni+'&fechaFin='+fechaFin+'&secPresu='+this.secPresu+'&medioPago='+this.medioPago+'&vigGasto='+this.vigGasto+'&cuentaIni='+this.cuentaIni+'&cuentaFin='+this.cuentaFin)
                .then((response) => {
                    
                    console.log(response.data);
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

        excel: function() {

            if (this.detalles != '') {

                document.form2.action="ccp-excelPresuIngresos.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
            }
            else {
                Swal.fire("Faltan datos", "warning");
            }
        },

        auxiliarDetalle: function(aux) {
            if (aux[0] == 'C') {

                var fechaIni = document.getElementById('fechaIni').value;
                var fechaFin = document.getElementById('fechaFin').value;

                var x = "ccp-ejecuIngresosAuxiliar.php?vig="+aux[1]+"&sec="+aux[2]+"&cuenta="+aux[3]+"&fuente="+aux[5]+"&medio="+aux[6]+"&cpc="+aux[7]+"&fechaIni="+fechaIni+"&fechaFin="+fechaFin;
                window.open(x, '_blank');
                window.focus();
            }
        }
    }
});