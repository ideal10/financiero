/**
 * Informes > Contratacion > Reporte Contratos. Los datos, el PDF
 * y el Excel vienen de
 * app/Http/Controllers/Informes/Contratacion/ReporteContratosController.php
 * (ver docs/es/informes/reporte-contratos.md).
 */
import { Grafica } from "../../Presupuesto/Reportes/Ejecuciones/graficas/grafica.js";
import { parametros, tomarDeUrl } from "../../Presupuesto/Reportes/Ejecuciones/parametros.js";
import { SelectorMultiple } from "../../Presupuesto/Reportes/Ejecuciones/selector_multiple.js";
import { cargarChart } from "../../Presupuesto/Reportes/Otros/expedidos_por_mes.js";
import { barras, iniciosYFinales } from "./graficas_contratos.js";

const URL_REPORTE = "informes/contratacion/contratos/";
const PESTANAS = { contratos: "Contratos", contratistas: "Por contratista", graficas: "Gráficas" };
const LISTAS = [
    { clave: "tipo", nombre: "Tipo de contrato", vacio: "Todos" },
    { clave: "modalidad", nombre: "Modalidad", vacio: "Todas" },
    { clave: "estado", nombre: "Estado", vacio: "Todos" },
    { clave: "alerta", nombre: "Para revisar", vacio: "Todo" },
    { clave: "supervisor", nombre: "Supervisor", vacio: "Todos" },
    { clave: "dependencia", nombre: "Dependencia", vacio: "Todas" },
];
const MAXIMO_CONTRATISTAS = 10;

const filtrosVacios = () => ({ fecha_inicial: "", fecha_final: "", texto: "", clase: "contratos", ...Object.fromEntries(LISTAS.map((lista) => [lista.clave, []])) });
const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            pestanas: PESTANAS,
            listas: LISTAS,
            strPestana: "contratos",
            objFiltros: filtrosVacios(),
            objPorDefecto: {},
            objErrores: {},
            objListas: {},
            objClases: {},
            objCifras: {},
            arrContratos: [],
            arrContratistas: [],
            objTotales: {},
            objConteos: { estados: {}, alertas: [] },
            objGraficas: null,
            /** Los filtros de la última consulta: con ellos salen el PDF y el Excel. */
            objGenerado: null,
            strRango: "",
            /** El estado y la alerta elegidos en el resumen: solo filtran la tabla. */
            strEstado: "",
            strAlerta: "",
            intAbierto: 0,
            /** Las órdenes y los egresos del contrato abierto; null mientras cargan. */
            arrMovimientos: null,
            blnCargando: false,
        };
    },
    computed: {
        contratosVisibles() {
            return this.arrContratos.filter((contrato) => (!this.strEstado || contrato.estado == this.strEstado) && (!this.strAlerta || contrato.alertas.includes(this.strAlerta)));
        },
        alertaElegida() {
            return this.objConteos.alertas.find((dato) => dato.nombre == this.strAlerta);
        },
        graficas() {
            return {
                tipos: barras(this.objGraficas.tipos),
                modalidades: barras(this.objGraficas.modalidades),
                contratistas: barras(this.arrContratistas.slice(0, MAXIMO_CONTRATISTAS).map((fila) => ({ nombre: fila.contratista || fila.documento, cantidad: fila.contratos, valor: fila.total }))),
                meses: iniciosYFinales(this.objGraficas.meses),
            };
        },
    },
    async mounted() {
        const respuesta = await this.enviar("opciones");
        if (!respuesta.status) {
            alerta(respuesta.msg);
            return;
        }
        this.objListas = respuesta.listas;
        this.objClases = respuesta.clases;
        this.objCifras = respuesta.cifras;
        this.objPorDefecto = { fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final };
        Object.assign(this.objFiltros, this.objPorDefecto);
        if (tomarDeUrl(this.objFiltros)) {
            await this.generar();
        }
    },
    methods: {
        async enviar(accion, datos = {}) {
            try {
                return await (await fetch(base_url + "/" + URL_REPORTE + accion, { method: "POST", body: parametros(new FormData(), datos) })).json();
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
            this.intAbierto = 0;
            this.strEstado = "";
            this.strAlerta = "";
            this.objGraficas = respuesta.graficas;
            this.arrContratistas = respuesta.contratistas;
            this.objTotales = respuesta.totales;
            // Sin filas, PHP manda los estados como lista vacía.
            this.objConteos = respuesta.conteos;
            this.strRango = respuesta.rango;
            this.objGenerado = respuesta.filtros;
            this.arrContratos = respuesta.contratos;
        },
        limpiar() {
            this.objFiltros = { ...filtrosVacios(), ...this.objPorDefecto };
            this.objErrores = {};
        },
        alternar(campo, valor) {
            this[campo] = this[campo] == valor ? "" : valor;
            this.strPestana = "contratos";
        },
        async abrir(contrato) {
            if (this.intAbierto == contrato.id) {
                this.intAbierto = 0;
                return;
            }
            this.intAbierto = contrato.id;
            this.arrMovimientos = contrato.rps.length ? null : [];
            if (!contrato.rps.length) {
                return;
            }
            const respuesta = await this.enviar("movimientos", { rps: contrato.rps.map((rp) => rp.vigencia + "|" + rp.numero), fecha_final: this.objGenerado.fecha_final });
            // Mientras respondía pudo abrirse otro contrato.
            if (this.intAbierto != contrato.id) {
                return;
            }
            this.arrMovimientos = respuesta.status ? respuesta.movimientos : [];
            if (!respuesta.status) {
                alerta(respuesta.msg);
            }
        },
        exportar(formato) {
            if (!this.objGenerado) {
                alerta("Genere el reporte antes de exportarlo.");
                return;
            }
            // Lo elegido en el resumen también filtra los archivos.
            const filtros = { ...this.objGenerado };
            if (this.strEstado) {
                filtros.estado = [this.strEstado];
            }
            if (this.strAlerta) {
                filtros.alerta = [this.strAlerta];
            }
            window.open(base_url + "/" + URL_REPORTE + formato + "?" + parametros(new URLSearchParams(), filtros).toString(), "_blank");
        },
        enlace(ruta, numero, vigencia) {
            return `${base_url}/${ruta}/${encodeURIComponent(numero)}${vigencia ? "?vigencia=" + encodeURIComponent(vigencia) : ""}`;
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        porciento(valor) {
            return valor === null ? "—" : Number(valor).toLocaleString("es-CO", { maximumFractionDigits: 1 }) + " %";
        },
        parte(valor, total) {
            return this.porciento(total ? (valor / total) * 100 : null);
        },
        totalVisible(campo) {
            return this.contratosVisibles.reduce((total, contrato) => total + Number(contrato[campo] || 0), 0);
        },
    },
};

await cargarChart();

const App = Vue.createApp(app);
App.mount("#myapp");
