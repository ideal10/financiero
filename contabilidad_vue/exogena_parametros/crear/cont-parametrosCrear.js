const URL ='contabilidad_vue/exogena_parametros/crear/cont-parametrosCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            arrFormatos:[],
            arrColumnas:[],
            arrColumnasFijas:[],
            arrColumnasCalculadas:[],
            arrConceptos:[],
            arrConceptosFormato:[],
            selectFormato:0,
            checkColumnaFija:true,
            checkColumnaCalculada:true,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFormatos = objData.formatos;
            this.arrColumnas = objData.columnas;
            this.arrConceptos = objData.conceptos;
            this.arrColumnas.forEach(e => {e['visible'] = true;e['valor']=0});
            console.log(objData);
        },
        getColumnas:function(){
            this.arrColumnasFijas = [...this.arrColumnas.filter(e =>e.formato == this.selectFormato && e.tipo == 1)];
            this.arrColumnasCalculadas = [...this.arrColumnas.filter(e => e.formato == this.selectFormato && e.tipo == 2)];
            this.arrConceptosFormato = [...this.arrConceptos.filter(e => e.formato == this.selectFormato)];
        },
        save:async function(){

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
    computed:{

    }
})
