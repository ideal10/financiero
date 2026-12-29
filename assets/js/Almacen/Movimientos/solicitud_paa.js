/**
 * Almacén > Plan anual de adquisiciones > Solicitudes y Aprobar solicitudes:
 * crear (tipo_pagina 1), ver (2) and buscar (3). Both options share the views
 * of Vistas/Almacen/Movimientos/SolicitudPaa and differ in their controller
 * (SolicitudPaaController, AprobarSolicitudPaaController). The rules are the
 * server's (see docs/es/almacen/solicitudes-paa.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { dmy, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { comunPaa, enCampo, formularioPaa } from "./paa_formulario.js";
import Button from "../../Components/button.js";

const APROBAR = "/almacen/movimientos/aprobar-solicitud-paa/";
const esRevisor = window.location.pathname.includes(APROBAR);
const urlBase = base_url + (esRevisor ? APROBAR : "/almacen/movimientos/solicitud-paa/");
const CERTIFICADO = "C";
const sinTildes = (texto) => texto.trim().toLowerCase().normalize("NFD").replace(/\p{M}/gu, "");

const app = {
    mixins: [comunPaa(urlBase), formularioPaa],
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            arrVigencias: [],

            // Crear y ver
            strTipo: CERTIFICADO,
            objPaa: null,
            objSaldo: { current_year: 0, certified: 0, pending: 0, available: 0, minimum: 0 },
            objCertificado: { date: "", value: "", complement: "" },
            arrCertificar: [],
            strMotivo: "",
            strGuardado: "",
            objEmpleado: null,
            arrEmpleados: [],
            blnModalEmpleados: false,
            strBuscarEmpleado: "",

            // Crear: elegir el PAA
            blnModalPaas: false,
            blnBuscandoPaas: false,
            strVigenciaPaas: "",
            strBuscarPaa: "",
            arrPaas: [],

            // Ver
            isEditable: false,
            puedeRevisar: false,
            objSolicitud: null,
            objVecinos: { previous: null, next: null },
            objCertificadoPaa: null,
            strFechaCertificado: "",
            objPaaSolicitado: null,
            arrCambios: [],
            arrAgregados: [],
            arrQuitados: [],
            arrAlmacen: [],
            strObservacion: "",
            strError: "",

            // Buscar
            arrTipos: [],
            arrEstadosSolicitud: [],
            objBuscar: { vigencia: "", tipo: "", estado: "", texto: "" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
        };
    },
    computed: {
        isCertificado() {
            return this.strTipo === CERTIFICADO;
        },
        huellaFormulario() {
            return huella([
                this.objPaa?.id ?? 0,
                this.objEmpleado?.document ?? "",
                this.objEmpleado?.position ?? 0,
                ...(this.isCertificado
                    ? [this.objCertificado, [...this.arrCertificar].sort()]
                    : [this.strMotivo, this.objForm, this.arrCodigos.map((producto) => producto.code)]),
            ]);
        },
        /** The keeper corrects what a certificate already issued says. */
        puedeCambiarCertificado() {
            return this.puedeRevisar && Boolean(this.objCertificadoPaa) && !this.objCertificadoPaa.annulled;
        },
        hayCambiosCertificado() {
            const { date, warehouse } = this.objCertificadoPaa ?? {};
            return this.puedeCambiarCertificado && (this.strFechaCertificado !== date || huella([...this.arrAlmacen].sort()) !== huella([...warehouse].sort()));
        },
        /** Whether the entry was modified after its certificate was asked for. */
        cambioPaa() {
            return this.isCertificado && this.arrCambios.length + this.arrAgregados.length + this.arrQuitados.length > 0;
        },
        hayCambios() {
            if (this.hayCambiosCertificado) {
                return true;
            }
            const editando = this.intTipoPagina === 1 || (this.intTipoPagina === 2 && this.isEditable);
            return editando && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
        },
        excedeSaldo() {
            const valor = this.isEditable || this.intTipoPagina === 1 ? parseNumber(this.objCertificado.value) : Number(this.objSolicitud?.status === "P" && this.objSolicitud.value);
            return this.isCertificado && valor > this.objSaldo.available;
        },
        /** What is still missing. The server checks it all again. */
        faltan() {
            const sinEmpleado = this.objEmpleado ? [] : ["el empleado que solicita"];
            if (!this.objPaa) {
                return [...sinEmpleado, "el PAA"];
            }
            if (!this.isCertificado) {
                return [...sinEmpleado, ...(this.strMotivo.trim() ? [] : ["el motivo de la modificación"]), ...this.faltanFormulario];
            }
            return [...sinEmpleado, ...Object.entries({
                "la fecha del certificado": !this.objCertificado.date,
                "el valor a certificar": !parseNumber(this.objCertificado.value),
                "un código UNSPSC": !this.arrCertificar.length,
            }).filter(([, falta]) => falta).map(([nombre]) => nombre)];
        },
        empleadosFiltrados() {
            const palabras = sinTildes(this.strBuscarEmpleado).split(/\s+/);
            return this.arrEmpleados.filter(({ document, name, position_name }) => {
                const texto = sinTildes(`${document} ${name} ${position_name}`);
                return palabras.every((palabra) => texto.includes(palabra));
            });
        },
        puedeResolver() {
            return this.puedeRevisar && this.objSolicitud?.status === "P";
        },
        codigosSolicitados() {
            return this.arrCertificar.map((codigo) => this.objPaa.codes.find((producto) => producto.code === codigo) ?? { code: codigo, name: "" });
        },
        notaVer() {
            const { status, remark, reviewer } = this.objSolicitud;
            if (status === "D") {
                return `Devuelta por ${reviewer}: ${remark}${this.isEditable ? " Corríjala y guárdela para enviarla de nuevo." : ""}`;
            }
            if (status === "P") {
                if (this.puedeRevisar) {
                    return this.isCertificado ? "Al aprobarla se expide el certificado con la fecha solicitada." : "Al aprobarla se modifica el PAA.";
                }
                return this.isEditable ? "Pendiente de aprobación: todavía puede cambiarla o anularla." : "Pendiente de aprobación.";
            }
            if (status === "N") {
                return "Anulada. Solo puede consultarla.";
            }
            return `Aprobada por ${reviewer}. ${this.puedeRevisar && this.objCertificadoPaa && !this.objCertificadoPaa.annulled ? "Puede cambiar la fecha del certificado y los códigos que ingresan al almacén." : "Ya no se puede cambiar."}`;
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
        },
    },
    mounted() {
        this.intTipoPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intTipoPagina === 1) {
            this.getDatosIniciales();
        } else if (this.intTipoPagina === 2) {
            this.isEditable = this.$refs.isEditable.value === "1";
            this.puedeRevisar = this.$refs.puedeRevisar.value === "1";
            this.getDatos(this.$refs.intId.value);
        } else if (this.intTipoPagina === 3) {
            this.getFiltros();
        }
    },
    methods: {
        dmy,

        /** A full load, so the toolbar shows only the actions that request takes. */
        ver(id) {
            window.location.href = urlBase + "ver/" + id;
        },
        claseEstado(estado) {
            return { P: "badge-warning", D: "badge-danger", A: "badge-success", N: "badge-danger" }[estado];
        },
        /** Posts an action and, once done, tells it and opens the request. */
        async ejecutar(metodo, datos, titulo) {
            this.isLoading = true;
            const objData = await this.post(metodo, datos);
            this.isLoading = false;
            if (objData.status) {
                await Swal.fire({ icon: "success", title: titulo, text: objData.msg, confirmButtonText: "Continuar", timer: 2500 });
                permitirSalida();
                this.ver(objData.id ?? this.objSolicitud.id);
            } else if (!objData.repetido) {
                this.alerta(objData.msg);
            }
            return objData;
        },

        // Crear

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.cargarOpciones(objData);
            this.arrEmpleados = objData.empleados;
            this.arrVigencias = objData.vigencias;
            this.objCertificado.date = objData.fecha;
            const actual = objData.fecha.slice(0, 4);
            this.strVigenciaPaas = objData.vigencias.includes(actual) ? actual : (objData.vigencias[0] ?? "");
            this.strGuardado = this.huellaFormulario;
        },
        abrirPaas() {
            this.blnModalPaas = true;
            this.getPaas();
            this.$nextTick(() => this.$refs.buscarPaa.focus());
        },
        buscarPaasConPausa() {
            clearTimeout(this.intPausaPaas);
            this.intPausaPaas = setTimeout(() => this.getPaas(), 300);
        },
        async getPaas() {
            const filtro = { vigencia: this.strVigenciaPaas, buscar: this.strBuscarPaa };
            this.blnBuscandoPaas = true;
            const objData = await this.post("paas", filtro);
            if (filtro.vigencia !== this.strVigenciaPaas || filtro.buscar !== this.strBuscarPaa) {
                return; // A newer search is on its way.
            }
            this.blnBuscandoPaas = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrPaas = objData.data;
        },
        async elegirPaa({ id }) {
            this.blnModalPaas = false;
            this.isLoading = true;
            const objData = await this.post("paa", { id });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objPaa = objData.paa;
            this.objSaldo = objData.saldo;
            // With a single code there is nothing to choose.
            this.arrCertificar = objData.paa.codes.length === 1 ? [objData.paa.codes[0].code] : [];
            this.cargarFormulario(objData.paa);
        },
        abrirEmpleados() {
            this.strBuscarEmpleado = "";
            this.blnModalEmpleados = true;
            this.$nextTick(() => this.$refs.buscarEmpleado.focus());
        },
        /** One who holds two positions is listed once for each. */
        esEmpleado({ document, position }) {
            return this.objEmpleado?.document === document && this.objEmpleado.position === position;
        },
        elegirEmpleado(empleado) {
            this.objEmpleado = empleado;
            this.blnModalEmpleados = false;
        },
        marcarCodigos() {
            const codigos = this.objPaa.codes.map((producto) => producto.code);
            this.arrCertificar = this.arrCertificar.length === codigos.length ? [] : codigos;
        },

        // Crear y ver

        async save() {
            const isEdicion = this.intTipoPagina === 2;
            if (this.isLoading || (isEdicion && !this.isEditable)) {
                return;
            }
            if (this.faltan.length) {
                this.alerta(`Falta ${this.faltan.join(", ")}.`);
                return;
            }
            // A returned one may go back as it is, once what was missing was solved elsewhere.
            if (isEdicion && !this.hayCambios && !this.cambioPaa && this.objSolicitud.status !== "D") {
                this.alerta("No hay cambios por guardar.");
                return;
            }
            const que = this.isCertificado ? "el certificado" : "la modificación";
            if (await this.confirmar(isEdicion ? `¿Guardar la solicitud ${this.objSolicitud.number}?` : `¿Solicitar ${que} del PAA ${this.objPaa.number}?`, "Queda pendiente de aprobación.", "Sí, guardar")) {
                await this.enviar(false);
            }
        },
        /** A modification that repeats another entry is saved only when the user confirms it. */
        async enviar(aceptaRepetido) {
            const datos = this.isCertificado
                ? { ...this.objCertificado, value: parseNumber(this.objCertificado.value), codes: this.arrCertificar.join(" ") }
                : { ...this.envioFormulario(aceptaRepetido), reason: this.strMotivo };
            const objData = await this.ejecutar("guardar", { ...datos, type: this.strTipo, employee_document: this.objEmpleado.document, employee_position: this.objEmpleado.position, plan_id: this.objPaa.id, id: this.objSolicitud?.id ?? 0 }, "Guardada");
            if (objData.repetido && (await this.confirmar("Ya existe un PAA igual", `${objData.msg} ¿Guardar la solicitud de todas formas?`, "Sí, guardar"))) {
                await this.enviar(true);
            }
        },

        // Ver

        async getDatos(id) {
            this.isLoading = true;
            const objData = await this.post("datos", { id });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const solicitud = objData.solicitud;
            this.strTipo = solicitud.type;
            this.objEmpleado = solicitud.employee;
            this.objPaa = objData.paa;
            this.objSaldo = objData.saldo;
            this.objVecinos = objData.vecinos;
            this.arrCambios = objData.cambios;
            this.arrAgregados = objData.codigos_agregados;
            this.arrQuitados = objData.codigos_quitados;
            if (this.isCertificado) {
                this.arrCertificar = objData.codigos;
                this.objCertificado = { date: solicitud.certificate_date, value: enCampo(solicitud.value), complement: solicitud.complement };
                this.objCertificadoPaa = objData.certificado;
                this.strFechaCertificado = objData.certificado?.date ?? "";
                this.arrAlmacen = [...(objData.certificado?.warehouse ?? [])];
                this.objPaaSolicitado = objData.paa_solicitado;
            } else {
                this.strMotivo = solicitud.reason;
                this.cargarFormulario(objData.propuesta);
            }
            if (this.isEditable) {
                this.cargarOpciones(objData);
                this.arrEmpleados = objData.empleados;
                this.strGuardado = this.huellaFormulario;
            }
            this.objSolicitud = solicitud;
        },
        /** The request's PDF, which prints what is saved. */
        solicitudPdf() {
            if (this.hayCambios) {
                this.alerta("Guarde los cambios antes de descargar la solicitud.");
                return;
            }
            this.enviarFormulario("pdf", { id: this.objSolicitud.id });
        },
        /** The certificate's PDF, only in the warehouse keeper's screen. */
        certificado() {
            this.enviarFormulario("certificado", { id: this.objSolicitud.id });
        },
        async anular() {
            if (!this.isLoading && this.objSolicitud && (await this.confirmar(`¿Anular la solicitud ${this.objSolicitud.number}?`, "No se puede deshacer.", "Sí, anular"))) {
                await this.ejecutar("anular", { id: this.objSolicitud.id }, "Anulada");
            }
        },

        // Aprobar solicitudes

        async aprobar() {
            const efecto = this.isCertificado
                ? `Se expide el certificado por ${this.$formatNumber(this.objSolicitud.value)} con fecha ${dmy(this.objSolicitud.certificate_date)}.`
                : `Se modifica el PAA ${this.objPaa.number}.`;
            if (!this.isLoading && (await this.confirmar(`¿Aprobar la solicitud ${this.objSolicitud.number}?`, efecto, "Sí, aprobar"))) {
                await this.ejecutar("aprobar", { id: this.objSolicitud.id, warehouse_codes: this.arrAlmacen.join(" ") }, "Aprobada");
            }
        },
        async devolver() {
            if (this.isLoading) {
                return;
            }
            if (!this.strObservacion.trim()) {
                await this.alerta("Escriba en la observación qué se debe corregir.");
                this.$refs.observacion.focus();
                return;
            }
            if (await this.confirmar(`¿Devolver la solicitud ${this.objSolicitud.number}?`, "Quien la solicitó podrá corregirla y enviarla de nuevo.", "Sí, devolver")) {
                await this.ejecutar("devolver", { id: this.objSolicitud.id, remark: this.strObservacion }, "Devuelta");
            }
        },
        async guardarCertificado() {
            if (this.isLoading || !this.puedeCambiarCertificado) {
                return;
            }
            if (!this.strFechaCertificado || !this.hayCambiosCertificado) {
                this.alerta(this.strFechaCertificado ? "No hay cambios por guardar." : "Falta la fecha del certificado.");
                return;
            }
            if (await this.confirmar(`¿Guardar los cambios del certificado ${this.objCertificadoPaa.number}?`, "Salen en el PDF del certificado.", "Sí, guardar")) {
                await this.ejecutar("cambiar-certificado", { id: this.objSolicitud.id, date: this.strFechaCertificado, warehouse_codes: this.arrAlmacen.join(" ") }, "Guardado");
            }
        },

        // Buscar

        async getFiltros() {
            const objData = await this.post("filtros");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrVigencias = objData.vigencias;
            this.arrTipos = objData.tipos;
            this.arrEstadosSolicitud = objData.estados;
            this.objBuscar.vigencia = objData.vigencia;
            this.getBusqueda(1);
        },
        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },
    },
};

const App = Vue.createApp(app);
/* viewFormatNumber() shows the number 0 as blank; here a zero is written. */
App.config.globalProperties.$formatNumber = (valor) => viewFormatNumber(Number(valor) || "0");
App.component("estado-formulario", EstadoFormulario);
App.component("app-button", Button);
App.mount("#myapp");
