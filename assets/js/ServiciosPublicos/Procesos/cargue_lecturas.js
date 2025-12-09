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
            intRutaId: '',
            arrRutas: [],
            arrUsuarios: [],
            /* Buscar */
            arrPeriodos: [],
            selectPeriodo: '',
            arrLecturas: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataBuscar();
        }else if(intPageVal == 2){
        }else{
            this.getDataCrear();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getDataCrear() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.arrRutas = objData.rutas;
            this.isLoading = false;
        },

        async generaRuta() {
            if (this.intRutaId == "") {
                Swal.fire("Error","Ruta no seleccionada","error");
                return false;
            }
            this.isLoading = true;
            const formData = new FormData();
            formData.append("ruta_id", this.intRutaId);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/generaRuta",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrUsuarios = objData.usuarios;
            this.isLoading = false;
        },

        async calculaConsumo(index) {
            if (this.arrUsuarios[index].lectura_actual < 0) {
                Swal.fire("Error","El campo de lectura actual no puede ser menor a cero","warning");
                this.arrUsuarios[index].lectura_actual = 0;
                return false;
            }

            let consumo = 0;

            if (this.arrUsuarios[index].lectura_actual >= this.arrUsuarios[index].lectura_anterior) {
                consumo = parseInt(this.arrUsuarios[index].lectura_actual) - parseInt(this.arrUsuarios[index].lectura_anterior);
            } else {
                consumo = this.arrUsuarios[index].lectura_actual;
            }

            if (consumo < 0) {
                Swal.fire("Error","El campo de consumo no puede ser menor a cero","warning");
                return false;
            }

            this.arrUsuarios[index].consumo_actual = consumo;
        },

        async validaConsumo(index) {
            if (this.arrUsuarios[index].consumo_actual < 0) {
                Swal.fire("Error","El campo de consumo no puede ser menor a cero","warning");
                this.arrUsuarios[index].consumo_actual = 0;
                return false;
            }
        },

        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append("data_usuarios", JSON.stringify(this.arrUsuarios));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/save",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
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

            if (this.arrUsuarios.length == 0) {
                Swal.fire("Error","Ruta no generada","error");
                return false;
            }

            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            urlExport = base_url+"/ServiciosPublicos/Procesos/CargueLecturas/excelPlantilla";
            form.action=urlExport;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("ruta_id",this.intRutaId);
            addField("data_usuarios", JSON.stringify(this.arrUsuarios));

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

            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/carguePlantilla",{method:"POST",body:formData});
            const objData = await response.json();

            if (objData.status) {
                Swal.fire("Guardado",objData.msg,"success");
                    
                setTimeout(function(){
                    vue.generaRuta();
                },1500);
            } else {
                Swal.fire(objData.msg, "", "warning");
            }

            this.inputFile = "";
            document.getElementById('inputFileElementId').value = "";
        },

        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getDataBuscar() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/getDataBuscar",{method:"POST"});
            const objData = await response.json();
            this.arrPeriodos = objData.periodos_liquidados;
            this.arrRutas = objData.rutas;
            this.isLoading = false;
        },

        async getLecturas() {
            if (this.intRutaId == "" || this.selectPeriodo == "") {
                Swal.fire("Error","Los campos de periodo liquidado y ruta son obligatorios","error");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("periodo_id", this.selectPeriodo.numero_corte);
            formData.append("ruta_id", this.intRutaId);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/CargueLecturas/getLecturas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLecturas = objData.lecturas;
            this.isLoading = false;
        },

        async exportData(type) {
            if (this.arrLecturas.length == 0) {
                return false;
            }

            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/CargueLecturas/excelBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            let nombrePeriodo = this.selectPeriodo.mes_inicial + " " + this.selectPeriodo.vigencia_inicial + " - " + this.selectPeriodo.mes_final + " " + this.selectPeriodo.vigencia_final;
            addField("periodo",nombrePeriodo);
            addField("data_lecturas",JSON.stringify(this.arrLecturas));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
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