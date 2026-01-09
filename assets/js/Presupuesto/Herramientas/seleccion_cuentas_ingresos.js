import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components: {"boton": Button},
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            errores:[],
            /* Crear */
            /* Vista */
            /* Buscar */
            filtroBusqueda: '',
            codigoDependencia: '',
            arrDependencias: [],
            arrCuentas: [],
            isModalCreaCuentas: false,
            arrCuentasAuxiliares: [],
            rubro: '',
            arrCuentasSeleccionadas: [],
            isModalCuentasSeleccionadas: false,
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getInitialDataSearch();
        }else if(intPageVal == 2){
            
        }else{
            
        }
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
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getDataInitial",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.isLoading = false;
        },

        cambioSeleccion: function() {
            this.isLoading = true;
            this.arrCuentas = [];
            this.isLoading = false;
        },

        getCuentasIngresos: async function() {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("filtro_busqueda", this.filtroBusqueda);
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getDataCuentas",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getCuentasAuxiliares",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentasAuxiliares = objData.cuentas_auxiliares;
            this.isLoading = false;
            this.isModalCreaCuentas = true;
        },

        agregaCuentaAuxiliar: function() {
            if (this.arrCuentasAuxiliares.length == 0) {
                this.arrCuentasAuxiliares.push({
                    rubro: this.rubro + '-' + '01',
                    nombre: ""
                });
            } else {
                const ultimoRubro = this.arrCuentasAuxiliares[this.arrCuentasAuxiliares.length - 1].rubro;
                const partes = ultimoRubro.split("-");
                const ultimoNumero = parseInt(partes[1], 10);
                const nuevoNumero = (ultimoNumero + 1).toString().padStart(2, "0");
                const nuevoRubro = `${partes[0]}-${nuevoNumero}`;
                this.arrCuentasAuxiliares.push({
                    rubro: nuevoRubro,
                    nombre: ""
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
                formData.append("codigo_dependencia", this.codigoDependencia);
                formData.append("cuentas_auxiliares", JSON.stringify(this.arrCuentasAuxiliares));
                const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/saveCuentasAuxiliares",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    vue.isModalCreaCuentas = false;
                    setTimeout(function(){
                        vue.getCuentasIngresos();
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
            formData.append("rubro", dataCuenta.rubro);
            formData.append("nombre", dataCuenta.nombre);
            formData.append("nivel", dataCuenta.nivel);
            formData.append("check_cuenta", dataCuenta.checkCuenta == true ? "S" : "N");
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/updateCuentaSeleccionada",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getCuentasSeleccionadas",{method:"POST",body:formData});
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
                urlExport = base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/excelBuscar"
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