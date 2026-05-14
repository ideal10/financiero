import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";

const { reactive } = window.Vue;

const app = ({
    components: {
        "boton": Button,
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
            consecutivo: ''
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            //Funcion buscar
        } else if (intPageVal == 2) {
            //Funcion visualizar
        } else {
            //Funcion crear
        }
    },
    methods: {
        exportData(tipo) {
            console.warn("exportData", tipo, "— implementar");
        },
        save() {
            console.warn("save() — implementar");
        },
        update() {
            console.warn("update() — implementar");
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
