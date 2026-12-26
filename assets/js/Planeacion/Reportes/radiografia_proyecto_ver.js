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
    error: { nombre: "Problema", clase: "badge-danger" },
    aviso: { nombre: "Diferencia", clase: "badge-warning" },
    pendiente: { nombre: "Pendiente", clase: "badge-info" },
};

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
        pestanas() {
            return [
                { clave: "diagnostico", nombre: "Diagnóstico", cantidad: this.arrHallazgos.length },
                { clave: "recursos", nombre: "Recursos", cantidad: this.arrRubros.length },
                { clave: "modificaciones", nombre: "Modificaciones", cantidad: this.arrModificaciones.length },
                { clave: "solicitudes", nombre: "Solicitudes y certificados", cantidad: this.arrSolicitudes.length },
                { clave: "ejecucion", nombre: "Ejecución", cantidad: null },
                { clave: "planeacion", nombre: "Planeación", cantidad: null },
            ];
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
            this.strPestana = clave;
            if (clave !== "ejecucion" || this.arrDocumentos !== null || this.strDocumentos === "Cargando…") {
                return;
            }
            this.strDocumentos = "Cargando…";
            const respuesta = await enviar("documentos", this.pedido());
            this.strDocumentos = respuesta.status ? "" : respuesta.msg;
            this.arrDocumentos = respuesta.status ? respuesta.documentos : null;
        },

        excel() {
            if (!this.objProyecto) {
                alerta("No puede exportar sin datos.");
                return;
            }
            const { bpin, vigencia } = this.pedido();
            window.open(URL_REPORTE + "excel/" + encodeURIComponent(bpin) + "?vigencia=" + vigencia, "_blank");
        },
    },
}).mount("#myapp");
