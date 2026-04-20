import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";

const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,

            arrData:[],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
        }
    },

    async mounted() {
        this.generar();
    },

    methods: {

        generar: async function(){
            const formData = new FormData();
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Predial/ReconocimientoLiquidacion/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            
            this.arrData = objData;
        },

        restaurar:async function(){
            const vue =this;
            Swal.fire({
                title:"¿Estás segur@ de restaurar?",
                text:"Esta acción eliminará los comprobantes contables generados del reconocimiento.",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, restaurar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){

                    const formData = new FormData();
                    formData.append("fecha_inicial",vue.strFechaInicial);
                    formData.append("fecha_final",vue.strFechaFinal);

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Predial/ReconocimientoLiquidacion/restaurar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        vue.generar();
                        Swal.fire("Restaurado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        save:async function(){
            const vue =this;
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

                    const formData = new FormData();
                    formData.append("fecha_inicial",vue.strFechaInicial);
                    formData.append("fecha_final",vue.strFechaFinal);

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Predial/ReconocimientoLiquidacion/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        vue.generar();
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
