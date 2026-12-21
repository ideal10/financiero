/**
 * Tesorería > Liquidaciones > Liquidación recaudo transferencia: crear
 * (tipo_pagina 1), ver (2) and buscar (3), and the same Ver and Buscar under
 * Contabilidad > Herramientas > Reflejar (modo "reflejar", where Ver only
 * reflects). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/LiquidacionTransferenciaController.php
 * and app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarLiquidacionTransferenciaController.php,
 * which read and save it through Modules\Tesoreria\LiquidacionTransferencia as
 * LiquidacionesController did (see docs/es/tesoreria/liquidacion-transferencia.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlLiquidaciones = base_url + "/tesoreria/liquidaciones/transferencia/";
const urlReflejar = base_url + "/contabilidad/herramientas/liquidacion-transferencia/";

/** Y-m-d of a local date. */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const sinFuente = () => ({ code: "", name: "" });
const sinIngreso = () => ({ code: "", name: "", type: "", sources: [] });

/** What Crear and Ver can change and save. */
const editables = (vue) => ({
    fecha: vue.strFecha,
    tercero: vue.objTercero.codigo,
    causacion: vue.strCausacion,
    medioPago: vue.strMedioPago,
    concepto: vue.strConcepto,
    detalle: vue.arrDetalle,
});

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            /** "" under Tesorería, "reflejar" under Contabilidad > Reflejar. */
            strModo: "",
            isEditable: false,

            // Crear and Ver
            strFecha: fechaLocal(hoy),
            strCausacion: "1",
            strMedioPago: "CSF",
            objTercero: { codigo: "", nombre: "" },
            strConcepto: "",
            arrDetalle: [],
            strGuardado: "",
            // The line being added
            objIngreso: sinIngreso(),
            objFuente: sinFuente(),
            strSeccion: "",
            strValor: "",
            arrIngresos: [],
            arrSecciones: [],
            // Pickers
            strModal: "",
            strBuscarModal: "",
            arrTerceros: [],
            intBusquedaTerceros: 0,
            idEsperaBusqueda: null,
            objModales: {
                terceros: { titulo: "Terceros", placeholder: "Documento o nombre" },
                ingresos: { titulo: "Ingresos", placeholder: "Código o nombre" },
                fuentes: { titulo: "Fuentes", placeholder: "" },
            },

            // Buscar
            isFiltrosOcultos: false,
            objBuscar: { fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy), codigo: "", documento: "", buscar: "" },
            /** The filters of the last search, which the Excel repeats on the server. */
            objBuscado: null,
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            objLiquidacion: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        isReflejar() {
            return this.strModo === "reflejar";
        },
        urlBase() {
            return this.isReflejar ? urlReflejar : urlLiquidaciones;
        },
        /** The amounts are added in cents, as the server does. */
        totalValor() {
            return this.arrDetalle.reduce((total, linea) => total + Math.round(Number(linea.valor) * 100), 0) / 100;
        },
        valorNumerico() {
            return Number(this.strValor.replace(/,/g, ""));
        },
        ingresosFiltrados() {
            const texto = this.strBuscarModal.trim().toLowerCase();
            return this.arrIngresos.filter((ingreso) => texto === "" || `${ingreso.code} ${ingreso.name}`.toLowerCase().includes(texto));
        },
        /**
         * Crear: something was typed or chosen. Ver: it differs from what is
         * saved (only while it can be saved).
         */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return huella(editables(this)) !== this.strGuardado;
            }
            if (this.intTipoPagina === 2) {
                return this.isEditable && this.strGuardado !== "" && huella(editables(this)) !== this.strGuardado;
            }
            return false;
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            const botones = [];
            for (let pagina = inicio; pagina <= fin; pagina++) {
                botones.push(pagina);
            }
            return botones;
        },
    },
    async mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        this.strModo = this.$refs.modo?.value ?? "";
        if (pageType === 1) {
            this.isEditable = true;
            protegerSalida(() => this.hayCambios);
            await this.getDatosIniciales();
            this.strGuardado = huella(editables(this));
        } else if (pageType === 2) {
            this.isEditable = Boolean(this.$refs.editable?.value);
            protegerSalida(() => this.hayCambios);
            if (this.isEditable) {
                await this.getDatosIniciales();
            }
            await this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda(1);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(this.urlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({
                icon: "question",
                title: titulo,
                text: texto,
                showCancelButton: true,
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar",
            });
            return result.isConfirmed;
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        /** The badge's colour: reversed and annulled in red, collected (paid) in blue, active in green. */
        claseEstado(estado, recaudo) {
            if (estado === "N" || estado === "R") {
                return "badge-danger";
            }
            return recaudo || estado === "P" ? "badge-primary" : "badge-success";
        },

        enviarFormulario(url, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            Object.entries(datos).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // ---------- Pickers and the detail (Crear and Ver) ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrIngresos = objData.ingresos;
            this.arrSecciones = objData.secciones;
            this.strSeccion = objData.secciones[0]?.code ?? "";
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            if (tipo === "terceros") {
                this.arrTerceros = [];
                this.buscarModal();
            }
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarAlEscribir() {
            clearTimeout(this.idEsperaBusqueda);
            this.idEsperaBusqueda = setTimeout(() => this.buscarModal(), 300);
        },

        /** The third parties matching the search; an answer to an older search is dropped. */
        async buscarModal() {
            if (this.strModal !== "terceros") {
                return;
            }
            clearTimeout(this.idEsperaBusqueda);
            const intBusqueda = ++this.intBusquedaTerceros;
            this.isLoading = true;
            const objData = await this.post("terceros", { buscar: this.strBuscarModal });
            if (intBusqueda !== this.intBusquedaTerceros) {
                return;
            }
            this.isLoading = false;
            this.arrTerceros = objData?.status ? objData.data : [];
        },

        elegirTercero(tercero) {
            this.objTercero = { codigo: tercero.document, nombre: tercero.name };
            this.strModal = "";
        },

        elegirIngreso(ingreso) {
            if (!ingreso.usable) {
                this.alerta("Este código no está parametrizado, pruebe con otro.", "warning");
                return;
            }
            this.objIngreso = { code: ingreso.code, name: ingreso.name, type: ingreso.type, sources: ingreso.sources };
            // A simple income with one source needs no choosing.
            this.objFuente = ingreso.type === "S" && ingreso.sources.length === 1 ? { code: ingreso.sources[0].code, name: ingreso.sources[0].name } : sinFuente();
            this.strModal = "";
        },

        elegirFuente(fuente) {
            this.objFuente = { code: fuente.code, name: fuente.name };
            this.strModal = "";
        },

        /** Comma thousands while typing; only digits and one decimal point. */
        darFormatoValor() {
            const limpio = this.strValor.replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const conMiles = entero.replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.strValor = resto.length > 0 ? `${conMiles}.${resto.join("")}` : conMiles;
        },

        /**
         * Adds the line: one for an income, one for each of its lines for a
         * compound income (each with its percentage of the value and its
         * section).
         */
        agregar() {
            const valor = this.valorNumerico;
            const ingreso = this.objIngreso;
            if (!(valor > 0)) {
                this.alerta("Debe agregar un valor mayor a cero.", "warning");
                return;
            }
            if (ingreso.code === "") {
                this.alerta("Debe asignar el código de ingreso.", "warning");
                return;
            }
            const esCompuesto = ingreso.type === "C";
            if (!esCompuesto && ingreso.sources.length > 0 && this.objFuente.code === "") {
                this.alerta("Debe seleccionar la fuente.", "warning");
                return;
            }
            if (this.strSeccion === "") {
                this.alerta("Debe seleccionar la sección presupuestal.", "warning");
                return;
            }

            const seccion = (codigo) => ({ codigo, nombre: this.arrSecciones.find((sec) => sec.code === codigo)?.name ?? "" });
            const nuevas = esCompuesto && ingreso.sources.length > 0
                ? ingreso.sources.map((fuente) => ({
                    ingreso: { codigo: ingreso.code, nombre: ingreso.name },
                    seccion: seccion(fuente.section || this.strSeccion),
                    fuente: { codigo: fuente.code, nombre: fuente.name },
                    valor: ((parseFloat(fuente.percentage) / 100) * valor).toFixed(2),
                }))
                : [{
                    ingreso: { codigo: ingreso.code, nombre: ingreso.name },
                    seccion: seccion(this.strSeccion),
                    fuente: { codigo: this.objFuente.code, nombre: this.objFuente.name },
                    valor: String(valor),
                }];
            const repetida = nuevas.some((nueva) => this.arrDetalle.some((linea) => linea.ingreso.codigo === nueva.ingreso.codigo && linea.seccion.codigo === nueva.seccion.codigo && linea.fuente.codigo === nueva.fuente.codigo));
            if (repetida) {
                this.alerta("Este detalle ya fue agregado, pruebe con otro.", "warning");
                return;
            }

            this.arrDetalle.push(...nuevas);
            this.strValor = "";
        },

        eliminar(indice) {
            this.arrDetalle.splice(indice, 1);
        },

        /** The lines as the server reads them: codes and value only, the names it reads itself. */
        detallePublicado() {
            return JSON.stringify(this.arrDetalle.map((linea) => ({
                ingreso: linea.ingreso.codigo,
                seccion: linea.seccion.codigo,
                fuente: linea.fuente.codigo,
                valor: String(linea.valor),
            })));
        },

        // ---------- Crear and Ver: Guardar ----------

        async save() {
            if (this.isLoading) {
                return;
            }
            if (this.strFecha === "" || this.objTercero.codigo === "" || (this.intTipoPagina === 1 && this.strConcepto.trim() === "") || this.arrDetalle.length === 0) {
                this.alerta("Faltan datos para completar el registro.");
                return;
            }
            if (!(await this.confirmar("¿Esta Seguro de Guardar?"))) {
                return;
            }
            const datos = {
                fecha: this.strFecha,
                tercero: this.objTercero.codigo,
                causacion: this.strCausacion,
                mediopago: this.strMedioPago,
                detalle: this.detallePublicado(),
            };
            this.isLoading = true;
            const objData = this.intTipoPagina === 1
                ? await this.post("guardar", { ...datos, concepto: this.strConcepto })
                : await this.post("actualizar", { ...datos, consecutivo: this.objLiquidacion.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            if (this.intTipoPagina === 1) {
                permitirSalida();
                window.location.href = this.urlBase + "ver/" + objData.consecutivo;
                return;
            }
            await this.getDatos(this.objLiquidacion.number);
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
                this.alerta("Seleccione las dos fechas o ninguna.");
                return;
            }
            if (this.objBuscar.fecha_inicial !== "" && this.objBuscar.fecha_inicial > this.objBuscar.fecha_final) {
                this.alerta("La fecha inicial no puede ser mayor a la fecha final.");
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
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        ver(numero) {
            window.location.href = this.urlBase + "ver/" + numero;
        },

        /** Every settlement of the last search, not only this page, as an Excel file. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario(this.urlBase + "excel", this.objBuscado);
        },

        // ---------- Ver ----------

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { liquidacion: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.objLiquidacion = null;
                this.strError = objData.msg;
                return;
            }
            const liquidacion = objData.liquidacion;
            this.objLiquidacion = liquidacion;
            this.strNumero = String(liquidacion.number);
            this.strFecha = liquidacion.date;
            this.strCausacion = liquidacion.accounted ? "1" : "2";
            this.strMedioPago = liquidacion.payment;
            this.strConcepto = liquidacion.concept;
            this.objTercero = { codigo: liquidacion.third_party, nombre: liquidacion.third_party_name };
            this.arrDetalle = liquidacion.lines.map((linea) => ({
                ingreso: { codigo: linea.income, nombre: linea.income_name },
                seccion: { codigo: linea.section, nombre: linea.section_name },
                fuente: { codigo: linea.source, nombre: linea.source_name },
                valor: linea.value,
            }));
            this.strGuardado = huella(editables(this));
        },

        /**
         * The toolbar's Anular, which the controller shows only for an active
         * settlement that no collection collects and the user may still change.
         */
        async anular() {
            if (!this.objLiquidacion) {
                return;
            }
            const numero = this.objLiquidacion.number;
            // Annulling reloads the page, so the edits not saved would be lost.
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            if (!(await this.confirmar(`¿Esta Seguro de Anular la liquidación ${numero}?`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { liquidacion: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        /**
         * Reflejar: writes the settlement's voucher again. From the list the
         * number comes with the row; from Ver it is the one shown.
         */
        async reflejar(numero = null) {
            const liquidacion = numero ?? this.objLiquidacion?.number;
            if (!liquidacion || this.isLoading) {
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de reflejar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("reflejar", { liquidacion });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar" });
        },

        async irA(numero) {
            if (numero === null || String(numero).trim() === "") {
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = String(this.objLiquidacion?.number ?? "");
                return;
            }
            permitirSalida();
            // A full load, so the toolbar matches the settlement shown.
            window.location.href = this.urlBase + "ver/" + numero;
        },

        /** The collection that collects the settlement, in the screen that shows it: Tesorería's, or Contabilidad's under Reflejar. */
        verRecaudo() {
            window.open(base_url + (this.isReflejar ? "/contabilidad/herramientas/comprobante-transferencia/ver/" : "/tesoreria/recaudos/transferencia/ver/") + this.objLiquidacion.collection, "_blank");
        },

        pdf() {
            if (this.objLiquidacion) {
                window.open(this.urlBase + "pdf/" + this.objLiquidacion.number, "_blank");
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
