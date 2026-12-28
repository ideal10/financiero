/**
 * Parametrización > Banco de proyectos: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js). Abre con todos: un proyecto dura lo que dura
 * el plan de desarrollo, no un año.
 */
import Button from "../../Components/button.js";
import { buscador } from "../../utils/buscador.js";
import { claseEstado, dinero } from "./ciclo_comun.js";

Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase: base_url + "/planeacion/procesos/banco-proyectos/",
        desde: "",
        articulo: "el proyecto",
        plural: "proyectos",
        filtros: { solicitud: "", programa: "", dependencia: "", viabilidad: "" },
        sinFechas: ["solicitud"],
    })],
    mounted() {
        this.getBusqueda(this.intPagina);
    },
    methods: { claseEstado, dinero },
}).mount("#myapp");
