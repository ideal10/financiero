/**
 * What the CHIP screens of the index, the loads and the catalogs share
 * (see docs/es/contabilidad/chip-parametros.md).
 */
import { EstadoFormulario } from "../../utils/cambios_sin_guardar.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";

export const urlChip = base_url + "/informes/contabilidad/saldos-movimientos-chip/";

export const plano = (texto) =>
    texto
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "");

export function montar(app) {
    const App = Vue.createApp(app);
    App.component("estado-formulario", EstadoFormulario);
    App.mount("#myapp");
}

/**
 * A list that a file replaces: the whole file is read first, the user confirms
 * what it replaces, and then it is loaded. The screen may set parametros(),
 * what goes with the file, completo(), and aviso(), which names what is
 * replaced.
 *
 * @param {string} urlBase the screen's URL, ending in "/"
 * @param {string[]} buscables the row's fields the search box looks at
 */
export const cargaChip = (urlBase, buscables = ["code", "name"]) => ({
    mixins: [pantallaComun(urlBase)],
    data() {
        return { arrData: [], strTexto: "", objArchivo: null, objResultado: null };
    },
    computed: {
        arrVisibles() {
            const texto = plano(this.strTexto.trim());
            return texto === "" ? this.arrData : this.arrData.filter((fila) => plano(buscables.map((campo) => fila[campo]).join(" ")).includes(texto));
        },
    },
    methods: {
        parametros() {
            return {};
        },
        aviso() {
            return "toda la lista";
        },
        /** Whether what goes with the file is filled in; says what is missing. */
        completo() {
            return true;
        },

        async listar() {
            const parametros = this.parametros();
            this.isLoading = true;
            const objData = await this.post("datos", parametros);
            this.isLoading = false;
            this.isCargado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
        },

        elegirArchivo(evento) {
            this.objArchivo = evento.target.files[0] ?? null;
            this.strError = "";
            this.objResultado = null;
        },

        async cargar() {
            if (this.isLoading || !this.objArchivo || !this.completo()) {
                return;
            }
            const datos = { ...this.parametros(), archivo: this.objArchivo };
            this.isLoading = true;
            const revision = await this.post("revisar", datos);
            this.isLoading = false;
            if (!revision.status) {
                this.terminarCarga(revision);
                return;
            }
            const omitidas = revision.omitidas ? ` Se omiten ${revision.omitidas} líneas que no son un registro.` : "";
            if (!(await this.confirmar(`¿Reemplazar ${this.aviso()}?`, `Se eliminan ${revision.actuales} registros y se cargan ${revision.registros} del archivo.${omitidas}`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("cargar", datos);
            this.isLoading = false;
            this.terminarCarga(objData);
            if (objData.status) {
                await this.listar();
            }
        },

        /** The browser refuses to send again a file changed after it was chosen. */
        terminarCarga(objData) {
            this.strError = objData.status ? "" : objData.msg;
            this.objResultado = objData.status ? objData : null;
            this.objArchivo = null;
            this.$refs.archivo.value = "";
        },
    },
});
