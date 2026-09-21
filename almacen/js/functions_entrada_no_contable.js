const URL = "almacen/controllers/EntradaNoContableController.php";
const URLPDF = "almacen/controllers/EntradaNoContableExportController.php";
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,

            /* Paginacion */
            arrBotones:[],
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,

            /* Crear */

            // Cabecera
            fecha: '',
            selectVigencia: '',
            arrVigencias: [],
            txtObservaciones: '',
            // Rp
            intRp: '',
            textObjetoRp: '',
            floatValorRp: '',
            floatSaldoRp: '',
            urlSecop: '',
            //Articulo
            intCodArticulo: '',
            txtNombreArticulo: '',
            txtUnidad: '',
            txtMarca: '',
            txtModelo: '',
            txtSerie: '',
            selectBodega: '',
            arrBodegas: [],
            intCantidad: 0,
            txtValorUnitario: '',
            txtValorUnitarioFormat: '',
            floatValorSubTotal: 0,
            // Detalle
            arrDetalle: [],
            floatTotalDet: 0,
            
            /* Modal RP */
            modalRps: false,
            txtSearchRp: '',
            arrRps: [], arrRpsFilter: [],   

            /* Modal Articulos */
            modalArticulos: false,
            txtSearchArticulo: '',
            arrArticulos: [],

            /* Visualizar */
            arrViewCab: [],
            arrViewDet: [],
            arrConsecutivos: [],

            /* Buscar */
            txtSearch: '',
            txtFechaIni: '',
            txtFechaFin: '',
            arrDataSearch: [],
        }
    },
    mounted() {        
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDataSearch();
        }else if(this.intPageVal == 3){
            this.getDataView();
        }
    },
    methods: {
        async getDataCreate() {
            const date = new Date();
            this.arrVigencias[0] = date.getFullYear()-1;
            this.arrVigencias[1] = date.getFullYear();
            this.selectVigencia = new Date().getFullYear();
            this.isLoading = true;
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            formData.append("vigencia", this.selectVigencia);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            await this.getDataArticulos();
            this.arrRps = this.arrRpsFilter = objData.rps;
            this.arrBodegas = objData.bodegas;
            this.isLoading = false;
        },

        async getRpsByVigencia() {
            this.isLoading = true;
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            formData.append("vigencia", this.selectVigencia);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrRps = this.arrRpsFilter = objData.rps;
            this.isLoading = false;
        },

        async getDataArticulos(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("action", "getDataArticulos");
            formData.append("txt_search", this.txtSearchArticulo);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrArticulos = objData.articulos;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        arrFilter(option) {
            let search = "";

            if(option == "Rp") {
                search = this.txtSearchRp.toLowerCase();
                this.arrRps = [...this.arrRpsFilter.filter(e=>e.idrp.toLowerCase().includes(search) || e.objeto.toLowerCase().includes(search))];
            }
        },

        async fillDataFromModal(option, items) {
            if (option == "Rp") {
                this.isLoading = true;
                this.arrDetalle = [];
                this.floatTotalDet = 0;
                this.intRp = items.idrp;
                this.textObjetoRp = items.objeto;
                this.floatValorRp = items.valor;
                this.floatSaldoRp = items.saldo;
                this.urlSecop = items.url_secop;
                let formData = new FormData();
                formData.append("action", "getArticulosContrato");
                formData.append("codigo_cdp", items.codigo_cdp);
                formData.append("codigo_rp", items.idrp);
                formData.append("vigencia", this.selectVigencia);
                const response = await fetch(URL,{method:"POST",body:formData});
                const objData = await response.json();
                if (objData.status) {
                    this.arrDetalle = objData.data.map(det => {
                        const valorUnitario = parseFloat(det.valorUnitario) || 0;
                        const valorSubTotal = parseFloat(det.valorSubTotal) || 0;
                        return {
                            ...det,
                            valorUnitario: valorUnitario,
                            valorUnitarioFormat: this.formatNumber(String(valorUnitario)),
                            valorSubTotal: valorSubTotal
                        };
                    });
                }
                this.modalRps = false;
                this.txtSearchRp = "";
                this.arrRps = this.arrRpsFilter;
                this.isLoading = false;
                this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
                this.floatTotalDet = this.floatTotalDet.toFixed(2);
            } else if (option == "Articulo") {
                this.intCodArticulo = items.cod_articulo;
                this.txtNombreArticulo = items.nombre;
                this.txtUnidad = items.unidad;
                this.modalArticulos = false;
                this.txtSearchArticulo = "";
            }
        },

        calcularSubTotal() {
            let valorUnitario = parseFloat(this.txtValorUnitario);
            let cantidad = parseFloat(this.intCantidad);

            if (isNaN(valorUnitario) || isNaN(cantidad) || valorUnitario < 0 || cantidad < 0) {
                this.floatValorSubTotal = 0;
                return;
            }

            this.floatValorSubTotal = parseFloat((valorUnitario * cantidad).toFixed(2));
        },

        addDetalle() {
            if (this.intCodArticulo == "" || this.selectBodega == "" || this.txtValorUnitario == "" || this.intCantidad == 0 || this.floatValorSubTotal == 0) {
                Swal.fire("Atención!","Los campos con (*) en Detalle articulos es obligatorio llenarlos","warning");
                return false;
            }

            this.arrDetalle.push({
                "codigo":parseInt(this.intCodArticulo),
                "nombre":this.txtNombreArticulo,
                "unidad":this.txtUnidad,
                "marca":this.txtMarca,
                "modelo":this.txtModelo,
                "serie":this.txtSerie,
                "codigoBodega":this.selectBodega.id,
                "nombreBodega":this.selectBodega.nombre,
                "cantidad":parseInt(this.intCantidad),
                "valorUnitario":parseFloat(this.txtValorUnitario),
                "valorUnitarioFormat": this.formatNumber(String(this.txtValorUnitario)),
                "valorSubTotal":parseFloat(this.floatValorSubTotal)
            });

            this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalDet = this.floatTotalDet.toFixed(2);

            this.intCodArticulo = this.txtNombreArticulo = this.txtUnidad = this.txtMarca = this.txtModelo = this.txtSerie = this.txtValorUnitarioFormat = this.txtValorUnitario = "";
            this.intCantidad = this.floatValorSubTotal = 0; 
        },

        updateItemFromDetail(item) {
            const valorUnitario = parseFloat(item.valorUnitario) || 0;
            const cantidad = parseFloat(item.cantidad) || 0;

            const subTotal = valorUnitario * cantidad;
            item.valorSubTotal = parseFloat(subTotal.toFixed(2));

            this.floatTotalDet = this.arrDetalle.reduce((acc, det) => {
                return acc + (parseFloat(det.valorSubTotal) || 0);
            }, 0);
            this.floatTotalDet = parseFloat(this.floatTotalDet.toFixed(2));

            // actualiza también el formato mostrado
            item.valorUnitarioFormat = this.formatNumber(String(valorUnitario));
        },

        delItem(index) {
            this.arrDetalle.splice(index, 1);
            this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalDet = this.floatTotalDet.toFixed(2);
        },

        viewContrato() {
            if (this.intRp == "") {
                Swal.fire("Atención!","Debes seleccionar un Registro Presupuestal primero","warning");
                return false;
            }

            if (this.urlSecop == "") {
                Swal.fire("Atención!","La URL del contrato no se encuentra cargado, preguntar a la persona de registro de contratos","warning");
                return false;
            }

            window.open(this.urlSecop, '_blank').focus();
        },

        async save() {
            let saldoRp = parseFloat(this.floatSaldoRp);
            let totalDet = parseFloat(this.floatTotalDet);

            if (this.fecha == "" || this.selectVigencia == "" || this.txtObservaciones == "") {
                Swal.fire("Atención!","Los campos con (*) en Cabecera es obligatorio llenarlos","warning");
                return false;
            }

            if (this.intRp == "" || this.textObjetoRp == "" || this.floatValorRp == "" || this.floatSaldoRp == "") {
                Swal.fire("Atención!","Los campos con (*) en registro presupuestal es obligatorio llenarlos","warning");
                return false;
            }

            if (this.arrDetalle.length == 0) {
                Swal.fire("Atención!","Debe ingresar al menos un detalle","warning");
                return false;
            }

            if (totalDet > saldoRp) {
                Swal.fire("Atención!","El total del detalle no puede ser mayor al saldo del RP","warning");
                return false;
            }

            const formData = new FormData();
            formData.append("action", "save");
            formData.append("fecha", this.fecha);
            formData.append("observaciones", this.txtObservaciones);
            formData.append("rp", this.intRp);
            formData.append("vigencia_rp", this.selectVigencia);
            formData.append("valor_total", totalDet);            
            formData.append("items", JSON.stringify(this.arrDetalle));

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();

                    if (objData.status) {
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href="inve-entrada-registro-no-contable-visualizar"+'?id='+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        async getDataSearch(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("action", "getDataSearch");
            formData.append("txt_search", this.txtSearch);
            formData.append("fecha_ini", this.txtFechaIni);
            formData.append("fecha_fin", this.txtFechaFin);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json()
            this.arrDataSearch = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async anularItem(id, index) {
            const formData = new FormData();
            formData.append("action","anular");
            formData.append("id",id);

            Swal.fire({
                title:"¿Estás segur@ de anular el documento?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, anular",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if (objData.status) {
                        Swal.fire("Anulado",objData.msg,"success");
                        app.arrDataSearch[index]["estado"] = "N";
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        async getDataView() {
            this.id = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action", "getDataView");
            formData.append("id", this.id);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrViewCab = objData.data_cab;
            this.intRp = objData.data_cab.rp;
            this.urlSecop = objData.data_cab.url_secop;
            this.arrViewDet = objData.data_det;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        /* Formatos */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = this.formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        formatInputNumberItem(item, conFormato, sinFormato) {
            item[conFormato] = this.formatNumber(item[conFormato] || "");
            const numeric = item[conFormato].replace(/[^0-9.]/g, "");
            item[sinFormato] = numeric === "" ? 0 : parseFloat(numeric);
        },

        formatNumber(number) {
            if (!number) return ""; // Si no hay entrada, retorna vacío
    
            // Elimina caracteres no válidos (excepto números y el punto decimal)
            number = number.replace(/[^0-9.]/g, "");
    
            // Divide la parte entera y decimal
            const [integerPart, decimalPart] = number.split(".");
    
            // Formatear la parte entera con separador de miles
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
            // Si hay parte decimal, la une; si no, devuelve solo la parte entera
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
                : formattedInteger;
        },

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

        nextItem:function(type){
            let id = this.id;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href="inve-entrada-registro-no-contable-visualizar"+'?id='+id;
        },

        pdf: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLPDF;       
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("action", "pdf");
            addField("data_cab", JSON.stringify(this.arrViewCab));
            addField("data_det", JSON.stringify(this.arrViewDet));
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
    computed:{

    }
})
