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
            dataReporte: [],
            fechaInicial: '',
            fechaFinal: '',
            searchTercero: '',
            estadoLegalizacion: ''
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            //Funcion buscar
            const ahora = new Date();
            const anio = ahora.getFullYear();
            const mes = String(ahora.getMonth() + 1).padStart(2, '0');
            const dia = String(ahora.getDate()).padStart(2, '0');

            this.fechaFinal = `${anio}-${mes}-${dia}`;
            this.fechaInicial = `${anio}-01-01`;

        } else if (intPageVal == 2) {
            //Funcion visualizar
        } else {
            //Funcion crear
        }
    },
    methods: {
        async getDataReporte()
        {
            if (this.fechaInicial == "" || this.fechaFinal == ""){
                Swal.fire("info", "Los campos de fecha inicial y final son obligatorios", "info");
                return false;
            }

            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Informes/ReporteLegalizaciones/generaReporte", {
                    fecha_inicial: this.fechaInicial,
                    fecha_final: this.fechaFinal,
                    search_tercero: this.searchTercero,
                    estado_legalizacion: this.estadoLegalizacion
                });
                const objData = await response.data;
                this.dataReporte = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando reporte legalizaciones:", error);
                Swal.fire("info", "Error al cargar reporte legalizaciones", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Tesoreria/Informes/ReporteLegalizaciones/excel";
            }else if(type=="pdf"){
                // urlExport = base_url+"/Tesoreria/Informes/InformeRetenciones/excelDetallado"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            if(type=="excel"){
                let filtros = {
                    "fecha_inicial": this.fechaInicial,
                    "fecha_final": this.fechaFinal,
                };

                addField("filtros",JSON.stringify(filtros));
                addField("data",JSON.stringify(this.dataReporte));    
            }else if(type=="pdf"){
                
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
            window.location.href = base_url + '' + id;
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
