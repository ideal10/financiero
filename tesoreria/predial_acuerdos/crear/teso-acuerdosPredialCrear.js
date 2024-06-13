const URL ='tesoreria/predial_acuerdos/crear/teso-acuerdosPredialCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            arrData:[],
            txtSearch:"",
            arrVigencias:[],
            objData:{},
            isCheckAll:true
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
            this.arrData = objData;
            console.log(objData);
            this.isLoading = false;
        },
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.objData = this.arrData.filter(e=>e.nombre_propietario.toLowerCase().includes(search)
            || e.codigo_catastro.toLowerCase().includes(search) || e.direccion.toLowerCase().includes(search))[0];
            console.log(this.objData);
            if(typeof this.objData !="undefined"){
                this.arrVigencias = this.objData.liquidacion.vigencias;
                if(!this.objData.is_fecha_actual){
                    Swal.fire("Error","Debe generar el estado de cuenta actual del predio","error");
                }
            }else{
                Swal.fire("Error","El predio no existe!","error");
            }

        },
        changeStatus:function(index){
            const vigencia = this.arrVigencias[index];
            vigencia.is_checked = !vigencia.is_checked;
            this.arrVigencias[index] = vigencia;
            const flag = this.arrVigencias.every((e)=>e.is_checked == true);
            this.isCheckAll = flag;
        },
        changeAll:function(){
            this.arrVigencias.forEach(e => {
                e.is_checked = this.isCheckAll
            });
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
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
