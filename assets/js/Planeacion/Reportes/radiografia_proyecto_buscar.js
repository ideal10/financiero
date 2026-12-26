/**
 * Planeación > Reportes > Radiografía de proyectos. Los datos y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/RadiografiaProyectoController.php
 * (ver docs/es/planeacion/radiografia-proyecto.md).
 */
import Button from "../../Components/button.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import { round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { dinero } from "../Procesos/ciclo_comun.js";
import { alerta, CLASES, enviar, paresDe, URL_REPORTE } from "./radiografia_proyecto_comun.js";

const COLUMNAS = [
    { campo: "proyectado", nombre: "Banco", ayuda: "Lo que tiene en el banco de proyectos" },
    { campo: "definitivo", nombre: "Presupuesto", ayuda: "El presupuesto definitivo" },
    { campo: "diferencia", nombre: "Diferencia", ayuda: "Banco menos Presupuesto", alerta: true },
    { campo: "certificado", nombre: "Certificado", ayuda: "En certificados vigentes" },
    { campo: "cdp", nombre: "CDP", ayuda: "Sin lo reversado" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
    { campo: "disponible", nombre: "Disponible", ayuda: "Lo que todavía se puede solicitar" },
];
const CLAVE = "radiografia-proyecto";

const filtrosIniciales = (vigencia) => ({ vigencia, texto: "", estado: "", programa: [], fuente: [] });

/** Con el texto sin tildes, para que el buscador de la lista encuentre "VÍA" con "via". */
const conBusqueda = (opciones) => opciones.map((opcion) => ({ ...opcion, sin_tildes: `${opcion.codigo} - ${opcion.nombre}`.normalize("NFD").replace(/\p{M}/gu, "") }));

Vue.createApp({
    components: { "app-button": Button, multiselect: Multiselect, "multiselect-option": MultiselectOption },
    data() {
        return {
            columnas: COLUMNAS,
            clases: CLASES,
            isLoading: true,
            isFiltrosOcultos: false,
            objFiltros: filtrosIniciales(""),
            /** Los de lo que está en la tabla. */
            objBuscado: null,
            objOpciones: { programas: [], fuentes: [] },
            objEstados: {},
            arrProyectos: [],
            /** Al limpiar se vuelven a montar las listas, sin lo que se buscó en ellas. */
            intListas: 0,
            /** La última consulta: la respuesta de una anterior no la reemplaza. */
            intConsulta: 0,
        };
    },
    computed: {
        intTodos() {
            return Object.values(this.objEstados).reduce((total, cantidad) => total + cantidad, 0);
        },
    },
    mounted() {
        this.objFiltros = filtrosIniciales(this.$refs.vigencia.value);
        // Al volver de un proyecto (?vigencia=) se repite la última búsqueda.
        const vigencia = new URLSearchParams(window.location.search).get("vigencia");
        if (vigencia) {
            try {
                const guardados = JSON.parse(sessionStorage.getItem(CLAVE));
                this.objFiltros = guardados?.vigencia === vigencia ? { ...this.objFiltros, ...guardados } : { ...this.objFiltros, vigencia };
                // Los guardados antes de que admitieran varios eran un texto.
                ["programa", "fuente"].filter((campo) => !Array.isArray(this.objFiltros[campo])).forEach((campo) => (this.objFiltros[campo] = []));
            } catch (error) {
                this.objFiltros.vigencia = vigencia;
            }
        }
        this.getBusqueda();
    },
    methods: {
        dinero,

        total(campo) {
            return round2(this.arrProyectos.reduce((suma, proyecto) => suma + proyecto[campo], 0));
        },

        elegirEstado(estado) {
            this.objFiltros.estado = estado;
            this.getBusqueda();
        },

        /** Los programas y las fuentes son los de cada vigencia. */
        cambiarVigencia() {
            this.objFiltros.programa = [];
            this.objFiltros.fuente = [];
            this.intListas++;
            this.getBusqueda();
        },

        limpiar() {
            this.objFiltros = filtrosIniciales(this.objFiltros.vigencia);
            this.intListas++;
            this.getBusqueda();
        },

        /** Al cerrar una lista se busca, si se marcó o desmarcó algo. */
        alCerrarLista(campo) {
            if (JSON.stringify(this.objFiltros[campo]) !== JSON.stringify(this.objBuscado?.[campo] ?? [])) {
                this.getBusqueda();
            }
        },

        async getBusqueda() {
            const consulta = ++this.intConsulta;
            const buscado = { ...this.objFiltros };
            this.isLoading = true;
            const respuesta = await enviar("busqueda", buscado);
            if (consulta !== this.intConsulta) {
                return;
            }
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.objBuscado = buscado;
            this.arrProyectos = respuesta.data;
            this.objEstados = respuesta.estados;
            this.objOpciones = { programas: conBusqueda(respuesta.opciones.programas), fuentes: conBusqueda(respuesta.opciones.fuentes) };
            sessionStorage.setItem(CLAVE, JSON.stringify(buscado));
        },

        abrir(bpin) {
            window.location.href = URL_REPORTE + "ver/" + encodeURIComponent(bpin) + "?vigencia=" + this.objBuscado.vigencia;
        },

        excel() {
            this.exportar("excel");
        },

        pdf() {
            this.exportar("pdf");
        },

        /** Lo encontrado en la última búsqueda. */
        exportar(formato) {
            if (this.isLoading || !this.arrProyectos.length) {
                alerta("No puede exportar sin datos.");
                return;
            }
            window.open(URL_REPORTE + formato + "?" + new URLSearchParams(paresDe(this.objBuscado)).toString(), "_blank");
        },
    },
}).mount("#myapp");
