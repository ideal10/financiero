import Button from "../../Components/button.js";
const app = {
    components:{
        "app-button":Button
    },
    data() {
        return {
            isLoading: false,

            //Variables
            isFinalizar:false,
            strFecha:new Date().toISOString().split("T")[0],
            strRubro:"",
            selectActo:"",
            selectTipoCuenta:"-1",
            selectTipoGasto:"1",
            selectSeccion:"",
            selectDependencia:"",
            selectMedioPago:"",
            selectVigenciaGasto:"",
            selectArea:"",
            intValorActo:0,
            objCuenta:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            objProyecto:{nombre:"",codigo:""},
            objProgramatico:{nombre:"",codigo:""},
        }
    },
    mounted() {
        
    },
    methods: {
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
    },
    computed:{
        
    }
}
Vue.createApp(app).mount("#myapp");
