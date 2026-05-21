const app = {
    data() {
        return {
            isLoading:false,
            tipoReporte:"",
            arrData:[],
        }
    },
    mounted() {
        this.tipoReporte = this.$refs.pageType.value;
        this.getCuentas();
    },
    methods: {
        getCuentas: async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Contabilidad/EstadosFinancieros/getCuentas/"+this.tipoReporte);
            const objData = await response.json();      
            this.isLoading = false;

            this.arrData = objData;
        },

        guardar:async function(){
            const vue = this;
            const data = {
                cuentas:this.getChecked,
                tipo_reporte:this.tipoReporte
            }

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    vue.isLoading = true;
                    const response = await fetch(
                        base_url+"/Parametrizacion/Contabilidad/EstadosFinancieros/guardar",
                        {
                            method:"POST",
                            body:JSON.stringify(data)
                        }
                    );
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        checkCuenta: async function(data,tipo){

            const nivel = data.cuenta.length;
            const codigo = data.cuenta;
            const corriente = tipo == 'corriente' ? data.corriente : false;
            const noCorriente = tipo == 'no_corriente' ? data.no_corriente : false;

            const ingresoOperacional = tipo == 'ingresos_operacionales' ? data.ingresos_operacionales : false;
            const costoVenta = tipo == 'costos_venta' ? data.costos_venta : false;
            const gastoOperacional = tipo == 'gastos_operacionales' ? data.gastos_operacionales : false;
            const ingresoNoOperacional = tipo == 'ingresos_no_operacionales' ? data.ingresos_no_operacionales : false;
            const gastoNoOperacional = tipo == 'gastos_no_operacionales' ? data.gastos_no_operacionales : false;


            this.arrData.forEach(e => {
                const cuentaNivel = e.cuenta.length;
                if(cuentaNivel >= nivel && e.cuenta.startsWith(codigo)){
                    e['corriente'] = corriente;
                    e['no_corriente'] = noCorriente;
                    e['ingresos_operacionales'] = ingresoOperacional;
                    e['costos_venta'] = costoVenta;
                    e['gastos_operacionales'] = gastoOperacional;
                    e['ingresos_no_operacionales'] = ingresoNoOperacional;
                    e['gastos_no_operacionales'] = gastoNoOperacional;
                }
            });
        },
    },
    computed:{
        getChecked:function(){
            const tipoReporte = this.tipoReporte;
            return this.arrData.filter(function(e){
                if(tipoReporte == 1){
                    return e.cuenta.length == 6 && (e.corriente == true || e.no_corriente == true)
                }else if(tipoReporte == 2){
                    return e.cuenta.length == 4 && (e.ingresos_operacionales == true 
                        || e.ingresos_no_operacionales == true
                        || e.gastos_operacionales == true
                        || e.gastos_no_operacionales == true
                        || e.costos_venta == true)
                }
            });
        }
    }
}
Vue.createApp(app).mount("#myapp");
