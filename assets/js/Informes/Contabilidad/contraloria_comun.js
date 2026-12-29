/**
 * What the reports for the Contraloria share: generating with the filters on
 * screen and asking for a file with them.
 */
import { filtrosReporte } from "../../Contabilidad/Reportes/filtros_reporte.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";

export const urlContraloria = base_url + "/informes/contabilidad/informes-contraloria/";

/** @param {string} slug the screen's address under the index */
export const reporteContraloria = (slug) => ({
    mixins: [pantallaComun(urlContraloria + slug + "/"), filtrosReporte],
    data() {
        return { objGenerado: null };
    },
    methods: {
        /**
         * Asks for the report with the current filters; null when it could not.
         */
        async pedirReporte() {
            if (this.isLoading) {
                return null;
            }
            const filtros = this.filtros();
            this.isLoading = true;
            const objData = await this.post("datos", filtros);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return null;
            }
            this.objGenerado = filtros;
            return objData;
        },

        /** A file of what the screen shows, in another tab. */
        enviar(ruta, extra = {}) {
            if (!this.objGenerado) {
                this.alerta("Genere el informe primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlContraloria + slug + "/" + ruta;
            Object.entries({ ...this.objGenerado, ...extra }).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
