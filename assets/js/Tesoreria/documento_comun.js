/**
 * Tesorería: lo que comparten Devolución de comisión
 * (Pagos/devolucion_comision.js) e Identificar recaudo por clasificar
 * (Recaudos/identificar_recaudo.js). Buscar (utils/buscador.js);
 * Ver con sus vecinos y su PDF; Anular desde Ver; y la confirmación al
 * guardar. Va como mixin de cada pantalla, que pone su formulario. Las vistas
 * comunes están en Vistas/Tesoreria/_documento/.
 *
 * Las dos responden en las mismas rutas: busqueda, anular, excel, datos y pdf.
 */
import { ElegirFecha } from "../Components/elegir_fecha.js";
import { SelectorTercero } from "../Components/selector_tercero.js";
import { formatNumber } from "../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { buscador, ymd } from "../utils/buscador.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../utils/cambios_sin_guardar.js";

export { ymd };

/** El mensaje de lo que se guardó o anuló. Con leer hay algo pendiente: no se cierra solo. */
const exito = ({ msg, leer }) => ({ icon: leer ? "warning" : "success", title: msg, ...(leer ? { confirmButtonText: "Entendido" } : { showConfirmButton: false, timer: 1500 }) });

/** Tipos de página que envía el controlador (tipo_pagina). */
export const CREAR = 1;
export const VER = 2;
export const BUSCAR = 3;

const estados = {
    S: { texto: "Activo", clase: "badge-success" },
    P: { texto: "Activo", clase: "badge-success" },
    N: { texto: "Anulado", clase: "badge-danger" },
    R: { texto: "Reversado", clase: "badge-warning" },
};

/**
 * El color de una liquidación: pendiente de recaudo en amarillo, recaudada en
 * verde; anulada y reversada, que ya no cuentan, en rojo.
 */
export const claseLiquidacion = (estado, recaudo = null) => {
    if (estado === "S" && !recaudo) {
        return "badge-warning";
    }
    return ["S", "P"].includes(estado) ? "badge-success" : "badge-danger";
};

/**
 * @param {{urlBase: string, parametro: string, articulo: string, plural?: string, desde: string, alAnular: string, filtros?: Object<string, string>, sinFechas?: string[]}} opciones
 *   parametro es el nombre del número en las rutas ("devolucion", "ingreso");
 *   alAnular dice qué más cambia; las demás son las de la búsqueda
 *   (utils/buscador.js).
 */
export const documentoComun = ({ urlBase, parametro, articulo, plural = "documentos", desde, alAnular, filtros, sinFechas }) => {
    return {
        mixins: [buscador({ urlBase, desde, articulo, plural, filtros, sinFechas })],
        data() {
            return {
                objDocumento: null,
                objVecinos: { previous: null, next: null },
                /** Cuándo y dónde se recaudó una liquidación, si ya se cobró. */
                objRecaudo: null,
                strNumero: "",
                strLetras: "",
                strError: "",
            };
        },
        mounted() {
            const pagina = Number(this.$refs.pageType.value);
            if (pagina === BUSCAR) {
                this.getBusqueda(this.intPagina);
            } else if (pagina === VER) {
                this.getDatos(this.$refs.intConsecutivo.value);
            } else {
                protegerSalida(() => this.hayCambios);
                this.iniciarCrear?.();
            }
        },
        methods: {
            nombreEstado(estado) {
                return estados[estado]?.texto ?? estado;
            },

            claseEstado(estado) {
                return estados[estado]?.clase ?? "badge-warning";
            },

            conNombre(codigo, nombre) {
                return [codigo, nombre].filter((parte) => parte).join(" - ") || "—";
            },

            // ---------- Crear ----------

            /** Avisa lo que falta, confirma (con `aviso`, si lo hay), guarda y abre Ver. La pantalla pone requisitos y los datos. Si la pantalla pone alGuardar(respuesta), la llama en cuanto queda guardado. Si el servidor lo rechaza, devuelve su respuesta. */
            async guardarDocumento(datos, aviso = "") {
                if (this.isLoading) {
                    return;
                }
                const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
                if (faltantes.length > 0) {
                    this.alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                    return;
                }
                const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar?", text: aviso, showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
                if (!result.isConfirmed) {
                    return;
                }
                this.isLoading = true;
                const objData = await this.post("guardar", datos);
                this.isLoading = false;
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return objData;
                }
                this.alGuardar?.(objData);
                await Swal.fire(exito(objData));
                permitirSalida();
                this.abrir(objData.consecutivo);
            },

            // ---------- Anular, desde Ver ----------

            /** aviso cambia el texto de alAnular, si depende del documento. */
            async anular(documento, aviso = alAnular) {
                const result = await Swal.fire({
                    icon: "warning",
                    title: `¿Está seguro de anular ${articulo} ${documento.number}?`,
                    text: aviso,
                    showCancelButton: true,
                    confirmButtonText: "Sí, anular",
                    cancelButtonText: "Cancelar",
                });
                if (!result.isConfirmed) {
                    return;
                }
                this.isLoading = true;
                const objData = await this.post("anular", { [parametro]: documento.number });
                this.isLoading = false;
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                Swal.fire(exito(objData));
                await this.getDatos(documento.number);
            },

            // ---------- Ver ----------

            /** Si la pantalla pone alCargarDocumento(respuesta), la llama con lo demás que trajo el servidor. */
            async getDatos(numero) {
                this.isLoading = true;
                const objData = await this.post("datos", { [parametro]: numero });
                this.isLoading = false;
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.objDocumento = objData.documento;
                this.alCargarDocumento?.(objData);
                this.objVecinos = objData.vecinos;
                this.objRecaudo = objData.recaudo ?? null;
                this.strLetras = objData.letras;
                this.strNumero = String(objData.documento.number);
            },

            /** Las flechas y el número digitado abren otro documento. */
            irA(numero) {
                const digitado = String(numero ?? "").trim();
                if (!/^\d+$/.test(digitado) || digitado === String(this.objDocumento.number)) {
                    this.strNumero = String(this.objDocumento.number);
                    return;
                }
                this.abrir(digitado);
            },

            pdf() {
                if (this.objDocumento) {
                    this.enviarFormulario("pdf", { [parametro]: this.objDocumento.number });
                }
            },
        },
    };
};

/** Crea y monta la pantalla. */
export const montar = (app) => {
    const App = Vue.createApp(app);
    App.config.globalProperties.$formatNumber = formatNumber;
    App.component("estado-formulario", EstadoFormulario);
    App.component("selector-tercero", SelectorTercero);
    App.component("elegir-fecha", ElegirFecha);
    App.mount("#myapp");
};
