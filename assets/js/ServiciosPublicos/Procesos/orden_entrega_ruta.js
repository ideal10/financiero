import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "boton": Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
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
            selectTab: 1,
            intRutaId: '',
            txtRutaNombre: '',
            isModalRutas: false,
            arrRutas: [], arrRutasCopy: [],
            txtSearchRuta: '',
            arrListadoUsuarios: [],
            /* Vista */
            /* Buscar */
        }
    },
    mounted() {
        this.getDataCrear();
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getDataCrear() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/OrdenEntregaRuta/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.arrRutas = this.arrRutasCopy = objData.rutas;
            this.isLoading = false;
        },

         async searchModal(type) {
            if (type == 'ruta') {
                this.arrRutas = filterArray(this.arrRutasCopy, this.txtSearchRuta);
            }
        },

        async selectItem(type, data) {
            if (type == 'ruta') {
                this.txtRutaNombre = data.nombre;
                this.intRutaId = data.id;
                this.isModalRutas = false;
                this.arrRutas = this.arrRutasCopy;
                this.txtSearchRuta = "";
            }
        },

        async getListadoRutas() {
            if (this.intRutaId == "") {
                Swal.fire("Error","Ruta no seleccionada","error");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("ruta_id", this.intRutaId);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/OrdenEntregaRuta/getUsuariosRuta",{method:"POST", body:formData});
            const objData = await response.json();
            this.arrListadoUsuarios = objData.listado_usuarios;
            this.isLoading = false;
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");