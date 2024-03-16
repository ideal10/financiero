const URL ='tesoreria/otros_tributos/crear/teso-ingresosOtrosTributosCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isModalServicios:false,
            isModalBienes:false,
            isModalCuin:false,
            intType:0,
            selectTerceros:2,
            selectSimple:"S",
            selectConcepto:"",
            intIdConsecutivo:0,
            intResults:0,
            intResultsServicios:0,
            intResultsBienes:0,
            intResultsCuin:0,
            strSearch:"",
            arrConceptos:[],
            arrModalCuentas:[],
            arrModalServicios:[],
            arrModalBienes:[],
            arrModalCuin:[],
            arrDetalleIngreso:[],
            objCuenta:{"codigo":"","nombre":""},
            objServicio:{"codigo":"","nombre":""},
            objBienes:{"codigo":"","nombre":""},
            objCuin:{"codigo":"","nombre":""}
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            let formData = new FormData();
            formData.append("action","get");
            formData.append("search",this.strSearch);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.intIdConsecutivo = objData.consecutivo;
            this.arrConceptos = objData.conceptos;
            this.selectConcepto = this.arrConceptos[0]['codigo'];
            this.arrModalCuentas = objData.modal_cuentas.data;
            this.arrModalServicios = objData.modal_servicios.data;
            this.arrModalBienes = objData.modal_bienes.data;
            this.arrModalCuin = objData.modal_cuin.data;
            this.intResults = objData.modal_cuentas.results;
            this.intResultsServicios = objData.modal_servicios.results;
            this.intResultsBienes = objData.modal_bienes.results;
            this.intResultsCuin = objData.modal_cuin.results;
            console.log(objData);
        },
        search: async function(option=""){
            let search = "";
            if(option=="modal_cuenta")search = this.strSearch;
            if(option=="modal_servicio")search = this.strSearch;
            if(option=="modal_bienes")search = this.strSearch;
            if(option=="modal_cuin")search = this.strSearch;
            let formData = new FormData();
            formData.append("action","search");
            formData.append("search",this.strSearch);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(option=="modal_cuenta"){
                this.arrModalCuentas = objData.modal_cuentas.data;
                this.intResults = objData.modal_cuentas.results;
            }else if(option=="modal_servicio"){
                this.arrModalServicios = objData.modal_servicios.data;
                this.intResultsServicios = objData.modal_servicios.results;
            }else if(option=="modal_bienes"){
                this.arrModalBienes = objData.modal_bienes.data;
                this.intResultsBienes = objData.modal_bienes.results;
            }else if(option=="modal_cuin"){
                this.arrModalCuin = objData.modal_cuin.data;
                this.intResultsCuin = objData.modal_cuin.results;
            }
            this.isLoading = false;
        },
        selectItem: async function(item,type){
            if(type == "cuenta"){
                this.objCuenta.codigo = item.codigo;
                this.objCuenta.nombre = item.nombre;
                let formData = new FormData();
                formData.append("action","clasificador");
                formData.append("cuenta",this.objCuenta.codigo);
                this.isLoading = true;
                const response = await fetch(URL,{method:"POST",body:formData});
                this.intType = await response.json();
                //this.intType=1;
                this.isLoading = false;
            }else if(type =="servicio"){
                this.objServicio.codigo = item.codigo;
                this.objServicio.nombre = item.nombre;
            }else if(type =="bienes"){
                this.objBienes.codigo = item.codigo;
                this.objBienes.nombre = item.nombre;
            }else if(type =="cuin"){
                this.objCuin.codigo = item.codigo;
                this.objCuin.nombre = item.nombre;
            }
        },
        addProducto: async function(){

        },
        delProducto: function(item){

        },
        save:async function(){

        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        validInteger:function(valor){
            valor = new String(valor);
            if(valor.includes(".") || valor.includes(",")){
                Swal.fire("Error","La cantidad debe ser un número entero.","error");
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
        }
    },
    computed:{

    }
})
