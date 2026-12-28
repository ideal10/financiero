/**
 * Información Exógena > Carga de información base. Data:
 * app/Http/Controllers/Informes/Contabilidad/InformacionExogenaController.php
 * (see docs/es/contabilidad/informacion-exogena.md).
 */
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { montar, urlExogena } from "./exogena_comun.js";

montar({
    mixins: [pantallaComun(urlExogena + "carga/")],
    data() {
        return { objArchivo: null, objCambios: null };
    },
    methods: {
        elegirArchivo(evento) {
            this.objArchivo = evento.target.files[0] ?? null;
            this.strError = "";
            this.objCambios = null;
        },
        async cargar() {
            if (this.isLoading || !this.objArchivo) {
                return;
            }
            if (!(await this.confirmar("¿Cargar este archivo?", "Los formatos, conceptos y columnas que no estén en él se eliminan."))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("cargar", { archivo: this.objArchivo });
            this.isLoading = false;
            this.strError = objData.status ? "" : objData.msg;
            this.objCambios = objData.status ? objData.cambios : null;
            // The browser refuses to send again a file changed after it was chosen.
            this.objArchivo = null;
            this.$refs.archivo.value = "";
        },
    },
});
