var app = new Vue({
    el:"#myapp",
    data() {
        const vigenciaActual = new Date().getFullYear();
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            /* Crear */
            fechaRev: '',
            numeroFactura: '',
            codigoUsuario: '',
            nombreCliente: '',
            documentoCliente: '',
            estrato: '',
            motivo: '',
            arrItems: [], arrItemsCopy: [],
            floatTotalItems: '0',
            /* Buscar */
            txtSearch: '',
            arrData: [],
            /* Vista */
            intConsecutivo: 0,
            arrConsecutivos: [],
            /* Buscar */
            arrData: [], arrDataCopy: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getView();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getInitialData();
        }
    },
    methods: {
    /* --------------------------
        MÉTODOS PARA CREAR
    --------------------------- */
        async getInitialData() {  
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/getInitialData",{method:"POST"});
            const objData = await response.json();
            this.arrNovedades = this.arrNovedadesCopy = objData.novedades;
            this.isLoading = false;
        },  

        async validaFecha() {
            if (this.fechaRev == "") {
                return false;
            }
            const formData = new FormData();
            formData.append("fecha_reversion", this.fechaRev);
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/validaFecha",{method:"POST",body:formData});
            const objData = await response.json();
            if (!objData.status) {
                this.fechaRev = "";
                Swal.fire(objData.msg, "", "warning");
            }
        },

        async getFactura() {
            if (this.numeroFactura == "") {
                return false;
            }
            const formData = new FormData();
            formData.append("numero_factura", this.numeroFactura);
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/factura",{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.status) {
                this.codigoUsuario = objData.data.cod_usuario;
                this.estrato = objData.data.descripcion;
                this.nombreCliente = objData.data.nombre_cliente;
                this.documentoCliente = objData.data.documento_cliente;
                this.arrItems = objData.conceptos.map(item => ({
                    ...item,
                    cargo_fijo_formato: formatNumber(item.cargo_fijo),
                    consumo_formato: formatNumber(item.consumo),
                    subsidio_cargo_fijo_formato: formatNumber(item.subsidio_cargo_fijo),
                    subsidio_consumo_formato: formatNumber(item.subsidio_consumo),
                    contribucion_formato: formatNumber(item.contribucion),
                    acuerdo_pago_formato: formatNumber(item.acuerdo_pago),
                    otros_cobros_formato: formatNumber(item.otros_cobros),
                    interes_mora_formato: formatNumber(item.interes_mora)
                }));
                this.arrItemsCopy = this.arrItems;
                this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.total_valor_servicio), 0);
                this.floatTotalItems = this.floatTotalItems.toFixed(2);
            } else {
                this.numeroFactura = this.codigoUsuario = this.estrato = this.nombreCliente = this.documentoCliente = "";
                this.arrItems = [];
                Swal.fire(objData.msg, "", "warning");
            }
        },

        cambioValores(index) {
            const item = this.arrItems[index];
            // Suma los conceptos (ajusta los nombres según tu estructura)
            const total = 
                parseFloat(item.cargo_fijo || 0) +
                parseFloat(item.consumo || 0) -
                parseFloat(item.subsidio_cargo_fijo || 0) -
                parseFloat(item.subsidio_consumo || 0) +
                parseFloat(item.contribucion || 0) +
                parseFloat(item.acuerdo_pago || 0) +
                parseFloat(item.otros_cobros || 0) +
                parseFloat(item.interes_mora || 0);

                this.arrItems[index].total_valor_servicio = total.toFixed(2);
                this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.total_valor_servicio || 0), 0).toFixed(2);
        },

        async save() {
            if (this.fechaRev == "" || this.numeroFactura == "" || this.motivo == "") {
                Swal.fire("Atención!","Todos los campos con el simbolo (*) son obligatorios!","warning");
                return false;
            }

            if (this.arrItems.length == 0) {
                Swal.fire("Atención!","No se puede guardar si no hay ningún concepto en el detalle del servicio","warning");
                return false;
            }

            const result = await mostrarConfirmacion("guardar", "guardar");
            if (result.isConfirmed) {  
                this.isLoading = true;
                const formData = new FormData();
                formData.append("fecha_reversion", this.fechaRev);
                formData.append("numero_factura", this.numeroFactura);
                formData.append("cod_usuario", this.codigoUsuario);
                formData.append("nombre_cliente", this.nombreCliente);
                formData.append("documento_cliente", this.documentoCliente);
                formData.append("motivo", this.motivo);
                formData.append("items", JSON.stringify(this.arrItems));
                formData.append("items_contabilidad", JSON.stringify(this.arrItemsCopy));

                const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/saveReversaFactura",{method:"POST",body:formData});
                const objData = await response.json();
                
                this.isLoading = false;
                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");

                if (objData.status) {
                    setTimeout(function(){
                        window.location.href=base_url+'/servicios-publicos/herramientas/reversa-factura/buscar/';
                    },1500);
                }
            }
        },

        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getSearch(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search_text", this.txtSearch);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/getDataSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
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

        formatInputNumberArray(index, conFormato, sinFormato) {
            this.arrItems[index][conFormato] = formatNumber(this.arrItems[index][conFormato]);
            this.arrItems[index][sinFormato] = this.arrItems[index][conFormato].replace(/[^0-9.]/g, "");
        },
    },
})