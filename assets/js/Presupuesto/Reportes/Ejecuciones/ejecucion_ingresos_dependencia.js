/**
 * Presupuesto > Reportes > Ejecución de ingresos. Los datos,
 * las gráficas, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosDependenciaController.php
 * (ver docs/es/presupuesto/ejecucion-ingresos-dependencia.md).
 */
import { Grafica } from "./graficas/grafica.js";
import { tomarDeUrl } from "./parametros.js";
import { SelectorMultiple } from "./selector_multiple.js";
import * as config from "./graficas/ingresos.js";

const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/ingresos/");

/** Las columnas de valores de la tabla y del Excel general; `porcentaje` va con %. */
const COLUMNAS = [
    { clave: "inicial", nombre: "Inicial" },
    { clave: "adicion", nombre: "Adición" },
    { clave: "reduccion", nombre: "Reducción" },
    { clave: "definitivo", nombre: "Definitivo" },
    { clave: "recaudo", nombre: "Recaudo" },
    { clave: "saldo", nombre: "Saldo por recaudar" },
    { clave: "porcentaje", nombre: "En ejecución %", porcentaje: true },
];
const VISTAS = { todas: "Todas", rubros: "Solo rubros", alertas: "En amarillo" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };
const PESTANAS = { tabla: "Tabla", graficas: "Gráficas", predictivas: "Pronóstico SGP" };

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    secciones: [],
    dependencias: [],
    vigencias_gasto: [],
    medio_pago: "",
    fuentes: [],
    clasificadores: [],
});
const copiar = (filtros) => Object.fromEntries(Object.entries(filtros).map(([clave, valor]) => [clave, Array.isArray(valor) ? [...valor] : valor]));

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`. */
const fechaTexto = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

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

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            columnas: COLUMNAS,
            vistas: VISTAS,
            medios: MEDIOS,
            pestanas: PESTANAS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            objOpciones: { bases: [], vigencias_gasto: [], clasificadores: [], fuentes: [] },
            strVigencia: "",
            objDatos: null,
            objGraficas: null,
            arrSinLeer: [],
            objGenerado: null,
            strPestana: "tabla",
            strBuscar: "",
            strCopiado: "",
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
        objTotal() {
            return this.objDatos?.total ?? Object.fromEntries(COLUMNAS.map((columna) => [columna.clave, 0]));
        },
        strRango() {
            return this.objGenerado ? fechaTexto(this.objGenerado.fecha_inicial) + " a " + fechaTexto(this.objGenerado.fecha_final) : "";
        },
        /**
         * Las filas de la tabla en el orden del Excel: el total general y,
         * por cada sección y dependencia, su encabezado, su total y sus
         * filas (estas, filtradas por la búsqueda y lo que se muestra).
         */
        filasTabla() {
            if (!this.objDatos) {
                return [];
            }
            const filas = [];
            const total = (valores, clave) => filas.push({ clave: clave + "-total", grupo: "total", nombre: "Total ingresos", valores });
            filas.push({ clave: "general", grupo: "encabezado", nombre: "Total general" });
            total(this.objDatos.total, "general");
            const texto = this.strBuscar.trim().toLowerCase();
            this.objDatos.bases.forEach((base) => {
                filas.push({ clave: "b" + base.codigo, grupo: "encabezado", nombre: "Sección: " + base.codigo + " - " + base.nombre });
                total(base.total, "b" + base.codigo);
                base.dependencias.forEach((dependencia) => {
                    const clave = "b" + base.codigo + "d" + dependencia.codigo;
                    filas.push({ clave, grupo: "encabezado", nombre: "Dependencia: " + dependencia.codigo + " - " + dependencia.nombre });
                    total(dependencia.total, clave);
                    dependencia.filas.forEach((fila, indice) => {
                        if ((this.strVista == "rubros" && fila.tipo != "C") || (this.strVista == "alertas" && !fila.alerta)) {
                            return;
                        }
                        if (texto && ![fila.codigo, fila.nombre, fila.fuente, fila.nombre_fuente].join(" ").toLowerCase().includes(texto)) {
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
        pronostico() {
            return this.objGraficas?.pronostico ?? null;
        },
        /** Las configuraciones de las gráficas, armadas una vez por generación. */
        graficas() {
            const g = this.objGraficas;
            if (!g) {
                return null;
            }
            return {
                resumen: config.resumenIngresos(g.resumen),
                recaudado: config.recaudadoRestante(g.resumen),
                acumulada: config.tendenciaRecaudo(g.mensual),
                mensual: config.recaudoMensual(g.mensual),
                comparacion: config.definitivoRecaudo(g.mensual),
                modificaciones: config.modificacionesIngresos(g.mensual),
                sgp: config.pronosticoSgp(g.pronostico),
            };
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
        // Como la legacy: la primera sección, su primera dependencia y la vigencia actual del gasto empiezan elegidas.
        const base = respuesta.bases.find((opcion) => opcion.codigo == respuesta.base) ?? respuesta.bases[0];
        this.objPorDefecto = {
            ...filtrosVacios(),
            fecha_inicial: respuesta.fecha_inicial,
            fecha_final: respuesta.fecha_final,
            secciones: base ? [base.codigo] : [],
            dependencias: base?.dependencias.length ? [base.dependencias[0].codigo] : [],
            vigencias_gasto: respuesta.vigencias_gasto.some((vigencia) => vigencia.codigo == "1") ? ["1"] : [],
        };
        this.objFiltros = copiar(this.objPorDefecto);
        if (tomarDeUrl(this.objFiltros)) {
            await this.cambiarVigencia();
            await this.generar();
        }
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

        async generar() {
            if (!this.objFiltros.fecha_inicial || !this.objFiltros.fecha_final) {
                alerta("Escoja la fecha inicial y la fecha final.");
                return;
            }
            document.querySelectorAll("#myapp details[open]").forEach((detalle) => (detalle.open = false));
            const filtros = copiar(this.objFiltros);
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
            const respuestaGraficas = await graficas;
            this.blnCargandoGraficas = false;
            this.intTiempo = Math.round(performance.now() - inicio);
            if (!respuestaGraficas.status) {
                alerta(respuestaGraficas.msg, "error");
                return;
            }
            this.objGraficas = respuestaGraficas;
        },

        /** Doble clic en el rubro: el auxiliar de ingresos de ese rubro (ver docs/es/presupuesto/auxiliar-presupuestal.md). */
        auxiliarRubro(fila) {
            if (fila.tipo != "C" || !this.objGenerado) {
                return;
            }
            const parametros = new URLSearchParams({
                fecha_inicial: this.objGenerado.fecha_inicial,
                fecha_final: this.objGenerado.fecha_final,
                rubro: [String(fila.cuenta).replaceAll("-", "_"), fila.fuente, fila.dependencia, fila.vigencia_gasto, fila.medio_pago].join("-"),
                tipo: "rubro_ingreso",
            });
            window.open(url("presupuesto/reportes/auxiliar/ingresos?" + parametros.toString()), "_blank");
        },

        /** Todas las partes del rubro: el código puede no mostrarlas, según la configuración de rubros. */
        rubroCompleto(fila) {
            return [fila.cuenta, fila.fuente, fila.dependencia, fila.vigencia_gasto, fila.medio_pago].join("-");
        },

        /** Copia el rubro como se ve; sin HTTPS el navegador no da navigator.clipboard y se copia desde un campo temporal. */
        async copiarRubro(fila) {
            try {
                await navigator.clipboard.writeText(fila.codigo);
            } catch (error) {
                const campo = document.createElement("textarea");
                campo.value = fila.codigo;
                document.body.appendChild(campo);
                campo.select();
                document.execCommand("copy");
                campo.remove();
            }
            this.strCopiado = fila.clave;
            setTimeout(() => (this.strCopiado = this.strCopiado == fila.clave ? "" : this.strCopiado), 1500);
        },

        /** El botón de Excel: pregunta si general o detallado, como el modal de la legacy. */
        async abrirExcel() {
            if (!this.objGenerado) {
                alerta("Genere la ejecución antes de exportarla.");
                return;
            }
            const eleccion = await Swal.fire({
                title: "Exportar a Excel",
                text: "El general lleva los valores del periodo; el detallado separa las adiciones, las reducciones y el recaudo anteriores a la fecha inicial.",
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
