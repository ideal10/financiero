/**
 * Tesorería > Recibo de caja: Buscar y Ver, con Anular, la fecha y la nota
 * para revelaciones; Crear es recibo_caja_crear.js. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php (ver
 * docs/es/tesoreria/recibo-caja.md). La búsqueda y lo común de Ver están en
 * documento_comun.js.
 */
import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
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
    alAnular: "Se anula su comprobante contable y la liquidación queda otra vez pendiente de recaudo. Si es de predial, también se reversa el pago en AMS. No se puede deshacer.",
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
            strNota: "",
            strFecha: "",
            /** Por qué no se puede cambiar la fecha ("" si se puede) y entre cuáles. */
            objFecha: { refusal: "", min: "", max: "", last: null },
            isAvisoAceptado: false,
        };
    },
    computed: {
        /** En Ver se editan la fecha y la nota, cada una con su botón. */
        hayCambios() {
            return this.isNotaCambiada || this.isFechaCambiada;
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
        /** Al anular o cambiar la fecha se vuelve a cargar el recibo: una nota sin guardar se conserva. */
        objDocumento(documento, anterior) {
            this.strFecha = documento.date;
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

        /** Lo común de Ver, y los límites de la fecha. */
        alCargarDocumento(objData) {
            this.objFecha = objData.fecha;
        },

        async guardarFecha() {
            const result = await Swal.fire({
                icon: "question",
                title: `¿Cambiar la fecha del recibo ${this.objDocumento.number}?`,
                text: `Pasa del ${this.fechaCorta(this.objDocumento.date)} al ${this.fechaCorta(this.strFecha)}, con su comprobante contable.`,
                showCancelButton: true,
                confirmButtonText: "Sí, cambiar",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("fecha", { recibo: this.objDocumento.number, fecha: this.strFecha, acepta_aviso: this.objAviso && this.isAvisoAceptado ? this.objAviso.number : "" });
            this.isLoading = false;
            if (!objData.status) {
                this.objFecha = objData.fecha;
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(this.objDocumento.number);
        },

        async guardarNota() {
            this.isLoading = true;
            const nota = this.strNota.trim();
            const objData = await this.post("nota", { recibo: this.objDocumento.number, nota });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objDocumento.note = nota;
            this.strNota = nota;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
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

        /** Los campos que lee teso-pdfrecaja01.php, como los enviaba el formulario de Ver legacy. */
        pdf() {
            const recibo = this.objDocumento;
            if (!recibo) {
                return;
            }
            const campos = [
                ["idcomp", recibo.number],
                ["fecha", recibo.date],
                ["estado", recibo.status_label.toUpperCase()],
                ["tipo", recibo.type === "1" ? (recibo.is_agreement ? "1" : "2") : ""],
                ["idrecaudo", recibo.settlement],
                ["modorec", recibo.mode],
                ["cb", recibo.bank_account_number],
                ["nbanco", recibo.bank_name],
                ["concepto", recibo.concept],
                ["tercero", recibo.third_party],
                ["ntercero", recibo.third_party_name],
                ["totalcf", recibo.total != 0 ? formatNumber(recibo.total) : "0"],
                ["letras", this.strLetras],
                ["usuario_elaboro", recibo.created_by],
                ...recibo.lines.flatMap((linea) => [["dcoding[]", linea.code], ["dncoding[]", linea.name], ["dvalores[]", linea.value]]),
            ];
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url + "/teso-pdfrecaja01.php";
            campos.forEach(([nombre, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor ?? "";
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
