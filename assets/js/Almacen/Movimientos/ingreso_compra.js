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
            fechaIngreso: '',
            vigencias: [
                { codigo: vigenciaActual, name: `Año ${vigenciaActual}` },
                { codigo: vigenciaActual - 1, name: `Año ${vigenciaActual - 1}` }
            ],
            intSelectVigenciaRp: '',
            intRp: '',
            txtObjetoRp: '',
            txtDocTercero: '',
            txtNomTercero: '',
            txtNombreArea: '',
            intCodArea: '',
            intValorRp: '0',
            intSaldoRp: '0',
            txtObservaciones: '',
            intCodArticulo: '',
            txtNomArticulo: '',
            txtUnidadArticulo: '',
            txtMarca: '',
            txtModelo: '',
            txtSerie: '',
            selectArrBodega: [],
            intValorUnitario: '0',
            intFormatValorUnitario: '0',
            intCantidad: '0',
            intValorSubTotal: '0',
            arrBodegas: [],
            arrDetalle: [],
            floatTotalDet: '0',
            //Modal rp
            isModalRpRadicados: false,
            intSearchRp: '',
            txtTercero: '',
            arrRps: [],
            // Modal articulo
            isModalArticulos: false,
            txtSearchArticulo: '',
            arrArticulos: [],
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
            const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/getInitialData",{method:"POST"});
            const objData = await response.json();
            this.arrBodegas = objData.bodegas;
            this.isLoading = false;
        },  

        async showModal(type) {
            if (type == 'rp') {
                if (this.intSelectVigenciaRp == "") {
                    Swal.fire("Atención!","Debe seleccionar la vigencia del RP","warning");
                    return false;
                }

                await this.getRegistroPresupuestales();
                this.isModalRpRadicados = true;
            } else if (type == 'articulo') {
                await this.getArticulos();
                this.isModalArticulos = true;
            }
        },

        async getRegistroPresupuestales(intPagina=1 ) {
            this.paginaActual = intPagina;
            const formData = new FormData();
            formData.append("vig_rp", this.intSelectVigenciaRp);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            formData.append("search_rp", this.intSearchRp);
            formData.append("search_tercero", this.txtTercero);
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/getRp",{method:"POST", body:formData});
            const objData = await response.json();
            this.arrRps = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async getArticulos(intPagina=1) {
            const formData = new FormData();
            this.paginaActual = intPagina;
            formData.append("search_articulo", this.txtSearchArticulo);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/getArticulos",{method:"POST", body:formData});
            const objData = await response.json();
            this.arrArticulos = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async selectItem(data, type) {
            if (type == "rp") {
                this.intRp = data.consvigencia;
                this.txtObjetoRp = data.detalle;
                this.intValorRp = data.valor;
                this.txtDocTercero = data.tercero;
                this.txtNomTercero = data.nombre_tercero;
                const formData = new FormData();
                formData.append("vig_rp", this.intSelectVigenciaRp);
                formData.append("cod_rp", data.consvigencia);
                formData.append("id_dc", data.id);
                const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/selectRp",{method:"POST", body:formData});
                const objData = await response.json();
                this.intCodArea = objData.area.cod_area;
                this.txtNombreArea = objData.area.nombre_area;
                this.intSaldoRp = objData.saldo;
                this.isModalRpRadicados = false;
            } else if (type == "articulo") {
                this.intCodArticulo = data.cod_art;
                this.txtNomArticulo = data.nombre;
                this.txtUnidadArticulo = data.nombre_unidad;
                this.isModalArticulos = false;
            } else if (type == "cod_articulo") {
                const formData = new FormData();
                formData.append("cod_art", this.intCodArticulo);
                const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/selectArticulo",{method:"POST", body:formData});
                const objData = await response.json();

                if (objData.status) {
                    this.txtNomArticulo = objData.articulo.nombre;
                    this.txtUnidadArticulo = objData.articulo.nombre_unidad;
                } else {
                    this.intCodArticulo = this.txtNomArticulo = this.txtUnidadArticulo = "";
                    Swal.fire(objData.msg,"","warning");
                }
            }
        },

        calcularSubTotal() {
            let valorUnitario = parseFloat(this.intValorUnitario);
            let cantidad = parseInt(this.intCantidad);

            if(valorUnitario <= 0 || cantidad <= 0) {
                return false;
            }

            this.intValorSubTotal = (valorUnitario * cantidad).toFixed(2);
        },

        agregarArticulo() {
            if (this.intCodArticulo == "" || this.txtNomArticulo == "") {
                Swal.fire("Atención!","Debes seleccionar un articulo","warning");
                return false;
            }

            if (this.selectArrBodega == "") {
                Swal.fire("Atención!","Debes seleccionar una bodega","warning");
                return false;
            }

            if (this.intValorUnitario == 0 || this.intValorUnitario == "" || this.intCantidad == 0 || this.intCantidad == "" || this.intValorSubTotal == 0 || this.intValorSubTotal == "") {
                Swal.fire("Atención!","Los valores unitario, cantidad y subtotal no pueden estar vacios","warning");
                return false;
            }

            this.arrDetalle.push({
                "cod_articulo": this.intCodArticulo,
                "nom_articulo": this.txtNomArticulo,
                "marca": this.txtMarca,
                "modelo": this.txtModelo,
                "serie": this.txtSerie,
                "cod_bodega": this.selectArrBodega.id,
                "nom_bodega": this.selectArrBodega.nombre,
                "valor_unitario": this.intValorUnitario,
                "cantidad": this.intCantidad,
                "valor_sub_total": this.intValorSubTotal
            });

            this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valor_sub_total), 0);
            this.floatTotalDet = this.floatTotalDet.toFixed(2);

            this.intCodArticulo = this.txtNomArticulo = this.txtUnidadArticulo = this.txtMarca = this.txtModelo = this.txtSerie = "";
            this.intValorUnitario = this.intFormatValorUnitario = this.intCantidad = this.intValorSubTotal = "0";
        },

        eliminarDetalle(index) {
            this.arrDetalle.splice(index, 1);
            this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalDet = this.floatTotalDet.toFixed(2);
        },

        async save() {
            if (this.fechaIngreso == "" || this.intSelectVigenciaRp == "" || this.intRp == "") {
                Swal.fire("Atención!","La fecha de ingreso y los datos del Registro Presupuestal son obligatorios","warning");
                return false;
            }

            if (this.txtObservaciones == "") {
                Swal.fire("Atención!","El colocar una observación es obligatorio","warning");
                return false;
            } 

            if (this.arrDetalle.length == 0) {
                Swal.fire("Atención!","Agregar al menos un articulo es obligatorio","warning");
                return false;
            }

            if (this.floatTotalDet > this.intSaldoRp) {
                Swal.fire("Atención!","El total de articulos es mayor al saldo del RP seleccionado","warning");
                return false;
            }

            const result = await mostrarConfirmacion("guardar", "guardar");
        
            if (result.isConfirmed) {
                try {
                    this.isLoading = true;
                    const formData = new FormData();
                    formData.append("fecha", this.fechaIngreso);
                    formData.append("vigencia_rp", this.intSelectVigenciaRp);
                    formData.append("rp", this.intRp);
                    formData.append("valor_total", this.floatTotalDet);
                    formData.append("observaciones", this.txtObservaciones);
                    formData.append("area", this.intCodArea);
                    formData.append("tercero", this.txtDocTercero);
                    formData.append("items", JSON.stringify(this.arrDetalle));

                    const response = await fetch(base_url+"/Almacen/Movimientos/IngresoCompra/saveIngresoCompra",{method:"POST",body:formData});
                    const objData = await response.json();

                    Swal.fire(objData.msg, "", objData.status ? "success" : "warning");
                } catch (error) {
                    Swal.fire("Error al procesar la solicitud", "", "error");
                } finally {
                    this.isLoading = false;
                }
            }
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

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})