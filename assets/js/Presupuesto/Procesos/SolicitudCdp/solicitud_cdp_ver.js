/**
 * Presupuesto > Solicitud de CDP > Ver: shows a request, saves its date,
 * purpose and future years and, while it is pending without a CDP, adds,
 * removes and changes the value of its budget lines; annuls it and prints
 * it. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php
 * (see docs/es/presupuesto/solicitud-cdp.md). The PDF is still printed by
 * solicitudCdpPdf.php with the fields the legacy form posted: the saved
 * request, not what is on screen. Replaces plan-visualizarSolicitudCdp.php.
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import {
    EditorLineas, TIPOS_CONTRATO, TIPOS_PRESUPUESTO, VigenciasFuturas, alerta, dmy, formatNumber, lineaDesdeServidor, lineaParaServidor, post, round2, vencimiento,
} from "./solicitud_cdp_comun.js";

const edicionVacia = () => ({ request_date: "", purpose: "", future_years: { agreement_number: "", agreement_purpose: "", lines: [] }, lines: [] });

/** What the screen edits, from the saved request. */
const edicionDesde = (solicitud) => ({
    request_date: solicitud.requestDate,
    purpose: solicitud.purpose,
    future_years: {
        agreement_number: solicitud.futureYears.agreementNumber,
        agreement_purpose: solicitud.futureYears.agreementPurpose,
        lines: solicitud.futureYears.lines.map((l) => ({ ...l, value: Number(l.value) })),
    },
    lines: solicitud.lines.map(lineaDesdeServidor),
});

const app = {
    components: { EditorLineas, VigenciasFuturas, EstadoFormulario, ElegirFecha },
    data() {
        return {
            isLoading: true,
            strVigencia: "",
            strNumero: "",
            strError: "",
            strTab: "actual",
            objSolicitud: { number: 0, procurement: {}, futureYears: { lines: [] }, lines: [] },
            objEdicion: edicionVacia(),
            strGuardado: huella(edicionVacia()),
            objCatalogos: { areas: [], dependencias: [], vigencias_gasto: [], fuentes: [], detalles_sectoriales: [], sectoriales_gasto: [], politicas_publicas: [], entidad: {} },
            blnPuedeGuardar: false,
            /** El rango que admite la fecha al editar; vacías si no hay límite. */
            strFechaMinima: "",
            strFechaMaxima: "",
            blnPuedeEditarRubros: false,
            strMotivoRubros: "",
            objAnulacion: null,
            blnGuardando: false,
            estados: {
                S: { nombre: "Pendiente", clase: "badge-warning" },
                A: { nombre: "Aprobado", clase: "badge-success" },
                N: { nombre: "Anulado", clase: "badge-danger" },
            },
            tiposPresupuesto: TIPOS_PRESUPUESTO,
            tiposContrato: TIPOS_CONTRATO,
        };
    },
    computed: {
        hayCambios() {
            return this.blnPuedeGuardar && huella(this.objEdicion) !== this.strGuardado;
        },
        lineasCambiadas() {
            return huella(this.objEdicion.lines) !== huella(edicionDesde(this.objSolicitud).lines);
        },
        totalLineas() {
            return round2(this.objEdicion.lines.reduce((suma, l) => suma + Number(l.value), 0));
        },
        totalVigenciasFuturas() {
            return round2(this.objEdicion.future_years.lines.reduce((suma, l) => suma + Number(l.value), 0));
        },
        /** The saved expiry while the date is the saved one; the one saving would give otherwise. */
        strVencimiento() {
            if (this.objEdicion.request_date === this.objSolicitud.requestDate) {
                return this.objSolicitud.expiryDate;
            }
            return vencimiento(this.objEdicion.request_date);
        },
        urlCdp() {
            return base_url + "/presupuesto/procesos/cdp/ver/" + this.objSolicitud.cdp + "?vigencia=" + this.objSolicitud.fiscalYear;
        },
    },
    async mounted() {
        this.strVigencia = this.$refs.vigencia.value;
        this.strNumero = this.$refs.consecutivo.value;
        protegerSalida(() => this.hayCambios);
        const [catalogos] = await Promise.all([post("datos-iniciales"), this.getDatos()]);
        if (catalogos.status) {
            this.objCatalogos = catalogos;
        }
    },
    methods: {
        dmy,
        async getDatos() {
            this.isLoading = true;
            const respuesta = await post("datos", { fiscal_year: this.strVigencia, number: this.strNumero });
            this.isLoading = false;
            if (!respuesta.status) {
                this.objSolicitud = { number: 0, procurement: {}, futureYears: { lines: [] }, lines: [] };
                this.strError = respuesta.msg ?? "No se pudo leer la solicitud.";
                return;
            }
            this.objSolicitud = respuesta.solicitud;
            this.objEdicion = edicionDesde(respuesta.solicitud);
            this.strGuardado = huella(this.objEdicion);
            this.blnPuedeGuardar = respuesta.puede_guardar;
            this.strFechaMinima = respuesta.fecha_minima ?? "";
            this.strFechaMaxima = respuesta.fecha_maxima ?? "";
            this.blnPuedeEditarRubros = respuesta.puede_editar_rubros;
            this.strMotivoRubros = respuesta.motivo_rubros;
            this.objAnulacion = respuesta.anulacion;
            this.strNumero = String(respuesta.solicitud.number);
        },

        async ir(numero) {
            if (!Number.isInteger(numero) || numero < 1 || !(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = String(this.objSolicitud.number);
                return;
            }
            this.strNumero = String(numero);
            window.history.replaceState(null, "", base_url + "/presupuesto/procesos/solicitud-cdp/ver/" + numero + "?vigencia=" + this.strVigencia);
            this.getDatos();
        },

        async save() {
            if (!this.blnPuedeGuardar || this.blnGuardando) {
                return;
            }
            if (!this.hayCambios) {
                alerta("No hay cambios para guardar.", "info");
                return;
            }
            if (this.blnPuedeEditarRubros && !this.objEdicion.lines.length) {
                alerta("Debes agregar minimo un detalle para guardar");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Guardar los cambios?", text: "Se actualizará la solicitud " + this.objSolicitud.number + ".", icon: "question",
                showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            const datos = {
                id: this.objSolicitud.id,
                request_date: this.objEdicion.request_date,
                purpose: this.objEdicion.purpose,
                future_years: JSON.stringify(this.objEdicion.future_years),
            };
            if (this.blnPuedeEditarRubros && this.lineasCambiadas) {
                datos.lines = JSON.stringify(this.objEdicion.lines.map(lineaParaServidor));
            }
            this.blnGuardando = true;
            const respuesta = await post("actualizar", datos);
            this.blnGuardando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        /** Only a pending request without a CDP; otherwise the reason is shown. */
        async anular() {
            if (!this.objAnulacion) {
                return;
            }
            if (!this.objAnulacion.posible) {
                alerta(this.objAnulacion.motivo, "info");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Anular la solicitud " + this.objSolicitud.number + "?", text: "El saldo que reserva vuelve a quedar disponible.", icon: "warning",
                showCancelButton: true, confirmButtonColor: "#d33", confirmButtonText: "Sí, anular", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            const respuesta = await post("anular", { id: this.objSolicitud.id });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulada", text: respuesta.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        /** The saved request, with the fields solicitudCdpPdf.php reads. */
        async pdf() {
            const s = this.objSolicitud;
            if (!s.number) {
                return;
            }
            if (this.hayCambios) {
                const respuesta = await Swal.fire({
                    icon: "info", title: "Hay cambios sin guardar", text: "El PDF muestra los datos guardados. Guarde primero si quiere imprimir los cambios.",
                    showCancelButton: true, confirmButtonText: "Imprimir lo guardado", cancelButtonText: "Cancelar",
                });
                if (!respuesta.isConfirmed) {
                    return;
                }
            }
            const campos = {
                id: s.id, consecutivo: s.number, fechaSolicitud: s.requestDate, fechaVencimiento: s.expiryDate, tipoPresupuesto: s.budgetType,
                tipoGasto: s.expenseType, areaSolicitante: s.areaName, codArea: s.areaCode, codPaa: s.procurement.code, modalidad: s.procurement.method,
                objeto: s.purpose, codSector: s.sector, nombreSector: s.sectorName, tipoDocumento: s.documentType, tipoContrato: s.contractType,
                numeroActo: s.actNumber, fechaActo: s.actDate, estado: s.status,
            };
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url + "/solicitudCdpPdf.php";
            Object.entries(campos).forEach(([nombre, valor]) => {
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
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
