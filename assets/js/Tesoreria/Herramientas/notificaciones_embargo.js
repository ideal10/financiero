/**
 * Tesorería > Herramientas > Notificación de Embargo: Crear, Buscar y Ver. Los
 * datos vienen de
 * app/Http/Controllers/Tesoreria/Herramientas/NotificacionesEmbargoController.php
 * (ver docs/es/tesoreria/notificacion-embargo.md).
 */
import { enMiles, formatNumber, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/herramientas/embargos/";
const LARGO_CAUSA = 400;
const MAX_BYTES = 20 * 1024 * 1024;

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "embargo",
        articulo: "la notificación",
        plural: "notificaciones de embargo",
        // Un embargo de otro año puede seguir activo.
        desde: "",
    })],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            urlObligacion: base_url + "/tesoreria/pagos/obligaciones/ver/",
            strHoy: ymd(new Date()),
            objTercero: null,
            strFecha: ymd(new Date()),
            strEntidad: "",
            strOficio: "",
            strProceso: "",
            strLimite: "",
            strObservacion: "",
            objArchivo: null,
            /** Los datos como abrieron, para saber si algo cambió. */
            strHuella: "",

            /** {embargos, obligaciones} del tercero elegido; null mientras se consulta. */
            objDelTercero: null,
            strErrorTercero: "",
            intConsulta: 0,
        };
    },
    created() {
        this.strHuella = huella(this.datos);
    },
    computed: {
        /** Lo que se guarda, menos el PDF. */
        datos() {
            return {
                tercero: this.objTercero?.document ?? "",
                fecha: this.strFecha,
                entidad: this.strEntidad.trim(),
                oficio: this.strOficio.trim(),
                proceso: this.strProceso.trim(),
                limite: this.limite || "",
                observacion: this.strObservacion.trim(),
            };
        },
        limite() {
            return parseNumber(this.strLimite) || 0;
        },
        hayCambios() {
            return this.objArchivo !== null || huella(this.datos) !== this.strHuella;
        },
        arrOtrosEmbargos() {
            return (this.objDelTercero?.embargos ?? []).filter((embargo) => embargo.number !== this.objDocumento?.number);
        },
        porPagar() {
            return (this.objDelTercero?.obligaciones ?? []).reduce((total, obligacion) => total + obligacion.balance, 0);
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            return [
                { nombre: "El tercero", listo: this.datos.tercero !== "" },
                { nombre: "La fecha de notificación, hasta hoy", listo: this.strFecha !== "" && this.strFecha <= this.strHoy },
                { nombre: "El juzgado o entidad que lo ordena", listo: this.datos.entidad !== "" },
                { nombre: "La observación", listo: this.datos.observacion !== "" },
                ...(this.objDocumento ? [{ nombre: "Algún cambio", listo: this.hayCambios }] : [{ nombre: "El PDF del oficio", listo: this.objArchivo !== null }]),
            ];
        },
        puedeGuardar() {
            return this.requisitos.every((requisito) => requisito.listo);
        },
    },
    watch: {
        "objTercero.document"(documento) {
            this.consultarTercero(documento);
        },
    },
    methods: {
        enMiles,

        /** Activo pide atención al pagar; levantado ya terminó. */
        claseEstado(estado) {
            return estado === "S" ? "badge-warning" : "badge-success";
        },

        textoValor(valor) {
            return valor > 0 ? "$" + formatNumber(valor) : "Sin indicar";
        },

        urlVer(numero) {
            return urlBase + "ver/" + numero;
        },

        urlArchivo(numero) {
            return urlBase + "archivo/" + numero;
        },

        async consultarTercero(documento) {
            // La de Ver ya la trajo `datos`.
            if (!documento || this.objDelTercero?.documento === documento) {
                return;
            }
            const consulta = ++this.intConsulta;
            this.objDelTercero = null;
            this.strErrorTercero = "";
            const objData = await this.post("tercero", { tercero: documento });
            // Una respuesta que llega tarde no reemplaza la del último elegido.
            if (consulta !== this.intConsulta) {
                return;
            }
            if (objData.status) {
                this.objDelTercero = { documento, embargos: objData.embargos, obligaciones: objData.obligaciones };
            } else {
                this.strErrorTercero = objData.msg;
            }
        },

        /** Ver: llena el formulario con lo guardado. */
        alCargarDocumento({ documento, tercero }) {
            this.intConsulta++;
            this.objDelTercero = { documento: documento.third_party, ...tercero };
            this.objTercero = { document: documento.third_party, name: documento.third_party_name };
            this.strFecha = documento.date;
            this.strEntidad = documento.entity;
            this.strOficio = documento.office;
            this.strProceso = documento.process;
            this.strLimite = documento.limit > 0 ? formatNumber(documento.limit) : "";
            this.strObservacion = documento.concept;
            this.quitarArchivo();
            this.strHuella = huella(this.datos);
            protegerSalida(() => this.hayCambios);
        },

        elegirArchivo(evento) {
            const archivo = evento.target.files[0] ?? null;
            const falla = archivo && (!archivo.name.toLowerCase().endsWith(".pdf") ? "El archivo del oficio debe ser un PDF." : archivo.size > MAX_BYTES ? "El PDF no puede pasar de 20 MB." : "");
            if (falla) {
                this.alerta(falla, "warning");
                this.quitarArchivo();
                return;
            }
            this.objArchivo = archivo;
        },

        quitarArchivo() {
            this.objArchivo = null;
            if (this.$refs.archivo) {
                this.$refs.archivo.value = "";
            }
        },

        save() {
            return this.guardarDocumento({
                ...this.datos,
                ...(this.objArchivo ? { archivo: this.objArchivo } : {}),
                ...(this.objDocumento ? { embargo: this.objDocumento.number, version: this.objDocumento.version } : {}),
            }, this.objDocumento ? "" : "Desde ahora se avisará del embargo al obligar y al pagar a este tercero.");
        },

        /** Levanta el embargo activo o reactiva el levantado, con su causa. */
        async cambiarEstado() {
            if (this.isLoading || !this.objDocumento) {
                return;
            }
            const isActivo = this.objDocumento.status === "S";
            const result = await Swal.fire({
                icon: "warning",
                title: isActivo ? "¿Levantar el embargo?" : "¿Reactivar el embargo?",
                text: (isActivo ? "Dejará de avisar al obligar y al pagar a este tercero." : "Volverá a avisar al obligar y al pagar a este tercero.") + (this.hayCambios ? " Los cambios sin guardar se pierden." : ""),
                input: "textarea",
                inputLabel: "Causa",
                inputPlaceholder: isActivo ? "Por ejemplo: oficio 123 del juzgado, que ordena levantarlo" : "Por ejemplo: se levantó por error",
                inputAttributes: { maxlength: LARGO_CAUSA },
                inputValidator: (causa) => (causa.trim() === "" ? "Escriba la causa." : undefined),
                showCancelButton: true,
                confirmButtonText: isActivo ? "Sí, levantar" : "Sí, reactivar",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { embargo: this.objDocumento.number, causa: result.value.trim(), version: this.objDocumento.version });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
            // Cambian los botones y si se puede editar: se carga la página otra vez.
            permitirSalida();
            window.location.reload();
        },
    },
});
