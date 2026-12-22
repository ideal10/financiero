/** Parametrización > MIPG > Dependencias Entidad: see parametro.js and DependenciasController. */
import { montarParametro } from "./parametro.js";

montarParametro({
    ruta: "dependencias",
    busca: ["code", "name"],
    vacio: () => ({ nombre: "", pertenece: "0" }),
    desde: (registro) => ({ nombre: registro.name, pertenece: String(registro.parent) }),
    consulta: (registro) => [["Nombre", registro.name], ["Pertenece a", registro.parent_name]],
    faltan: (form) => (form.nombre.trim() === "" ? ["el nombre"] : []),
    extra: {
        computed: {
            /** The list only offers active ones: the current one is added if it no longer is. */
            padreInactivo() {
                return this.objRegistro !== null && this.objRegistro.parent !== 0
                    && !this.objOpciones.dependencias.some((dependencia) => dependencia.code === this.objRegistro.parent);
            },
        },
    },
});
