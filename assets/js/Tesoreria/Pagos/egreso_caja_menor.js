import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
const app = ({
    components:{
         "boton": Button
    },
    data() {
        return {
            // Modales
            isModalCrearAcuerdo:false,
            isModalEditarAcuerdo:false,

            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            txtDetalleAcuerdo:'',
            txtNumeroAcuerdo: '',
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            arrConsecutivos:[],
            intConsecutivo:0,
            objAcuerdo:{
                id_acuerdo:"",
                fecha:"",
                detalle_acuerdo:"",
                consecutivo:"",
                valor:0
            },
            
            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroNumeroAcuerdo:'',
            filtroDetalleAcuerdo:'',
            strEstado:"",
            arrEstados:[],

  

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],
            strBuscar:"",
        }
    },
    mounted() {
      
       

    },
    methods: {


       
 
    },
    computed: {
    
    }
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");