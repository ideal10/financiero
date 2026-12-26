/**
 * Presupuesto > Solicitud de CDP > Crear: the request header, its budget
 * lines and future years, saved through
 * app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php
 * into Modules\Presupuesto\SolicitudCdp\SolicitudCdpRecorder (see
 * docs/es/presupuesto/solicitud-cdp.md). Replaces plan-creaSolicitudCdp.php.
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import {
    EditorLineas, ModalLista, TIPOS_CONTRATO, TIPOS_PRESUPUESTO, VigenciasFuturas, alerta, conTipoGasto, dmy, formatNumber, vencimiento, lineaParaServidor,
    post, round2, urlBase,
} from "./solicitud_cdp_comun.js";

/** Y-m-d of a local date. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const solicitudVacia = () => ({
    request_date: ymd(new Date()), area: "", procurement_id: "", budget_type: "", expense_type: "", sector: "", document_type: "1",
    contract_type: "", act_number: "", act_date: "", purpose: "",
});

const vigenciasVacias = () => ({ agreement_number: "", agreement_purpose: "", lines: [] });

const app = {
    components: { EditorLineas, ModalLista, VigenciasFuturas, EstadoFormulario, ElegirFecha },
    data() {
        return {
            objSolicitud: solicitudVacia(),
            arrLineas: [],
            objVigencias: vigenciasVacias(),
            objCatalogos: { areas: [], dependencias: [], vigencias_gasto: [], fuentes: [], detalles_sectoriales: [], sectoriales_gasto: [], politicas_publicas: [], entidad: {} },
            arrPaa: [],
            arrTiposGasto: [],
            strNombreSector: "",
            strFechaMinima: "",
            strTab: "actual",
            blnModalPaa: false,
            blnGuardando: false,
            tiposPresupuesto: TIPOS_PRESUPUESTO,
            tiposContrato: TIPOS_CONTRATO,
            huellaInicial: "",
            columnasPaa: [
                { campo: "code", titulo: "Código" }, { campo: "description", titulo: "Descripción" }, { campo: "method", titulo: "Modalidad" },
                { campo: "source", titulo: "Fuente" }, { campo: "inCharge", titulo: "Responsable" },
            ],
        };
    },
    computed: {
        objPaa() {
            return this.objSolicitud.procurement_id === "" ? null : this.arrPaa.find((p) => String(p.id) === String(this.objSolicitud.procurement_id)) ?? null;
        },
        requiereTipoGasto() {
            return conTipoGasto(this.objSolicitud.budget_type);
        },
        strVencimiento() {
            return vencimiento(this.objSolicitud.request_date);
        },
        /** El valor de la solicitud: siempre la suma de sus rubros. */
        totalLineas() {
            return round2(this.arrLineas.reduce((suma, l) => suma + Number(l.value), 0));
        },
        /** Sin plan de adquisiciones, un rubro de la vigencia actual exige acto administrativo (NuevaSolicitudCdp). */
        exigeActo() {
            return String(this.objSolicitud.procurement_id) === "0" && this.arrLineas.some((l) => String(l.expense_validity) === "1");
        },
        /** Lo que hace falta para guardar; el servidor lo vuelve a revisar. */
        requisitos() {
            const s = this.objSolicitud;
            const conActo = s.document_type === "2";
            return [
                { nombre: "Fecha y área solicitante", listo: s.request_date !== "" && s.area !== "" },
                { nombre: "Plan de adquisiciones", listo: s.procurement_id !== "" },
                { nombre: "Tipo de presupuesto" + (this.requiereTipoGasto ? " y de gasto" : ""), listo: s.budget_type !== "" && (!this.requiereTipoGasto || s.expense_type !== "") },
                {
                    nombre: this.exigeActo ? "Acto administrativo (sin plan de adquisiciones es obligatorio)" : conActo ? "Número y fecha del acto" : "Tipo de contrato",
                    listo: conActo ? String(s.act_number).trim() !== "" && s.act_date !== "" : !this.exigeActo && s.contract_type !== "",
                },
                { nombre: "Objeto", listo: s.purpose.trim() !== "" },
                { nombre: "Al menos un rubro", listo: this.arrLineas.length > 0 },
            ];
        },
        hayCambios() {
            return huella([this.objSolicitud, this.arrLineas, this.objVigencias]) !== this.huellaInicial;
        },
    },
    async mounted() {
        this.huellaInicial = huella([this.objSolicitud, this.arrLineas, this.objVigencias]);
        protegerSalida(() => this.hayCambios);
        const respuesta = await post("datos-iniciales");
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.objCatalogos = respuesta;
        this.arrPaa = respuesta.paa;
        this.strFechaMinima = respuesta.fecha_minima ?? "";
    },
    methods: {
        dmy,
        async cambiarTipoPresupuesto() {
            this.objSolicitud.expense_type = "";
            this.objSolicitud.sector = "";
            this.strNombreSector = "";
            this.arrLineas = [];
            this.arrTiposGasto = [];
            if (this.requiereTipoGasto) {
                const respuesta = await post("tipos-gasto", { budget_type: this.objSolicitud.budget_type });
                this.arrTiposGasto = respuesta.status ? respuesta.data : [];
            }
        },
        elegirPaa(paa) {
            this.objSolicitud.procurement_id = String(paa.id);
            if (paa.id && this.objSolicitud.purpose.trim() === "") {
                this.objSolicitud.purpose = paa.description;
            }
            this.blnModalPaa = false;
        },
        /** The header sector, from the investment line just picked (as the legacy picker set it). */
        elegirSector(sector, nombre) {
            this.objSolicitud.sector = sector;
            this.strNombreSector = nombre;
        },
        async save() {
            if (this.blnGuardando) {
                return;
            }
            if (!this.arrLineas.length) {
                alerta("Debes agregar minimo un detalle para guardar");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Guardar la solicitud?", text: "Se guardará la solicitud de CDP por $" + formatNumber(this.totalLineas) + ".", icon: "question",
                showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await post("guardar", {
                ...this.objSolicitud,
                requested_value: this.totalLineas,
                lines: JSON.stringify(this.arrLineas.map(lineaParaServidor)),
                future_years: JSON.stringify(this.objVigencias),
            });
            this.blnGuardando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            permitirSalida();
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            window.location.href = urlBase + "ver/" + respuesta.consecutivo + "?vigencia=" + respuesta.vigencia;
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
