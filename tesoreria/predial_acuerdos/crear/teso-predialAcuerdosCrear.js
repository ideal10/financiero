const URL ='tesoreria/predial_acuerdos/crear/teso-predialAcuerdosCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            arrData:[],
            txtResults:0,
            intTotalPages:1,
            intPage:1,
            txtSearch:"",
            txtCodigo:"",
            txtDocumento:"",
            txtNombre:"",
            txtArea:"",
            txtConstruida:"",
            txtDireccion:"",
            txtTotal:"",
            txtOrden:"",
            txtAvaluo:"",
            txtTipo:"",
            txtDestino:"",
            txtVigencia:"",
            arrPropietarios:[],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData :async function(){
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            console.log(objData);
        },
        search: function(){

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
