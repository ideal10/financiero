import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const app = ({
    components: {
        "app-button": Button,
        "multiselect": Multiselect,
    },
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
            id: '',
            consecutivo: '',
            fecha: '',
            selectVigencia: '',
            arrVigencias: [],
            txtObservaciones: '',
            estado: '',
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
            arrConsecutivos: [],

            /* Buscar */
            txtSearch: '',
            txtFechaIni: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            txtFechaFin: new Date().toISOString().split("T")[0],
            searchEstado: '',
            searchRp: '',
            arrDataSearch: [],
        };
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            const date = new Date();
            this.arrVigencias[0] = date.getFullYear()-1;
            this.arrVigencias[1] = date.getFullYear();
            this.selectVigencia = new Date().getFullYear();
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDataView();
        }else if(this.intPageVal == 3){
            this.getDataSearch();
        }
    },
    methods: {
        async getDataCreate() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/getDataCreate", {
                    vigencia: this.selectVigencia
                });
                const objData = await response.data;
                this.arrRps = this.arrRpsFilter = objData.rps;
                this.arrBodegas = objData.bodegas;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataArticulos(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/getDataArticulos", {
                    txt_search: this.txtSearchArticulo,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.arrArticulos = objData.articulos;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de articulos de almacen:", error);
                Swal.fire("info", "Error al cargar de articulos de almacen", "info");
            } finally {
                this.isLoading = false;
                this.modalArticulos = true;
            }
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
            
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/getArticulosContrato", {
                    codigo_cdp: items.codigo_cdp,
                    codigo_rp: items.idrp,
                    vigencia: this.selectVigencia
                });
                const objData = await response.data;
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

            let saldoRp = parseFloat(this.floatSaldoRp);
            let totalDet = parseFloat(this.floatTotalDet) || 0;
            let subTotalItem = parseFloat(this.floatValorSubTotal) || 0;
            let nuevoTotal = parseFloat((totalDet + subTotalItem).toFixed(2));

            if (!isNaN(saldoRp) && saldoRp > 0 && nuevoTotal > (saldoRp + 0.001)) {
                Swal.fire("Atención!", "El total del detalle no puede ser mayor al saldo del RP", "warning");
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

            // let saldoRp = parseFloat(this.floatSaldoRp);
            // if (!isNaN(saldoRp) && saldoRp > 0 && this.floatTotalDet > (saldoRp + 0.001)) {
            //     Swal.fire("Atención!", "El total del detalle (" + this.formatNumber(this.floatTotalDet) + ") supera el saldo del RP (" + this.formatNumber(this.floatSaldoRp) + ")", "warning");
            // }

            if (item.total_salida !== undefined && parseFloat(item.total_salida) > 0) {
                const totalEntradas = (parseFloat(item.total_entrada_otros) || 0) + cantidad;
                const totalSalidas = parseFloat(item.total_salida) || 0;
                const saldoFinal = parseFloat((totalEntradas - totalSalidas).toFixed(4));
                if (saldoFinal < 0) {
                    Swal.fire("Atención!", `El artículo "${item.nombre}" (${item.codigo}) no puede quedar con saldo negativo. Saldo final = Total entradas (${totalEntradas}) - Total salidas (${totalSalidas}) = ${saldoFinal}.`, "warning");
                }
            }
        },

        delItem(index) {
            const item = this.arrDetalle[index];
            if (item && item.total_salida && parseFloat(item.total_salida) > 0) {
                const totalEntradas = parseFloat(item.total_entrada_otros) || 0;
                const totalSalidas = parseFloat(item.total_salida) || 0;
                const saldoFinal = parseFloat((totalEntradas - totalSalidas).toFixed(4));
                if (saldoFinal < 0) {
                    Swal.fire("Atención!", `No se puede eliminar el artículo "${item.nombre}" (${item.codigo}) porque cuenta con salidas registradas (${totalSalidas}) y su saldo final quedaría en ${saldoFinal} (saldo negativo).`, "warning");
                    return false;
                }
            }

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
            try {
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

                const result = await mostrarConfirmacion("guardar", "guardar");

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/save", {
                        fecha: this.fecha,
                        observaciones: this.txtObservaciones,
                        rp: this.intRp,
                        vigencia_rp: this.selectVigencia,
                        valor_total: totalDet,
                        items: this.arrDetalle
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            this.redireccionVer(objData.id);
                        }
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            } catch (error) {
                this.isLoading = false;
                console.error("Error guardando entrada no contable:", error);
                Swal.fire("info", "Error al guardar entrada no contable", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataSearch(intPagina=1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/getDataSearch", {
                    txt_search: this.txtSearch,
                    fecha_ini: this.txtFechaIni,
                    fecha_fin: this.txtFechaFin,
                    search_estado: this.searchEstado,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual,
                    search_rp: this.searchRp
                });
                const objData = await response.data;
                this.arrDataSearch = objData.data;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del buscar:", error);
                Swal.fire("info", "Error al cargar datos iniciales del buscar", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async anularItem(id) {
            if (this.estado == 'N') {
                Swal.fire("Información", "El registro contable ya se encuentra anulado", "info");
                return false;
            }

            const result = await mostrarConfirmacion("anular", "anular");
            if (result.isConfirmed) {
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/anular", {
                    id: id
                });
                const objData = await response.data;

                if (objData.status) {
                    Swal.fire("Anulado", objData.msg, "success");
                    this.estado = 'N';
                } else {
                    Swal.fire("Error", objData.msg, "error");
                    console.error(objData.msg);
                }
            }
        },

        async update() {
            try {
                if (this.estado == 'N') {
                    Swal.fire("Atención!", "No se puede modificar un registro anulado", "warning");
                    return false;
                }

                let saldoRp = parseFloat(this.floatSaldoRp);
                let totalDet = parseFloat(this.floatTotalDet);

                if (this.fecha == "" || this.txtObservaciones == "") {
                    Swal.fire("Atención!", "Los campos con (*) en Cabecera es obligatorio llenarlos", "warning");
                    return false;
                }

                if (this.intRp == "") {
                    Swal.fire("Atención!", "El Registro presupuestal es obligatorio", "warning");
                    return false;
                }

                if (this.arrDetalle.length == 0) {
                    Swal.fire("Atención!", "Debe ingresar al menos un detalle", "warning");
                    return false;
                }

                if (!isNaN(saldoRp) && saldoRp > 0 && totalDet > (saldoRp + 0.001)) {
                    Swal.fire("Atención!", "El total del detalle no puede ser mayor al saldo del RP", "warning");
                    return false;
                }

                // Validar que las cantidades sean mayores a 0 y que ningún artículo quede con saldo negativo
                const cantArticulos = {};
                for (const item of this.arrDetalle) {
                    const cant = parseFloat(item.cantidad) || 0;
                    if (cant <= 0) {
                        Swal.fire("Atención!", `La cantidad para el artículo "${item.nombre || item.codigo}" debe ser mayor a 0`, "warning");
                        return false;
                    }
                    const cod = String(item.codigo);
                    cantArticulos[cod] = (cantArticulos[cod] || 0) + cant;
                }

                for (const item of this.arrDetalle) {
                    const cod = String(item.codigo);
                    const totalSalidas = parseFloat(item.total_salida) || 0;
                    if (totalSalidas > 0) {
                        const totalEntradas = (parseFloat(item.total_entrada_otros) || 0) + (cantArticulos[cod] || 0);
                        const saldoFinal = parseFloat((totalEntradas - totalSalidas).toFixed(4));
                        if (saldoFinal < 0) {
                            Swal.fire("Atención!", `El artículo "${item.nombre}" (${item.codigo}) no puede quedar con saldo negativo. Saldo final = Total entradas (${totalEntradas}) - Total salidas (${totalSalidas}) = ${saldoFinal}.`, "warning");
                            return false;
                        }
                    }
                }

                const result = await mostrarConfirmacion("actualizar", "actualizar");

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/update", {
                        id: this.id,
                        fecha: this.fecha,
                        observaciones: this.txtObservaciones,
                        rp: this.intRp,
                        vigencia_rp: this.selectVigencia,
                        valor_total: totalDet,
                        items: this.arrDetalle
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Actualizado", objData.msg, "success");
                        await this.getDataView();
                    } else {
                        Swal.fire("Error!", objData.msg, "warning");
                    }
                }
            } catch (error) {
                this.isLoading = false;
                console.error("Error actualizando entrada no contable:", error);
                Swal.fire("info", "Error al actualizar entrada no contable", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataView() {
            try {
                this.id = this.$refs.intConsecutivo.value;

                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/EntradaNoContable/getDataView", {
                    id: this.id
                });
                const objData = await response.data;
                
                this.id = objData.data_cab.id || this.id;
                this.consecutivo = objData.data_cab.consecutivo;
                this.fecha = objData.data_cab.fecha;
                this.selectVigencia = objData.data_cab.vig_rp;
                this.txtObservaciones = objData.data_cab.observaciones;
                this.estado = objData.data_cab.estado;
                this.intRp = objData.data_cab.rp;   
                this.textObjetoRp = objData.data_cab.objeto;
                this.floatValorRp = objData.data_cab.valor_rp;
                this.floatSaldoRp = objData.data_cab.saldo;
                this.urlSecop = objData.data_cab.url_secop;
                this.arrConsecutivos = objData.consecutivos;
                if (objData.bodegas) {
                    this.arrBodegas = objData.bodegas;
                }
                if (objData.rps) {
                    this.arrRps = this.arrRpsFilter = objData.rps;
                }

                this.arrDetalle = (objData.data_det || []).map(det => {
                    const valorUnitario = parseFloat(det.valorUnitario ?? det.valor_unitario) || 0;
                    const valorSubTotal = parseFloat(det.valorSubTotal ?? det.valor_total) || 0;
                    const cantidad = parseInt(det.cantidad ?? det.cantidad_entrada) || 0;
                    return {
                        codigo: det.codigo ?? det.cod_articulo,
                        nombre: det.nombre ?? det.nombre_articulo,
                        unidad: det.unidad,
                        marca: det.marca ?? "",
                        modelo: det.modelo ?? "",
                        serie: det.serie ?? "",
                        codigoBodega: det.codigoBodega ?? det.bodega,
                        nombreBodega: det.nombreBodega ?? det.nombre_bodega,
                        cantidad: cantidad,
                        valorUnitario: valorUnitario,
                        valorUnitarioFormat: this.formatNumber(String(valorUnitario)),
                        valorSubTotal: valorSubTotal,
                        total_entrada_otros: parseFloat(det.total_entrada_otros) || 0,
                        total_salida: parseFloat(det.total_salida) || 0
                    };
                });

                this.floatTotalDet = this.arrDetalle.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
                this.floatTotalDet = this.floatTotalDet.toFixed(2);
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos del visualizar:", error);
                Swal.fire("info", "Error al cargar datos del visualizar", "info");
            } finally {
                this.isLoading = false;
            }
        },

        /* MÉTODOS GENERALES*/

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
            if (number === null || number === undefined || number === "") return "";
            number = String(number);
    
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

        redireccionVer(id) {
            window.location.href = base_url + '/almacen/movimientos/entrada-no-contable/ver/' + id;
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },

        pdf: function (id) {
            window.open(base_url + "/almacen/movimientos/entrada-no-contable/pdf/" + id, '_blank');
        },
    },
});

const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");
