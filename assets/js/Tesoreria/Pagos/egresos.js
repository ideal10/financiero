import Button from "../../Components/button.js";
import { formatNumber, parseDecimal, exportarPost } from "../../utils/generales.js?v=1.0.1";

const ENDPOINT = base_url + "/Tesoreria/Pagos/Egresos/Egresos";
const RUTA_WEB = base_url + "/tesoreria/pagos/egresos";

const crearEstadoInicial = () => ({
    consecutivo: "",
    id_orden: "",
    fecha: new Date().toISOString().split("T")[0],
    vigencia: String(new Date().getFullYear()),
    estado: "",
    concepto: "",
    forma_pago: "",
    numero_cheque: "",
    numero_transferencia: "",
    banco: {
        cuenta: "",
        cuenta_banco: "",
        nombre: "",
        nombre_cuenta: "",
        tipo: "",
        tercero: "",
    },
    medio_pago_ssf: {
        id: "",
        nombre: "",
        cuenta: "",
        tercero: "",
    },
    cuenta_tercero: "",
    numero_cuenta_tercero: "",
    cuentas_tercero: [],
    valor_orden: 0,
    valor_retenciones: 0,
    valor_pagar: 0,
    saldo_cxp: 0,
    obligacion: {},
});

const app = {
    components: {
        "app-button": Button,
    },

    data() {
        return {
            currentController: null,
            isLoading: false,

            // Modales
            isModalOrdenes: false,
            isModalCuentasBancarias: false,
            isModalMediosPago: false,

            // Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrBotones: [],
            arrData: [],

            // Filtros de egresos-buscar
            strBuscar: "",
            strOrden: "",
            strTercero: "",
            strEstado: "",
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal: new Date().toISOString().split("T")[0],

            // Filtros de modales
            strModalBuscar: "",
            strModalOrden: "",

            // Estado operativo
            ordenCargada: "",
            cuentaCajaDefault: { cuenta: "", nombre: "" },
            arrConsecutivos: [],
            alertas: [],
            errores: {},
            puedeEditar: true,
            puedeAnular: false,

            objForm: crearEstadoInicial(),
        };
    },

    async mounted() {
        const intPageVal = this.$refs.pageType ? this.$refs.pageType.value : 1;
        if (intPageVal == 2) {
            await this.getDatos();
        } else if (intPageVal == 3) {
            await this.getSearch(1, "buscar");
        } else {
            await this.getDatosIniciales();
        }
    },

    methods: {
        getDatosIniciales: async function () {
            this.isLoading = true;
            try {
                const response = await fetch(ENDPOINT + "/getDatosIniciales");
                const objData = await response.json();
                if (objData.status) {
                    this.objForm.vigencia = objData.vigencia;
                    this.objForm.fecha = objData.fecha;
                    this.cuentaCajaDefault = objData.cuenta_caja || { cuenta: "", nombre: "" };
                    this.puedeAnular = Boolean(objData.puede_anular);
                }
            } finally {
                this.isLoading = false;
            }
        },

        getDatos: async function () {
            const codigo = this.$refs.intConsecutivo ? this.$refs.intConsecutivo.value : "";
            const formData = new FormData();
            formData.append("codigo", codigo);
            this.isLoading = true;
            try {
                const response = await fetch(ENDPOINT + "/getDatos", { method: "POST", body: formData });
                const objData = await response.json();
                if (objData.status) {
                    this.objForm = {
                        ...crearEstadoInicial(),
                        ...objData.data,
                    };
                    this.ordenCargada = String(objData.data.id_orden || "");
                    this.cuentaCajaDefault = objData.cuenta_caja || { cuenta: "", nombre: "" };
                    this.alertas = objData.alertas || [];
                    this.arrConsecutivos = objData.consecutivos || [];
                    this.puedeEditar = Boolean(objData.puede_editar);
                    this.puedeAnular = Boolean(objData.puede_anular);
                } else if (objData.consecutivo) {
                    window.location.href = RUTA_WEB + "/ver/" + objData.consecutivo;
                } else {
                    window.location.href = RUTA_WEB + "/egresos-buscar";
                }
            } finally {
                this.isLoading = false;
            }
        },

        cargarOrden: async function (idOrden) {
            const ordenStr = String(idOrden || "").trim();
            if (!ordenStr) return;

            const formData = new FormData();
            formData.append("id_orden", ordenStr);

            this.isLoading = true;
            try {
                const response = await fetch(ENDPOINT + "/getOrden", { method: "POST", body: formData });
                const objData = await response.json();

                if (!objData.status) {
                    this.objForm.id_orden = this.ordenCargada;
                    Swal.fire("Atención!", objData.msg || "No se pudo cargar la obligación.", "warning");
                    return;
                }

                this.errores = {};
                this.alertas = objData.alertas || [];
                this.ordenCargada = String(objData.data.id_orden);

                const fechaActual = this.objForm.fecha;
                const vigenciaActual = this.objForm.vigencia;

                this.objForm = {
                    ...crearEstadoInicial(),
                    fecha: fechaActual,
                    vigencia: vigenciaActual,
                    id_orden: objData.data.id_orden,
                    concepto: objData.data.concepto || "",
                    valor_orden: objData.data.valor_orden || 0,
                    valor_retenciones: objData.data.valor_retenciones || 0,
                    valor_pagar: objData.data.valor_pagar || 0,
                    saldo_cxp: objData.data.saldo_cxp || 0,
                    cuenta_tercero: objData.data.cuenta_tercero || "",
                    cuentas_tercero: objData.data.cuentas_tercero || [],
                    obligacion: objData.data.obligacion || {},
                };

                if (this.alertas.length > 0) {
                    Swal.fire("Atención!", this.alertas.join("\n"), "warning");
                }
            } finally {
                this.isLoading = false;
            }
        },

        buscarOrden: async function () {
            if (this.isLoading) return;
            const ordenStr = String(this.objForm.id_orden || "").trim();
            if (!ordenStr || ordenStr === this.ordenCargada) return;
            await this.cargarOrden(ordenStr);
        },

        abrirModalOrdenes: function () {
            this.strModalBuscar = "";
            this.strModalOrden = "";
            this.isModalOrdenes = true;
            this.getSearch(1, "ordenes");
        },

        abrirModalBancos: function () {
            this.strModalBuscar = "";
            this.isModalCuentasBancarias = true;
            this.getSearch(1, "bancos");
        },

        abrirModalMediosPago: function () {
            this.strModalBuscar = "";
            this.isModalMediosPago = true;
            this.getSearch(1, "medios_pago");
        },

        onChangeFormaPago: function () {
            this.objForm.numero_cheque = "";
            this.objForm.numero_transferencia = "";
            this.errores = {
                ...this.errores,
                forma_pago: [],
                cuenta_banco: [],
                numero_cheque: [],
                numero_transferencia: [],
            };

            if (this.objForm.forma_pago === "caja") {
                this.objForm.banco = {
                    cuenta: this.cuentaCajaDefault.cuenta || "",
                    cuenta_banco: "",
                    nombre: this.cuentaCajaDefault.nombre || "",
                    nombre_cuenta: this.cuentaCajaDefault.nombre || "",
                    tipo: "Caja",
                    tercero: "",
                };
            } else {
                this.objForm.banco = {
                    cuenta: "",
                    cuenta_banco: "",
                    nombre: "",
                    nombre_cuenta: "",
                    tipo: "",
                    tercero: "",
                };
            }
        },

        onChangeCuentaTercero: function () {
            const sel = this.objForm.numero_cuenta_tercero;
            if (!sel) return;
            const encontrada = (this.objForm.cuentas_tercero || []).find(
                (c) => String(c.cuenta) === String(sel)
            );
            if (encontrada) {
                this.objForm.cuenta_tercero = `${encontrada.nombre || ""} ${encontrada.cuenta}`.trim();
            }
        },

        selectItem: async function (data, type = "") {
            if (type === "ordenes") {
                this.isModalOrdenes = false;
                await this.cargarOrden(data.id_orden);
            } else if (type === "bancos") {
                this.objForm.banco = {
                    cuenta: data.cuenta || "",
                    cuenta_banco: data.cuenta_banco || "",
                    nombre: data.nombre || "",
                    nombre_cuenta: data.nombre_cuenta || "",
                    tipo: data.tipo || "",
                    tercero: data.tercero || "",
                };
                this.isModalCuentasBancarias = false;

                if (this.objForm.forma_pago === "cheque" && data.cuenta_banco) {
                    const formData = new FormData();
                    formData.append("cuenta_banco", data.cuenta_banco);
                    this.isLoading = true;
                    try {
                        const response = await fetch(ENDPOINT + "/getSiguienteCheque", { method: "POST", body: formData });
                        const objData = await response.json();
                        if (objData.status && objData.cheque) {
                            this.objForm.numero_cheque = objData.cheque;
                        }
                    } finally {
                        this.isLoading = false;
                    }
                }
            } else if (type === "medios_pago") {
                this.objForm.medio_pago_ssf = {
                    id: String(data.medio_pago || ""),
                    nombre: data.nombre || "",
                    cuenta: data.cuenta || "",
                    tercero: data.cuenta_banco || "",
                };
                this.isModalMediosPago = false;
            }
        },

        getSearch: async function (intPagina = 1, tipoBusqueda = "buscar") {
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("tipo", tipoBusqueda);

            if (tipoBusqueda === "buscar") {
                formData.append("buscar", this.strBuscar);
                formData.append("orden", this.strOrden);
                formData.append("tercero", this.strTercero);
                formData.append("fecha_inicial", this.strFechaInicial);
                formData.append("fecha_final", this.strFechaFinal);
                formData.append("estado", this.strEstado);
            } else if (tipoBusqueda === "ordenes") {
                formData.append("buscar", this.strModalBuscar);
                formData.append("orden", this.strModalOrden);
            } else if (tipoBusqueda === "bancos") {
                formData.append("buscar", this.strModalBuscar);
                formData.append("forma_pago", this.objForm.forma_pago || "");
                const fuentes = (this.detalleObligacion || [])
                    .map((r) => (r.fuente ? r.fuente.codigo : ""))
                    .filter((f) => f !== "");
                formData.append("fuentes", JSON.stringify(fuentes));
            } else if (tipoBusqueda === "medios_pago") {
                formData.append("buscar", this.strModalBuscar);
            }

            this.isLoading = true;
            try {
                const response = await fetch(ENDPOINT + "/getBuscar", {
                    method: "POST",
                    body: formData,
                    signal,
                });
                const objData = await response.json();
                this.isLoading = false;

                this.arrData = objData.data || [];
                this.intInicioPagina = objData.start_page || 1;
                this.intTotalBotones = objData.limit_page || 1;
                this.intTotalPaginas = objData.total_pages || 1;
                this.intTotalResultados = objData.total_records || 0;
                if (objData.puede_anular !== undefined) {
                    this.puedeAnular = Boolean(objData.puede_anular);
                }

                this.getBotones();
            } catch (error) {
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                }
            }
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        validarFormularioCliente: function () {
            const errores = {};
            if (!this.tieneObligacion || !this.objForm.id_orden) {
                errores.id_orden = ["Debe seleccionar una obligación."];
            }
            if (!this.objForm.fecha) {
                errores.fecha = ["La fecha es obligatoria."];
            }
            if (!String(this.objForm.concepto || "").trim()) {
                errores.concepto = ["El concepto es obligatorio."];
            }

            if (this.tieneObligacion) {
                if (this.esSsf) {
                    if (!this.objForm.medio_pago_ssf || !this.objForm.medio_pago_ssf.id) {
                        errores.medio_pago_ssf = ["Debe seleccionar un medio de pago SSF."];
                    }
                } else {
                    if (!this.objForm.forma_pago) {
                        errores.forma_pago = ["Debe seleccionar una forma de pago."];
                    } else if (this.objForm.forma_pago === "cheque") {
                        if (!this.objForm.banco || !this.objForm.banco.cuenta_banco) {
                            errores.cuenta_banco = ["Debe seleccionar una cuenta bancaria."];
                        }
                        if (!String(this.objForm.numero_cheque || "").trim()) {
                            errores.numero_cheque = ["Debe ingresar el número de cheque."];
                        }
                    } else if (this.objForm.forma_pago === "transferencia") {
                        if (!this.objForm.banco || !this.objForm.banco.cuenta_banco) {
                            errores.cuenta_banco = ["Debe seleccionar una cuenta bancaria."];
                        }
                        if (!String(this.objForm.numero_transferencia || "").trim()) {
                            errores.numero_transferencia = ["Debe ingresar el número de transferencia."];
                        }
                    } else if (this.objForm.forma_pago === "caja") {
                        if (!this.objForm.banco || !this.objForm.banco.cuenta) {
                            errores.cuenta_banco = ["No hay cuenta contable de caja configurada."];
                        }
                    }
                }
            }

            this.errores = errores;
            return Object.keys(errores).length === 0;
        },

        save: async function () {
            const vue = this;
            if (!vue.validarFormularioCliente()) {
                Swal.fire("Error", "Por favor, revise los campos obligatorios.", "error");
                return;
            }

            const esEdicion = Boolean(vue.objForm.consecutivo);
            Swal.fire({
                title: esEdicion ? "¿Estás segur@ de actualizar?" : "¿Estás segur@ de guardar?",
                text: "",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: esEdicion ? "Sí, actualizar" : "Sí, guardar",
                cancelButtonText: "No, cancelar",
            }).then(async function (result) {
                if (!result.isConfirmed) return;

                const payload = {
                    consecutivo: vue.objForm.consecutivo || 0,
                    id_orden: vue.objForm.id_orden,
                    fecha: vue.objForm.fecha,
                    concepto: vue.objForm.concepto,
                    forma_pago: vue.objForm.forma_pago,
                    numero_cheque: vue.objForm.numero_cheque,
                    numero_transferencia: vue.objForm.numero_transferencia,
                    banco: vue.objForm.banco,
                    medio_pago_ssf: vue.objForm.medio_pago_ssf,
                    numero_cuenta_tercero: vue.objForm.numero_cuenta_tercero,
                };

                vue.isLoading = true;
                try {
                    const response = await fetch(ENDPOINT + "/guardar", {
                        method: "POST",
                        body: JSON.stringify(payload),
                    });
                    const objData = await response.json();
                    vue.isLoading = false;

                    if (objData.status) {
                        vue.errores = {};
                        Swal.fire(esEdicion ? "Actualizado" : "Guardado", objData.msg, "success");
                        if (esEdicion) {
                            vue.getDatos();
                        } else if (objData.id) {
                            setTimeout(function () {
                                window.location.href = RUTA_WEB + "/ver/" + objData.id;
                            }, 1500);
                        }
                    } else {
                        vue.errores = objData.errores ? objData.errores : {};
                        Swal.fire("Error", objData.msg || "No fue posible guardar el egreso.", "error");
                    }
                } catch (e) {
                    vue.isLoading = false;
                    Swal.fire("Error", "Error de comunicación con el servidor.", "error");
                }
            });
        },

        del: function (id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Estás segur@ de anular?",
                text: "Al anular se liberará la obligación, el cheque y los registros contables/presupuestales.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar",
            }).then(async function (result) {
                if (!result.isConfirmed) return;

                const formData = new FormData();
                formData.append("id", id);
                vueObj.isLoading = true;
                try {
                    const response = await fetch(ENDPOINT + "/delDatos", { method: "POST", body: formData });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Estado actualizado", objData.msg, "success");
                        if (vueObj.$refs.pageType && vueObj.$refs.pageType.value == 2) {
                            vueObj.objForm.estado = "N";
                            vueObj.puedeEditar = false;
                            vueObj.puedeAnular = false;
                        } else {
                            vueObj.getSearch(vueObj.intPagina, "buscar");
                        }
                    } else {
                        Swal.fire("Error", objData.msg || "No se pudo anular.", "error");
                    }
                } catch (e) {
                    vueObj.isLoading = false;
                    Swal.fire("Error", "Error de comunicación con el servidor.", "error");
                }
            });
        },

        showTab: function (tab) {
            const tabs = this.$refs.rTabs.children;
            const tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active");
            }
            tabs[tab - 1].classList.add("active");
            tabsContent[tab - 1].classList.add("active");
        },

        nextItem: function (type = "") {
            let id = this.objForm.consecutivo;
            const index = this.arrConsecutivos.findIndex((e) => String(e.id) === String(id));
            if (type === "next") {
                if (index >= 0 && this.arrConsecutivos[index + 1]) {
                    id = this.arrConsecutivos[index + 1].id;
                } else {
                    return;
                }
            } else if (type === "prev") {
                if (index > 0 && this.arrConsecutivos[index - 1]) {
                    id = this.arrConsecutivos[index - 1].id;
                } else {
                    return;
                }
            }
            if (!id) return;
            window.location.href = RUTA_WEB + "/ver/" + id;
        },

        exportData: function () {
            if (this.intTotalResultados === 0 || this.arrData.length === 0) {
                Swal.fire("Atención!", "No puede exportar sin datos.", "warning");
                return false;
            }

            const filtros = {
                buscar: this.strBuscar,
                orden: this.strOrden,
                tercero: this.strTercero,
                fecha_inicial: this.strFechaInicial,
                fecha_final: this.strFechaFinal,
                estado: this.strEstado,
            };

            exportarPost(ENDPOINT + "/excelBuscar", filtros);
        },

        formatFormaPago: function (item) {
            const pago = String(item.pago || "").trim();
            if (pago) {
                return pago.charAt(0).toUpperCase() + pago.slice(1);
            }
            return item.medio_pago_ssf ? `SSF - ${item.medio_pago_ssf}` : "SSF";
        },

        pdf: function (id) {
            window.open(RUTA_WEB + "/pdf/" + id, "_blank");
        },

        view: function (id) {
            window.location.href = RUTA_WEB + "/ver/" + id;
        },
    },

    computed: {
        tieneObligacion: function () {
            return Boolean(this.objForm.obligacion && this.objForm.obligacion.consecutivo);
        },

        esSsf: function () {
            return this.tieneObligacion && String(this.objForm.obligacion.medio_pago) === "2";
        },

        detalleObligacion: function () {
            return (this.objForm.obligacion && this.objForm.obligacion.detalle) || [];
        },

        pagosAnterioresObligacion: function () {
            return (this.objForm.obligacion && this.objForm.obligacion.pagos_anteriores) || [];
        },

        descuentosObligacion: function () {
            return (this.objForm.obligacion && this.objForm.obligacion.descuentos) || [];
        },

        totalSaldoActual: function () {
            return this.detalleObligacion.reduce((acc, e) => {
                const saldo = e.saldo_actual !== undefined ? e.saldo_actual : e.saldo;
                return acc + (parseFloat(parseDecimal(saldo)) || 0);
            }, 0);
        },

        totalOrden: function () {
            return this.detalleObligacion.reduce((acc, e) => {
                return acc + (parseFloat(parseDecimal(e.saldo)) || 0);
            }, 0);
        },

        totalPagosAnteriores: function () {
            return this.pagosAnterioresObligacion.reduce((acc, e) => {
                return e.pagos ? acc + (parseFloat(parseDecimal(e.valor)) || 0) : acc;
            }, 0);
        },

        totalRetenciones: function () {
            return this.descuentosObligacion.reduce((acc, e) => {
                return acc + (parseFloat(parseDecimal(e.valor)) || 0);
            }, 0);
        },
    },
};

const VueApp = Vue.createApp(app);
VueApp.config.globalProperties.$formatNumber = formatNumber;
VueApp.config.globalProperties.$parseDecimal = parseDecimal;
window.app = VueApp.mount("#myapp");
