/**
 * Tesorería > Recaudo > Recaudo Transferencia SGR: crear (tipo_pagina 1),
 * ver (2) and buscar (3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaSgrController.php,
 * which reads and saves it through Modules\Tesoreria\RecaudoTransferenciaSgr
 * as the legacy teso-*recaudotransferenciasgr.php pages did (see
 * docs/es/tesoreria/recaudo-transferencia-sgr.md).
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/tesoreria/recaudos/transferencia-sgr/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
/** Y-m-d of a local date. */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            isCabeceraOculta: false,
            strTab: "ingresos",

            // Crear
            intConsecutivo: "",
            strFecha: "",
            strVigencia: "",
            strDestino: "",
            strCentroCosto: "",
            strConcepto: "",
            arrCentros: [],
            objCuenta: null,
            objTercero: { documento: "", nombre: "" },
            objFuente: null,
            strValorIngreso: "",
            arrIngresos: [],
            arrOpcionesRetencion: [],
            strRetencion: "",
            strValorRetencion: "",
            arrRetenciones: [],
            strLetras: "",
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            objModales: {
                cuentas: { titulo: "Cuentas bancarias", placeholder: "Banco, cuenta contable o número de cuenta", metodo: "cuentas-bancarias" },
                fuentes: { titulo: "Fuentes de recurso", placeholder: "Código o nombre", metodo: "fuentes" },
                terceros: { titulo: "Contribuyentes", placeholder: "Documento o nombre", metodo: "terceros" },
            },

            // Buscar
            isFiltrosOcultos: false,
            objBuscar: { numero: "", concepto: "", fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy) },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            objRecaudo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /**
         * Something would be lost: the user chose a destination, an account or
         * a contributor, wrote a concept, filled the line being added or added
         * lines (the default date and cost center do not count).
         */
        hayCambios() {
            if (this.intTipoPagina !== 1) {
                return false;
            }
            return this.strDestino !== "" || this.objCuenta !== null || this.objTercero.documento.trim() !== "" || this.strConcepto.trim() !== ""
                || this.objFuente !== null || this.strValorIngreso !== "" || this.arrIngresos.length > 0
                || this.strRetencion !== "" || this.strValorRetencion !== "" || this.arrRetenciones.length > 0;
        },
        totalIngresos() {
            return Math.round(this.arrIngresos.reduce((suma, ingreso) => suma + Number(ingreso.valor), 0) * 100) / 100;
        },
        totalRetenciones() {
            return Math.round(this.arrRetenciones.reduce((suma, retencion) => suma + Number(retencion.valor), 0) * 100) / 100;
        },
        /** A municipal collection's totals, compared without their decimals as parseInt() did. */
        isTotalesIguales() {
            return Math.trunc(this.totalIngresos) === Math.trunc(this.totalRetenciones);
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
    watch: {
        totalIngresos() {
            this.actualizarLetras();
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        if (pageType === 1) {
            protegerSalida(() => this.hayCambios);
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda(1);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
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

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
        },

        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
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

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strFecha = objData.fecha;
            this.intConsecutivo = objData.consecutivo;
            this.strVigencia = objData.vigencia;
            this.arrCentros = objData.centros;
            this.strCentroCosto = this.arrCentros.length ? this.arrCentros[0].code : "";
            this.actualizarLetras();
        },

        async actualizarLetras() {
            if (this.intTipoPagina !== 1) {
                return;
            }
            const objData = await this.post("letras", { total: this.totalIngresos });
            if (objData.status) {
                this.strLetras = objData.letras;
            }
        },

        /**
         * The withholdings depend on the destination; those already added
         * stay only if the new destination offers them too.
         */
        async cambiarDestino() {
            this.strRetencion = "";
            this.arrOpcionesRetencion = [];
            if (this.strDestino === "") {
                return;
            }
            const objData = await this.post("retenciones", { destino: this.strDestino });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrOpcionesRetencion = objData.retenciones;
            const ofrecidas = objData.retenciones.map((retencion) => retencion.id);
            const antes = this.arrRetenciones.length;
            this.arrRetenciones = this.arrRetenciones.filter((retencion) => ofrecidas.includes(retencion.retencion));
            if (this.arrRetenciones.length < antes) {
                this.alerta("Se quitaron las retenciones que no aplican para el nuevo destino.", "warning");
            }
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        async buscarModal() {
            const modal = this.objModales[this.strModal];
            if (!modal) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(modal.metodo, { buscar: this.strBuscarModal });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.strModal = "";
        },

        elegirFuente(fuente) {
            this.objFuente = fuente;
            this.strModal = "";
        },

        elegirTercero(tercero) {
            this.objTercero = { documento: tercero.document, nombre: tercero.name };
            this.strModal = "";
        },

        async buscarTercero() {
            this.objTercero.nombre = "";
            this.objTercero.documento = this.objTercero.documento.trim();
            if (this.objTercero.documento === "") {
                return;
            }
            const objData = await this.post("tercero", { documento: this.objTercero.documento });
            if (!objData.status) {
                this.objTercero.documento = "";
                this.alerta(objData.msg);
                return;
            }
            this.objTercero.nombre = objData.nombre;
        },

        agregarIngreso() {
            if (!this.objFuente || !(Number(this.strValorIngreso) > 0) || this.strDestino === "") {
                this.alerta(this.strDestino === "" ? "Seleccione el destino antes de agregar." : "Falta informacion para poder Agregar");
                return;
            }
            this.arrIngresos.push({ fuente: this.objFuente.code, nombre: this.objFuente.name, valor: Number(this.strValorIngreso) });
            this.objFuente = null;
            this.strValorIngreso = "";
        },

        agregarRetencion() {
            const retencion = this.arrOpcionesRetencion.find((opcion) => opcion.id === this.strRetencion);
            if (!retencion || !(Number(this.strValorRetencion) > 0)) {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            this.arrRetenciones.push({ retencion: retencion.id, nombre: `${retencion.code} - ${retencion.name}`, valor: Number(this.strValorRetencion) });
            this.strRetencion = "";
            this.strValorRetencion = "";
        },

        async eliminar(lista, index) {
            if (await this.confirmar("¿Esta Seguro de Eliminar?")) {
                lista.splice(index, 1);
            }
        },

        /** The legacy checks, in its order, before asking to save. */
        validar() {
            if (this.strFecha === "" || this.strConcepto.trim() === "" || !this.objCuenta || this.objTercero.documento === "" || this.strDestino === "" || this.strCentroCosto === "") {
                this.isCabeceraOculta = false;
                return "Faltan datos para completar el registro.";
            }
            if (!this.arrIngresos.length) {
                this.strTab = "ingresos";
                return "Agregue por lo menos un ingreso al recaudo.";
            }
            if (this.strDestino === "M") {
                if (!this.arrRetenciones.length) {
                    this.strTab = "retenciones";
                    return "Faltan agregar retencion ingresos propios";
                }
                if (!this.isTotalesIguales) {
                    this.strTab = "retenciones";
                    return "El valor del recaudo y el total de retenciones ingresos no coinciden.";
                }
            }
            return "";
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            const error = this.validar();
            if (error !== "") {
                this.alerta(error);
                return;
            }
            if (!(await this.confirmar("¿Esta Seguro de Guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                concepto: this.strConcepto,
                destino: this.strDestino,
                cuenta_bancaria: this.objCuenta.number,
                centro_costo: this.strCentroCosto,
                tercero: this.objTercero.documento,
                ingresos: JSON.stringify(this.arrIngresos.map((ingreso) => ({ fuente: ingreso.fuente, valor: ingreso.valor }))),
                retenciones: JSON.stringify(this.arrRetenciones.map((retencion) => ({ retencion: retencion.retencion, valor: retencion.valor }))),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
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
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        ver(numero) {
            window.location.href = urlBase + "ver/" + numero;
        },

        // ---------- Ver ----------

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { recaudo: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.objRecaudo = null;
                this.strError = objData.msg;
                return;
            }
            this.objRecaudo = objData.recaudo;
            this.strLetras = objData.letras;
            this.strNumero = String(objData.recaudo.number);
        },

        /**
         * The toolbar's Anular, which the controller shows only for an active
         * collection the user may still change.
         */
        async anular() {
            if (!this.objRecaudo) {
                return;
            }
            const numero = this.objRecaudo.number;
            if (!(await this.confirmar(`¿Esta Seguro de Anular el Recaudo Transferencia ${numero}?`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { recaudo: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            window.location.reload();
        },

        irA(numero) {
            // A full load, so the toolbar (Anular) matches the collection shown.
            if (numero !== null && String(numero).trim() !== "") {
                window.location.href = urlBase + "ver/" + numero;
            }
        },

        pdf() {
            if (this.objRecaudo) {
                this.enviarFormulario("pdf", { recaudo: this.objRecaudo.number });
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
