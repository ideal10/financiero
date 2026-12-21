/**
 * Presupuesto > Reportes > Ejecución de gastos - por dependencia. Los datos,
 * las gráficas, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosDependenciaController.php
 * (ver docs/es/presupuesto/ejecucion-gastos-dependencia.md).
 */
import { Grafica } from "./graficas/grafica.js";
import * as config from "./graficas/configuraciones.js";

const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/gastos/");

/**
 * Las columnas de valores de la tabla y del Excel general; `porcentaje` va
 * con % y `comprobante` es el tipo que abre el auxiliar por comprobante con
 * doble clic.
 */
const COLUMNAS = [
    { clave: "inicial", nombre: "Inicial" },
    { clave: "adicion", nombre: "Adición" },
    { clave: "reduccion", nombre: "Reducción" },
    { clave: "credito", nombre: "Crédito" },
    { clave: "contracredito", nombre: "Contracrédito" },
    { clave: "definitivo", nombre: "Definitivo" },
    { clave: "disponibilidad", nombre: "Disponibilidad", comprobante: "disponibilidad" },
    { clave: "compromisos", nombre: "Compromisos", comprobante: "compromiso" },
    { clave: "porcentaje_ejecucion", nombre: "% Compromisos", porcentaje: true },
    { clave: "obligacion", nombre: "Obligaciones", comprobante: "obligacion" },
    { clave: "pagos", nombre: "Pagos", comprobante: "egreso" },
    { clave: "porcentaje_pagos", nombre: "% Pagos", porcentaje: true },
    { clave: "saldo_por_apropiar", nombre: "Saldo por disponer" },
    { clave: "saldo_por_comprometer", nombre: "Saldo por comprometer" },
    { clave: "saldo_por_obligar", nombre: "Compromisos por ejecutar" },
    { clave: "saldo_por_pagar", nombre: "Cuentas por pagar" },
];
const TOTALES = { gastos: "Total gastos", funcionamiento: "Total gastos funcionamiento", inversion: "Total gastos inversión" };
const CLASES = { todas: "Todo", funcionamiento: "Funcionamiento", inversion: "Inversión" };
const VISTAS = { todas: "Todas", rubros: "Solo rubros", alertas: "En amarillo" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };
const PESTANAS = { tabla: "Tabla", graficas: "Gráficas", inversion: "Gráficas de inversión", predictivas: "Predictivas" };
const INVERSION = "2.3";

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    secciones: [],
    dependencias: [],
    vigencias_gasto: [],
    medio_pago: "",
    tipos: [],
    sectores: [],
    programas: [],
    productos: [],
    indicadores: [],
    metas: [],
    fuentes: [],
    clasificadores: [],
});
const copiar = (filtros) => Object.fromEntries(Object.entries(filtros).map(([clave, valor]) => [clave, Array.isArray(valor) ? [...valor] : valor]));

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`, como lo leen los auxiliares legacy. */
const fechaLegacy = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

async function post(ruta, datos) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => {
        if (Array.isArray(valor)) {
            valor.forEach((item) => formData.append(clave + "[]", item));
        } else {
            formData.append(clave, valor ?? "");
        }
    });
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/**
 * Una lista de varias opciones con buscador, como la de fuentes de la
 * ejecución general: ninguna elegida es "todas".
 */
const SelectorMultiple = {
    props: {
        modelValue: { type: Array, required: true },
        opciones: { type: Array, required: true },
        vacio: { type: String, default: "Todos" },
        mostrarNombre: { type: Boolean, default: true },
    },
    emits: ["update:modelValue"],
    data() {
        return { strBuscar: "" };
    },
    computed: {
        visibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return texto ? this.opciones.filter((opcion) => (opcion.codigo + " " + opcion.nombre).toLowerCase().includes(texto)) : this.opciones;
        },
        elegidas: {
            get() {
                return this.modelValue;
            },
            set(valor) {
                this.$emit("update:modelValue", valor);
            },
        },
    },
    methods: {
        nombre(codigo) {
            return this.opciones.find((opcion) => opcion.codigo == codigo)?.nombre ?? "";
        },
        quitar(codigo) {
            this.elegidas = this.modelValue.filter((elegida) => elegida != codigo);
        },
    },
    template: `
        <details class="ejecucion-gastos__fuentes selector-multiple">
            <summary>
                <span v-if="!modelValue.length" class="selector-multiple__vacio">{{ vacio }}</span>
                <span v-else class="ejecucion-gastos__elegidas">
                    <span v-for="codigo in modelValue" :key="codigo" class="ejecucion-gastos__ficha" :title="nombre(codigo)">
                        {{ codigo }}
                        <button type="button" aria-label="Quitar" @click.prevent.stop="quitar(codigo)">×</button>
                    </span>
                </span>
                <svg class="selector-multiple__flecha" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="ejecucion-gastos__lista">
                <input v-if="opciones.length > 8" type="search" v-model="strBuscar" placeholder="Buscar por código o nombre">
                <label v-for="opcion in visibles" :key="opcion.codigo" :class="{ 'selector-multiple__opcion--elegida': modelValue.includes(opcion.codigo) }">
                    <input type="checkbox" :value="opcion.codigo" v-model="elegidas">
                    <strong>{{ opcion.codigo }}</strong> <template v-if="mostrarNombre && opcion.nombre != opcion.codigo">{{ opcion.nombre }}</template>
                </label>
                <span v-if="!visibles.length" class="celda-secundaria">Ninguna opción coincide.</span>
            </div>
        </details>`,
};

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            columnas: COLUMNAS,
            clases: CLASES,
            vistas: VISTAS,
            medios: MEDIOS,
            pestanas: PESTANAS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            objOpciones: { bases: [], tipos: [], vigencias_gasto: [], clasificadores: [], sectores: [], programas: [], productos: [], indicadores: [], metas: [], fuentes: [] },
            strVigencia: "",
            objDatos: null,
            objGraficas: null,
            arrSinLeer: [],
            objGenerado: null,
            strPestana: "tabla",
            strSector: "",
            strBuscar: "",
            strClase: "todas",
            strVista: "todas",
            intTiempo: 0,
            blnCargando: false,
            blnCargandoGraficas: false,
            blnGenerado: false,
            blnFiltros: true,
            // Los avisos cerrados con su ×; no se guardan: al abrir la página vuelven a salir.
            objAvisosCerrados: {},
            blnResumen: true,
        };
    },
    computed: {
        /** Las dependencias de las secciones elegidas (de todas si no hay ninguna), sin repetir código. */
        arrDependencias() {
            const bases = this.objFiltros.secciones.length ? this.objOpciones.bases.filter((base) => this.objFiltros.secciones.includes(base.codigo)) : this.objOpciones.bases;
            const dependencias = new Map();
            bases.forEach((base) => base.dependencias.forEach((dependencia) => dependencias.set(dependencia.codigo, dependencia)));
            return [...dependencias.values()];
        },
        /** Los filtros de inversión solo cuentan cuando se lee inversión (2.3 elegido o ningún tipo). */
        blnInversion() {
            return !this.objFiltros.tipos.length || this.objFiltros.tipos.includes(INVERSION);
        },
        arrProgramas() {
            return this.encadenadas(this.objOpciones.programas, this.objFiltros.sectores);
        },
        arrProductos() {
            return this.encadenadas(this.objOpciones.productos, this.objFiltros.programas.length ? this.objFiltros.programas : this.objFiltros.sectores);
        },
        arrIndicadores() {
            return this.encadenadas(this.objOpciones.indicadores, this.objFiltros.productos.length ? this.objFiltros.productos : this.objFiltros.programas.length ? this.objFiltros.programas : this.objFiltros.sectores);
        },
        objTotal() {
            return this.objDatos?.totales?.gastos ?? Object.fromEntries(COLUMNAS.map((columna) => [columna.clave, 0]));
        },
        strRango() {
            return this.objGenerado ? fechaLegacy(this.objGenerado.fecha_inicial) + " a " + fechaLegacy(this.objGenerado.fecha_final) : "";
        },
        /**
         * Las filas de la tabla en el orden del Excel: los totales generales y,
         * por cada sección y dependencia, su encabezado, sus totales y sus
         * filas (estas, filtradas por la búsqueda y lo que se muestra).
         */
        filasTabla() {
            if (!this.objDatos) {
                return [];
            }
            const filas = [];
            const totales = (valores, clave) => Object.entries(TOTALES).forEach(([tipo, nombre]) => filas.push({ clave: clave + "-" + tipo, grupo: "total", nombre, valores: valores[tipo] }));
            filas.push({ clave: "general", grupo: "encabezado", nombre: "Total general" });
            totales(this.objDatos.totales, "general");
            const texto = this.strBuscar.trim().toLowerCase();
            this.objDatos.bases.forEach((base) => {
                filas.push({ clave: "b" + base.codigo, grupo: "encabezado", nombre: "Sección: " + base.codigo + " - " + base.nombre });
                totales(base.totales, "b" + base.codigo);
                base.dependencias.forEach((dependencia) => {
                    const clave = "b" + base.codigo + "d" + dependencia.codigo;
                    filas.push({ clave, grupo: "encabezado", nombre: "Dependencia: " + dependencia.codigo + " - " + dependencia.nombre });
                    totales(dependencia.totales, clave);
                    dependencia.filas.forEach((fila, indice) => {
                        if (this.strClase != "todas" && fila.clase != this.strClase) {
                            return;
                        }
                        if ((this.strVista == "rubros" && fila.tipo != "C") || (this.strVista == "alertas" && !fila.alerta)) {
                            return;
                        }
                        if (texto && ![fila.codigo, fila.nombre, fila.fuente, fila.nombre_fuente, fila.bpim, fila.rubro].join(" ").toLowerCase().includes(texto)) {
                            return;
                        }
                        filas.push({ ...fila, clave: clave + "f" + indice, grupo: "fila" });
                    });
                });
            });
            return filas;
        },
        intRubros() {
            return this.filasTabla.filter((fila) => fila.grupo == "fila" && fila.tipo == "C").length;
        },
        graficaSector() {
            const sector = this.objDatos?.sectores.find((dato) => dato.codigo == this.strSector);
            return sector ? config.sector(sector) : null;
        },
        predicciones() {
            return this.objGraficas?.predicciones ?? null;
        },
        /** Las configuraciones de las gráficas, armadas una vez por generación. */
        graficas() {
            const g = this.objGraficas;
            if (!g) {
                return null;
            }
            const p = g.predicciones;
            return {
                resumen: config.resumenEjecucion(g.gastos),
                mensual: config.ejecucionMensual(g.mensual),
                comprometido: config.comprometidoRestante(g.gastos),
                obligado: config.obligadoRestante(g.gastos),
                acumulada: config.tendenciaAcumulada(g.mensual),
                compromisos: config.tendenciaSimple(g.mensual, "compromisos_actual", "Compromisos", config.COLORES.compromisos),
                obligaciones: config.tendenciaSimple(g.mensual, "obligacion", "Obligaciones", config.COLORES.obligaciones),
                pagos: config.tendenciaSimple(g.mensual, "pagos", "Pagos", config.COLORES.pagos),
                ritmo: config.ritmoPagos(g.mensual),
                reserva: config.reserva(g.gastos),
                modificaciones: config.modificaciones(g.mensual),
                mesesCriticos: config.mesesCriticos(p.meses_criticos),
                agotamiento: config.agotamiento(p.agotamiento),
                desequilibrio: config.desequilibrio(p.desequilibrio),
                reduccion: config.escenarios(p.escenarios_reduccion, "reduccion"),
                aumento: config.escenarios(p.escenarios_aumento, "aumento"),
                anomalias: config.anomalias(p.anomalias),
            };
        },
        graficasSectores() {
            const sectores = this.objDatos?.sectores ?? [];
            return { barras: config.sectores(sectores, "bar"), lineas: config.sectores(sectores, "line") };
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
        this.objOpciones = respuesta;
        this.arrSinLeer = respuesta.sin_leer;
        this.strVigencia = respuesta.vigencia;
        // Como la legacy, todos los tipos de gasto empiezan elegidos.
        this.objPorDefecto = { ...filtrosVacios(), fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final, tipos: respuesta.tipos.map((tipo) => tipo.codigo) };
        this.objFiltros = copiar(this.objPorDefecto);
    },
    watch: {
        "objFiltros.secciones"() {
            const codigos = this.arrDependencias.map((dependencia) => dependencia.codigo);
            this.objFiltros.dependencias = this.objFiltros.dependencias.filter((codigo) => codigos.includes(codigo));
        },
    },
    methods: {
        cerrarAviso(clave) {
            this.objAvisosCerrados[clave] = true;
        },
        formato(valor) {
            return new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor ?? 0);
        },
        celda(fila, columna) {
            const valor = fila.valores?.[columna.clave] ?? 0;
            return columna.porcentaje ? new Intl.NumberFormat("es-CO", { maximumFractionDigits: 2 }).format(valor) + " %" : this.formato(valor);
        },
        porcentaje(valor, total) {
            return total ? new Intl.NumberFormat("es-CO", { style: "percent", maximumFractionDigits: 1 }).format(valor / total) : "—";
        },

        /** Los niveles del programático que empiezan por alguno de los elegidos en el nivel anterior. */
        encadenadas(opciones, anteriores) {
            return anteriores.length ? opciones.filter((opcion) => anteriores.some((codigo) => String(opcion.codigo).startsWith(codigo))) : opciones;
        },

        /** Las fuentes son las de la vigencia de la fecha inicial, como en la ejecución general. */
        async cambiarVigencia() {
            const vigencia = (this.objFiltros.fecha_inicial || "").slice(0, 4);
            if (!/^\d{4}$/.test(vigencia) || vigencia == this.strVigencia) {
                return;
            }
            const respuesta = await post("fuentes", { vigencia });
            if (respuesta.status) {
                this.strVigencia = vigencia;
                this.objOpciones.fuentes = respuesta.fuentes;
                this.objFiltros.fuentes = this.objFiltros.fuentes.filter((codigo) => respuesta.fuentes.some((fuente) => fuente.codigo == codigo));
            }
        },

        limpiar() {
            this.objFiltros = copiar(this.objPorDefecto);
            this.cambiarVigencia();
        },

        /** Los filtros que se mandan: sin los de inversión cuando no se lee inversión. */
        filtrosParaEnviar() {
            const filtros = copiar(this.objFiltros);
            if (!this.blnInversion) {
                ["sectores", "programas", "productos", "indicadores", "metas"].forEach((clave) => (filtros[clave] = []));
            }
            return filtros;
        },

        async generar() {
            if (!this.objFiltros.fecha_inicial || !this.objFiltros.fecha_final) {
                alerta("Escoja la fecha inicial y la fecha final.");
                return;
            }
            document.querySelectorAll("#myapp details[open]").forEach((detalle) => (detalle.open = false));
            const filtros = this.filtrosParaEnviar();
            const inicio = performance.now();
            this.blnCargando = true;
            this.blnCargandoGraficas = true;
            this.objGraficas = null;
            const graficas = post("graficas", filtros);
            const respuesta = await post("datos", filtros);
            this.blnCargando = false;
            this.objErrores = respuesta.errores ?? {};
            if (!respuesta.status) {
                this.blnCargandoGraficas = false;
                alerta(respuesta.msg, "error");
                return;
            }
            this.objDatos = respuesta;
            this.arrSinLeer = respuesta.sin_leer;
            this.objGenerado = filtros;
            this.blnGenerado = true;
            this.strSector = respuesta.sectores[0]?.codigo ?? "";
            const respuestaGraficas = await graficas;
            this.blnCargandoGraficas = false;
            this.intTiempo = Math.round(performance.now() - inicio);
            if (!respuestaGraficas.status) {
                alerta(respuestaGraficas.msg, "error");
                return;
            }
            this.objGraficas = respuestaGraficas;
        },

        /** Doble clic en el rubro: el auxiliar de gastos de ese rubro (ver docs/es/presupuesto/auxiliar-presupuestal.md). */
        auxiliarRubro(fila) {
            if (fila.tipo != "C" || !this.objGenerado) {
                return;
            }
            const inversion = fila.clase == "inversion";
            const rubro = inversion
                ? [fila.programatico, fila.bpim, fila.fuente, fila.dependencia, fila.vigencia_gasto, fila.medio_pago]
                : [String(fila.cuenta).replaceAll("-", "_"), fila.fuente, fila.dependencia, fila.vigencia_gasto, fila.medio_pago];
            const parametros = new URLSearchParams({
                fecha_inicial: this.objGenerado.fecha_inicial,
                fecha_final: this.objGenerado.fecha_final,
                rubro: rubro.join("-"),
                tipo: inversion ? "proyecto_bpin" : "rubro_gasto",
            });
            window.open(url("presupuesto/reportes/auxiliar/gastos?" + parametros.toString()), "_blank");
        },

        /** Doble clic en un valor de ejecución: el auxiliar por comprobante con la dependencia, el medio y la vigencia del rubro. */
        auxiliarComprobantes(fila, tipo) {
            if (fila.tipo != "C" || !this.objGenerado) {
                return;
            }
            const inversion = fila.clase == "inversion";
            const parametros = new URLSearchParams({
                tipo_comprobante: tipo,
                fechaIni: fechaLegacy(this.objGenerado.fecha_inicial),
                fechaFin: fechaLegacy(this.objGenerado.fecha_final),
                seccion_presupuestal: fila.dependencia,
                medio_pago: fila.medio_pago,
                vigencia_gasto: fila.vigencia_gasto,
                vigencia_fiscal: this.objGenerado.fecha_inicial.slice(0, 4),
                fuente: fila.fuente,
                bpim_inv: inversion ? fila.bpim : "",
                programatico_inv: inversion ? fila.programatico : "",
                cuenta_f: inversion ? "2.3" : fila.cuenta,
            });
            window.open(url("presupuesto/reportes/auxiliar/comprobantes?" + parametros.toString()), "_blank");
        },

        /** El botón de Excel: pregunta si general o detallado, como el modal de la legacy. */
        async abrirExcel() {
            if (!this.objGenerado) {
                alerta("Genere la ejecución antes de exportarla.");
                return;
            }
            const eleccion = await Swal.fire({
                title: "Exportar a Excel",
                text: "El general lleva los valores del periodo; el detallado separa el periodo anterior, el del rango y el total de cada columna.",
                icon: "question",
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: "General",
                denyButtonText: "Detallado",
                cancelButtonText: "Cancelar",
            });
            if (eleccion.isConfirmed) {
                this.exportar("excel", "general");
            } else if (eleccion.isDenied) {
                this.exportar("excel", "detallado");
            }
        },

        exportar(formatoArchivo, tipo = "") {
            if (!this.objGenerado) {
                alerta("Genere la ejecución antes de exportarla.");
                return;
            }
            const parametros = new URLSearchParams();
            Object.entries(this.objGenerado).forEach(([clave, valor]) => {
                if (Array.isArray(valor)) {
                    valor.forEach((item) => parametros.append(clave + "[]", item));
                } else {
                    parametros.append(clave, valor);
                }
            });
            if (tipo) {
                parametros.append("tipo", tipo);
            }
            window.open(urlBase + formatoArchivo + "?" + parametros.toString(), "_blank");
        },
    },
};

/** Chart.js 2 y su plugin de etiquetas, globales como en la pantalla legacy; Vue no ejecuta los <script> de la vista. */
function cargarScript(ruta) {
    return new Promise((resolve) => {
        const script = document.createElement("script");
        script.src = url(ruta);
        script.onload = resolve;
        script.onerror = resolve;
        document.head.appendChild(script);
    });
}
await cargarScript("node_modules/chart.js/dist/Chart.min.js");
await cargarScript("node_modules/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js");

const App = Vue.createApp(app);
App.mount("#myapp");
