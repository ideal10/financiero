/**
 * Planeación > Actos administrativos: Crear y Ver
 * (docs/es/planeacion/acto-administrativo.md).
 */
import { ymd } from "../../utils/buscador.js";
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/acto-administrativo/";

/** Los valores del acto y su modificación (TipoModificacion). */
const VALORES = { addition: { tipo: 1, nombre: "Adición" }, reduction: { tipo: 2, nombre: "Reducción" }, transfer: { tipo: 3, nombre: "Traslado" } };

Vue.createApp({
    mixins: [cicloComun(urlBase)],
    data() {
        return {
            objActo: { date: ymd(new Date()), act_type: "", number: "", description: "", addition: "0.00", reduction: "0.00", transfer: "0.00" },
            /** El acto como está guardado; null en Crear. */
            objGuardado: null,
            objArchivo: null,
            strNombreEstado: "",
            strNoAnulable: "",
        };
    },
    computed: {
        formulario() {
            return { ...this.objActo, ...this.valores, archivo: this.objArchivo?.name ?? "" };
        },
        /** Los valores escritos, como números. */
        valores() {
            return Object.fromEntries(Object.keys(VALORES).map((campo) => [campo, parseNumber(this.objActo[campo])]));
        },
        total() {
            return round2(Object.values(this.valores).reduce((total, valor) => total + valor, 0));
        },
        /** El tamaño del documento elegido, en KB o MB. */
        tamanoArchivo() {
            const bytes = this.objArchivo?.size ?? 0;
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + " MB" : Math.max(1, Math.round(bytes / 1024)) + " KB";
        },
        requisitos() {
            return [
                { campo: "date", nombre: "Fecha", listo: this.objActo.date !== "" },
                { campo: "act_type", nombre: "Tipo de acto", listo: this.objActo.act_type !== "" },
                { campo: "number", nombre: "Número", listo: /^\d+$/.test(this.objActo.number) && Number(this.objActo.number) > 0 },
                { campo: "description", nombre: "Descripción", listo: this.objActo.description.trim() !== "" },
                { campo: "transfer", nombre: "Valor de la adición, la reducción o el traslado", listo: this.total > 0 },
            ];
        },
        /** Las modificaciones que autoriza el acto guardado, con su enlace. */
        modificaciones() {
            return Object.entries(VALORES).filter(([campo]) => (this.objGuardado?.[campo] ?? 0) > 0)
                .map(([, { tipo, nombre }]) => ({ nombre, url: `${base_url}/planeacion/procesos/modificacion-proyecto/ver/${tipo}/${this.intConsecutivo}` }));
        },
    },
    mounted() {
        if (this.$refs.pageType.value === "2") {
            this.abrir(this.$refs.intConsecutivo.value);
        } else {
            this.marcarGuardado();
        }
    },
    methods: {
        async abrir(id) {
            const objData = await this.post("datos", { consecutivo: id });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const acto = objData.data;
            this.intConsecutivo = acto.id;
            this.arrConsecutivos = objData.consecutivos;
            this.objGuardado = acto;
            this.strEstado = acto.status;
            this.strNombreEstado = acto.statusLabel;
            this.strNoAnulable = objData.no_anulable ?? "";
            this.objActo = {
                date: acto.date,
                act_type: String(acto.actType),
                number: String(acto.number),
                description: acto.description,
                addition: formatNumber(acto.addition),
                reduction: formatNumber(acto.reduction),
                transfer: formatNumber(acto.transfer),
            };
            this.marcarGuardado();
        },

        async releer() {
            this.quitarArchivo();
            await this.abrir(this.intConsecutivo);
        },

        escribirValor(campo, evento) {
            this.objActo[campo] = enMiles(evento);
        },

        formatearValor(campo) {
            this.objActo[campo] = formatNumber(this.valores[campo]);
        },

        elegirArchivo(evento) {
            this.objArchivo = evento.target.files[0] ?? null;
        },

        quitarArchivo() {
            this.objArchivo = null;
            this.$refs.archivo.value = "";
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            this.errores = Object.fromEntries(this.requisitos.filter((requisito) => !requisito.listo).map((requisito) => [requisito.campo, ["Falta: " + requisito.nombre.toLowerCase() + "."]]));
            if (!this.estaCompleto()) {
                return;
            }
            const respuesta = await Swal.fire({ icon: "warning", title: this.intConsecutivo > 0 ? "¿Guardar los cambios?" : "¿Guardar el acto administrativo?", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "No, cancelar" });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.errores = {};
            const objData = await this.post("guardar", { consecutivo: this.intConsecutivo, ...this.objActo, ...this.valores, ...(this.objArchivo ? { file: this.objArchivo } : {}) });
            if (!objData.status) {
                this.errores = objData.errores ?? {};
                Swal.fire("No se pudo guardar", objData.msg, "error");
                return;
            }
            await this.mostrarGuardado(objData);
        },

        anular() {
            if (this.strNoAnulable) {
                Swal.fire("No se puede anular", this.strNoAnulable, "warning");
                return;
            }
            this.anularDocumento("¿Anular el acto administrativo?", "No se podrá volver a activar.", { consecutivo: this.intConsecutivo }, this.intConsecutivo);
        },

        pdf() {
            window.open(urlBase + "pdf/" + this.intConsecutivo, "_blank");
        },
    },
}).mount("#myapp");
