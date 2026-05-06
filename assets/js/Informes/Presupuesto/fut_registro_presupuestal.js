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
            intPeriodo:1,
            intVigencia:2026,
            arrVigencias:[],
            arrData:[],
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        this.getData();
    },
    methods: {

        getData:async function(){
            let vigencia = new Date().getFullYear();
            for (let i = vigencia-10; i <= vigencia; i++) {
                this.arrVigencias.unshift(i);
            }
        },

        generar:async function(){
            const formData = new FormData();
            formData.append("vigencia",this.intVigencia);
            formData.append("periodo",this.intPeriodo);

            //this.isLoading = true;
            const response = await fetch(base_url+"/Informes/Presupuesto/InformesFut/getRegistroPresupuestal",{method:"POST",body:formData});
            const objData = await response.json();
            //this.isLoading = false;
            
            if(objData.status){
                this.arrData = objData.data;
            }else{

            }
        },
    }
};
Vue.createApp(app).mount("#myapp");
