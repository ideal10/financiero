/**
 * Presupuesto > Herramientas > Clasificadores presupuestales > Bienes
 * transportables y Servicios (la dirección dice cuál): recorre el catálogo del
 * CPC por niveles y lo busca. Los datos vienen
 * de ClasificadorCpcController (ver docs/es/presupuesto/clasificador-cpc.md).
 */
import { buscador } from "../../utils/buscador.js";

const catalogo = window.location.pathname.includes("/servicios/") ? "servicios" : "bienes-transportables";

const app = {
    mixins: [buscador({
        urlBase: `${base_url}/presupuesto/herramientas/${catalogo}/`,
        desde: "",
        articulo: "el código",
        plural: "códigos",
        // El código del nivel abierto; vacío, las secciones.
        filtros: { codigo: "" },
    })],
    data() {
        return {
            /** De la sección al nivel abierto. */
            arrRuta: [],
        };
    },
    computed: {
        objAbierto() {
            return this.arrRuta.at(-1) ?? null;
        },
        /** Si lo que está en la tabla es una búsqueda y no el contenido de un nivel. */
        isConTexto() {
            return (this.objBuscado?.texto ?? "").trim() !== "";
        },
    },
    mounted() {
        this.strPorPagina = "100";
        this.getBusqueda(1);
    },
    methods: {
        alBuscar(objData) {
            this.arrRuta = objData.ruta;
        },

        abrirNivel(codigo, marcado = "") {
            this.strMarcado = marcado;
            this.objBuscar.codigo = codigo;
            this.objBuscar.texto = "";
            this.getBusqueda(1);
        },

        isAbrible(fila) {
            return fila.has_children || this.isConTexto;
        },

        /** Un resultado sin detalle se muestra, con la etiqueta Encontrado, entre los de su nivel. */
        abrirFila(fila) {
            if (fila.has_children) {
                this.abrirNivel(fila.code);
            } else if (this.isConTexto) {
                this.abrirNivel(fila.parent, fila.code);
            }
        },
    },
};
Vue.createApp(app).mount("#myapp");
