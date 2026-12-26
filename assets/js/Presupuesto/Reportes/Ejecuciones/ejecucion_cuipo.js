/**
 * Presupuesto > Reportes > Ejecución Presupuestal Cuipo (inversión). Los
 * datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionCuipoController.php
 * (ver docs/es/presupuesto/ejecucion-cuipo.md).
 */
import { parametros } from "./parametros.js";
import { SelectorMultiple } from "./selector_multiple.js";

const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/cuipo/");

/** Las columnas de valores; `comprobante` es el tipo que abre el auxiliar por comprobante con doble clic. */
const COLUMNAS = [
    { clave: "inicial", nombre: "Inicial" },
    { clave: "adicion", nombre: "Adición" },
    { clave: "reduccion", nombre: "Reducción" },
    { clave: "credito", nombre: "Crédito" },
    { clave: "contracredito", nombre: "Contracrédito" },
    { clave: "definitivo", nombre: "Definitivo" },
    { clave: "cdp", nombre: "Disponibilidad", comprobante: "disponibilidad" },
    { clave: "rp", nombre: "Compromisos", comprobante: "compromiso" },
    { clave: "cxp", nombre: "Obligaciones", comprobante: "obligacion" },
    { clave: "egreso", nombre: "Pagos", comprobante: "egreso" },
    { clave: "saldo", nombre: "Saldo" },
];
const VISTAS = { todas: "Todas", sin_cpc: "Sin CPC", alertas: "En amarillo" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    unidad: "",
    seccion: "",
    medio_pago: "",
    vigencia_gasto: "",
    clasificador: "",
    fuentes: [],
    agrupar: "proyecto",
});
const copiar = (filtros) => ({ ...filtros, fuentes: [...filtros.fuentes] });

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`, como lo lee el auxiliar por comprobante. */
const fechaLegacy = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

async function post(ruta, datos) {
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: parametros(new FormData(), datos) });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

const app = {
    components: { SelectorMultiple },
    data() {
        return {
            columnas: COLUMNAS,
            vistas: VISTAS,
            medios: MEDIOS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            objAgrupaciones: {},
            arrUnidades: [],
            arrVigenciasGasto: [],
            arrClasificadores: [],
            arrFuentes: [],
            strVigencia: "",
            arrFilas: [],
            objTotal: {},
            arrSinLeer: [],
            objGenerado: null,
            strBuscar: "",
            strVista: "todas",
            blnCargando: false,
            blnGenerado: false,
        };
    },
    computed: {
        blnRed() {
            return this.arrUnidades.length > 1;
        },
        intColumnasTexto() {
            return 7 + (this.blnRed ? 1 : 0);
        },
        intAlertas() {
            return this.arrFilas.filter((fila) => fila.alerta).length;
        },
        arrSecciones() {
            const unidades = this.objFiltros.unidad ? this.arrUnidades.filter((unidad) => unidad.codigo == this.objFiltros.unidad) : this.arrUnidades;
            const secciones = new Map();
            unidades.forEach((unidad) => unidad.secciones.forEach((seccion) => secciones.set(seccion.codigo, seccion)));
            return [...secciones.values()].sort((a, b) => a.codigo.localeCompare(b.codigo, undefined, { numeric: true }));
        },
        strRango() {
            return this.objGenerado ? fechaLegacy(this.objGenerado.fecha_inicial) + " a " + fechaLegacy(this.objGenerado.fecha_final) : "";
        },
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrFilas.filter((fila) => {
                if (this.strVista == "sin_cpc" && fila.tipo == "P") {
                    return false;
                }
                if (this.strVista == "alertas" && !fila.alerta) {
                    return false;
                }
                return !texto || [fila.codigo, fila.nombre, fila.programatico, fila.bpim, fila.cuenta, fila.cpc, fila.nombre_cpc, fila.fuente, fila.nombre_fuente].join(" ").toLowerCase().includes(texto);
            });
        },
    },
    async mounted() {
        this.blnCargando = true;
        const respuesta = await post("opciones", {});
        this.blnCargando = false;
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.arrUnidades = respuesta.unidades;
        this.arrVigenciasGasto = respuesta.vigencias_gasto;
        this.arrClasificadores = respuesta.clasificadores;
        this.arrFuentes = respuesta.fuentes;
        this.objAgrupaciones = respuesta.agrupaciones;
        this.strVigencia = respuesta.vigencia;
        this.objPorDefecto = { ...filtrosVacios(), unidad: respuesta.unidad, fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final };
        this.objFiltros = copiar(this.objPorDefecto);
    },
    methods: {
        formato(valor) {
            return new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor ?? 0);
        },
        porcentajeDelDefinitivo(valor) {
            const definitivo = this.objTotal.definitivo;
            return definitivo ? new Intl.NumberFormat("es-CO", { style: "percent", maximumFractionDigits: 1 }).format(valor / definitivo) : "—";
        },
        nombreUnidad(codigo) {
            return this.arrUnidades.find((unidad) => unidad.codigo == codigo)?.nombre ?? "";
        },

        /** Las fuentes son las de inversión de la vigencia de la fecha inicial. */
        async cambiarVigencia() {
            const vigencia = (this.objFiltros.fecha_inicial || "").slice(0, 4);
            if (!/^\d{4}$/.test(vigencia) || vigencia == this.strVigencia) {
                return;
            }
            const respuesta = await post("fuentes", { vigencia });
            if (respuesta.status) {
                this.strVigencia = vigencia;
                this.arrFuentes = respuesta.fuentes;
                this.objFiltros.fuentes = this.objFiltros.fuentes.filter((codigo) => this.arrFuentes.some((fuente) => fuente.codigo == codigo));
            }
        },

        limpiar() {
            this.objFiltros = { ...copiar(this.objPorDefecto), agrupar: this.objFiltros.agrupar };
            this.cambiarVigencia();
        },

        generar() {
            if (!this.objFiltros.fecha_inicial || !this.objFiltros.fecha_final) {
                alerta("Escoja la fecha inicial y la fecha final.");
                return;
            }
            return this.leer(copiar(this.objFiltros));
        },

        /** Cambia la agrupación de lo ya generado, con los filtros con que se generó. */
        async agrupar(agrupacion) {
            if (agrupacion != this.objGenerado.agrupar && await this.leer({ ...copiar(this.objGenerado), agrupar: agrupacion })) {
                this.objFiltros.agrupar = agrupacion;
            }
        },

        async leer(filtros) {
            this.blnCargando = true;
            const respuesta = await post("datos", filtros);
            this.blnCargando = false;
            this.objErrores = respuesta.errores ?? {};
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return false;
            }
            this.arrFilas = respuesta.filas;
            this.objTotal = respuesta.total;
            this.arrSinLeer = respuesta.sin_leer;
            this.objGenerado = filtros;
            this.blnGenerado = true;
            return true;
        },

        /** Doble clic en un proyecto: el auxiliar por cuenta de gastos (ver docs/es/presupuesto/auxiliar-presupuestal.md). */
        auxiliarProyecto(fila) {
            if (fila.tipo != "R") {
                return;
            }
            const consulta = new URLSearchParams({
                fecha_inicial: this.objGenerado.fecha_inicial,
                fecha_final: this.objGenerado.fecha_final,
                rubro: [fila.programatico, fila.bpim, fila.fuente, fila.seccion, fila.vigencia_gasto, fila.medio_pago].join("-"),
                tipo: "proyecto_bpin",
            });
            window.open(url("presupuesto/reportes/auxiliar/gastos?" + consulta.toString()), "_blank");
        },

        /**
         * Si la celda abre sus comprobantes: las de ejecución de una fila que
         * es de un solo proyecto. Un CPC no, porque el auxiliar no filtra por CPC.
         */
        abreComprobantes(fila, columna) {
            return Boolean(columna.comprobante && fila.programatico && fila.tipo != "P" && fila.valores[columna.clave]);
        },

        /** Doble clic en un valor de ejecución: el auxiliar por comprobante del proyecto, en la cuenta de la fila (toda la 2.3 en la fila del proyecto). */
        auxiliarComprobantes(fila, columna) {
            if (!this.abreComprobantes(fila, columna)) {
                return;
            }
            const consulta = new URLSearchParams({
                tipo_comprobante: columna.comprobante,
                fechaIni: fechaLegacy(this.objGenerado.fecha_inicial),
                fechaFin: fechaLegacy(this.objGenerado.fecha_final),
                seccion_presupuestal: fila.seccion,
                medio_pago: fila.medio_pago,
                vigencia_gasto: fila.vigencia_gasto,
                vigencia_fiscal: this.objGenerado.fecha_inicial.slice(0, 4),
                fuente: fila.fuente,
                bpim_inv: fila.bpim,
                programatico_inv: fila.programatico,
                cuenta_f: fila.cuenta || "2.3",
            });
            window.open(url("presupuesto/reportes/auxiliar/comprobantes?" + consulta.toString()), "_blank");
        },

        exportar(formatoArchivo) {
            if (!this.objGenerado) {
                alerta("Genere la ejecución antes de exportarla.");
                return;
            }
            const consulta = parametros(new URLSearchParams(), this.objGenerado);
            const secciones = this.arrUnidades.flatMap((unidad) => unidad.secciones);
            const nombres = {
                unidad: this.nombreUnidad(this.objGenerado.unidad),
                seccion: secciones.find((seccion) => seccion.codigo == this.objGenerado.seccion)?.nombre,
                vigencia_gasto: this.arrVigenciasGasto.find((vigencia) => vigencia.codigo == this.objGenerado.vigencia_gasto)?.nombre,
                clasificador: this.arrClasificadores.find((clasificador) => clasificador.codigo == this.objGenerado.clasificador)?.nombre,
            };
            Object.entries(nombres).forEach(([clave, nombre]) => {
                if (nombre) {
                    consulta.append("nombre_" + clave, nombre);
                }
            });
            window.open(urlBase + formatoArchivo + "?" + consulta.toString(), "_blank");
        },
    },
};

Vue.createApp(app).mount("#myapp");
