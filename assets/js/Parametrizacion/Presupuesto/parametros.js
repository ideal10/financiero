import Button from "../../Components/button.js";
const app = {
    components:{
        "app-button":Button
    },
    data() {
        return {
            //Otros
            isLoading:false,
            
            //Variables
            objOtros:{
                "meta":false
            },

            objFuncionamiento:{
                "cuenta":true,
                "fuente":true,
                "dependencia":false,
                "vigencia":false,
                "medio_pago":false,
                "indicador":false,
                "subprograma":false,
                "bpin":false,
                "meta":false,
                "tipo":"funcionamiento",
            },
            objIngreso:{
                "cuenta":true,
                "fuente":true,
                "dependencia":false,
                "vigencia":false,
                "medio_pago":false,
                "indicador":false,
                "subprograma":false,
                "bpin":false,
                "meta":false,
                "tipo":"ingreso",
            },
            objInversion:{
                "cuenta":false,
                "indicador":true,
                "subprograma":true,
                "bpin":true,
                "meta":true,
                "fuente":true,
                "dependencia":false,
                "vigencia":false,
                "medio_pago":false,
                "tipo":"inversion",
            },
        };
    },
    mounted(){
        this.getData();
    },
    methods: {
        save:async function(){
            const vueObj = this;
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
                    const obj ={
                        visual: [vueObj.objFuncionamiento,vueObj.objInversion,vueObj.objIngreso],
                        manejo: vueObj.objOtros
                    };
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Presupuesto/Parametros/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getData:async function(){
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/Parametros/getDatosIniciales");
            const objData = await response.json();
            if(objData.funcionamiento.id){
                this.objFuncionamiento = objData.funcionamiento;
                this.objInversion = objData.inversion;
                this.objOtros = objData.otros;
            }
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },
    }
};
Vue.createApp(app).mount("#myapp");
