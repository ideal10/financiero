const URL = "transporte/controllers/ReciboImpuestoController.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            tabs: '1',
            /* Datos Basicos */
            fecha: new Date().toISOString().split("T")[0],
            liquidacion_id: '',
            placa: '',
            propietarioDocument: '',
            propietarioName: '',
            valorLiquidacion: 0,
            medioPago: 'banco',
            cuentaBancaria: '',
            cuentaContable: '',
            cuentaBancariaName: '',
            detalleRecaudo: '',
            /* Modal Liquidaciones */
            modalLiquidacion: false,
            arrLiquidaciones: [],
            txtSearchLiquidacion: '',
            /* Modal Cuentas Bancarias */

            /* Paginación */
            arrBotones:[],
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDataSearch();
        }else if(this.intPageVal == 3){
            this.getDataEdit();
        }
    },
    methods: {
        async getDataCreate() {
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
        },

        async getDataSearch(paginaActual=1) {
            this.paginaActual = paginaActual;
            let formData = new FormData();
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
        },

        async getDataEdit() {
            this.id = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action", "getDataEdit");
            formData.append("id", this.id);
            this.isLoading = true;
            this.getDataCreate();
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
        },

        async getLiquidaciones(paginaActual = 1) {
            this.paginaActual = paginaActual;
            let formData = new FormData();
            formData.append("action", "getDataLiquidaciones");
            formData.append("txt_search", this.txtSearchLiquidacion);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLiquidaciones = objData.liquidaciones;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async deployModal(opcion, item) {
            if (opcion == "Liquidaciones") {
                await this.getLiquidaciones();
                this.modalLiquidacion = true;
            }
        },

        fillForm(option, item) {
            if (option == "Liquidaciones") {
                this.liquidacion_id = item.id;
                this.placa = item.placa;
                this.propietarioDocument = item.propietario;
                this.propietarioName = item.nombre;
                this.valorLiquidacion = item.total_pago;
                this.txtSearchLiquidacion = "";
                this.selectPorPagina = 25;
                this.paginaActual = 1;
                this.modalLiquidacion = false;
            }
        },

        async arrayFilter(option) {
            search = this.liquidacion_id.toLowerCase();
            await this.getTerceros(search);
            if (this.arrTerceros.length == 0 || this.arrTerceros.length > 1) {
                Swal.fire("Atención!","Documento de propietario no encontrado","warning");
                this.propietarioDocument = this.propietarioName = "";
                return false;
            }
            
            this.fillForm("tercero", this.arrTerceros[0]);
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        /* Formatos */
        formatFecha: function(fecha) {
            // Separar la fecha en componentes
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                throw new Error('Formato de fecha inválido. Use Y-m-d.');
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];
        
            // Retornar la fecha en el formato deseado
            return `${day}/${month}/${year}`;
        },

        viewFormatNumber: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
        },

    },
    computed:{

    }
})
