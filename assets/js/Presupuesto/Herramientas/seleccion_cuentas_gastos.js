import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components: {"boton": Button},
    data() {
        return {
            /* General */
            isLoading:false,
            isModalCreaCuentas: false,
            isModalCuentasSeleccionadas: false,
            isModalCpcServicios:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            errores:[],
            
            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrBotones:[],
            arrData:[],
            strBuscar:"",

            //Variables
            filtroBusqueda: '',
            codigoDependencia: '',
            arrDependencias: [],
            arrCuentas: [],
            arrCuentasAuxiliares: [],
            rubro: '',
            arrCuentasSeleccionadas: [],
            isCheckCpc:false,
            objCpc:{codigo:"",nombre:""}
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.getInitialDataSearch();
    },

    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        getInitialDataSearch: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/getDataInitial",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.isLoading = false;
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/getBuscar",{method:"POST",body:formData,signal});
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

        selectItem:function(data,type=""){
            this.objCpc = data;
            this.isModalCpcServicios = false;
        },

        cambioSeleccion: function() {
            this.isLoading = true;
            this.arrCuentas = [];
            this.isLoading = false;
        },

        getCuentasGastos: async function() {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("filtro_busqueda", this.filtroBusqueda);
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/getDataCuentas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentas = objData.cuentas;
            this.isLoading = false;
        },

        getCuentasAuxiliares: async function(rubro) {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            this.rubro = rubro;
            this.arrCuentasAuxiliares = [];
            let formData = new FormData();
            formData.append("rubro", this.rubro);
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/getCuentasAuxiliares",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentasAuxiliares = objData.cuentas_auxiliares;
            this.isLoading = false;
            this.isModalCreaCuentas = true;
        },

        agregaCuentaAuxiliar: function() {
            if(!this.isCheckCpc){
                if (this.arrCuentasAuxiliares.length == 0) {
                    this.arrCuentasAuxiliares.push({
                        rubro: this.rubro + '-' + '01',
                        nombre: "",
                    });
                } else {
                    const ultimoRubro = this.arrCuentasAuxiliares[this.arrCuentasAuxiliares.length - 1].rubro;
                    const partes = ultimoRubro.split("-");
                    const ultimoNumero = parseInt(partes[1], 10);
                    const nuevoNumero = (ultimoNumero + 1).toString().padStart(2, "0");
                    const nuevoRubro = `${partes[0]}-${nuevoNumero}`;
                    this.arrCuentasAuxiliares.push({
                        rubro: nuevoRubro,
                        nombre: "",
                    });
                }
            }else{
                const rubro = this.rubro + '-' + this.objCpc.codigo;
                const validCuentas = this.arrCuentasAuxiliares.filter(function(e){return e.rubro == rubro});
                if(validCuentas.length > 0){
                    Swal.fire("Error","Este cpc ya fue agregado, intente con otro","error");
                    return false;
                }

                this.arrCuentasAuxiliares.push({
                    rubro: this.rubro + '-' + this.objCpc.codigo,
                    nombre: this.objCpc.nombre,
                });
            }
        },

        eliminaCuentaAuxiliar: function(index) {
            this.arrCuentasAuxiliares.splice(index, 1);
        },

        saveCuentasAuxiliares: async function() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar cuentas auxiliares", "guardar");

            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append("rubro", this.rubro);
                formData.append("is_cpc",this.isCheckCpc ? 1 : 0);
                formData.append("codigo_dependencia", this.codigoDependencia);
                formData.append("cuentas_auxiliares", JSON.stringify(this.arrCuentasAuxiliares));
                const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/saveCuentasAuxiliares",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    vue.isModalCreaCuentas = false;
                    setTimeout(function(){
                        vue.getCuentasGastos();
                    },1500);
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },

        cambioSeleccionCuenta: async function(dataCuenta) {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            formData.append("rubro", dataCuenta.rubro);
            formData.append("nombre", dataCuenta.nombre);
            formData.append("nivel", dataCuenta.nivel);
            formData.append("check_cuenta", dataCuenta.checkCuenta == true ? "S" : "N");
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/updateCuentaSeleccionada",{method:"POST",body:formData});
            const objData = await response.json();

            if(objData.status) {
                
            } else {
                Swal.fire("Error",objData.msg,"error");
                vue.errores = objData.errores;
            }
        },

        cuentasSeleccionadas: async function() {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/getCuentasSeleccionadas",{method:"POST",body:formData});
            const objData = await response.json();
            let cuentasMayores = objData.cuentas_mayores;
            let cuentasCaptura = objData.cuentas_captura;

            this.arrCuentasSeleccionadas = ordenarArbol(cuentasMayores, cuentasCaptura);
            this.isModalCuentasSeleccionadas = true;
        },

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Presupuesto/Herramientas/SeleccionCuentasGastos/excelBuscar"
            }else if(type=="pdf"){
                // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data_cuentas",JSON.stringify(this.arrCuentasSeleccionadas));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /* --------------------------
            MÉTODOS PARA VER
        --------------------------- */
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");