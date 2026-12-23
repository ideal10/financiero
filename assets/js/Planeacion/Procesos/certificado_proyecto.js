/**
 * Planeación > Certificado de proyecto: Crear y Ver
 * (docs/es/planeacion/certificado-proyecto.md). Los recursos son los de la
 * solicitud; al expedir se escribe la cantidad de cada meta y después solo
 * cambian la fecha y el objeto.
 */
import { ymd } from "../../utils/buscador.js";
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/certificado-proyecto/";

Vue.createApp({
    mixins: [cicloComun(urlBase)],
    data() {
        return {
            strFecha: ymd(new Date()),
            strVigencia: "",
            strNombreEstado: "",
            strObjeto: "",
            objSolicitud: null,
        };
    },
    computed: {
        isNuevo() {
            return this.intConsecutivo === 0;
        },
        metas() {
            return (this.objSolicitud?.detalle ?? []).flatMap((proyecto) => proyecto.indicadores_seleccionados.flatMap((indicador) => indicador.metas_seleccionadas));
        },
        formulario() {
            const datos = { solicitud: this.objSolicitud?.id ?? 0, fecha: this.strFecha, objeto: this.strObjeto.trim() };
            return this.isNuevo ? { ...datos, cantidades: Object.fromEntries(this.metas.map((meta) => [meta.llave, parseNumber(meta.cantidad)])) } : datos;
        },
        /** Las fuentes a las que no les alcanza el presupuesto que queda. */
        sinCupo() {
            return this.metas.flatMap((meta) => meta.fuentes_seleccionadas).filter((fuente) => fuente.alcanza === false);
        },
        fechaMinima() {
            return this.objSolicitud?.fecha_solicitud ?? "";
        },
        fechaMaxima() {
            const fin = this.fechaMinima.slice(0, 4) + "-12-31";
            return this.objSolicitud && this.objSolicitud.fecha_vencimiento < fin ? this.objSolicitud.fecha_vencimiento : fin;
        },
        requisitos() {
            const requisitos = [
                { nombre: "Solicitud de proyecto", listo: this.objSolicitud !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Objeto", listo: this.strObjeto.trim() !== "" },
            ];
            if (this.isNuevo) {
                requisitos[1] = {
                    nombre: this.objSolicitud ? `Fecha entre ${this.dmy(this.fechaMinima)} y ${this.dmy(this.fechaMaxima)}` : "Fecha",
                    listo: this.strFecha !== "" && (!this.objSolicitud || (this.strFecha >= this.fechaMinima && this.strFecha <= this.fechaMaxima)),
                };
                requisitos.push(
                    { nombre: "Cantidad de cada meta", listo: this.metas.length > 0 && this.metas.every((meta) => this.cantidadValida(meta)) },
                    { nombre: "Presupuesto disponible en cada fuente", listo: this.metas.length > 0 && this.sinCupo.length === 0 },
                );
            }
            return requisitos;
        },
        urlSolicitud() {
            return `${base_url}/planeacion/procesos/solicitud-proyecto/ver/${this.objSolicitud?.id}`;
        },
    },
    mounted() {
        if (this.$refs.pageType.value === "2") {
            this.abrir(this.$refs.intConsecutivo.value, this.$refs.vigencia.value);
        } else {
            this.marcarGuardado();
            const solicitud = Number(this.$refs.solicitud.value);
            if (solicitud > 0) {
                this.elegirSolicitud(solicitud);
            }
        }
    },
    methods: {
        async abrir(consecutivo, vigencia) {
            const objData = await this.post("datos", { consecutivo, vigencia });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const certificado = objData.data;
            this.intConsecutivo = certificado.consecutivo;
            this.strVigencia = certificado.vigencia;
            this.arrConsecutivos = objData.consecutivos;
            this.strFecha = certificado.fecha;
            this.strObjeto = certificado.objeto;
            this.strEstado = certificado.estado;
            this.strNombreEstado = certificado.nombre_estado;
            this.objSolicitud = certificado.solicitud;
            this.marcarGuardado();
        },

        releer() {
            return this.abrir(this.intConsecutivo, this.strVigencia);
        },

        abrirSolicitudes() {
            this.abrirModal("solicitudes");
            this.buscarSolicitudes(1);
        },

        buscarSolicitudes(pagina) {
            this.buscarModal("solicitudes", pagina);
        },

        async elegirSolicitud(id) {
            const objData = await this.post("solicitud", { solicitud: id });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            const solicitud = objData.data;
            if (solicitud.estado !== "S" || solicitud.fecha_vencimiento < ymd(new Date())) {
                Swal.fire(`La solicitud ${id} no se puede certificar`, solicitud.estado === "S" ? `Venció el ${this.dmy(solicitud.fecha_vencimiento)}.` : "Ya está certificada o anulada.", "warning");
                return;
            }
            this.objSolicitud = solicitud;
            this.strObjeto = solicitud.objeto;
            this.metas.forEach((meta) => {
                meta.cantidad = String(meta.cantidad || "");
            });
            this.strModal = "";
        },

        escribirCantidad(meta, evento) {
            meta.cantidad = enMiles(evento);
        },

        /** El servidor tolera hasta una unidad de más por el redondeo. */
        cantidadValida(meta) {
            const cantidad = parseNumber(meta.cantidad);
            return cantidad > 0 && cantidad < Number(meta.cantidad_programada ?? 0) + 1;
        },

        save() {
            this.guardarDocumento(this.isNuevo ? "¿Expedir el certificado?" : "¿Guardar los cambios?", this.isNuevo ? this.formulario : { consecutivo: this.intConsecutivo, vigencia: this.strVigencia, ...this.formulario });
        },

        anular() {
            this.anularDocumento("¿Anular el certificado?", "Su solicitud vuelve a quedar pendiente de certificar.", { consecutivo: this.intConsecutivo, vigencia: this.strVigencia }, `${this.intConsecutivo}/${this.strVigencia}`);
        },

        /** Los vecinos son de la misma vigencia. */
        view(id) {
            window.location.href = urlBase + "ver/" + (String(id).includes("/") ? id : `${id}/${this.strVigencia}`);
        },

        pdf() {
            window.open(`${urlBase}pdf/${this.intConsecutivo}/${this.strVigencia}`, "_blank");
        },
    },
}).mount("#myapp");
