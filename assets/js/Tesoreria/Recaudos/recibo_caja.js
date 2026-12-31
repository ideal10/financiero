/**
 * Tesorería > Recibo de caja: Buscar y Ver, con Anular, el contribuyente, el
 * concepto, la fecha y la nota para revelaciones; Crear es recibo_caja_crear.js. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php (ver
 * docs/es/tesoreria/recibo-caja.md). La búsqueda y lo común de Ver están en
 * documento_comun.js.
 */
import { protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/recibos-caja/";
const hoy = new Date();
const comun = documentoComun({
    urlBase,
    parametro: "recibo",
    articulo: "el recibo",
    plural: "recibos",
    desde: ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
    alAnular: "Se anula su comprobante contable y la liquidación queda otra vez pendiente de recaudo. Si es de predial, se le avisa a AMS para que reverse el pago. No se puede deshacer.",
    filtros: { liquidacion: "", tipo: "", cuenta: "" },
    sinFechas: ["liquidacion"],
});

/** Dónde se abre lo que se recaudó y sus ingresos, según el tipo de recaudo. */
const urlLiquidaciones = {
    1: base_url + "/teso-predialver.php?idpredial=",
    2: base_url + "/teso-industriaver.php?idrecaudo=",
    3: base_url + "/tesoreria/ingresos/otros-recaudos/ver/",
};
const urlIngresos = {
    1: base_url + "/tesoreria/ingresos/predial/editar/",
    2: base_url + "/teso-editaIngresosIca.php?idr=",
    3: base_url + "/tesoreria/ingresos/otros-tributos/editar/",
};

montar({
    mixins: [comun],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            /** Por qué no se pueden cambiar el contribuyente ni el concepto ("" si se puede). */
            strRechazoDatos: "",
            objContribuyente: { document: "", name: "" },
            strConcepto: "",
            strNota: "",
            strFecha: "",
            /** Por qué no se puede cambiar la fecha ("" si se puede) y entre cuáles. */
            objFecha: { refusal: "", min: "", max: "", last: null },
            isAvisoAceptado: false,
        };
    },
    computed: {
        /** En Ver se editan los datos, la fecha y la nota, cada parte con su botón o todo con el de la barra. */
        hayCambios() {
            return this.isDatosCambiados || this.isNotaCambiada || this.isFechaCambiada;
        },
        isDatosEditables() {
            return this.objDocumento !== null && this.strRechazoDatos === "";
        },
        isContribuyenteCambiado() {
            return this.isDatosEditables && this.objContribuyente.document !== this.objDocumento.third_party;
        },
        isConceptoCambiado() {
            return this.isDatosEditables && this.strConcepto.trim() !== this.objDocumento.concept.trim();
        },
        isDatosCambiados() {
            return this.isContribuyenteCambiado || this.isConceptoCambiado;
        },
        isFechaCambiada() {
            return this.objDocumento !== null && this.objFecha.refusal === "" && this.strFecha !== this.objDocumento.date;
        },
        /** El recibo anterior, si la fecha escrita es anterior a la suya; hay que aceptar el aviso. */
        objAviso() {
            const { last } = this.objFecha;
            return this.isFechaCambiada && this.strErrorFecha === "" && last && this.strFecha < last.date ? last : null;
        },
        strErrorFecha() {
            if (!this.isFechaCambiada) {
                return "";
            }
            if (this.strFecha === "") {
                return "Escriba la fecha completa.";
            }
            if (this.strFecha.slice(0, 4) !== this.objDocumento.date.slice(0, 4)) {
                return "La fecha tiene que ser del mismo año (" + this.objDocumento.date.slice(0, 4) + ").";
            }
            return this.strFecha < this.objFecha.min ? "La fecha no puede ser anterior a la de la liquidación (" + this.fechaCorta(this.objFecha.min) + ")." : "";
        },
        isNotaCambiada() {
            return this.objDocumento !== null && this.strNota.trim() !== this.objDocumento.note.trim();
        },
        urlLiquidacion() {
            const url = urlLiquidaciones[this.objDocumento.type];
            return url ? url + encodeURIComponent(this.objDocumento.settlement) : "";
        },
        textoCuota() {
            const { installment, installments } = this.objDocumento;
            return [installment, installments].filter((parte) => parte !== "").join(" de ");
        },
        textoRecaudadoEn() {
            const recibo = this.objDocumento;
            if (recibo.bank_accounts.length) {
                return "Banco, en " + recibo.bank_accounts.length + " cuentas";
            }
            const partes = recibo.mode === "banco"
                ? ["Banco", recibo.bank_account_label, recibo.bank_name, recibo.bank_account && "cuenta contable " + recibo.bank_account]
                : ["Caja", recibo.cash_box_name];
            return partes.filter((parte) => parte).join(" · ");
        },
    },
    watch: {
        /** Lo aceptado vale para la fecha y el recibo que se leyeron. */
        strFecha() {
            this.isAvisoAceptado = false;
        },
        "objFecha.last"(recibo, anterior) {
            if (recibo?.number !== anterior?.number) {
                this.isAvisoAceptado = false;
            }
        },
        /** Al guardar una parte se vuelve a cargar el recibo: lo que falta por guardar de las otras se conserva. */
        objDocumento(documento, anterior) {
            if (anterior === null || this.strFecha === anterior.date) {
                this.strFecha = documento.date;
            }
            if (anterior === null || this.objContribuyente.document === anterior.third_party) {
                this.objContribuyente = { document: documento.third_party, name: documento.third_party_name };
            }
            if (anterior === null || this.strConcepto.trim() === anterior.concept.trim()) {
                this.strConcepto = documento.concept;
            }
            if (anterior === null || this.strNota.trim() === anterior.note.trim()) {
                this.strNota = documento.note;
            }
        },
    },
    mounted() {
        if (Number(this.$refs.pageType.value) === VER) {
            protegerSalida(() => this.hayCambios);
        }
    },
    methods: {
        urlIngreso(codigo) {
            return urlIngresos[this.objDocumento.type] + encodeURIComponent(codigo);
        },

        /** Lo común de Ver, qué se puede cambiar y los límites de la fecha. */
        alCargarDocumento(objData) {
            this.strRechazoDatos = objData.rechazo_datos;
            this.objFecha = objData.fecha;
        },

        /** El Guardar de la barra: todo lo que esté cambiado, de una vez. */
        async guardar() {
            if (!this.hayCambios) {
                this.alerta("No hay cambios por guardar.", "info");
                return;
            }
            const partes = [];
            if (this.isDatosCambiados) {
                partes.push("datos");
            }
            if (this.isFechaCambiada) {
                partes.push("fecha");
            }
            if (this.isNotaCambiada) {
                partes.push("nota");
            }
            await this.guardarPartes(partes);
        },

        async guardarDatos() {
            await this.guardarPartes(["datos"]);
        },

        async guardarFecha() {
            await this.guardarPartes(["fecha"]);
        },

        async guardarNota() {
            await this.guardarPartes(["nota"]);
        },

        /** Lo que falta para poder guardar esas partes, o "" si nada. */
        rechazoPartes(partes) {
            if (partes.includes("datos") && this.strConcepto.trim() === "") {
                return "Escriba el concepto del recibo.";
            }
            if (partes.includes("fecha")) {
                if (this.strErrorFecha !== "") {
                    return this.strErrorFecha;
                }
                if (this.objAviso !== null && !this.isAvisoAceptado) {
                    return "La fecha es anterior a la del último recibo: marque que leyó el aviso y lo acepta.";
                }
            }
            return "";
        },

        /** Qué se envía de cada parte: de los datos, solo el que cambió. */
        peticion(parte) {
            const recibo = this.objDocumento.number;
            if (parte === "fecha") {
                return ["fecha", { recibo, fecha: this.strFecha, acepta_aviso: this.objAviso && this.isAvisoAceptado ? this.objAviso.number : "" }];
            }
            if (parte === "nota") {
                return ["nota", { recibo, nota: this.strNota.trim() }];
            }
            const datos = { recibo };
            if (this.isContribuyenteCambiado) {
                datos.tercero = this.objContribuyente.document;
            }
            if (this.isConceptoCambiado) {
                datos.concepto = this.strConcepto.trim();
            }
            return ["cambiar-datos", datos];
        },

        /** Lo que se pregunta antes de guardar; la nota sola no se pregunta. */
        textoCambios(partes) {
            const cambios = [];
            if (partes.includes("datos") && this.isContribuyenteCambiado) {
                cambios.push("el contribuyente pasa a " + this.conNombre(this.objContribuyente.document, this.objContribuyente.name));
            }
            if (partes.includes("datos") && this.isConceptoCambiado) {
                cambios.push("cambia el concepto");
            }
            if (partes.includes("fecha")) {
                cambios.push(`la fecha pasa del ${this.fechaCorta(this.objDocumento.date)} al ${this.fechaCorta(this.strFecha)}`);
            }
            if (!cambios.length) {
                return "";
            }
            const texto = cambios.join("; ") + ". También cambia el comprobante contable." + (partes.includes("nota") ? " Se guarda además la nota." : "");
            return texto.charAt(0).toUpperCase() + texto.slice(1);
        },

        /**
         * Cada parte tiene su permiso, sus controles y su registro en la auditoría:
         * se envían una tras otra y, si una se rechaza, se dice cuáles ya quedaron.
         */
        async guardarPartes(partes) {
            const rechazo = this.rechazoPartes(partes);
            if (rechazo !== "") {
                this.alerta(rechazo, "warning");
                return;
            }
            const texto = this.textoCambios(partes);
            if (texto !== "") {
                const result = await Swal.fire({
                    icon: "question",
                    title: `¿Guardar los cambios del recibo ${this.objDocumento.number}?`,
                    text: texto,
                    showCancelButton: true,
                    confirmButtonText: "Sí, guardar",
                    cancelButtonText: "Cancelar",
                });
                if (!result.isConfirmed) {
                    return;
                }
            }
            const peticiones = partes.map((parte) => [parte, ...this.peticion(parte)]);
            const nombres = { datos: "los datos", fecha: "la fecha", nota: "la nota" };
            const guardadas = [];
            let error = "";
            let mensaje = "";
            this.isLoading = true;
            for (const [parte, ruta, datos] of peticiones) {
                const objData = await this.post(ruta, datos);
                if (!objData.status) {
                    error = objData.msg;
                    this.objFecha = objData.fecha ?? this.objFecha;
                    break;
                }
                mensaje = objData.msg;
                guardadas.push(nombres[parte]);
            }
            this.isLoading = false;
            if (guardadas.length) {
                await this.getDatos(this.objDocumento.number);
            }
            if (error !== "") {
                this.alerta(guardadas.length ? `${error.replace(/\.?$/, ".")} Sí se guardó: ${guardadas.join(" y ")}.` : error);
                return;
            }
            Swal.fire({ icon: "success", title: guardadas.length > 1 ? "Los cambios se guardaron con éxito." : mensaje, showConfirmButton: false, timer: 1500 });
        },

        /** Las filas de esta página, con las columnas del reporterecibos.csv legacy. */
        csv() {
            if (!this.arrData.length) {
                this.alerta("No puede exportar sin datos.", "warning");
                return;
            }
            const filas = [["RECIBO", "CONCEPTO", "FECHA", "Doc Tercero", "TERCERO", "VALOR", "NO LIQUIDACION", "TIPO", "ESTADO"]];
            this.arrData.forEach((data) => {
                filas.push([data.number, data.concept, data.date, data.third_party, data.third_party_name, data.value, data.settlement, data.type_label, data.status]);
            });
            const contenido = filas.map((fila) => fila.join(";")).join("\r\n") + "\r\n";
            const enlace = document.createElement("a");
            enlace.href = URL.createObjectURL(new Blob(["\ufeff" + contenido], { type: "text/csv;charset=utf-8" }));
            enlace.download = "reporterecibos.csv";
            document.body.appendChild(enlace);
            enlace.click();
            document.body.removeChild(enlace);
            URL.revokeObjectURL(enlace.href);
        },
    },
});
