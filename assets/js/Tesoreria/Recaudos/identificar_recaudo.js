/**
 * Tesorería > Identificar recaudo por clasificar: crear, buscar y ver. Los
 * datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php
 * (ver docs/es/tesoreria/identificar-recaudo.md). Buscar, Ver y Anular están
 * en documento_comun.js; aquí queda el formulario de Crear, donde solo se
 * digitan la fecha y el concepto: lo demás es del recaudo elegido. El asiento
 * lo arma el servidor (`previsualizar`) con las mismas reglas con que guarda.
 */
import { documentoComun, montar, ymd } from "../documento_comun.js";

const hoy = new Date();

/** Los estados del recaudo por clasificar. */
const estadosRecaudo = { S: "Por clasificar", I: "Identificado", N: "Anulado", R: "Reversado" };

montar({
    mixins: [documentoComun({
        urlBase: base_url + "/tesoreria/recaudos/identificar/",
        parametro: "ingreso",
        articulo: "el ingreso identificado",
        desde: ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
        alAnular: "También se anula su comprobante contable, y el recaudo vuelve a quedar por clasificar.",
        plural: "ingresos identificados",
        filtros: { recaudo: "", cuenta: "" },
        sinFechas: ["recaudo"],
    })],
    data() {
        return {
            urlRecaudo: base_url + "/tesoreria/recaudos/por-clasificar/ver/",
            strFecha: ymd(hoy),
            strConcepto: "",
            objRecaudo: null,

            // Lo que respondió `previsualizar`
            arrComprobante: [],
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
            return this.objRecaudo !== null || this.strConcepto.trim() !== "";
        },
        isFechaAnterior() {
            return this.objRecaudo !== null && this.strFecha !== "" && this.strFecha < this.objRecaudo.date;
        },
        isActivo() {
            return ["S", "P"].includes(this.objDocumento?.status);
        },
        /** Un ingreso activo cuyo comprobante no está activo o no cuadra. */
        isContabilidadMal() {
            return this.isActivo && !this.arrRecorrido[2].listo;
        },
        /** Ver: del recaudo por clasificar a su comprobante contable. */
        arrRecorrido() {
            const documento = this.objDocumento;
            const debito = this.$formatNumber(documento.debit_total);
            const credito = this.$formatNumber(documento.credit_total);
            const hayComprobante = documento.accounting_entries.length > 0;
            const isCuadrado = hayComprobante && debito === credito;
            const isVigente = documento.voucher_status === "1";
            const contable = !hayComprobante ? "Sin comprobante" : !isVigente ? "Anulado" : isCuadrado ? "Activo y cuadrado" : "Descuadrado";
            return [
                {
                    titulo: "Recaudo por clasificar " + documento.collection,
                    detalle: documento.collection_date ? "Entró al banco el " + this.fechaCorta(documento.collection_date) : "El recaudo ya no existe",
                    estado: estadosRecaudo[documento.collection_status] ?? "No disponible",
                    listo: this.isActivo && documento.collection_status === "I",
                    url: documento.collection_date ? this.urlRecaudo + documento.collection : "",
                },
                {
                    titulo: "Ingreso identificado " + documento.number,
                    detalle: "Se identificó el " + this.fechaCorta(documento.date),
                    estado: documento.status_label,
                    listo: this.isActivo,
                },
                {
                    titulo: "Comprobante contable 35-" + documento.number,
                    detalle: hayComprobante ? `Débitos $${debito} · Créditos $${credito}` : "No tiene líneas contables",
                    estado: contable,
                    listo: this.isActivo && isCuadrado && isVigente,
                },
            ];
        },
        /** Lo que hace falta para guardar; IdentificacionRecorder lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Recaudo por clasificar", listo: this.objRecaudo !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.objRecaudo) {
                lista.push({ nombre: "Fecha igual o posterior a la del recaudo", listo: !this.isFechaAnterior });
                lista.push({ nombre: "Cuenta bancaria activa y con titular", listo: this.objRecaudo.has_bank });
                if (!this.isRevisando && !this.isPeriodoAbierto) {
                    lista.push({ nombre: "Periodo contable abierto en esa fecha", listo: false });
                }
                lista.push({ nombre: "Asiento contable", listo: !this.isRevisando && this.arrComprobante.length > 0 });
            }
            return lista;
        },
        /** De lo que depende el asiento. */
        paraRevisar() {
            return [this.objRecaudo?.number ?? "", this.strFecha].join("|");
        },
        isCuadrado() {
            return this.$formatNumber(this.suma(this.arrComprobante, "debit")) === this.$formatNumber(this.suma(this.arrComprobante, "credit"));
        },
        textoSinComprobante() {
            if (this.objRecaudo === null) {
                return "Elija el recaudo para ver las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            return this.strErrorRevision || "Los ingresos del recaudo no tienen cuentas contables para su centro de costo en esa fecha: revise la parametrización.";
        },
    },
    watch: {
        paraRevisar() {
            this.revisar();
        },
    },
    methods: {
        suma(lineas, campo) {
            return lineas.reduce((total, linea) => total + Number(linea[campo]), 0);
        },

        /** Pide el asiento que quedaría con el recaudo y la fecha elegidos. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            if (this.objRecaudo === null) {
                return;
            }
            this.isRevisando = true;
            const objData = fecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", { recaudo: this.objRecaudo.number, fecha });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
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
            const objData = await this.post("recaudos", { buscar: this.strBuscarModal });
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

        /** Trae lo que identifica el recaudo; la fecha y el concepto digitados se quedan. */
        async elegirRecaudo(item) {
            const objData = await this.post("recaudo", { recaudo: item.number });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objRecaudo = objData.recaudo;
            this.strLetras = objData.letras;
            this.isModal = false;
        },

        save() {
            this.guardarDocumento({ recaudo: this.objRecaudo?.number ?? "", fecha: this.strFecha, concepto: this.strConcepto });
        },
    },
});
