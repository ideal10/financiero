import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";

const app = {
    components:{
        "app-button":Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            //Otros
            isLoading:false,

            //Modales
            isModalCuentasGastosCcpet:false,
            isModalCuentasIngresosCcpet:false,
            isModalCuentasInversionCcpet:false,
            isModalGenerico:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",

            //Variables
            selectTipoCuenta:"",
            objCuenta:{nombre:"",codigo:""},
            objCodigo:{nombre:"",codigo:""},
            strCodigo:"",
            strNombre:"",
            isFuente:false,
            intConsecutivo:"",
            objFuente:{nombre:"",codigo:""},
            arrDetalle:[],
            arrConsecutivos:[],
            arrFuentes:[],
            selectFuentes:[],
            errores:[],

        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getDatos();
        }
    },
    methods: {

        getDatos: async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/FormatosFutCrud/getDatosIniciales");
            this.arrFuentes = await response.json();
            this.isLoading = false;
        },

        openModal:function(){
            if(this.selectTipoCuenta == 'F'){
                this.isModalCuentasGastosCcpet = true;
                this.getSearch(1,'cuentas_gastos_ccpet');
            }else if(this.selectTipoCuenta == 'I'){
                this.isModalCuentasIngresosCcpet = true;
                this.getSearch(1,'cuentas_ingresos_ccpet');
            }else if(this.selectTipoCuenta == 'IN'){
                this.isModalCuentasInversionCcpet = true;
                this.getSearch(1,'cuentas_inversion_ccpet');
            }
        },

        save:async function(){
            const vueObj = this;
            Swal.fire({
                title:"¿Estas seguro de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("nombre",vueObj.strNombre);
                    formData.append("codigo",vueObj.strCodigo);
                    formData.append("detalle",JSON.stringify(vueObj.arrDetalle));
                    formData.append("fuentes_seleccionadas",JSON.stringify(vueObj.selectFuentes));
                    formData.append("consecutivo",vueObj.intConsecutivo);
                    formData.append("crud","formatos");

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Presupuesto/FormatosFutCrud/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/presupuesto/formatos-fut/formatos/ver/'+objData.id; // @storage-path not-storage: route URL, not a file path
                            },1500);
                        }
                    }else{
                        vueObj.errores = objData.errores ? objData.errores : [];
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();

            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("crud","formatos");

            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/FormatosFutCrud/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("crud","formatos");

            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/FormatosFutCrud/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = objData.data.id;
                this.strNombre = objData.data.nombre;
                this.strCodigo = objData.data.codigo;
                this.arrDetalle = objData.data.detalle;
                this.arrFuentes = objData.fuentes;
                this.selectFuentes = objData.data.fuentes;
            }else{
                window.location.href=base_url+'/parametrizacion/presupuesto/formatos-fut/formatos/ver/'+objData.consecutivo; // @storage-path not-storage: route URL, not a file path
            }
        },

        add:function(){
            if(this.selectTipoCuenta == ""){
                Swal.fire("Atención!","Debe seleccionar el tipo de cuenta","warning");
                return false;
            }

            if(this.objCuenta.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar la cuenta","warning");
                return false;
            }

            if(this.objCodigo.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar el código fut","warning");
                return false;
            }


            const dependencia = this.selectDependencia;
            const vigencia = this.selectVigenciaGasto;

            const obj = {
                "nombre":this.objCuenta.nombre,
                "codigo":this.objCuenta.codigo,
                "codigo_fut":this.objCodigo.codigo,
                "codigo_fut_id":this.objCodigo.id,
                "nombre_fut":this.objCodigo.nombre,
                "bpin":this.objCuenta.bpin,
                "indicador":this.objCuenta.indicador,
                "meta":this.objCuenta.meta,
            }

            let flag = this.arrDetalle.filter(function(e){
                return e.codigo == obj.codigo  && e.codigo_fut == obj.codigo_fut
            }).length > 0;

            if(flag){
                Swal.fire("Atención!","El código FUT y la cuenta presupuestal ya fue agregada, intente con otro.","warning");
                return false;
            }

            this.arrDetalle.unshift(JSON.parse(JSON.stringify(obj)));
            this.objCuenta={nombre:"",codigo:""};
            this.objCodigo={nombre:"",codigo:""};
        },

        del:function(index){
            this.arrDetalle.splice(index,1);
        },

        view:function(id){
            window.location.href=base_url+'/parametrizacion/presupuesto/formatos-fut/formatos/ver/'+id // @storage-path not-storage: route URL, not a file path
        },

        selectItem:function(data,type=""){
            if(type =="cuentas_gastos_ccpet"){
                this.objCuenta = data;
                this.isModalCuentasGastosCcpet = false;
            }else if(type =="cuentas_ingresos_ccpet"){
                this.objCuenta = data;
                this.isModalCuentasIngresosCcpet = false;
            }else if(type =="cuentas_inversion_ccpet"){
                this.objCuenta = data;
                this.isModalCuentasInversionCcpet = false;
            }else if(type =="generico"){
                this.objCodigo = data;
                this.isModalGenerico = false;
            }
        },
        
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/parametrizacion/presupuesto/formatos-fut/formatos/ver/'+id; // @storage-path not-storage: route URL, not a file path
        },

        delItem:function(id){
            const vueObj = this;
            Swal.fire({
                title:"¿Estás seguro de eliminar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, eliminar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("codigo",id);
                    formData.append("crud","fuentes");

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Presupuesto/FormatosFut/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vueObj.getSearch(vueObj.intPagina,"buscar");
                    }
                }
            });
        }
    }
};

Vue.createApp(app).mount("#myapp");
