/**
 * Tesorería > Liquidación bienes y servicios > Crear. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php
 * (ver docs/es/tesoreria/liquidacion-bienes-servicios.md). Buscar está
 * en liquidacion_bienes_servicios_buscar.js y Ver en liquidacion_bienes_servicios.js.
 *
 * La pantalla solo guarda lo que se escoge (código, centro de costo, fuente y
 * valor); el IVA, el comprobante y los avisos los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));

montar({
    mixins: [documentoComun({ urlBase: base_url + "/tesoreria/liquidaciones/bienes-servicios/", parametro: "liquidacion", articulo: "la liquidación", desde: "", alAnular: "" })],
    data() {
        return {
            intConsecutivo: "",
            arrCentros: [],
            arrRetencionesDisponibles: [],

            objTercero: null,
            strFecha: ymd(new Date()),
            strCausacion: "1",
            // Mientras no se escoja a mano, la propone el primer ingreso.
            isCausacionElegida: false,
            strConcepto: "",

            // El ingreso que se está agregando
            objIngreso: null,
            arrFuentes: [],
            strFuente: "",
            strCentroCosto: "",
            strValor: "",
            isAgregando: false,

            /** Los ingresos agregados, como los devuelve el servidor. */
            arrIngresos: [],
            arrRetenciones: [],
            strRetencion: "",

            // Lo que respondió `previsualizar`
            arrAvisos: [],
            arrComprobante: [],
            strError: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            isBuscandoModal: false,
            intEspera: null,
            intPeticion: 0,
        };
    },
    computed: {
        /** La fecha, la causación y el centro de costo no cuentan: no son trabajo que se pierda. */
        hayCambios() {
            return this.objTercero !== null || this.strConcepto.trim() !== "" || this.objIngreso !== null || this.strValor !== "" || this.arrIngresos.length > 0;
        },
        totalNeto() {
            return suma(this.arrIngresos, "net_value");
        },
        totalIva() {
            return suma(this.arrIngresos, "vat_value");
        },
        total() {
            return suma(this.arrIngresos, "total_value");
        },
        totalRetenciones() {
            return round2(this.arrRetenciones.reduce((total, retencion) => total + parseNumber(retencion.value), 0));
        },
        retencionesLibres() {
            const usadas = this.arrRetenciones.map((retencion) => retencion.id);
            return this.arrRetencionesDisponibles.filter((retencion) => !usadas.includes(retencion.id));
        },
        isComprobanteListo() {
            return this.strError === "" && this.arrComprobante.length > 0;
        },
        /** Lo que hace falta para guardar; LiquidacionForm y LiquidacionRecorder lo revisan otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Contribuyente", listo: this.objTercero !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
                { nombre: "Al menos un ingreso", listo: this.arrIngresos.length > 0 },
            ];
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.arrRetenciones.length) {
                lista.push({ nombre: "Retenciones con valor", listo: this.arrRetenciones.every((retencion) => parseNumber(retencion.value) > 0) });
            }
            if (this.strCausacion === "1") {
                lista.push({ nombre: "Comprobante contable cuadrado", listo: this.isComprobanteListo });
            } else if (this.strError !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        /** Todo lo que cambia el IVA, el comprobante o los avisos. */
        paraRevisar() {
            return JSON.stringify([this.strFecha, this.strCausacion, this.lineasEnviadas(this.arrIngresos), this.retencionesEnviadas()]);
        },
    },
    watch: {
        paraRevisar() {
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        totalNeto() {
            this.recalcularRetenciones();
        },
        totalIva() {
            this.recalcularRetenciones();
        },
    },
    methods: {
        enMiles,
        suma,

        async iniciarCrear() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intConsecutivo = objData.consecutivo;
            this.arrCentros = objData.centros;
            this.arrRetencionesDisponibles = [...objData.retenciones].sort((a, b) => a.code.localeCompare(b.code, "es", { numeric: true }));
            if (this.arrCentros.length === 1) {
                this.strCentroCosto = this.arrCentros[0].code;
            }
            this.revisar();
        },

        nombreCentro(codigo) {
            return this.arrCentros.find((centro) => centro.code === codigo)?.name ?? "";
        },

        elegirCausacion(codigo) {
            this.strCausacion = String(codigo);
            this.isCausacionElegida = true;
        },

        // ---------- Lo que calcula el servidor ----------

        lineasEnviadas(lineas) {
            return lineas.map((linea) => ({ codigo: linea.income_code, cc: linea.cost_center, fuente: linea.source, valor: linea.total_value }));
        },

        retencionesEnviadas() {
            return this.arrRetenciones.map((retencion) => ({ id: retencion.id, percentage: retencion.percentage || "0", value: parseNumber(retencion.value) }));
        },

        datos(lineas) {
            return {
                fecha: this.strFecha,
                causacion: this.strCausacion,
                concepto: this.strConcepto,
                tercero: this.objTercero?.document ?? "",
                lineas: JSON.stringify(lineas),
                retenciones: JSON.stringify(this.retencionesEnviadas()),
            };
        },

        /** Trae el comprobante y los avisos de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === ""
                ? { status: false, msg: "Escriba la fecha." }
                : await this.post("previsualizar", this.datos(this.lineasEnviadas(this.arrIngresos)));
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strError = objData.status ? objData.comprobante_error : objData.msg;
            if (objData.status) {
                this.arrAvisos = objData.avisos;
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Ingresos ----------

        async agregarIngreso() {
            const falta = [
                [this.objIngreso === null, "el ingreso"],
                [this.strCentroCosto === "", "el centro de costo"],
                [this.arrFuentes.length > 0 && this.strFuente === "", "la fuente"],
                [parseNumber(this.strValor) <= 0, "el valor"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (falta.length) {
                this.alerta("Falta " + falta.join(", ") + ".", "warning");
                return;
            }
            if (this.isAgregando) {
                return;
            }
            this.isAgregando = true;
            const nueva = { codigo: this.objIngreso.code, cc: this.strCentroCosto, fuente: this.strFuente, valor: parseNumber(this.strValor) };
            // Las retenciones se revisan aparte: un error de ellas no debe impedir agregar el ingreso.
            const objData = await this.post("previsualizar", { ...this.datos([nueva]), retenciones: "[]", fecha: this.strFecha || ymd(new Date()) });
            this.isAgregando = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            if (!this.arrIngresos.length && !this.isCausacionElegida) {
                this.strCausacion = this.objIngreso.taxed ? "1" : "2";
            }
            this.arrIngresos.push(objData.lineas[0]);
            // El centro de costo se queda para el siguiente ingreso.
            this.objIngreso = null;
            this.arrFuentes = [];
            this.strFuente = "";
            this.strValor = "";
        },

        quitarIngreso(index) {
            this.arrIngresos.splice(index, 1);
            if (!this.arrIngresos.length) {
                this.arrRetenciones = [];
            }
        },

        // ---------- Retenciones ----------

        baseRetencion(retencion) {
            return retencion.on_vat ? this.totalIva : this.totalNeto;
        },

        valorCalculado(retencion) {
            const valor = round2(this.baseRetencion(retencion) * parseNumber(retencion.percentage) / 100);
            return valor > 0 ? this.$formatNumber(valor) : "";
        },

        agregarRetencion() {
            const elegida = this.arrRetencionesDisponibles.find((retencion) => retencion.id === this.strRetencion);
            this.strRetencion = "";
            if (elegida) {
                this.arrRetenciones.push({ ...elegida, value: this.valorCalculado(elegida), isManual: false });
            }
        },

        cambiarPorcentaje(retencion, evento) {
            const [entero, ...decimales] = evento.target.value.replace(/[^\d.]/g, "").split(".");
            retencion.percentage = evento.target.value = decimales.length ? entero + "." + decimales.join("").slice(0, 2) : entero;
            retencion.isManual = false;
            retencion.value = this.valorCalculado(retencion);
        },

        cambiarValor(retencion, evento) {
            retencion.value = enMiles(evento);
            retencion.isManual = true;
        },

        /** Las que se escribieron a mano se respetan. */
        recalcularRetenciones() {
            this.arrRetenciones.filter((retencion) => !retencion.isManual).forEach((retencion) => {
                retencion.value = this.valorCalculado(retencion);
            });
        },

        // ---------- Buscadores ----------

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        buscarModalAlEscribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.buscarModal(), 300);
        },

        async buscarModal() {
            const peticion = ++this.intPeticion;
            this.isBuscandoModal = true;
            const objData = await this.post(this.strModal, { buscar: this.strBuscarModal });
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscandoModal = false;
            this.arrModal = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        async elegirModal(item) {
            if (this.strModal === "terceros") {
                this.objTercero = item;
                this.strModal = "";
                return;
            }
            if (!item.parametrized) {
                this.alerta("La parametrización del ingreso está incompleta. Complétela en Tesorería > Ingresos > Venta de bienes y servicios.", "warning");
                return;
            }
            this.strModal = "";
            this.objIngreso = item;
            this.arrFuentes = [];
            this.strFuente = "";
            const objData = await this.post("fuentes", { ingreso: item.code });
            if (this.objIngreso?.code !== item.code) {
                return;
            }
            if (!objData.status) {
                this.objIngreso = null;
                this.alerta(objData.msg);
                return;
            }
            this.arrFuentes = objData.data;
            if (this.arrFuentes.length === 1) {
                this.strFuente = this.arrFuentes[0].code;
            }
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        save() {
            if (this.objIngreso !== null) {
                this.alerta("Tiene un ingreso escogido sin agregar: agréguelo a la lista antes de guardar.", "warning");
                return;
            }
            this.guardarDocumento(this.datos(this.lineasEnviadas(this.arrIngresos)));
        },
    },
});
