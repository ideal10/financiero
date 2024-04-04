const URL ='tesoreria/inscripcion_industria/crear/teso-inscripcionCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isModalActividad:false,
            arrTerceros:[],
            arrCodigosModal:[],
            arrTercerosModal:[],
            arrCodigos:[],
            arrEstablecimientos:[],
            objActividad:{codigo:"",nombre:""},
            objTerceroSec:{documento:"",nombre:""},
            selectDocModal:"Cedula de ciudadania",
            selectTipoRepresentante:"Principal",
            selectActividad:"Principal",
            txtDocModal:"",
            txtNombreModal:"",
            txtCelModal:"",
            txtCorreoModal:"",
            txtIdRepModal:-1,
            txtSearch:"",
            txtResults: 0,
            txtResultsTerceros:0,
            txtEstNombre:"",
            txtEstDireccion:"",
            txtEstCorreo:"",
            txtEstEmpleados:"",
            txtEstTelefono:""
        }
    },
    mounted() {
        this.getData();
    },
    methods: {

        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST", body:formData});
            const objData = await response.json();
            this.arrCodigosModal = objData.codigos;
            this.arrTercerosModal = objData.terceros;
            this.txtResults = objData.codigos.results;
            this.txtResultsTerceros = objData.terceros.results;
            console.log(objData);
        },
        search: async function(option=""){

            let search ="";
            if(option=="modal_actividad")search = this.txtSearch;
            if(option=="modal_terceros")search = this.txtSearch;

            const formData = new FormData();
            formData.append("action","search");
            formData.append("search",search);
            this.isLoading=true;

            const response = await fetch(URL,{method:"POST", body:formData});
            const objData = await response.json();

            if(option =="modal_actividad"){
                this.arrCodigos = objData.codigos;
                this.txtResults = objData.codigos.results;
            }else if(option =="modal_terceros"){
                this.arrTercerosModal = objData.terceros;
                this.txtResultsTerceros = objData.terceros.results;
            }
            this.isLoading=false;
        },
        selectItemModal: async function(item,type){

            if(type == "actividad"){
                this.objActividad.codigo = item.codigo;
                this.objActividad.nombre = item.nombre;
                this.isModalActividad = false;
            }else if(type =="tercero"){
                this.objTerceroSec.documento = item.documento;
                this.objTerceroSec.nombre = item.nombre;
                this.isModal = false;
            }
        },
        addEst: function(){
            let fechaMatricula = document.querySelector("#fechaEstReg").value;
            let fechaApertura = document.querySelector("#fechaApertura").value;
            if(this.txtEstNombre == "" || this.txtEstDireccion=="" || this.txtEstEmpleados=="" || this.txtEstTelefono ==""
            || fechaMatricula=="" || fechaApertura ==""){
                Swal.fire("Error","Los campos son obligatorios","error");
                return false;
            }
            let total = this.arrEstablecimientos.length;
            if(total > 0){
                if(this.arrEstablecimientos.findIndex(el=>el.nombre==this.txtEstNombre) >=0){
                    Swal.fire("Error","El establecimiento ya fue añadido, pruebe con otro nombre.","error");
                    return false;
                }
            }
            const obj = {
                fecha_matricula:fechaMatricula,
                fecha_apertura:fechaApertura,
                nombre:this.txtEstNombre,
                direccion: this.txtEstDireccion,
                correo: this.txtEstCorreo != "" ? this.txtEstCorreo : "N/A",
                telefono:this.txtEstTelefono,
                empleados:this.txtEstEmpleados
            }
            this.arrEstablecimientos.push(obj);
            document.querySelector("#fechaEstReg").value ="";
            document.querySelector("#fechaApertura").value ="";
            this.txtEstNombre = "";
            this.txtEstDireccion = "";
            this.txtEstCorreo = "";
            this.txtEstTelefono = "";
            this.txtEstEmpleados = "";
        },
        addTercero: function(){
            if(this.objTerceroSec.documento == ""){
                Swal.fire("Error","Debe seleccionar un tercero","error");
                return false;
            }
            let total = this.arrTerceros.length;
            if(total > 0){
                if(this.arrTerceros.findIndex(el=>el.documento==this.objTerceroSec.documento) >=0){
                    Swal.fire("Error","El tercero ya fue añadido, intente con otro.","error");
                    return false;
                }
            }
            const obj = {
                documento:this.objTerceroSec.documento,
                nombre:this.objTerceroSec.nombre,
                tipo:this.selectTipoRepresentante
            }
            this.arrTerceros.push(obj);
            this.objTerceroSec.nombre="";
            this.objTerceroSec.documento="";
        },
        addActividad: function(){
            if(this.objActividad.codigo == ""){
                Swal.fire("Error","Debe seleccionar una actividad","error");
                return false;
            }
            let total = this.arrCodigos.length;
            if(total > 0){
                if(this.arrCodigos.findIndex(el=>el.codigo==this.objActividad.codigo) >=0){
                    Swal.fire("Error","La actividad ya fue añadida, intente con otra.","error");
                    return false;
                }
                if(this.arrCodigos.findIndex(el=>el.tipo==this.selectActividad)>=0 && this.selectActividad =="Principal"){
                    Swal.fire("Error","La actividad principal ya fue agregada.","error");
                    return false;
                }
            }
            const obj = {
                codigo:this.objActividad.codigo,
                nombre:this.objActividad.nombre,
                tipo:this.selectActividad
            }
            this.arrCodigos.push(obj);
            this.objActividad.nombre="";
            this.objActividad.codigo="";
        },
        delItem:function(index,type){
            if(type=="tercero")this.arrTerceros.splice(index,1);
            if(type=="actividad")this.arrCodigos.splice(index,1);
            if(type=="establecimiento")this.arrEstablecimientos.splice(index,1);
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
