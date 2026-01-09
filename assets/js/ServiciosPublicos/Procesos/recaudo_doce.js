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
            fechaRecaudo: '',
            numeroFactura: '',
            codigoUsuario: '',
            valorPago: '0',
            nombreUsuario: '',
            direccionUsuario: '',
            medioPago: '',
            banco: '',
            arrBancos: [],
            conceptoPago: '',
            /* Vista */
           
            /* Buscar */
           
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            // this.getDataBuscar();
        }else if(intPageVal == 2){
            // this.getDataVer();
        }else{
            this.getDataCrear();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        getDataCrear: async function() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.arrBancos = objData.bancos;
            this.isLoading = false;
        },

        getDataFactura: async function() {
            if (this.numeroFactura == "") {
                return false;
            }
            // this.isLoading = true;
            let formData = new FormData();
            formData.append("numero_factura", this.numeroFactura);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoDoce/getDataFactura",{method:"POST", body:formData});
            const objData = await response.json();
            
            if (objData.status) {

            } else {
                Swal.fire("Error",objData.msg,"error");
            }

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

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/excelBuscar"
            }else if(type=="pdf"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/pdfVer"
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
                addField("data_anticipos",JSON.stringify(this.arrDataSearch));
            }else if(type=="pdf"){
                const data = {
                    consecutivo: this.intCodigo,
                    fecha_recaudo: this.txtFechaRecaudo,
                    codigo_usuario: this.txtCodigoUsuario,
                    documento_tercero: this.txtDocumentoTercero,
                    nombre_tercero: this.txtNombreTercero,
                    direccion: this.txtDireccion,
                    total_abono: parseFloat(this.floatTotalAbonar),
                    medio_pago: this.selectMedioPago,
                    banco: this.selectBanco,
                    descripcion: this.txtDescripcion
                };

                addField("data",JSON.stringify(data));
            }
            

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");