/**
 * Presupuesto > Reportes > Graficos: el tablero presupuestal. Los datos vienen
 * de app/Http/Controllers/Presupuesto/Reportes/Graficos/TableroPresupuestalController.php
 * (ver docs/es/presupuesto/tablero-presupuestal.md); las gráficas las arma
 * configuraciones.js, y las columnas de las tablas, tablas.js.
 */
import { parametros } from "../Ejecuciones/parametros.js";
import { SelectorMultiple } from "../Ejecuciones/selector_multiple.js";
import { cargarChart } from "../Otros/expedidos_por_mes.js";
import * as config from "./configuraciones.js";
import { FichaGrafica } from "./ficha_grafica.js";
import { FichaTabla } from "./ficha_tabla.js";
import * as tablas from "./tablas.js";

const URL_TABLERO = "presupuesto/reportes/graficos/tablero/";
const PESTANAS = { resumen: "Resumen", ingresos: "Ingresos", gastos: "Gastos", equilibrio: "Equilibrio", cierre: "Cierre" };
/** Las pestañas que comparan años: sus datos se leen al abrirlas. */
const CON_HISTORICO = ["ingresos", "gastos"];
const TIPO_INVERSION = "2.3";
/** Qué rubros lista la tabla de saldos. */
const RUBROS = {
    con_saldo: ["Con saldo", (rubro) => rubro.saldo > 0],
    sin_usar: ["Sin usar", (rubro) => rubro.saldo > 0 && rubro.disponibilidades == 0],
    sobregirados: ["Sobregirados", (rubro) => rubro.saldo < 0],
};

/** Los reportes que abre una gráfica y los nombres de sus filtros. */
const REPORTES = {
    rp: { ruta: "presupuesto/reportes/otros/consolidado-rp", filtros: (f) => ({ dependencia: f.dependencias, vigencia: f.vigencias_gasto }) },
    cdp: { ruta: "presupuesto/reportes/otros/consolidado-cdp", filtros: (f) => ({ dependencia: f.dependencias, vigencia: f.vigencias_gasto }) },
    fuentes: { ruta: "presupuesto/reportes/ejecuciones/fuentes", filtros: (f) => ({ vigencia_gasto: f.vigencias_gasto, fuentes: f.fuentes }) },
    gastos: { ruta: "presupuesto/reportes/ejecuciones/gastos", filtros: (f, codigos) => ({ dependencias: f.dependencias, vigencias_gasto: f.vigencias_gasto, fuentes: codigos }) },
};

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

const app = {
    components: { FichaGrafica, FichaTabla, SelectorMultiple },
    data() {
        const pedida = new URLSearchParams(location.search).get("pestana");
        return {
            pestanas: PESTANAS,
            strPestana: PESTANAS[pedida] ? pedida : "resumen",
            strAvance: "sectores",
            strRubros: "con_saldo",
            objFiltros: { fecha_inicial: "", fecha_final: "", dependencias: [], vigencias_gasto: [], fuentes: [] },
            objErrores: {},
            arrDependencias: [],
            arrVigencias: [],
            arrFuentes: [],
            /** Los reportes que el usuario puede abrir. */
            arrReportes: [],
            arrDocumentos: [],
            objDatos: null,
            /** { anios, corte } de los filtros de objDatos; null hasta abrir una pestaña que lo use. */
            objHistorico: null,
            /** Los documentos que se listan en Cierre: `rango` es un rango de edad; `tercero`, su documento. */
            objDetalle: { tipo: "rps", rango: null, tercero: null },
            blnCargando: false,
        };
    },
    computed: {
        cifras() {
            const { gastos, ingresos } = this.objDatos;
            const parte = (valor, total) => (total ? config.unDecimal(config.porcentaje(valor, total)) : "");
            return [
                { nombre: "Presupuesto de gastos", valor: gastos.definitivo, detalle: "Definitivo a la fecha" },
                { nombre: "Recaudado", valor: ingresos.recaudo, detalle: parte(ingresos.recaudo, ingresos.definitivo) + " del presupuesto de ingresos" },
                { nombre: "Comprometido", valor: gastos.rp, detalle: parte(gastos.rp, gastos.definitivo) + " del definitivo" },
                { nombre: "Obligado", valor: gastos.cxp, detalle: parte(gastos.cxp, gastos.definitivo) + " del definitivo" },
                { nombre: "Pagado", valor: gastos.egreso, detalle: parte(gastos.egreso, gastos.definitivo) + " del definitivo" },
                { nombre: "Por comprometer", valor: gastos.saldo_por_comprometer, detalle: parte(gastos.saldo_por_comprometer, gastos.definitivo) + " del definitivo" },
            ];
        },
        graficaEmbudo() {
            return config.embudo(this.objDatos.gastos, (paso) => this.abrir(["gastos", "cdp", "rp", "rp", "rp"][paso]));
        },
        graficaAcumulado() {
            return config.acumulado(this.objDatos.mensual);
        },
        graficaMeta() {
            return config.metaPorFuente(this.objDatos.fuentes, this.abrirFuente);
        },
        graficaRecaudos() {
            return config.recaudoPorAnio(this.objHistorico.anios);
        },
        graficaAvance() {
            return config.avance(this.objDatos[this.strAvance], this.abrirAvance);
        },
        graficaProyectos() {
            return config.proyectos(this.objDatos.proyectos);
        },
        graficaTipos() {
            return config.tiposPorAnio(this.objHistorico.anios);
        },
        graficaEquilibrio() {
            return config.equilibrio(this.objDatos.fuentes, this.abrirFuente);
        },
        graficaModificaciones() {
            return config.modificaciones(this.objDatos.ingresos, this.objDatos.gastos);
        },
        graficaRps() {
            return config.edades(this.objDatos.rps.edades, "RP", this.objDetalle.tipo == "rps" ? this.objDetalle.rango : null, (rango) => this.detallar("rps", { rango }));
        },
        graficaCdps() {
            return config.edades(this.objDatos.cdps.edades, "CDP", this.objDetalle.tipo == "cdps" ? this.objDetalle.rango : null, (rango) => this.detallar("cdps", { rango }));
        },
        graficaTerceros() {
            return config.terceros(this.objDatos.rps.terceros, this.objDetalle.tercero, (tercero) => this.detallar("rps", { tercero }));
        },
        /** Las columnas de cada tabla. */
        columnas() {
            const { tablas: filas, filtros } = this.objDatos;
            return {
                meses: tablas.meses(),
                ingresos: tablas.ingresos(Number(filtros.fecha_inicial.slice(0, 4))),
                gastos: tablas.gastos(),
                vigencias: tablas.vigencias(),
                rubros: tablas.rubros(),
                cierre: tablas.cierre(),
                terceros: tablas.terceros(filas.terceros.reduce((total, tercero) => total + tercero.compromisos, 0)),
                por_pagar: tablas.porPagar((documento) => (documento.entidad ? "" : this.enlaceDocumento(documento, "rps")), this.enlaceObligacion),
            };
        },
        filasMeses() {
            return this.objDatos.tablas.meses.map((mes, orden) => ({ ...mes, orden }));
        },
        /** Los rubros de cada opción de la tabla de saldos. */
        gruposRubros() {
            return Object.entries(RUBROS).map(([clave, [nombre, incluye]]) => ({ clave, nombre, filas: this.objDatos.tablas.rubros.filter(incluye) }));
        },
        filasRubros() {
            const { filas } = this.gruposRubros.find((grupo) => grupo.clave == this.strRubros);
            // Los sobregirados, del peor al menor.
            return this.strRubros == "sobregirados" ? [...filas].reverse() : filas;
        },
        documentos() {
            const { tipo, rango, tercero } = this.objDetalle;
            return this.objDatos[tipo].documentos.filter((documento) => (rango === null || documento.rango === rango) && (tercero === null || documento.documento === tercero));
        },
        saldoDocumentos() {
            return this.documentos.reduce((total, documento) => total + documento.saldo, 0);
        },
        /** Lo que se eligió en una gráfica de Cierre, para poder quitarlo. */
        filtroDetalle() {
            const { tipo, rango, tercero } = this.objDetalle;
            if (rango !== null) {
                return this.objDatos[tipo].edades[rango].nombre;
            }
            return tercero === null ? "" : this.objDatos.rps.terceros.find((fila) => fila.documento === tercero)?.nombre ?? tercero;
        },
        puedeProyectar() {
            return this.arrReportes.includes("gastos");
        },
        /** El reporte por fuente no filtra por dependencia: quien lo abre desde una gráfica filtrada debe saberlo. */
        notaFuentes() {
            return this.arrReportes.includes("fuentes") ? "Clic en una fuente abre su reporte" + (this.objDatos.filtros.dependencias.length ? ", con todas las dependencias." : ".") : "";
        },
    },
    watch: {
        strPestana(pestana) {
            history.replaceState(null, "", "?pestana=" + pestana);
            this.leerHistorico();
        },
    },
    async mounted() {
        const respuesta = await this.enviar("opciones");
        if (!respuesta.status) {
            alerta(respuesta.msg);
            return;
        }
        this.arrDependencias = respuesta.dependencias;
        this.arrVigencias = respuesta.vigencias_gasto;
        this.arrFuentes = respuesta.fuentes;
        this.arrReportes = respuesta.reportes;
        this.arrDocumentos = respuesta.documentos;
        this.objFiltros.fecha_inicial = respuesta.fecha_inicial;
        this.objFiltros.fecha_final = respuesta.fecha_final;
        await this.generar();
    },
    methods: {
        millones: config.millones,
        pesos: config.pesos,
        async enviar(accion, datos = {}) {
            try {
                return await (await fetch(base_url + "/" + URL_TABLERO + accion, { method: "POST", body: parametros(new FormData(), datos) })).json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },
        async generar() {
            this.objErrores = {};
            this.blnCargando = true;
            const respuesta = await this.enviar("datos", this.objFiltros);
            this.blnCargando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(Object.values(this.objErrores)[0]?.[0] || respuesta.msg);
                return;
            }
            this.objHistorico = null;
            this.objDetalle = { tipo: "rps", rango: null, tercero: null };
            this.objDatos = respuesta;
            await this.leerHistorico();
        },
        async leerHistorico() {
            if (!this.objDatos || this.objHistorico || !CON_HISTORICO.includes(this.strPestana)) {
                return;
            }
            const datos = this.objDatos;
            const respuesta = await this.enviar("historico", datos.filtros);
            // Si mientras tanto se generó con otros filtros, esta respuesta ya no sirve.
            if (datos !== this.objDatos) {
                return;
            }
            if (!respuesta.status) {
                alerta(respuesta.msg);
                return;
            }
            this.objHistorico = respuesta;
        },
        /** Abre un reporte con los filtros del tablero, más los de lo que se pulsó. */
        abrir(reporte, mas = {}) {
            if (!this.arrReportes.includes(reporte)) {
                return;
            }
            const { ruta, filtros } = REPORTES[reporte];
            const usados = this.objDatos.filtros;
            // La ejecución por dependencia pide las fuentes con sus sufijos.
            const codigos = this.objDatos.fuentes.filter((fuente) => usados.fuentes.includes(fuente.codigo)).flatMap((fuente) => fuente.codigos);
            const consulta = parametros(new URLSearchParams(), { fecha_inicial: usados.fecha_inicial, fecha_final: usados.fecha_final, ...filtros(usados, codigos), ...mas });
            window.open(`${base_url}/${ruta}?${consulta}`, "_blank");
        },
        abrirFuente(fuente) {
            this.abrir("fuentes", fuente.codigo ? { fuentes: [fuente.codigo] } : {});
        },
        abrirAvance(fila) {
            if (this.strAvance == "dependencias") {
                this.abrir("gastos", { dependencias: [fila.codigo] });
            } else {
                this.abrir("gastos", fila.sector ? { tipos: [TIPO_INVERSION], sectores: [fila.codigo] } : { tipos: [fila.codigo.startsWith("2.") ? fila.codigo : TIPO_INVERSION] });
            }
        },
        verAlerta(aviso) {
            if (aviso.clave == "rubros_sobregirados") {
                this.strRubros = "sobregirados";
            }
            this.strPestana = aviso.pestana;
        },
        abrirAlerta(aviso) {
            this.abrir(aviso.reporte, aviso.reporte == "fuentes" ? { fuentes: aviso.fuentes } : aviso.clave == "rp_viejos" ? { filtro_saldo: "1" } : {});
        },
        /** Elegir otra vez lo mismo quita el filtro. */
        detallar(tipo, elegido) {
            const nuevo = { tipo, rango: null, tercero: null, ...elegido };
            const igual = nuevo.tipo == this.objDetalle.tipo && nuevo.rango === this.objDetalle.rango && nuevo.tercero === this.objDetalle.tercero;
            this.objDetalle = igual ? { tipo, rango: null, tercero: null } : nuevo;
        },
        /** Sin permiso, o de otra entidad, solo se ve el número. */
        enlaceObligacion(documento, { numero, nomina }) {
            if (documento.entidad || !this.arrDocumentos.includes(nomina ? "nomina" : "obligacion")) {
                return "";
            }
            return `${base_url}/${nomina ? "gestion-humana/procesos/nomina/aprobar" : "tesoreria/pagos/obligaciones"}/ver/${encodeURIComponent(numero)}`;
        },
        enlaceDocumento(documento, tipo = this.objDetalle.tipo) {
            const pantalla = tipo == "rps" ? "registro-presupuestal" : "cdp";
            return `${base_url}/presupuesto/procesos/${pantalla}/ver/${encodeURIComponent(documento.numero)}?vigencia=${encodeURIComponent(documento.vigencia)}`;
        },
    },
};

await cargarChart();

const App = Vue.createApp(app);
App.mount("#myapp");
