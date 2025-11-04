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
            inputFile: '',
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

        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append("data_usuarios", JSON.stringify(this.arrListadoUsuarios));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/OrdenEntregaRuta/save",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    
                    setTimeout(function(){
                        vue.getListadoRutas();
                    },1500);
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },

        async descargarPlantilla() {
            if (this.intRutaId == "") {
                Swal.fire("Error","Ruta no seleccionada","error");
                return false;
            }
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            urlExport = base_url+"/ServiciosPublicos/Procesos/OrdenEntregaRuta/excelPlantilla";
            form.action=urlExport;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("ruta_id",this.intRutaId);
            addField("ruta_nombre",this.txtRutaNombre);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        capturarPlantilla(event){
            this.inputFile = "";
            this.inputFile = event.target.files;
        },       

        async carguePlantilla() {
            if (this.intRutaId == "") {
                Swal.fire("Error","Ruta no seleccionada","error");
                return false;
            }

            const vue = this;
            let inputFile = this.inputFile;

            if(inputFile.length == 0){
                Swal.fire("Error","Debe subir la plantilla.","error");
                return false;
            }

            let file = inputFile[0];
            let extension = file.name.split(".")[1];

            if(extension != "xlsx"){
                Swal.fire("Error","El archivo es incorrecto; por favor, utiliza nuestra plantilla.","error");
                return false;
            }

            let formData = new FormData();
            formData.append("file",file);

            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/OrdenEntregaRuta/carguePlantilla",{method:"POST",body:formData});
            const objData = await response.json();

            if (objData.status) {
                Swal.fire("Guardado",objData.msg,"success");
                    
                setTimeout(function(){
                    vue.getListadoRutas();
                },1500);
            } else {
                Swal.fire(objData.msg, "", "warning");
            }

            this.inputFile = "";
            document.getElementById('inputFileElementId').value = "";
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