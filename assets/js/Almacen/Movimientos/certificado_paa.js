import { viewFormatNumber, formatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components: {
        "app-button": Button,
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
            /* Visualizar */
            fecha: '',
            codigoPaa: '',
            objeto: '',
            valorVigenciaPaa: '',
            valorVigenciaPaaFormat: '',
            valor: '',
            valorFormat: '',
            arrProductos: [],

            /* Buscar */
            certificadosList: [],
            searchCertificado: '',
            searchPaa: '',
            searchEstado: '',

            id: '',
            codigo: '',
            estado: '',
            vigencia: '',
            informacion: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataBuscar();
        }else if(intPageVal == 2){
            this.getDataVer();
        }
    },
    methods: {
        async getDataBuscar(intPagina=1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const formData = new FormData();
                formData.append("search_certificado", this.searchCertificado);
                formData.append("search_paa", this.searchPaa);
                formData.append("search_estado", this.searchEstado);
                formData.append("limite_pagina", this.selectPorPagina);
                formData.append("pagina_actual", this.paginaActual);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getCertificados",{method:"POST", body:formData});
                const objData = await response.json();
                this.certificadosList = objData.data;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                console.error("Error cargando certificados:", error);
                alert("Error al cargar certificados");
            } finally {
                this.isLoading = false;
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/almacen/movimientos/certificado-paa/ver/'+id;
        },

        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.id = this.$refs.intConsecutivo.value;

            try {
                this.isLoading = true;
                let formData = new FormData();
                formData.append("id", this.id);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getDataVisualizar",{method:"POST", body:formData});
                const objData = await response.json();
                this.codigo = objData.data_cab.codigo;
                this.fecha = objData.data_cab.fecha;
                this.codigoPaa = objData.data_cab.codigo_paa;
                this.objeto = objData.data_cab.descripcion;
                this.estado = objData.data_cab.estado;
                this.vigencia = objData.data_cab.vigencia;
                this.informacion = objData.data_cab.informacion;
                this.valor = objData.data_cab.valor_solicitado;
                this.valorFormat = formatNumber(objData.data_cab.valor_solicitado);
                this.valorVigenciaPaa = objData.data_cab.valor_paa;
                this.valorVigenciaPaaFormat = formatNumber(objData.data_cab.valor_paa);
                this.arrProductos = objData.data_det;

            } catch (error) {
                console.error("Error visualizar de certificado:", error);
                alert("Error al cargar visualizar de certificado");
            } finally {
                this.isLoading = false;
            }
        },

        async exportarPdf() {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            urlExport = base_url+"/Almacen/Movimientos/CertificadoPaa/pdf"

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("id",this.id);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        async update() {
            const result = await mostrarConfirmacion("actualizar", "actualizar");
            if (result.isConfirmed) {
                await this.enviar("update", { id: this.id, fecha: this.fecha });
            }
        },

        async anularCertificado() {
            const result = await mostrarConfirmacion("anular", "anular");
            if (result.isConfirmed) {
                await this.enviar("anularCertificado", { id: this.id });
            }
        },

        /** Guarda y recarga, para que los botones muestren lo que el certificado todavía permite. */
        async enviar(metodo, datos) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/"+metodo,{method:"POST", body:formData});
            const objData = await response.json();
            if (!objData.status) {
                Swal.fire("Error",objData.msg,"error");
                return;
            }
            await Swal.fire({icon:"success", title:"Guardado", text:objData.msg, timer:1500});
            this.redireccionVer(this.id);
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");