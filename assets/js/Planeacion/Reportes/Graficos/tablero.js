/**
 * Planeación > Reportes > Gráficos: el tablero de proyectos. Los datos vienen de
 * app/Http/Controllers/Planeacion/Reportes/TableroProyectosController.php (ver
 * docs/es/planeacion/tablero-proyectos.md); los filtros y la consulta son los de
 * Seguimiento PDT, y las piezas de las gráficas, las del tablero presupuestal.
 */
import { avance, millones, pesos, proyectos } from "../../../Presupuesto/Reportes/Graficos/configuraciones.js";
import { FichaGrafica } from "../../../Presupuesto/Reportes/Graficos/ficha_grafica.js";
import { FichaTabla } from "../../../Presupuesto/Reportes/Graficos/ficha_tabla.js";
import { cargarChart } from "../../../Presupuesto/Reportes/Otros/expedidos_por_mes.js";
import { seguimientoComun } from "../seguimiento_pdt_comun.js";
import * as config from "./configuraciones.js";

const URL_TABLERO = base_url + "/planeacion/reportes/graficos/tablero/";
/** TableroProyectos::GRUPOS. */
const GRUPOS = { linea: "Línea estratégica", sector: "Sector", responsable: "Dependencia responsable" };

const suma = (campo) => (filas) => filas.reduce((total, fila) => total + fila[campo], 0);
const enCien = (campo) => (fila) => (fila[campo] === null ? null : fila[campo] * 100);
const valor = (nombre, campo, ayuda) => ({ nombre, tipo: "pesos", ayuda, valor: (fila) => fila[campo], total: suma(campo) });

const app = {
    mixins: [seguimientoComun(URL_TABLERO)],
    components: { FichaGrafica, FichaTabla },
    data() {
        return {
            pestanas: { resumen: "Resumen", fisico: "Avance físico", ejecucion: "Ejecución", proyectos: "Proyectos" },
            grupos: GRUPOS,
            strAyudaTexto: "Meta, indicador, producto, BPIN o proyecto",
            strPestana: "resumen",
            strGrupo: "linea",
            /** TableroProyectos::toArray(). */
            objTablero: null,
            arrMeses: [],
            isLeyendoMeses: false,
        };
    },
    computed: {
        cifras() {
            const { total } = this.objTablero;
            const parte = (campo) => config.deFraccion(total.definitivo > 0 ? total[campo] / total.definitivo : null);
            return [
                { nombre: "Proyectos", valor: total.proyectos, detalle: "Con recursos en las metas" },
                { nombre: "Metas", valor: total.metas, detalle: total.programadas + " programadas, " + total.cumplidas + " cumplidas" },
                { nombre: "Avance físico", valor: config.deFraccion(total.avance), detalle: this.nombreRango(total) },
                { nombre: "Avance financiero", valor: config.deFraccion(total.ejecucion), detalle: "Obligado del presupuesto" },
                { nombre: "Presupuesto", valor: millones(total.definitivo), completo: pesos(total.definitivo), detalle: "Definitivo a la fecha" },
                { nombre: "Obligado", valor: millones(total.obligado), completo: pesos(total.obligado), detalle: parte("obligado") + " del presupuesto" },
                { nombre: "Desvío", valor: millones(total.desvio), completo: pesos(total.desvio), detalle: parte("desvio") + " por obligar" },
            ];
        },
        nombreGrupo() {
            return GRUPOS[this.strGrupo].toLowerCase();
        },
        arrGrupo() {
            return this.objTablero.grupos[this.strGrupo];
        },
        graficaAvanceVigencia() {
            return config.avanceFisico(this.objTablero.total, this.objTablero.rangos);
        },
        graficaAvanceCuatrienio() {
            return config.avanceFisico(this.objTablero.total.cuatrienio, this.objTablero.rangos);
        },
        graficaRangos() {
            return config.metasPorRango(this.objTablero.total, this.objTablero.rangos);
        },
        graficaPasos() {
            return config.delPresupuestoAlPago(this.objTablero.total);
        },
        graficaMeses() {
            return config.ejecucionPorMes(this.arrMeses);
        },
        graficaAvanceGrupos() {
            return config.avancePorGrupo(this.arrGrupo, this.objTablero.rangos, this.isCuatrienio ? "" : this.objBuscado.vigencia);
        },
        graficaRangosGrupos() {
            return config.rangosPorGrupo(this.arrGrupo, this.objTablero.rangos);
        },
        graficaVigencias() {
            return config.avancePorVigencia(this.objTablero.vigencias, this.objTablero.rangos);
        },
        graficaEjecucion() {
            return avance(this.arrGrupo, () => {});
        },
        graficaDesvio() {
            return config.desvio(this.arrGrupo);
        },
        graficaTipos() {
            return config.tiposDeFuente(this.objTablero.tipos);
        },
        graficaProyectos() {
            return proyectos(this.objTablero.proyectos);
        },
        graficaCuadre() {
            return config.cuadre(this.objTablero.cuadre);
        },
        graficaBrecha() {
            return config.fisicoYFinanciero(this.objTablero.proyectos, this.strRadiografia ? (proyecto) => window.open(this.urlProyecto(proyecto), "_blank") : null);
        },
        columnas() {
            return [
                { nombre: "BPIN", tipo: "texto", valor: (fila) => fila.bpin, enlace: (fila) => (this.strRadiografia ? this.urlProyecto(fila) : "") },
                { nombre: "Proyecto", tipo: "texto", valor: (fila) => fila.nombre, detalle: (fila) => fila.responsable },
                { nombre: "Metas", tipo: "numero", valor: (fila) => fila.metas, detalle: (fila) => (fila.compartidas ? fila.compartidas + (fila.compartidas === 1 ? " compartida" : " compartidas") : "") },
                valor("Presupuesto", "definitivo"),
                valor("Comprometido", "compromisos"),
                valor("Obligado", "obligado"),
                valor("Pagado", "pagos"),
                valor("Desvío", "desvio", "Presupuesto menos obligado"),
                { nombre: "% físico", tipo: "porcentaje", ayuda: "Lo certificado de lo programado", valor: enCien("avance") },
                { nombre: "% ejecutado", tipo: "porcentaje", ayuda: "Lo obligado del presupuesto", valor: enCien("ejecucion"), total: (filas) => (suma("definitivo")(filas) > 0 ? (suma("obligado")(filas) / suma("definitivo")(filas)) * 100 : null) },
                { nombre: "Diferencia", tipo: "numero", ayuda: "Físico menos financiero, en puntos porcentuales", valor: (fila) => fila.brecha },
                ...(this.objTablero.cuadre ? [{ nombre: "Estado", tipo: "texto", ayuda: "El de la Radiografía de proyectos", valor: (fila) => fila.cuadre }] : []),
            ];
        },
    },
    methods: {
        filtrosPropios() {
            return {};
        },

        recibir(respuesta) {
            this.objTablero = respuesta.tablero;
            this.leerMeses(this.intConsulta);
        },

        /** Aparte, porque tarda más que el resto. */
        async leerMeses(consulta) {
            this.arrMeses = [];
            this.isLeyendoMeses = !this.isCuatrienio;
            if (this.isCuatrienio) {
                return;
            }
            const formulario = new FormData();
            this.campos(this.objBuscado).forEach(([campo, dato]) => formulario.append(campo, dato));
            let meses = [];
            try {
                meses = (await (await fetch(URL_TABLERO + "meses", { method: "POST", body: formulario })).json()).meses ?? [];
            } catch (error) {
                meses = [];
            }
            // Si ya se pidió otra consulta, estos meses no son los suyos.
            if (consulta === this.intConsulta) {
                this.arrMeses = meses;
                this.isLeyendoMeses = false;
            }
        },

        nombreRango(resumen) {
            return this.objTablero.rangos.find((rango) => rango.clave === resumen.rango).nombre;
        },

        tituloAvance(titulo, resumen) {
            return titulo + ": " + (resumen.avance === null ? "sin programación" : config.deFraccion(resumen.avance) + " · " + this.nombreRango(resumen));
        },

        vacio() {
            return !this.objTablero?.total.metas;
        },

        alExportar() {
            return { grupo: this.strGrupo };
        },
    },
};

await cargarChart();

Vue.createApp(app).mount("#myapp");
