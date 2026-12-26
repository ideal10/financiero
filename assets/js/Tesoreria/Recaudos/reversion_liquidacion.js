/**
 * Tesorería > Reversión liquidación ingresos internos, otros tributos y
 * recaudo transferencia: crear, buscar y ver. Las tres usan este archivo; la
 * vista da la ruta de cada una (`#reversion-rutas`). Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/ReversionLiquidacionController.php
 * (ver docs/es/tesoreria/reversion-liquidaciones.md). Buscar y Ver están en
 * documento_comun.js; aquí queda el formulario de Crear. El asiento lo arma el
 * servidor (`previsualizar`) con las mismas reglas con que guarda.
 */
import { claseLiquidacion, documentoComun, montar, ymd } from "../documento_comun.js";

const rutas = document.querySelector("#reversion-rutas").dataset;

montar({
    mixins: [documentoComun({
        urlBase: rutas.base,
        parametro: "liquidacion",
        articulo: "la liquidación reversada",
        plural: "liquidaciones reversadas",
        // Son pocas: se abre con todas.
        desde: "",
        filtros: { vigencia: "" },
    })],
    data() {
        return {
            fltTotal: 0,

            // Crear
            strFecha: ymd(new Date()),
            strConcepto: "",
            objLiquidacion: null,

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            strCuentaDeficit: "",
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,

            isModal: false,
            strBuscarModal: "",
            arrModal: [],
            isBuscandoModal: false,
            intEspera: null,
            intPeticion: 0,
        };
    },
    computed: {
        /** La fecha viene puesta: no cuenta como cambio. */
        hayCambios() {
            return this.objLiquidacion !== null || this.strConcepto.trim() !== "";
        },
        isFechaAnterior() {
            return this.objLiquidacion !== null && this.strFecha !== "" && this.strFecha < this.objLiquidacion.date;
        },
        /** Lo que hace falta para guardar; ReversionRecorder lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Liquidación", listo: this.objLiquidacion !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Motivo de la reversión", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.objLiquidacion) {
                lista.push({ nombre: "Fecha igual o posterior a la de la liquidación", listo: !this.isFechaAnterior });
                if (!this.isRevisando && !this.isPeriodoAbierto) {
                    lista.push({ nombre: "Periodo contable abierto en esa fecha", listo: false });
                }
                lista.push({ nombre: "Asiento contable cuadrado", listo: !this.isRevisando && this.arrComprobante.length > 0 && this.isCuadrado });
            }
            return lista;
        },
        /** De lo que depende el asiento. */
        paraRevisar() {
            return [this.objLiquidacion?.number ?? "", this.strFecha].join("|");
        },
        isCuadrado() {
            return this.$formatNumber(this.suma(this.arrComprobante, "debit")) === this.$formatNumber(this.suma(this.arrComprobante, "credit"));
        },
        textoSinComprobante() {
            if (this.objLiquidacion === null) {
                return "Elija la liquidación para ver las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : this.strErrorRevision;
        },
        /** Ver: qué le pasa al comprobante de la reversión, o "" si está bien. */
        strFallaContable() {
            const documento = this.objDocumento;
            if (!documento.has_active_voucher) {
                return "no está activo";
            }
            if (!documento.accounting_entries.length) {
                return "no tiene líneas";
            }
            return documento.debit_total === documento.credit_total ? "" : "no cuadra";
        },
    },
    watch: {
        paraRevisar() {
            this.revisar();
        },
    },
    methods: {
        claseEstado: claseLiquidacion,

        alBuscar(objData) {
            this.fltTotal = objData.valor;
        },

        suma(lineas, campo) {
            return lineas.reduce((total, linea) => total + Number(linea[campo]), 0);
        },

        /** Pide el asiento que quedaría con la liquidación y la fecha elegidas. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            if (this.objLiquidacion === null) {
                return;
            }
            this.isRevisando = true;
            const objData = fecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", { liquidacion: this.objLiquidacion.number, fecha });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strCuentaDeficit = objData.status ? objData.cuenta_deficit : "";
            this.strErrorRevision = objData.status ? "" : objData.msg;
            this.isPeriodoAbierto = objData.status ? objData.periodo_abierto : true;
            this.strFechaRevisada = objData.status ? fecha : "";
        },

        abrirModal() {
            this.isModal = true;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        buscarModalAlEscribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.buscarModal(), 300);
        },

        async buscarModal() {
            const peticion = ++this.intPeticion;
            this.isBuscandoModal = true;
            const objData = await this.post("liquidaciones", { buscar: this.strBuscarModal });
            // Una respuesta que llega tarde no reemplaza la de la última búsqueda.
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscandoModal = false;
            this.arrModal = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        /** Trae la liquidación con su detalle; la fecha y el motivo digitados se quedan. */
        async elegirLiquidacion(item) {
            const objData = await this.post("liquidacion", { liquidacion: item.number });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objLiquidacion = objData.liquidacion;
            this.strLetras = objData.letras;
            this.isModal = false;
        },

        /** La reversión anulada ya no existe para esta pantalla: vuelve a Buscar. */
        async anularReversion() {
            const numero = this.objDocumento.number;
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Está seguro de anular la reversión de la liquidación ${numero}?`,
                text: "La liquidación vuelve a quedar pendiente de recaudo y se anula el comprobante de la reversión.",
                showCancelButton: true,
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed || this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { liquidacion: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar" });
            window.location.href = rutas.base + "buscar";
        },

        save() {
            this.guardarDocumento(
                { liquidacion: this.objLiquidacion?.number ?? "", fecha: this.strFecha, concepto: this.strConcepto },
                `La liquidación ${this.objLiquidacion?.number ?? ""} queda reversada y ya no se puede recaudar. Se crea su comprobante de reversión.`,
            );
        },
    },
});
