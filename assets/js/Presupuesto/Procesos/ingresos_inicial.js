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
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            
        }else if(intPageVal == 2){
            
        }else{
            
        }
    },

    methods: {
        
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");