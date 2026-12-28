/**
 * Información Exógena > Formatos, Conceptos y Columnas calculadas: buscar,
 * crear, ver y editar. The catalog comes from the page. Data:
 * app/Http/Controllers/Informes/Contabilidad/CatalogosExogenaController.php
 * (see docs/es/contabilidad/informacion-exogena.md).
 */
import { exogenaComun, montar, urlExogena } from "./exogena_comun.js";

const strCatalogo = document.getElementById("catalogo").value;

montar({
    mixins: [exogenaComun(urlExogena + strCatalogo + "/")],
    data() {
        return {
            arrFormatos: [],
            objForm: { formato: "", codigo: "", nombre: "" },
        };
    },
    computed: {
        /** The code cannot change once a configuration points to it. */
        isCodigoEditable() {
            return this.isEditable && !this.objRegistro.used;
        },
        arrEstados() {
            const cantidad = (codigo) => this.arrSituaciones.find((situacion) => situacion.codigo === codigo)?.cantidad ?? 0;
            return [
                { codigo: "", nombre: "Todos", cantidad: cantidad("") },
                { codigo: "completa", nombre: "Activos", cantidad: cantidad("completa") },
                { codigo: "inactiva", nombre: "Inactivos", cantidad: cantidad("inactiva") },
            ];
        },
        requisitos() {
            const { formato, codigo, nombre } = this.objForm;
            const lista = [{ nombre: "Nombre", listo: nombre.trim() !== "" }];
            if (strCatalogo === "conceptos") {
                lista.unshift({ nombre: "Código del concepto", listo: codigo.trim() !== "" });
            }
            if (strCatalogo !== "columnas") {
                lista.unshift({ nombre: "Formato", listo: formato.trim() !== "" });
            }
            return lista;
        },
    },
    methods: {
        valores() {
            return Object.values(this.objForm);
        },
        datos() {
            return this.objForm;
        },
        llenar({ formatos, registro }) {
            this.arrFormatos = formatos;
            if (registro) {
                this.objRegistro = registro;
                this.objForm = { formato: registro.format, codigo: registro.concept, nombre: registro.name };
            }
        },
    },
});
