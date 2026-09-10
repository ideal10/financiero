const URL = "almacen/controllers/SalidaNoContableController.php";
const URLPDF = "almacen/controllers/SalidaNoContableExportController.php";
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
            txtfecha: '',
            txtObservaciones: '',
            txtTerceroDestinatario: '',
            //Detalle articulos
            bodegas: [],
            selectBodega: '',
            intCodArticulo: '',
            txtNameArticulo: '',
            txtReferencia: '',
            txtUnidad: '',
            intCantidadBodega: 0,
            intCantidadSalida: 0,
            floatValorUnitario: 0,
            floatValorTotal: 0,
            arrItems: [],
            floatTotalItems: 0,
        
            /* Modal terceros */
            isModalTerceros: false,
            arrTerceros: [],
            txtSearchTercero: '',
            /* Modal articulos */
            modalArticulos: false,
            arrArticulos: [], arrArticulosCopy: [],
            txtSearchArticulo: '',

            /* Buscar */
            txtSearch: '',
            txtFechaIni: '',
            txtFechaFin: '',
            arrDataSearch: [],

            /* Visualizar */
            arrViewCab: [],
            arrViewDet: [],
            arrConsecutivos: [],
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
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.bodegas = objData.bodegas;
            await this.getDataTerceros();
            this.isLoading = false;
        },

        async getDataTerceros(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("action", "getTerceros");
            formData.append("search_text", this.txtSearchTercero);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTerceros = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async getDataArticulos() {
            if (this.selectBodega == "") {
                this.arrArticulos = [];
                return false;
            }

            let formData = new FormData();
            formData.append("action", "getDataArticulos");
            formData.append("bodega_id", this.selectBodega.id);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrArticulos = this.arrArticulosCopy = objData.articulos;
            this.isLoading = false;
        },

        arrFilter(option) {
            let search = "";

            if (option == "Articulo") {
                search = this.txtSearchArticulo.toLowerCase();
                this.arrArticulos = [...this.arrArticulosCopy.filter(e=>e.cod_articulo.toLowerCase().includes(search) || e.nombre_articulo.toLowerCase().includes(search))];
            }
        },

        fillDataFromModal(option, items) {
            if (option == "Articulo") {
                this.intCodArticulo = items.cod_articulo;
                this.txtNameArticulo = items.nombre_articulo;
                this.txtReferencia = items.modelo;
                this.txtUnidad = items.unidad;
                this.intCantidadBodega = parseInt(items.cantidad_saldo);
                this.floatValorUnitario = parseFloat(items.valor_unitario_saldo);
                this.modalArticulos = false;
                this.txtSearchArticulo = "";
                this.arrArticulos = this.arrArticulosCopy;
                this.intCantidadSalida = this.floatValorTotal = 0;
            } else if (option == "Tercero") {
                this.txtTerceroDestinatario = items.cedulanit;
                this.isModalTerceros = false;
            }
        },

        calcularValorTotal() {
            let cantidadSalida = parseInt(this.intCantidadSalida);
            let cantidadBodega = parseInt(this.intCantidadBodega);

            if (cantidadBodega < cantidadSalida) {
                Swal.fire("Atención!","La Cantidad de salida no puede ser mayor a la cantidad en bodega","warning");
                this.intCantidadSalida = 0;
                return false;
            }

            let valorUnitario = parseFloat(this.floatValorUnitario).toFixed(2);
            let valorTotal = parseFloat(cantidadSalida * valorUnitario);
            
            this.floatValorTotal = valorTotal.toFixed(2);
        },

        addDet() {

            if (this.arrItems.length > 0) {
                let search = parseInt(this.intCodArticulo);
                const result = this.arrItems.filter(e => e.codigo === search);

                if (result.length > 0) {
                    Swal.fire("Atención!","Ya has agregado este articulo al detalle!","warning");
                return false;
                }
            }
            

            if (this.selectBodega.id == "" || this.intCodArticulo == "" || this.txtNameArticulo == "" || this.txtUnidad == "") {
                Swal.fire("Atención!","Los campos Bodega, Cod articulo, Nombre articulo y Unidad no pueden estar vacios","warning");
                return false;
            }

            let cantidadBodega = parseInt(this.intCantidadBodega);
            let cantidadSalida = parseInt(this.intCantidadSalida);

            if (cantidadBodega == 0) {
                Swal.fire("Atención!","La Cantidad en bodega no puede ser cero","warning");
                return false;
            }

            if (cantidadSalida == 0) {
                Swal.fire("Atención!","La Cantidad salida no puede ser cero","warning");
                return false;
            }

            if (cantidadSalida > cantidadBodega) {
                Swal.fire("Atención!","La Cantidad de salida no puede ser mayor a la cantidad en bodega","warning");
                return false;
            }

            let valorUnitario = parseFloat(this.floatValorUnitario);
            let valorTotal = parseFloat(this.floatValorTotal);

            if (valorUnitario == 0 || valorTotal == 0) {
                Swal.fire("Atención!","El valor unitario, ni el valor total pueden ser cero","warning");
                return false;
            }

            this.arrItems.push({
                "codigo":parseInt(this.intCodArticulo),
                "nombre":this.txtNameArticulo,
                "modelo": this.txtReferencia,
                "unidad":this.txtUnidad,
                "codigoBodega":this.selectBodega.id,
                "nombreBodega":this.selectBodega.nombre,
                "cantidad":parseInt(this.intCantidadSalida), // cantidad salida (para backend)
                "valorUnitario":parseFloat(this.floatValorUnitario),
                "valorSubTotal":parseFloat(this.floatValorTotal),
                // campos de apoyo para UI
                "cantidadSalida": parseInt(this.intCantidadSalida),
                "cantidadDisponible": parseInt(this.intCantidadBodega),
                "cantidadSaldo": parseInt(this.intCantidadBodega)
            });

            this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);

            this.intCodArticulo = this.txtNameArticulo = this.txtUnidad = "";
            this.intCantidadBodega = this.intCantidadSalida = this.floatValorUnitario = this.floatValorTotal = 0;
        },

        delItem(index) {
            this.arrItems.splice(index, 1);
            this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);
        },

        updateItem(index) {
            let item = this.arrItems[index];

            let cantidadSalida = parseInt(item.cantidad);
            // usa cantidadDisponible si existe, si no, cantidadSaldo
            let cantidadBodega = parseInt(
                (item.cantidadDisponible != null ? item.cantidadDisponible : item.cantidadSaldo) || 0
            );

            if (isNaN(cantidadSalida) || cantidadSalida < 0) {
                cantidadSalida = 0;
                item.cantidad = 0;
                item.cantidadSalida = 0;
            }

            if (cantidadBodega <= 0) {
                Swal.fire("Atención!","La Cantidad en bodega no puede ser cero","warning");
                item.cantidad = 0;
                item.cantidadSalida = 0;
                item.valorSubTotal = 0;
            } else if (cantidadSalida > cantidadBodega) {
                Swal.fire("Atención!","La Cantidad de salida no puede ser mayor a la cantidad en bodega","warning");
                item.cantidad = cantidadBodega;
                item.cantidadSalida = cantidadBodega;
                cantidadSalida = cantidadBodega;
            }

            let valorUnitario = parseFloat(item.valorUnitario);
            if (isNaN(valorUnitario) || valorUnitario <= 0) {
                Swal.fire("Atención!","El valor unitario no puede ser cero o vacío","warning");
                valorUnitario = 0;
                item.valorUnitario = 0;
            }

            let valorTotal = parseFloat(cantidadSalida * valorUnitario) || 0;
            item.valorSubTotal = valorTotal.toFixed(2);

            this.floatTotalItems = this.arrItems.reduce((acc, it) => acc + parseFloat(it.valorSubTotal || 0), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);
        },

        async save() {
            if (this.txtfecha == "" || this.txtObservaciones == "") {
                Swal.fire("Atención!","Los campos con (*) en Cabecera es obligatorio llenarlos","warning");
                return false;
            }

            if (this.arrItems.length == 0) {
                Swal.fire("Atención!","Debe ingresar al menos un detalle","warning");
                return false;
            }

            const formData = new FormData();
            formData.append("action", "save");
            formData.append("fecha", this.txtfecha);
            formData.append("observaciones", this.txtObservaciones);
            formData.append("tercero_destinatario", this.txtTerceroDestinatario);
            formData.append("valor_total", parseFloat(this.floatTotalItems));            
            formData.append("items", JSON.stringify(this.arrItems));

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
                                window.location.reload();
                                // window.location.href="inve-salida-registro-no-contable-visualizar"+'?id='+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        async getDataSearch(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("action", "getDataSearch");
            formData.append("txt_search", this.txtSearch);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            formData.append("fecha_ini", this.txtFechaIni);
            formData.append("fecha_fin", this.txtFechaFin);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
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
            window.location.href="inve-salida-registro-no-contable-visualizar"+'?id='+id;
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
