import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const app = ({
    components: {
        "boton": Button,
        "multiselect": Multiselect,
    },
    data() {
        return {
            isLoading: false,
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            errores: [],
            arrConsecutivos: [],
            consecutivo: '',
            fechaInicial: '',
            fechaFinal: '',
            arrRetenciones: [],
            retencion: [],
            listadoGeneral: [],
            listadoDetallada: [],
        };
    },
    computed: {
        totalListadoGeneral() {
            return this.listadoGeneral.reduce((sum, item) => sum + Number(item.valor_total || 0), 0);
        },

        totalListadoDetallado() {
            return this.listadoDetallada.reduce((sum, item) => sum + Number(item.valor || 0), 0);
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;

        const ahora = new Date();
        const anio = ahora.getFullYear();
        const mes = String(ahora.getMonth() + 1).padStart(2, '0');
        const dia = String(ahora.getDate()).padStart(2, '0');

        this.fechaFinal = `${anio}-${mes}-${dia}`;
        this.fechaInicial = `${anio}-01-01`;

        if (intPageVal == 2) {
            this.getRetenciones();
            
            const retencionId = this.$refs.intConsecutivo.value;
            if (retencionId != "") {
                this.getRetencionById(retencionId);
            }
        } 
    },
    methods: {
        async getRetenciones()
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Informes/InformeRetenciones/getRetenciones");
                const objData = await response.data;
                this.arrRetenciones = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando retenciones:", error);
                Swal.fire("info", "Error al cargar retenciones", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataGeneral()
        {
            if (this.fechaInicial == "" || this.fechaFinal == ""){
                Swal.fire("info", "Los campos de fecha inicial y final son obligatorios", "info");
                return false;
            }
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Informes/InformeRetenciones/getDataGeneral", {
                    fecha_inicial: this.fechaInicial,
                    fecha_final: this.fechaFinal
                });
                const objData = await response.data;
                this.listadoGeneral = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando informe general:", error);
                Swal.fire("info", "Error al cargar informe general", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataDetallada()
        {
            if (this.fechaInicial == "" || this.fechaFinal == ""){
                Swal.fire("info", "Los campos de fecha inicial y final son obligatorios", "info");
                return false;
            }

            if (this.retencion.length == 0) {
                Swal.fire("info", "Debes seleccionar una retención para generar el informe", "info");
                return false;
            }

            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Informes/InformeRetenciones/getDataDetallada", {
                    fecha_inicial: this.fechaInicial,
                    fecha_final: this.fechaFinal,
                    retencion: this.retencion
                });
                const objData = await response.data;
                this.listadoDetallada = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando informe detallada:", error);
                Swal.fire("info", "Error al cargar informe detallada", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getRetencionById(retencionId) {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Informes/InformeRetenciones/getRetencionById", {
                    retencion_id: retencionId
                });
                const objData = await response.data;
                this.retencion = objData;
                this.getDataDetallada();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando retencion:", error);
            } finally {
                this.isLoading = false;
            }
        },

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excelGeneral"){
                urlExport = base_url+"/Tesoreria/Informes/InformeRetenciones/excelGeneral";
            }else if(type=="excelDetallado"){
                urlExport = base_url+"/Tesoreria/Informes/InformeRetenciones/excelDetallado"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            if(type=="excelGeneral"){
                let filtros = {
                    "fecha_inicial": this.fechaInicial,
                    "fecha_final": this.fechaFinal,
                };

                addField("filtros",JSON.stringify(filtros));
                addField("data",JSON.stringify(this.listadoGeneral));    
            }else if(type=="excelDetallado"){
                let filtros = {
                    "fecha_inicial": this.fechaInicial,
                    "fecha_final": this.fechaFinal,
                    "retencion": this.retencion.nombre
                };

                addField("filtros",JSON.stringify(filtros));
                addField("data",JSON.stringify(this.listadoDetallada));    
            }

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /* MÉTODOS GENERALES*/

        formatInputNumber(conFormato, sinFormato) {
            // Obtener valor usando ruta de propiedad
            const getValue = (obj, path) => {
                return path.split('.').reduce((current, prop) => current[prop], obj);
            };
            
            // Establecer valor usando ruta de propiedad
            const setValue = (obj, path, value) => {
                const parts = path.split('.');
                let current = obj;
                for (let i = 0; i < parts.length - 1; i++) {
                    current = current[parts[i]];
                }
                current[parts[parts.length - 1]] = value;
            };

            // Partir del valor sin formato para evitar acumular símbolos
            let valor = getValue(this, conFormato);
            valor = valor.replace(/[^0-9.]/g, "");
            
            const formateado = formatNumber(valor);
            setValue(this, conFormato, formateado);
            setValue(this, sinFormato, valor);
        },

        redireccionVer(id) {
            window.open(base_url + '/tesoreria/informes/retenciones/detallado/' + id);
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },
    },
});

const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");
