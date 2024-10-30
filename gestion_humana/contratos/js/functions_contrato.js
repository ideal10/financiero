const URL ='gestion_humana/contratos/controllers/ContratoController.php';
const URLEXPORT ='tesoreria/ingresos/controllers/LiquidacionIngresoExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            txtSearchTercero:"",
            txtResultadosTercero:0,
            arrTerceros:[],
            arrTercerosCopy:[],
            objTercero:{}
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            console.log(objData);
        },
        selectItem:function({...item }){

        },
        search:function(type){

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
        }
    },
})
