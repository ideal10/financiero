import Button from "../../Components/button.js";
import { formatNumber, cleanFormatNumber, parseDecimal, exportarPost } from "../../utils/generales.js?v=1.0.1";

const ENDPOINT = base_url + "/Tesoreria/Pagos/Egresos/Egresos";
const RUTA_WEB = base_url + "/tesoreria/pagos/egresos";

const crearEstadoInicial = () => ({
    consecutivo: "",
    id_orden: "",
    fecha: new Date().toISOString().split("T")[0],
    vigencia: String(new Date().getFullYear()),
    estado: "",
    concepto: "",
    permite_parcial: true,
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
    valor_obligacion_bruto: 0,
    valor_obligacion_retenciones: 0,
    valor_obligacion_neto: 0,
    pagado_previo_bruto: 0,
    pagado_previo_retenciones: 0,
    pagado_previo_neto: 0,
    saldo_bruto_disponible: 0,
    saldo_retenciones_disponible: 0,
    saldo_neto_disponible: 0,
    valor_orden: 0,
    valor_retenciones: 0,
    valor_pagar: 0,
    saldo_cxp: 0,
    egresos_previos: [],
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
            isModalCajas: false,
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
            permiteParcial: true,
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
                    this.permiteParcial = Boolean(objData.permite_parcial);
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
                    this.permiteParcial = Boolean(objData.data.permite_parcial);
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
                this.permiteParcial = Boolean(objData.data.permite_parcial);

                const fechaActual = this.objForm.fecha;
                const vigenciaActual = this.objForm.vigencia;

                this.objForm = {
                    ...crearEstadoInicial(),
                    ...objData.data,
                    fecha: fechaActual,
                    vigencia: vigenciaActual,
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

        abrirModalCajas: function () {
            this.strModalBuscar = "";
            this.isModalCajas = true;
            this.getSearch(1, "cajas");
        },

        abrirModalMediosPago: function () {
            this.strModalBuscar = "";
            this.isModalMediosPago = true;
            this.getSearch(1, "medios_pago");
        },

        formatInputNumber: function (data, conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        onInputValorRubro: function (rubro) {
            if (!rubro) return;
            this.formatInputNumber(rubro, "valor_aplicar_formato", "valor_aplicar");
            this.recalcularRubroEgreso(rubro);
            this.validarRubroEgreso(rubro);
        },

        recalcularRubroEgreso: function (rubro) {
            const valorBruto = Math.round((parseFloat(parseDecimal(rubro.valor_aplicar)) || 0) * 100) / 100;
            const saldoBruto = Math.round((parseFloat(parseDecimal(rubro.saldo_disponible)) || 0) * 100) / 100;
            const saldoRet = Math.round((parseFloat(parseDecimal(rubro.saldo_retencion_disponible)) || 0) * 100) / 100;

            let valorRet = 0;
            if (valorBruto <= 0) {
                valorRet = 0;
            } else if (Math.abs(valorBruto - saldoBruto) < 0.005) {
                valorRet = saldoRet;
            } else {
                valorRet = saldoBruto > 0
                    ? Math.round(((valorBruto / saldoBruto) * saldoRet) * 100) / 100
                    : 0;
                valorRet = Math.min(valorRet, saldoRet, valorBruto);
            }

            rubro.valor_retencion_egreso = valorRet;
            rubro.valor_neto_egreso = Math.round((valorBruto - valorRet) * 100) / 100;
        },

        validarRubroEgreso: function (rubro) {
            if (!rubro) return true;
            const errores = [];
            const valor = parseFloat(parseDecimal(rubro.valor_aplicar));
            const saldoDisp = parseFloat(parseDecimal(rubro.saldo_disponible));

            if (isNaN(valor) || valor < 0) {
                errores.push("El valor no puede ser menor a cero.");
            } else if (!isNaN(saldoDisp) && valor > saldoDisp + 0.001) {
                errores.push(`El valor no puede superar el saldo disponible (${formatNumber(parseDecimal(saldoDisp))}).`);
            }

            rubro.errores_egreso = errores;
            this.actualizarErroresDetalle();
            return errores.length === 0;
        },

        actualizarErroresDetalle: function () {
            const detalle = this.detalleObligacion;
            const tieneErrorRubro = detalle.some(
                (r) => r && Array.isArray(r.errores_egreso) && r.errores_egreso.length > 0
            );
            const totalInvalido = detalle.length > 0 && this.totalEgresoBruto <= 0;

            const mensajes = [];
            if (tieneErrorRubro) {
                mensajes.push("Algunos valores de los rubros superan el saldo disponible o no son válidos.");
            }
            if (totalInvalido) {
                mensajes.push("El valor total a pagar del egreso debe ser mayor a cero.");
            }

            if (mensajes.length > 0 || (this.errores && this.errores.detalle)) {
                this.errores = {
                    ...this.errores,
                    detalle: mensajes,
                };
            }
        },

        validarRubrosEgreso: function () {
            const detalle = this.detalleObligacion;
            let esValido = true;
            for (let i = 0; i < detalle.length; i++) {
                if (!this.validarRubroEgreso(detalle[i])) {
                    esValido = false;
                }
            }
            if (detalle.length > 0 && this.totalEgresoBruto <= 0) {
                esValido = false;
            }
            this.actualizarErroresDetalle();
            return esValido;
        },

        saldarTotal: function () {
            const detalle = this.detalleObligacion;
            for (let i = 0; i < detalle.length; i++) {
                const r = detalle[i];
                const saldo = parseFloat(parseDecimal(r.saldo_disponible)) || 0;
                r.valor_aplicar = saldo;
                r.valor_aplicar_formato = formatNumber(parseDecimal(saldo));
                this.recalcularRubroEgreso(r);
                r.errores_egreso = [];
            }
            this.actualizarErroresDetalle();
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

            this.objForm.banco = {
                cuenta: "",
                cuenta_banco: "",
                nombre: "",
                nombre_cuenta: "",
                tipo: this.objForm.forma_pago === "caja" ? "Caja" : "",
                tercero: "",
            };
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
            } else if (type === "cajas") {
                this.objForm.banco = {
                    cuenta: data.cuenta || "",
                    cuenta_banco: "",
                    nombre: data.nombre || "",
                    nombre_cuenta: data.nombre || "",
                    tipo: "Caja",
                    tercero: "",
                };
                this.errores = { ...this.errores, cuenta_banco: [] };
                this.isModalCajas = false;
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
                const rubrosActivos = this.detalleObligacion.filter(
                    (r) => (parseFloat(parseDecimal(r.valor_aplicar)) || 0) > 0
                );
                const fuenteSrc = rubrosActivos.length > 0 ? rubrosActivos : this.detalleObligacion;
                const fuentes = fuenteSrc
                    .map((r) => (r.fuente ? r.fuente.codigo : ""))
                    .filter((f) => f !== "");
                formData.append("fuentes", JSON.stringify(fuentes));
            } else if (tipoBusqueda === "cajas") {
                formData.append("buscar", this.strModalBuscar);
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
                    } else if (this.objForm.forma_pago === "cheque" || this.objForm.forma_pago === "transferencia") {
                        if (!this.objForm.banco || !this.objForm.banco.cuenta_banco) {
                            errores.cuenta_banco = ["Debe seleccionar una cuenta bancaria."];
                        }
                    } else if (this.objForm.forma_pago === "caja") {
                        if (!this.objForm.banco || !this.objForm.banco.cuenta) {
                            errores.cuenta_banco = ["Debe seleccionar una cuenta de caja."];
                        }
                    }
                }
            }

            this.errores = errores;
            const rubrosValidos = this.validarRubrosEgreso();
            return Object.keys(errores).length === 0 && rubrosValidos;
        },

        save: async function () {
            const vue = this;
            if (!vue.validarFormularioCliente()) {
                if (vue.errores && vue.errores.detalle && vue.errores.detalle.length > 0) {
                    vue.showTab(1);
                }
                Swal.fire("Error", "Por favor, revise los campos obligatorios y los valores a pagar.", "error");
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

                const detallePayload = vue.detalleObligacion.map((r) => ({
                    id_orden_det: r.id_orden_det,
                    valor_aplicar: parseFloat(parseDecimal(r.valor_aplicar)) || 0,
                }));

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
                    detalle: detallePayload,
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
                        if (objData.errores && objData.errores.detalle_rubros) {
                            vue.objForm.obligacion.detalle = objData.errores.detalle_rubros;
                        }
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
                text: "Al anular se restaurará el saldo en la obligación y se liberarán el cheque y los registros contables/presupuestales.",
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

        descuentosObligacion: function () {
            return (this.objForm.obligacion && this.objForm.obligacion.descuentos) || [];
        },

        totalObligado: function () {
            return this.detalleObligacion.reduce((acc, e) => {
                const v = e.valor_obligado !== undefined ? e.valor_obligado : e.saldo;
                return acc + (parseFloat(parseDecimal(v)) || 0);
            }, 0);
        },

        totalPagadoPrevio: function () {
            return this.detalleObligacion.reduce((acc, e) => {
                return acc + (parseFloat(parseDecimal(e.pagado_previo_bruto)) || 0);
            }, 0);
        },

        totalSaldoDisponible: function () {
            return this.detalleObligacion.reduce((acc, e) => {
                const v = e.saldo_disponible !== undefined ? e.saldo_disponible : e.saldo;
                return acc + (parseFloat(parseDecimal(v)) || 0);
            }, 0);
        },

        totalEgresoBruto: function () {
            return Math.round(
                this.detalleObligacion.reduce((acc, e) => {
                    return acc + (parseFloat(parseDecimal(e.valor_aplicar)) || 0);
                }, 0) * 100
            ) / 100;
        },

        totalEgresoRetenciones: function () {
            return Math.round(
                this.detalleObligacion.reduce((acc, e) => {
                    return acc + (parseFloat(parseDecimal(e.valor_retencion_egreso)) || 0);
                }, 0) * 100
            ) / 100;
        },

        totalEgresoNeto: function () {
            return Math.round(
                this.detalleObligacion.reduce((acc, e) => {
                    return acc + (parseFloat(parseDecimal(e.valor_neto_egreso)) || 0);
                }, 0) * 100
            ) / 100;
        },

        saldoRestanteObligacion: function () {
            return Math.max(0, Math.round((this.totalSaldoDisponible - this.totalEgresoBruto) * 100) / 100);
        },

        totalRetencionesObligacion: function () {
            return this.descuentosObligacion.reduce((acc, e) => {
                return acc + (parseFloat(parseDecimal(e.valor)) || 0);
            }, 0);
        },
    },
};

const VueApp = Vue.createApp(app);
VueApp.config.globalProperties.$formatNumber = formatNumber;
VueApp.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
VueApp.config.globalProperties.$parseDecimal = parseDecimal;
window.app = VueApp.mount("#myapp");
