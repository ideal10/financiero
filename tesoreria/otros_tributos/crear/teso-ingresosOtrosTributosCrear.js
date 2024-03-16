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
            intPorcentaje:0,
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
            this.arrModalCuentas = objData.modal_cuentas.data;
            this.arrModalServicios = objData.modal_servicios.data;
            this.arrModalBienes = objData.modal_bienes.data;
            this.arrModalCuin = objData.modal_cuin.data;
            this.intResults = objData.modal_cuentas.results;
            this.intResultsServicios = objData.modal_servicios.results;
            this.intResultsBienes = objData.modal_bienes.results;
            this.intResultsCuin = objData.modal_cuin.results;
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
        add: function(){
            let clasificador = "";
            let cuentaCodigo = this.objCuenta.codigo;
            let cuentaNombre = this.objCuenta.nombre;
            let concepto = this.selectConcepto;
            let tipoNombre = "";
            if(this.intType == 1){
                clasificador = this.objCuin.codigo;
                tipoNombre = "CUIN";
            }else if(this.intType == 2){
                clasificador = this.objBienes.codigo;
                tipoNombre = "Bienes transportables";
            }else if(this.intType == 3){
                clasificador = this.objServicio.codigo;
                tipoNombre = "Servicio";
            }
            console.log(clasificador+" "+this.intType);
            if(this.intType !=null && clasificador ==""){
                Swal.fire("Error","Debe seleccionar un "+tipoNombre,"error");
                return false;
            }
            if(concepto == ""){
                Swal.fire("Error","Debe elegir un concepto contable","error");
                return false;
            }
            if(this.selectTerceros == 2){
                if(cuentaCodigo == ""){
                    Swal.fire("Error","Debe elegir una cuenta presupuestal.","error");
                    return false;
                }
            }
            this.arrDetalleIngreso.push({
                    "cuenta":this.selectTerceros == 2 ? cuentaCodigo : "",
                    "nombre_cuenta":this.selectTerceros == 2 ? cuentaNombre : "",
                    "concepto":this.selectConcepto,
                    "cuenta_clasificadora":clasificador,
                    "porcentaje":this.intPorcentaje,
                }
            )
        },
        del: function(index){
            this.arrDetalleIngreso.splice(index,1);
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
