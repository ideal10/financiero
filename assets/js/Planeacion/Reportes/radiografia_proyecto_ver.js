/**
 * Planeación > Reportes > Radiografía de un proyecto. Solo consulta: los
 * enlaces abren las pantallas donde se corrige. Los documentos se piden al
 * abrir su pestaña, porque tardan más (ver docs/es/planeacion/radiografia-proyecto.md).
 */
import { dmy, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { claseEstado, dinero } from "../Procesos/ciclo_comun.js";
import { alerta, CLASES, enviar, URL_REPORTE } from "./radiografia_proyecto_comun.js";

const COLUMNAS = [
    { campo: "proyectado", nombre: "Banco" },
    { campo: "inicial", nombre: "Inicial" },
    { campo: "modificado", nombre: "Modificado", ayuda: "Adiciones − reducciones + créditos − contracréditos; el Excel las trae por separado" },
    { campo: "definitivo", nombre: "Definitivo" },
    { campo: "diferencia", nombre: "Diferencia" },
    { campo: "certificado", nombre: "Certificado" },
    { campo: "cdp", nombre: "CDP" },
    { campo: "rp", nombre: "RP" },
    { campo: "cxp", nombre: "Obligado" },
    { campo: "egreso", nombre: "Pagado" },
    { campo: "disponible", nombre: "Disponible" },
];
const conModificado = (fila) => ({ ...fila, modificado: round2(fila.definitivo - fila.inicial) });
const NIVELES = {
    error: "badge-danger",
    aviso: "badge-warning",
    pendiente: "badge-info",
};

const PESTANAS = [
    { clave: "diagnostico", nombre: "Diagnóstico", icono: "M19 3h-4.18C14.4 1.84 13.3 1 12 1s-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm-2 14-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z" },
    { clave: "recursos", nombre: "Recursos", icono: "M4 10v7h3v-7H4zm6 0v7h3v-7h-3zM2 22h19v-3H2v3zm14-12v7h3v-7h-3zM11.5 1 2 6v2h19V6l-9.5-5z" },
    { clave: "modificaciones", nombre: "Modificaciones", icono: "M6.99 11 3 15l3.99 4v-3H14v-2H6.99v-3zM21 9l-3.99-4v3H10v2h7.01v3L21 9z" },
    { clave: "solicitudes", nombre: "Solicitudes", icono: "M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" },
    { clave: "ejecucion", nombre: "Ejecución", icono: "M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z" },
    { clave: "planeacion", nombre: "Planeación", icono: "M14.4 6 14 4H5v17h2v-7h5.6l.4 2h7V6h-5.6z" },
];

Vue.createApp({
    data() {
        return {
            columnas: COLUMNAS,
            clases: CLASES,
            niveles: NIVELES,
            isLoading: true,
            strError: "",
            strPestana: "diagnostico",
            objProyecto: null,
            objTotales: {},
            arrRubros: [],
            arrHallazgos: [],
            arrSolicitudes: [],
            arrModificaciones: [],
            /** null mientras no se piden. */
            arrDocumentos: null,
            strDocumentos: "",
            strClase: "",
        };
    },
    computed: {
        /** Cada una con lo que se encuentra al abrirla. */
        pestanas() {
            const { definitivo, egreso } = this.objTotales;
            const certificadas = this.arrSolicitudes.filter((solicitud) => solicitud.certificado > 0).length;
            const resumenes = {
                diagnostico: this.arrHallazgos.length ? `${this.arrHallazgos.length} por revisar` : "Todo cuadra",
                recursos: this.arrRubros.length ? `${this.arrRubros.length} en la vigencia` : "Sin recursos",
                modificaciones: this.arrModificaciones.length ? `${this.arrModificaciones.length} ${this.arrModificaciones.length === 1 ? "registrada" : "registradas"}` : "Sin modificaciones",
                solicitudes: this.arrSolicitudes.length ? `${certificadas} de ${this.arrSolicitudes.length} con certificado` : "Sin solicitudes",
                // Hacia abajo: 100 % solo si se pagó todo.
                ejecucion: definitivo > 0 ? `Pagado ${Math.floor((egreso / definitivo) * 1000) / 10} %` : "Sin presupuesto",
                planeacion: this.estadoEnBanco,
            };
            return PESTANAS.map((pestana) => ({ ...pestana, resumen: resumenes[pestana.clave], color: pestana.clave === "diagnostico" ? this.clases[this.objProyecto.estado] : "" }));
        },
        estadoEnBanco() {
            if (!this.objFicha) {
                return "No está en el banco";
            }
            if (!this.objProyecto.activo) {
                return "Proyecto anulado";
            }
            return this.objProyecto.inscrito ? "Proyecto inscrito" : "Sin inscribir";
        },
        cifras() {
            const total = this.objTotales;
            return [
                { nombre: "Banco de proyectos", valor: total.proyectado, ayuda: "Lo que Planeación tiene para la vigencia" },
                { nombre: "Presupuesto definitivo", valor: total.definitivo, ayuda: "Inicial + adiciones − reducciones + créditos − contracréditos" },
                { nombre: "Diferencia", valor: total.diferencia, ayuda: "Banco menos Presupuesto", error: total.descuadre > 0 },
                { nombre: "Por certificar", valor: total.solicitado, ayuda: "Solicitudes sin certificar, también las vencidas" },
                { nombre: "Certificado", valor: total.certificado, ayuda: "En certificados vigentes", error: total.certificado > total.definitivo },
                { nombre: "CDP", valor: total.cdp, ayuda: "Sin lo reversado", error: total.cdp > total.definitivo },
                { nombre: "RP", valor: total.rp, ayuda: "Sin lo reversado", error: total.rp > total.cdp },
                { nombre: "Obligado", valor: total.cxp, ayuda: "Obligaciones y nóminas", error: total.cxp > total.rp },
                { nombre: "Pagado", valor: total.egreso, ayuda: "Egresos", error: total.egreso > total.cxp },
                { nombre: "Disponible para solicitar", valor: total.disponible, ayuda: "La suma de los recursos con saldo a favor" },
            ];
        },
        nombresIndicador() {
            return Object.fromEntries(this.arrRubros.map((rubro) => [rubro.indicador, rubro.nombre_indicador]));
        },
        nombresFuente() {
            return Object.fromEntries(this.arrRubros.map((rubro) => [rubro.fuente, rubro.nombre_fuente]));
        },
        modificacionesPorOrigen() {
            return [
                { nombre: "En Planeación", filas: this.arrModificaciones.filter((fila) => fila.planeacion) },
                { nombre: "En Presupuesto", filas: this.arrModificaciones.filter((fila) => !fila.planeacion) },
            ];
        },
        clasesDocumento() {
            return [...new Set((this.arrDocumentos ?? []).map((documento) => documento.clase))];
        },
        documentosFiltrados() {
            return (this.arrDocumentos ?? []).filter((documento) => this.strClase === "" || documento.clase === this.strClase);
        },
        objFicha() {
            return this.objProyecto.ficha;
        },
        datosFicha() {
            const ficha = this.objFicha;
            return {
                "Plan de desarrollo": ficha.plan,
                Sector: ficha.sector,
                Programa: this.objProyecto.programa,
                Dependencia: ficha.dependencia,
                "Estado del proyecto": ficha.estado_proyecto,
                Registrado: dmy(ficha.fecha_registro),
                Actualizado: dmy(ficha.fecha_actualizacion),
                Registro: this.objProyecto.activo ? "Activo" : "Anulado",
                Inscrito: this.objProyecto.inscrito ? "Sí" : "No",
            };
        },
    },
    async mounted() {
        const respuesta = await enviar("datos", this.pedido());
        this.isLoading = false;
        if (!respuesta.status) {
            this.strError = respuesta.msg;
            return;
        }
        this.objProyecto = respuesta.proyecto;
        this.objTotales = conModificado(respuesta.totales);
        this.arrRubros = respuesta.rubros.map(conModificado);
        this.arrHallazgos = respuesta.hallazgos;
        this.arrSolicitudes = respuesta.solicitudes;
        this.arrModificaciones = respuesta.modificaciones;
    },
    methods: {
        claseEstado,
        dinero,
        dmy,

        /** Un CDP grande tiene decenas de RP: la lista completa va en el title. */
        algunos(numeros) {
            return numeros.slice(0, 4).join(", ") + (numeros.length > 4 ? ` y ${numeros.length - 4} más` : "");
        },

        pedido() {
            return { bpin: this.$refs.bpin.value, vigencia: this.$refs.vigencia.value };
        },

        async elegirPestana(clave) {
            if (clave !== this.strPestana) {
                this.strPestana = clave;
                this.$refs.seccion.scrollTop = 0;
            }
            if (clave !== "ejecucion" || this.arrDocumentos !== null || this.strDocumentos === "Cargando…") {
                return;
            }
            this.strDocumentos = "Cargando…";
            const respuesta = await enviar("documentos", this.pedido());
            this.strDocumentos = respuesta.status ? "" : respuesta.msg;
            this.arrDocumentos = respuesta.status ? respuesta.documentos : null;
        },

        /** Con el teclado, como en cualquier grupo de pestañas: flechas, Inicio y Fin. */
        moverPestana(evento) {
            const actual = PESTANAS.findIndex((pestana) => pestana.clave === this.strPestana);
            const destino = { ArrowRight: actual + 1, ArrowLeft: actual - 1, Home: 0, End: -1 }[evento.key];
            if (destino === undefined) {
                return;
            }
            evento.preventDefault();
            const { clave } = PESTANAS.at(destino % PESTANAS.length);
            this.elegirPestana(clave);
            document.getElementById("pestana-" + clave).focus();
        },

        excel() {
            this.exportar("excel");
        },

        pdf() {
            this.exportar("pdf");
        },

        exportar(formato) {
            if (!this.objProyecto) {
                alerta("No puede exportar sin datos.");
                return;
            }
            const { bpin, vigencia } = this.pedido();
            window.open(`${URL_REPORTE}${formato}/` + encodeURIComponent(bpin) + "?vigencia=" + vigencia, "_blank");
        },
    },
}).mount("#myapp");
