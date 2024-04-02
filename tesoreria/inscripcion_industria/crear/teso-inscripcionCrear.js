const URL ='tesoreria/inscripcion_industria/crear/teso-inscripcionCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            arrRep:[],
            selectDocModal:"Cedula de ciudadania",
            selectRepModal:"Principal",
            txtDocModal:"",
            txtNombreModal:"",
            txtCelModal:"",
            txtCorreoModal:"",
            txtIdRepModal:-1,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {

        getData: async function(){


        },
        search: async function(option=""){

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
            }else if(type =="fuente"){
                this.objFuente.codigo = item.codigo;
                this.objFuente.nombre = item.nombre;
            }
        },
        addRep: function(){
             const obj = {
                "id": this.arrRep.length,
                "tipo_documento":this.selectDocModal,
                "documento":this.txtDocModal,
                "nombre":this.txtNombreModal,
                "representante":this.selectRepModal,
                "telefono":this.txtCelModal,
                "correo":this.txtCorreoModal
            };
            if(this.txtIdRepModal >=0){
                obj.id = this.txtIdRepModal;
                this.arrRep[this.txtIdRepModal] = obj;
                this.isModal = false;
            }else{
                this.arrRep.push(obj);
            }
            this.txtIdRepModal =-1;
            this.selectDocModal = "Cedula de ciudadania";
            this.txtDocModal = "";
            this.txtNombreModal = "";
            this.selectRepModal = "Principal";
            this.txtCelModal = "";
            this.txtCorreoModal = "";
        },
        getItem: function(index){
            this.isModal = true;
            let obj = this.arrRep[index];
            this.txtIdRepModal =index;
            this.selectDocModal = obj.tipo_documento;
            this.txtDocModal = obj.documento;
            this.txtNombreModal = obj.nombre;
            this.selectRepModal = obj.representante;
            this.txtCelModal = obj.telefono;
            this.txtCorreoModal = obj.correo;
        },
        delItem:function(index){
            this.arrRep.splice(index,1)
        },
        add: function(){
            let clasificador = "";
            let cuentaCodigo = this.objCuenta.codigo;
            let cuentaNombre = this.objCuenta.nombre;
            let concepto = this.selectConcepto;
            let tipoNombre = "";
            let arrDetalleCuentas = this.arrDetalleIngreso;
            let porcentaje = parseFloat(this.intPorcentaje);

            if(concepto == ""){
                Swal.fire("Error","Debe elegir un concepto contable","error");
                return false;
            }
            if(this.selectTerceros == 2){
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
                if(this.intType !=null && clasificador ==""){
                    Swal.fire("Error","Debe seleccionar un "+tipoNombre,"error");
                    return false;
                }

                if(this.selectTerceros == 2){
                    if(cuentaCodigo == ""){
                        Swal.fire("Error","Debe elegir una cuenta presupuestal.","error");
                        return false;
                    }
                }
            }
            let totalPorcentaje = porcentaje;
            if(arrDetalleCuentas.length > 0){
                arrDetalleCuentas.forEach(el=>{totalPorcentaje+=el.porcentaje});
                if(totalPorcentaje > 100){
                    Swal.fire("Error","La suma de porcentajes no debe ser mayor a 100","error");
                    return false;
                }
            }
            let idConcepto = this.selectConcepto.substring(0,2);
            let tipoConcepto = this.selectConcepto.substring(4,3);
            arrDetalleCuentas.push({
                    "cuenta":this.selectTerceros == 2 ? cuentaCodigo : "",
                    "nombre_cuenta":this.selectTerceros == 2 ? cuentaNombre : "",
                    "concepto":this.selectConcepto,
                    "cuenta_clasificadora":clasificador,
                    "porcentaje":porcentaje,
                    "id_concepto":idConcepto,
                    "tipo_concepto":tipoConcepto
                }
            );
            this.arrDetalleIngreso = arrDetalleCuentas;
        },
        del: function(index){
            this.arrDetalleIngreso.splice(index,1);
        },
        save:async function(){

            if(this.strNombre =="" || this.intPrecio <=0){
                Swal.fire("Error","El campo nombre y precio no pueden estar vacios","error");
                return false;
            }
            if(this.intPorcentaje <= 0 || this.intPorcentaje > 100){
                Swal.fire("Error","El porcentaje no puede ser igual a 0 y mayor a 100","error");
                return false;
            }
            if(this.selectConcepto ==""){
                Swal.fire("Error","Debe elegir el concepto contable","error");
                return false;
            }
            let idConcepto = this.selectConcepto.substring(0,2);
            let tipoConcepto = this.selectConcepto.substring(4,3);
            let cuenta ="";
            let fuentes = [];
            let clasificador = "";
            let cuentas = [];
            if(this.selectTerceros == 2){
                if(this.objCuenta.nombre == ""){
                    Swal.fire("Error","Debe elegir la cuenta presupuestal","error");
                    return false;
                }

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
                if(this.intType !=null && clasificador ==""){
                    Swal.fire("Error","Debe seleccionar un "+tipoNombre,"error");
                    return false;
                }
                fuentes = this.arrDetalleFuentes;
                cuenta = this.objCuenta.codigo;
                if(fuentes.length <= 0){
                    Swal.fire("Error","Debe agregar al menos una fuente.","error");
                    return false;
                }
            }
            if(this.selectSimple == "C"){
                let totalCuentas = this.arrDetalleIngreso.length
                if(totalCuentas <=0 ){
                    Swal.fire("Error","Debe agregar al menos una cuenta","error");
                    return false;
                }
                cuentas = this.arrDetalleIngreso;
            }
            let objHead = {
                "cabecera":{
                    "codigo":this.intIdConsecutivo,
                    "nombre":this.strNombre,
                    "precio":this.intPrecio,
                    "destino":this.selectTerceros == 1 ? this.selectDestino : "",
                    "tipo":this.selectSimple,
                    "contabilizar":this.selectContabilizar,
                    "tipo_ingreso":this.selectTipoIngreso,
                    "modulo":4,
                    "terceros":this.selectTerceros,
                },
                "detalle":{
                    "concepto":idConcepto,
                    "tipo_concepto":tipoConcepto,
                    "porcentaje":this.intPorcentaje,
                    "cuenta":cuenta,
                    "clasificador":clasificador,
                    "fuentes":fuentes,
                    "cuentas":cuentas
                }
            };
            let formData = new FormData();
            formData.append("action","save");
            formData.append("data",JSON.stringify(objHead));
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.intPrecio = 0;
                this.intPorcentaje = 100;
                this.strNombre = "";
                this.arrDetalleFuentes = [];
                this.arrDetalleIngreso = [];
                this.objCuenta={"codigo":"","nombre":""};
                this.objServicio={"codigo":"","nombre":""};
                this.objBienes={"codigo":"","nombre":""};
                this.objCuin={"codigo":"","nombre":""};
                this.objFuente={"codigo":"","nombre":""};
                this.intType = "";
                this.getData();
                Swal.fire("Guardado",objData.msg,"success");
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
            console.log(objData);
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
