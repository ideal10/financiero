const app = {
    data() {
        return {
            isLoading:false,

            arrData:[],
        }
    },
    mounted() {
        this.getCuentas();
    },
    methods: {
        getCuentas: async function(){

            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Contabilidad/SituacionFinanciera/getCuentas");
            const objData = await response.json();      
            this.isLoading = false;

            this.arrData = objData;
            this.resetCheck();
        },

        guardar:async function(){
            const vue = this;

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
                        base_url+"/Parametrizacion/Contabilidad/SituacionFinanciera/guardar",
                        {
                            method:"POST",
                            body:JSON.stringify(vue.getChecked)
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

            this.arrData.forEach(e => {
                const cuentaNivel = e.cuenta.length;
                if(cuentaNivel >= nivel && e.cuenta.startsWith(codigo)){
                    e['corriente'] = corriente;
                    e['no_corriente'] = noCorriente
                }
            });
        },

        resetCheck: async function(){
            this.arrData.forEach(e => {
                e['corriente'] = false;
                e['no_corriente'] = false
            }); 
        }
    },
    computed:{
        getChecked:function(){
            return this.arrData.filter(function(e){
                return e.cuenta.length == 6 && (e.corriente == true || e.no_corriente == true)
            });
        }
    }
}
Vue.createApp(app).mount("#myapp");
