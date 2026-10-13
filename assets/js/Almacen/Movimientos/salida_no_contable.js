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
            arrBotones: [],
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,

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
            txtFechaIni: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            txtFechaFin: new Date().toISOString().split("T")[0],
            arrDataSearch: [],

            /* Visualizar */
            id: '',
            consecutivo: '',
            estado: '',
            arrViewCab: [],
            arrViewDet: [],
            arrConsecutivos: [],
        };
    },
    mounted() {
        this.intPageVal = this.$refs.pageType ? this.$refs.pageType.value : null;
        const currentPath = window.location.pathname.toLowerCase();
        if (this.intPageVal == 1 || currentPath.includes("crear")) {
            this.getDataCreate();
        } else if (this.intPageVal == 2 || currentPath.includes("ver") || currentPath.includes("visualizar")) {
            this.getDataView();
        } else if (this.intPageVal == 3 || currentPath.includes("buscar")) {
            this.getDataSearch();
        }
    },
    methods: {
        async getDataCreate() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/getDataCreate");
                const objData = await response.data;
                this.bodegas = objData.bodegas || [];
                await this.getDataTerceros();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos: ", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataTerceros(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/getTerceros", {
                    "search_text": this.txtSearchTercero,
                    "limite_pagina": this.selectPorPagina,
                    "pagina_actual": this.paginaActual
                });
                const objData = await response.data;
                this.arrTerceros = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos: ", error);
                Swal.fire("info", "Error al cargar datos de terceros", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataArticulos() {
            if (this.selectBodega.length == 0) {
                Swal.fire("info", "Selecciona primero la bodega", "info");
                return false;
            }

            try {
                if (!this.selectBodega || this.selectBodega == "") {
                    this.arrArticulos = [];
                    return false;
                }
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/getDataArticulos", {
                    "bodega_id": this.selectBodega.id
                });
                const objData = await response.data;
                this.arrArticulos = this.arrArticulosCopy = objData.articulos || [];
                this.modalArticulos=true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos: ", error);
                Swal.fire("info", "Error al cargar datos de articulos", "info");
            } finally {
                this.isLoading = false;
            }
        },

        arrFilter(option) {
            let search = "";

            if (option == "Articulo") {
                search = this.txtSearchArticulo.toLowerCase();
                this.arrArticulos = [...this.arrArticulosCopy.filter(e => e.cod_articulo.toLowerCase().includes(search) || e.nombre_articulo.toLowerCase().includes(search))];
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
                Swal.fire("Atención!", "La Cantidad de salida no puede ser mayor a la cantidad en bodega", "warning");
                this.intCantidadSalida = 0;
                return false;
            }

            let valorUnitario = parseFloat(this.floatValorUnitario).toFixed(2);
            let valorTotal = parseFloat(cantidadSalida * valorUnitario);

            this.floatValorTotal = valorTotal.toFixed(2);
        },

        addDet() {
            let cantidadSalida = parseInt(this.intCantidadSalida);
            let cantidadBodega = parseInt(this.intCantidadBodega);
            let cantidadDisponible = Math.max(0, cantidadBodega - cantidadSalida);

            if (this.estado == 'N' || this.arrViewCab?.estado == 'N') {
                Swal.fire("Atención!", "No se puede agregar artículos a un registro anulado", "warning");
                return false;
            }

            if (this.arrItems.length > 0) {
                let search = parseInt(this.intCodArticulo);
                const result = this.arrItems.filter(e => e.codigo === search);

                if (result.length > 0) {
                    Swal.fire("Atención!", "Ya has agregado este articulo al detalle!", "warning");
                    return false;
                }
            }


            if (this.selectBodega.id == "" || this.intCodArticulo == "" || this.txtNameArticulo == "" || this.txtUnidad == "") {
                Swal.fire("Atención!", "Los campos Bodega, Cod articulo, Nombre articulo y Unidad no pueden estar vacios", "warning");
                return false;
            }

            if (cantidadBodega == 0) {
                Swal.fire("Atención!", "La Cantidad en bodega no puede ser cero", "warning");
                return false;
            }

            if (cantidadSalida == 0) {
                Swal.fire("Atención!", "La Cantidad salida no puede ser cero", "warning");
                return false;
            }

            if (cantidadSalida > cantidadBodega) {
                Swal.fire("Atención!", "La Cantidad de salida no puede ser mayor a la cantidad en bodega", "warning");
                return false;
            }

            let valorUnitario = parseFloat(this.floatValorUnitario);
            let valorTotal = parseFloat(this.floatValorTotal);

            if (valorUnitario == 0 || valorTotal == 0) {
                Swal.fire("Atención!", "El valor unitario, ni el valor total pueden ser cero", "warning");
                return false;
            }

            this.arrItems.push({
                "codigo": parseInt(this.intCodArticulo),
                "nombre": this.txtNameArticulo,
                "modelo": this.txtReferencia,
                "unidad": this.txtUnidad,
                "codigoBodega": this.selectBodega.id,
                "nombreBodega": this.selectBodega.nombre,
                "cantidad": cantidadSalida, // cantidad salida (para backend)
                "cantidadAnterior": cantidadSalida,
                "valorUnitario": parseFloat(this.floatValorUnitario),
                "valorSubTotal": parseFloat(this.floatValorTotal),
                // campos de apoyo para UI
                "cantidadSalida": cantidadSalida,
                "cantidadDisponible": cantidadDisponible,
                "cantidadSaldo": cantidadDisponible,
                "totalStock": cantidadBodega
            });

            this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);
            this.arrViewDet = [...this.arrItems];

            this.intCodArticulo = this.txtNameArticulo = this.txtUnidad = "";
            this.intCantidadBodega = this.intCantidadSalida = this.floatValorUnitario = this.floatValorTotal = 0;
        },

        delItem(index) {
            if (this.estado == 'N' || this.arrViewCab?.estado == 'N') {
                Swal.fire("Atención!", "No se puede modificar un registro anulado", "warning");
                return false;
            }
            this.arrItems.splice(index, 1);
            this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valorSubTotal), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);
            this.arrViewDet = [...this.arrItems];
        },

        updateItem(index) {
            if (this.estado == 'N' || this.arrViewCab?.estado == 'N') {
                Swal.fire("Atención!", "No se puede modificar un registro anulado", "warning");
                return false;
            }
            let item = this.arrItems[index];
            if (!item) return;

            let nuevaCantidad = parseInt(item.cantidad);
            let cantidadAnterior = parseInt(item.cantidadAnterior != null ? item.cantidadAnterior : (item.cantidadSalida || 0));
            let cantidadDisponibleActual = parseInt(item.cantidadDisponible != null ? item.cantidadDisponible : (item.cantidadSaldo || 0));
            let totalStock = parseInt(item.totalStock != null ? item.totalStock : (cantidadAnterior + cantidadDisponibleActual));

            // Validar que sea un número válido y mayor a 0
            if (isNaN(nuevaCantidad) || nuevaCantidad <= 0) {
                Swal.fire("Atención!", "La cantidad de salida debe ser mayor a 0", "warning");
                item.cantidad = cantidadAnterior > 0 ? cantidadAnterior : 1;
                nuevaCantidad = item.cantidad;
            }

            // Si la persona intenta aumentar la cantidad de salida
            if (nuevaCantidad > cantidadAnterior) {
                // Si la cantidad disponible es 0, no permitir aumentar la salida
                if (cantidadDisponibleActual <= 0) {
                    Swal.fire("Atención!", "La cantidad disponible es 0, no es posible aumentar la cantidad de salida", "warning");
                    item.cantidad = cantidadAnterior;
                    nuevaCantidad = cantidadAnterior;
                } else if (nuevaCantidad > totalStock) {
                    // Si intenta aumentar más del stock disponible total
                    Swal.fire("Atención!", `No es posible aumentar la cantidad a ${nuevaCantidad}. Solo hay ${cantidadDisponibleActual} unidad(es) disponible(s) en bodega (máximo permitido: ${totalStock})`, "warning");
                    item.cantidad = totalStock;
                    nuevaCantidad = totalStock;
                }
            }

            // Actualizar la cantidad disponible: lo que queda del totalStock al restar la nueva cantidad de salida
            let nuevaCantidadDisponible = Math.max(0, totalStock - nuevaCantidad);
            item.cantidad = nuevaCantidad;
            item.cantidadSalida = nuevaCantidad;
            item.cantidadAnterior = nuevaCantidad;
            item.cantidadDisponible = nuevaCantidadDisponible;
            item.cantidadSaldo = nuevaCantidadDisponible;
            item.totalStock = totalStock;

            let valorUnitario = parseFloat(item.valorUnitario) || 0;
            let valorTotal = parseFloat(nuevaCantidad * valorUnitario) || 0;
            item.valorSubTotal = valorTotal.toFixed(2);

            this.floatTotalItems = this.arrItems.reduce((acc, it) => acc + parseFloat(it.valorSubTotal || 0), 0);
            this.floatTotalItems = this.floatTotalItems.toFixed(2);
            this.arrViewDet = [...this.arrItems];
        },

        async save() {
            try {
                if (this.txtfecha == "" || this.txtObservaciones == "") {
                    Swal.fire("Atención!", "Los campos con (*) en Cabecera es obligatorio llenarlos", "warning");
                    return false;
                }

                if (this.arrItems.length == 0) {
                    Swal.fire("Atención!", "Debe ingresar al menos un detalle", "warning");
                    return false;
                }

                const result = await mostrarConfirmacion("guardar", "guardar");

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/save", {
                        "fecha": this.txtfecha,
                        "observaciones": this.txtObservaciones,
                        "tercero_destinatario": this.txtTerceroDestinatario,
                        "valor_total": parseFloat(this.floatTotalItems),
                        "items": this.arrItems
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (objData.id) {
                            this.redireccionVer(objData.id);
                        }
                    } else {
                        Swal.fire("Error!", objData.msg, "warning");
                    }
                }

            } catch (error) {
                this.isLoading = false;
                console.error("Error al guardar datos: ", error);
                Swal.fire("info", "Error al guardar salida no contable", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataSearch(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/getDataSearch", {
                    txt_search: this.txtSearch,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual,
                    fecha_ini: this.txtFechaIni,
                    fecha_fin: this.txtFechaFin
                });
                const objData = await response.data;
                this.arrDataSearch = objData.data || [];
                this.intInicioPagina = objData.start_page;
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
            if (this.arrViewCab.estado == 'N') {
                Swal.fire("Información", "El registro contable ya se encuentra anulado", "info");
                return false;
            }

            const result = await mostrarConfirmacion("anular", "anular");
            if (result.isConfirmed) {
                try {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/anular", {
                        id: id
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Anulado", objData.msg, "success");
                        this.arrViewCab.estado = 'N';
                    } else {
                        Swal.fire("Error!", objData.msg, "warning");
                    }
                } catch (error) {
                    this.isLoading = false;
                    console.error("Error al anular:", error);
                    Swal.fire("Error", "Error al anular el registro", "error");
                } finally {
                    this.isLoading = false;
                }
            }
        },

        async getDataView() {
            try {
                this.id = this.$refs.intConsecutivo ? this.$refs.intConsecutivo.value : (this.id || "");
                if (!this.id) {
                    const urlParts = window.location.pathname.split('/');
                    this.id = urlParts[urlParts.length - 1] || "";
                }

                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/getDataView", {
                    id: this.id
                });
                const objData = await response.data;
                this.bodegas = objData.bodegas || [];
                this.arrViewCab = objData.data_cab || {};
                this.arrConsecutivos = objData.consecutivos || [];

                if (objData.data_cab) {
                    this.id = objData.data_cab.id || this.id;
                    this.consecutivo = objData.data_cab.consecutivo || '';
                    this.txtfecha = objData.data_cab.fecha || '';
                    this.txtObservaciones = objData.data_cab.observaciones || '';
                    this.estado = objData.data_cab.estado || '';
                    this.txtTerceroDestinatario = objData.data_cab.tercero || '';
                }

                this.arrItems = (objData.data_det || []).map(det => {
                    const cantidad = parseInt(det.cantidad ?? det.cantidad_salida ?? 0);
                    const cantidadDisp = parseInt(det.cantidadDisponible ?? det.cantidad_saldo ?? 0);
                    const totalStock = cantidad + cantidadDisp;
                    const valorUnit = parseFloat(det.valorUnitario ?? det.valor_unitario ?? 0);
                    const valorSub = parseFloat(det.valorSubTotal ?? det.valor_total ?? (cantidad * valorUnit));
                    return {
                        codigo: parseInt(det.codigo ?? det.cod_articulo),
                        nombre: det.nombre ?? det.nombre_articulo ?? "",
                        modelo: det.modelo ?? "",
                        unidad: det.unidad ?? "",
                        codigoBodega: det.codigoBodega ?? det.bodega,
                        nombreBodega: det.nombreBodega ?? det.nombre_bodega ?? "",
                        cantidad: cantidad,
                        cantidadAnterior: cantidad,
                        cantidadSalida: cantidad,
                        cantidadDisponible: cantidadDisp,
                        cantidadSaldo: cantidadDisp,
                        totalStock: totalStock,
                        valorUnitario: valorUnit,
                        valorSubTotal: valorSub.toFixed(2)
                    };
                });

                this.arrViewDet = [...this.arrItems];
                this.floatTotalItems = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valorSubTotal || 0), 0);
                this.floatTotalItems = this.floatTotalItems.toFixed(2);

                await this.getDataTerceros();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos del visualizar:", error);
                Swal.fire("info", "Error al cargar datos del visualizar", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async update() {
            try {
                if (this.estado == 'N' || this.arrViewCab?.estado == 'N') {
                    Swal.fire("Atención!", "No se puede modificar un registro anulado", "warning");
                    return false;
                }

                if (!this.txtfecha || this.txtfecha == "" || !this.txtObservaciones || this.txtObservaciones == "") {
                    Swal.fire("Atención!", "Los campos con (*) en Cabecera es obligatorio llenarlos", "warning");
                    return false;
                }

                if (!this.arrItems || this.arrItems.length == 0) {
                    Swal.fire("Atención!", "Debe ingresar al menos un detalle", "warning");
                    return false;
                }

                for (const item of this.arrItems) {
                    const cant = parseInt(item.cantidad) || 0;
                    const totalStock = parseInt(item.totalStock != null ? item.totalStock : (cant + (item.cantidadDisponible || 0)));

                    if (cant <= 0) {
                        Swal.fire("Atención!", `La cantidad para el artículo "${item.nombre || item.codigo}" debe ser mayor a 0`, "warning");
                        return false;
                    }

                    if (cant > totalStock) {
                        Swal.fire("Atención!", `La cantidad de salida (${cant}) para el artículo "${item.nombre || item.codigo}" no puede ser superior al total disponible (${totalStock})`, "warning");
                        return false;
                    }
                }

                const result = await mostrarConfirmacion("actualizar", "actualizar");

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Movimientos/SalidaNoContable/update", {
                        id: this.id || this.arrViewCab.id,
                        fecha: this.txtfecha,
                        observaciones: this.txtObservaciones,
                        tercero_destinatario: this.txtTerceroDestinatario,
                        valor_total: parseFloat(this.floatTotalItems),
                        items: this.arrItems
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
                console.error("Error al actualizar salida no contable:", error);
                Swal.fire("info", "Error al actualizar salida no contable", "info");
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

        formatFecha(fecha) {
            if (!fecha) return "";
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                return fecha;
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];

            return `${day}/${month}/${year}`;
        },

        viewFormatNumber(valor) {
            return new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(valor);
        },

        redireccionVer(id) {
            window.location.href = base_url + '/almacen/movimientos/salida-no-contable/ver/' + id;
        },

        getBotones() {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem(type) {
            let id = this.consecutivo || this.id || this.arrViewCab?.id;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            if (window.location.pathname.includes("inve-salida-registro-no-contable-visualizar")) {
                window.location.href = "inve-salida-registro-no-contable-visualizar?id=" + id;
            } else {
                this.redireccionVer(id);
            }
        },

        pdf(id = null) {
            const targetId = id || this.id || this.arrViewCab?.id;
            window.open(base_url + "/almacen/movimientos/salida-no-contable/pdf/" + targetId, '_blank');
        },
    },
});

const formatFechaGlobal = typeof formatFecha !== 'undefined' ? formatFecha : function (fecha) {
    if (!fecha) return "";
    const parts = fecha.split('-');
    if (parts.length !== 3) return fecha;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
};

const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFechaGlobal;
App.mount("#myapp");
