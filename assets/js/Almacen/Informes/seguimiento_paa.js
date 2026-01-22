import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "app-button": Button,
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
            
            vigencias: [],
            vigencia: '',
            dataPaa: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataBuscar();
        }else if(intPageVal == 2){
            // this.getDataVer();
        }else{
            // this.getDataCrear();
        }
    },
    methods: {
        async getDataBuscar() {
            try {
                this.isLoading = true;
                const formData = new FormData();
                const response = await fetch(base_url+"/Almacen/Informes/SeguimientoPaa/getDataVigencias",{method:"POST", body:formData});
                const objData = await response.json();
                this.vigencias = objData.vigencias;
            } catch (error) {
                console.error("Error cargando vigencias:", error);
                alert("Error al cargar vigencias");
            } finally {
                this.isLoading = false;
            }
        },

        async getInformeSeguimiento() {
            if (this.vigencia == "") {
                Swal.fire("Error","El campo vigencia es obligatorio","error");
                return false;
            }
            try {
                this.isLoading = true;
                const formData = new FormData();
                formData.append("vigencia", this.vigencia);
                const response = await fetch(base_url+"/Almacen/Informes/SeguimientoPaa/getSeguimientoPaa",{method:"POST", body:formData});
                const objData = await response.json();
                this.dataPaa = objData.data;
            } catch (error) {
                console.error("Error cargando seguimiento plan anual de adquisiciones:", error);
                alert("Error al cargar seguimiento plan anual de adquisiciones");
            } finally {
                this.isLoading = false;
            }
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Almacen/Informes/SeguimientoPaa/excel"
            }else if(type=="pdf"){
                urlExport = base_url+"/Almacen/Informes/SeguimientoPaa/pdf"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data_paa",JSON.stringify(this.dataPaa));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        getBotones(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        nextItem:function(type){
            let id = this.id;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");