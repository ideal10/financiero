/**
 * Tesorería > Herramientas > Certificados: Crear, Buscar y Ver. Los datos vienen
 * de app/Http/Controllers/Tesoreria/Herramientas/CertificadosRetencionController.php
 * (ver docs/es/tesoreria/certificados-retencion.md).
 *
 * Las retenciones las calcula el servidor en `consultar`, y otra vez al
 * guardar: si cambiaron desde que se mostraron, no guarda y aquí se consultan de nuevo.
 */
import { permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/herramientas/certificados-retencion/";
const hoy = new Date();
const inicioAnio = ymd(new Date(hoy.getFullYear(), 0, 1));

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "certificado",
        articulo: "el certificado",
        plural: "certificados",
        desde: inicioAnio,
        alAnular: "Si ya se entregó, avise al tercero. Las retenciones no cambian y puede generar otro.",
        filtros: { obligacion: "", tipo: "" },
        sinFechas: ["obligacion"],
    })],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            strHoy: ymd(hoy),
            arrAnios: [hoy.getFullYear() - 1, hoy.getFullYear()],
            objTercero: null,
            strTipo: "N",
            strRetencion: "",
            strDesde: inicioAnio,
            strHasta: ymd(hoy),

            /** RetencionesPracticadas::toArray(); null mientras no haya consulta. */
            objRetenciones: null,
            /** El certificado vigente de exactamente lo mismo. */
            intIgual: null,
            arrAnteriores: [],
            strErrorConsulta: "",
            isRevisando: false,
            intRevision: 0,

            // Ver
            isDesactualizado: false,
        };
    },
    computed: {
        hayCambios() {
            return this.objDocumento === null && this.objTercero !== null;
        },
        consulta() {
            return { tercero: this.objTercero?.document ?? "", tipo: this.strTipo, retencion: this.strRetencion, fecha_inicial: this.strDesde, fecha_final: this.strHasta };
        },
        textoSinRetenciones() {
            if (this.isRevisando) {
                return "Consultando…";
            }
            return this.objTercero === null ? "Elija el tercero para ver sus retenciones." : "No se le practicaron retenciones de ese tipo en esas fechas.";
        },
        /** Lo que hace falta para generar; el servidor lo revisa otra vez. */
        requisitos() {
            return [
                { nombre: "El tercero", listo: this.objTercero !== null },
                { nombre: "Retenciones en esas fechas", listo: (this.objRetenciones?.documents.length ?? 0) > 0 },
                { nombre: "Que no se haya certificado ya", listo: this.objRetenciones !== null && this.intIgual === null },
            ];
        },
    },
    watch: {
        /** Las retenciones de la lista son del tipo elegido. */
        strTipo() {
            this.strRetencion = "";
        },
        consulta() {
            this.consultar();
        },
        /** Al anular cambian los botones: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
            }
        },
    },
    methods: {
        urlVer(numero) {
            return urlBase + "ver/" + numero;
        },

        /** El año completo; el actual, hasta hoy. */
        fechasDe(anio) {
            const fin = `${anio}-12-31`;
            return [`${anio}-01-01`, fin < this.strHoy ? fin : this.strHoy];
        },

        isAnio(anio) {
            const [desde, hasta] = this.fechasDe(anio);
            return this.strDesde === desde && this.strHasta === hasta;
        },

        elegirAnio(anio) {
            [this.strDesde, this.strHasta] = this.fechasDe(anio);
        },

        async consultar() {
            const revision = ++this.intRevision;
            this.objRetenciones = null;
            this.intIgual = null;
            this.arrAnteriores = [];
            this.strErrorConsulta = "";
            this.isRevisando = this.objTercero !== null;
            if (this.objTercero === null) {
                return;
            }
            const objData = await this.post("consultar", this.consulta);
            // Una respuesta que llega tarde no reemplaza la de la última consulta.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            if (!objData.status) {
                this.strErrorConsulta = objData.msg;
                return;
            }
            this.objRetenciones = objData.retenciones;
            this.intIgual = objData.igual;
            this.arrAnteriores = objData.anteriores;
        },

        async save() {
            if (this.isRevisando) {
                return;
            }
            const rechazo = await this.guardarDocumento(
                { ...this.consulta, total_visto: this.objRetenciones?.total ?? 0 },
                `Se certifican $${this.$formatNumber(this.objRetenciones?.total ?? 0)} retenidos a ${this.objTercero?.name ?? ""}. Queda guardado con su número y se abre el PDF.`,
            );
            if (rechazo) {
                this.consultar();
            }
        },

        /** Si el navegador no deja abrir la pestaña, el PDF está también en Ver. */
        alGuardar(objData) {
            this.enviarFormulario("pdf", { certificado: objData.consecutivo });
        },

        alCargarDocumento(objData) {
            this.objRetenciones = objData.documento;
            this.isDesactualizado = objData.desactualizado;
        },

        excelConsulta() {
            if (!this.objRetenciones?.documents.length) {
                this.alerta("No puede exportar sin datos.", "warning");
                return;
            }
            this.enviarFormulario("excel-consulta", this.consulta);
        },

        excelCertificado() {
            if (this.objDocumento) {
                this.enviarFormulario("excel-certificado", { certificado: this.objDocumento.number });
            }
        },
    },
});
