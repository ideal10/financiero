var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        
        cuenta: '',
        vigGasto: '',
        secPresupuestal: '',
        fuente: '',
        medioPago: '',
        fechaIni: '',
        fechaFin: '',
        detalles: [],
        bpim: '',
        programatico: '',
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

            this.vigGasto = this.traeParametros('vig');
            this.secPresupuestal = this.traeParametros('sec');
            this.cuenta = await this.traeParametros('cuenta');
            let partsRubro = this.cuenta.split('-');
            if(partsRubro.length > 1){
                this.cuenta = '';
                this.bpim = partsRubro[1];
                this.programatico = partsRubro[0];
            }else{
                this.bpim = '';
                this.programatico = '';
            }
            this.fuente = this.traeParametros('fuente');
            this.medioPago = this.traeParametros('medio');
            /* this.bpim = this.traeParametros('bpim');
            this.programatico = this.traeParametros('programatico'); */
            this.fechaIni = this.traeParametros('fechaIni');
            this.fechaFin = this.traeParametros('fechaFin');

            var formData = new FormData();

            formData.append("vigGasto", this.vigGasto);
            formData.append("secPresupuestal", this.secPresupuestal);
            formData.append("cuenta", this.cuenta);
            formData.append("fuente", this.fuente);
            formData.append("medioPago", this.medioPago);
            formData.append("bpim", this.bpim);
            formData.append("programatico", this.programatico);
            formData.append("fechaIni", this.fechaIni);
            formData.append("fechaFin", this.fechaFin);
            
            await axios.post('presupuesto_ccpet/ejecucionGastos/ccp-ejecuGastosAuxiliarGeneral.php?action=datosFormulario', formData)
            .then((response) => {
                
                console.log(response.data);
                this.detalles = response.data.auxiliar;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                
               
            });
        },

        excel: function() {

            if (this.detalles != '') {

                document.form2.action="ccp-excelAuxiliarGastos.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
            }
            else {
                Swal.fire("Faltan datos", "warning");
            }
        },


        seleccionaDetalle(auxiliar) {
            let partsAux = auxiliar[2].split('-');
            if (auxiliar[0] == 'D') {

                switch (auxiliar[1]) {
                    case 'Adición':
                        var x = "ccp-visualizaAdicion.php?id="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    case 'Reducción':
                        var x = "ccp-visualizaReduccion.php?id="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    case 'Credito':
                        var x = "ccp-visualizaTraslado.php?id="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break

                    case 'ContraCredito':
                        var x = "ccp-visualizaTraslado.php?id="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break

                    case 'Disponibilidad':
                        var x = "presupuesto/procesos/cdp/ver/"+partsAux[0]+"?vigencia="+auxiliar[6];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    case 'Compromisos':
                        var x = "presupuesto/procesos/registro-presupuestal/ver/"+partsAux[0]+"?vigencia="+auxiliar[6];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    case 'Obligacion':
                        var x = "teso-egresoverccpet.php?idop="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    case 'Obligacion Nomina':
                        var x = "gestion-humana/procesos/nomina/aprobar/ver/"+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;
            
                    case 'Egreso':
                        var x = "tesoreria/pagos/egresos/ver/"+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;
                    
                    case 'Egreso Nomina':
                        var x = "teso-pagonominaver.php?idegre="+partsAux[0];
                        window.open(x, '_blank');
                        window.focus();
                    break;

                    default:
                        break;
                }
            }
        },
    }
});