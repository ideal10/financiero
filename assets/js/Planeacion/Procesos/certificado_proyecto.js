/**
 * Planeación > Certificado de proyecto: Crear y Ver
 * (docs/es/planeacion/certificado-proyecto.md). Los recursos son los de la
 * solicitud; al expedir se escribe la cantidad de cada meta y después solo
 * cambian la fecha y el objeto.
 */
import { ElegirFecha } from "../../Components/elegir_fecha.js";
import { ymd } from "../../utils/buscador.js";
import { confirmarDescartar } from "../../utils/cambios_sin_guardar.js";
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/certificado-proyecto/";
const comun = cicloComun(urlBase);

/** Con cuántos días o menos una solicitud está por vencer. */
const DIAS_POR_VENCER = 15;

Vue.createApp({
    mixins: [comun],
    components: { "elegir-fecha": ElegirFecha },
    data() {
        return {
            strFecha: ymd(new Date()),
            /** La que tiene el certificado guardado. */
            strFechaGuardada: "",
            strVigencia: "",
            strNombreEstado: "",
            strObjeto: "",
            objSolicitud: null,
            /** El id interno, con el que la solicitud de CDP lo busca. */
            intCodigo: 0,
            arrSolicitudesCdp: [],

            // La bandeja de Crear.
            strBuscar: "",
            arrPendientes: [],
            intPendientes: 0,
            intPagina: 1,
            intPaginas: 1,
            isBuscando: true,
            strErrorPendientes: "",
        };
    },
    computed: {
        isNuevo() {
            return this.intConsecutivo === 0;
        },
        /** Las pendientes de la página, que ya llegan por vencimiento. */
        grupos() {
            const pronto = (fila) => this.diasParaVencer(fila) <= DIAS_POR_VENCER;
            return [
                { codigo: "vencidas", titulo: "Por vencer", filas: this.arrPendientes.filter(pronto) },
                { codigo: "pendientes", titulo: "Pendientes", filas: this.arrPendientes.filter((fila) => !pronto(fila)) },
            ].filter((grupo) => grupo.filas.length > 0);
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
        /** Los límites del servidor. Al editar no cuenta el vencimiento, y una fecha antigua anterior a la solicitud se puede dejar como está. */
        fechaMinima() {
            if (this.isNuevo) {
                return this.objSolicitud?.fecha_solicitud ?? "";
            }
            const inicio = this.strVigencia + "-01-01";
            const solicitada = this.objSolicitud?.fecha_solicitud ?? "";
            const esAntigua = this.strFecha === this.strFechaGuardada && this.strFecha < solicitada;
            return solicitada > inicio && !esAntigua ? solicitada : inicio;
        },
        fechaMaxima() {
            if (!this.isNuevo) {
                return this.strVigencia + "-12-31";
            }
            if (!this.objSolicitud) {
                return "";
            }
            const fin = this.fechaMinima.slice(0, 4) + "-12-31";
            return this.objSolicitud.fecha_vencimiento < fin ? this.objSolicitud.fecha_vencimiento : fin;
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
        urlSolicitudCdp() {
            return `${base_url}/presupuesto/procesos/solicitud-cdp/`;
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
            this.buscarPendientes();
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
            this.strFechaGuardada = certificado.fecha;
            this.strObjeto = certificado.objeto;
            this.strEstado = certificado.estado;
            this.strNombreEstado = certificado.nombre_estado;
            this.objSolicitud = certificado.solicitud;
            this.intCodigo = Number(certificado.codigo);
            this.arrSolicitudesCdp = certificado.solicitudes_cdp;
            this.marcarGuardado();
        },

        releer() {
            return this.abrir(this.intConsecutivo, this.strVigencia);
        },

        async buscarPendientes(pagina = 1) {
            clearTimeout(this.intPausa);
            // Solo vale la respuesta de la última búsqueda.
            const busqueda = (this.intBusqueda = (this.intBusqueda ?? 0) + 1);
            this.isBuscando = true;
            const objData = await this.post("solicitudes", { texto: this.strBuscar.trim(), pagina });
            if (busqueda !== this.intBusqueda) {
                return;
            }
            this.isBuscando = false;
            this.strErrorPendientes = objData.status ? "" : objData.msg;
            this.arrPendientes = objData.status ? objData.data : [];
            this.intPendientes = objData.total ?? 0;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas ?? 1;
        },

        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.buscarPendientes(), 300);
        },

        diasParaVencer(fila) {
            return Math.round((new Date(fila.due_date + "T00:00:00") - new Date(ymd(new Date()) + "T00:00:00")) / 86400000);
        },

        textoVencimiento(fila) {
            const dias = this.diasParaVencer(fila);
            if (dias > DIAS_POR_VENCER) {
                return "Vence " + this.dmy(fila.due_date);
            }
            return dias <= 0 ? "Vence hoy" : `Vence en ${dias} ${dias === 1 ? "día" : "días"}`;
        },

        /** Rojo si está por vencer; amarillo si no le alcanza el presupuesto. */
        colorPendiente(fila) {
            if (this.diasParaVencer(fila) <= DIAS_POR_VENCER) {
                return "danger";
            }
            return fila.covered ? "success" : "warning";
        },

        /** Abre otra de la lista; pregunta si en la abierta ya se cambió algo. */
        async abrirPendiente(id) {
            if (this.isAbriendo || id === this.objSolicitud?.id || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.isAbriendo = true;
            await this.elegirSolicitud(id);
            this.isAbriendo = false;
        },

        cerrarPendiente() {
            this.objSolicitud = null;
            this.strObjeto = "";
            this.errores = {};
            this.marcarGuardado();
        },

        async volverALista() {
            if (await confirmarDescartar(this.hayCambios)) {
                this.cerrarPendiente();
            }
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
            this.errores = {};
            // Lo que se propone no es un cambio del usuario.
            this.marcarGuardado();
            this.$nextTick(() => {
                this.$refs.detalle.scrollTop = 0;
            });
        },

        /** Al expedir se puede ver el certificado o seguir con otra solicitud. */
        async mostrarGuardado(objData, cambiaEstado) {
            if (!this.isNuevo) {
                return comun.methods.mostrarGuardado.call(this, objData, cambiaEstado);
            }
            this.cerrarPendiente();
            this.buscarPendientes(this.arrPendientes.length === 1 ? Math.max(1, this.intPagina - 1) : this.intPagina);
            const respuesta = await Swal.fire({ icon: "success", title: "Certificado expedido", text: objData.msg, showCancelButton: true, confirmButtonText: "Ver el certificado", cancelButtonText: "Seguir con otra" });
            if (respuesta.isConfirmed) {
                this.view(objData.id);
            }
        },

        alcanza(indicador) {
            return indicador.metas_seleccionadas.every((meta) => meta.fuentes_seleccionadas.every((fuente) => fuente.alcanza));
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
