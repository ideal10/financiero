/** The accounts and the third party typed in the filters of the auxiliares, with their names, and the cost centers. */
import { alert } from "../../../stylebook/index.js";
import { opcionDe } from "../comun/reporte.js";

const { reactive, ref } = Vue;

/**
 * @param {object} api  what server() gives; getDatos answers {centros?, nombre_<campo>…}
 * @param {Object<string, string>} filtros  the filters, reactive
 * @param {string[]} campos  the keys that are codes
 * @param {(campo: string) => void} [alCambiar]  after leaving one with something typed, once its name is known
 */
export function useCodigos(api, filtros, campos, alCambiar = () => {}) {
    const centros = ref([]);
    /** null while the name is not known; "" when the code has none. */
    const nombres = reactive(Object.fromEntries(campos.map((campo) => [campo, null])));
    /** Only the names of the codes that are still written count. */
    let turno = 0;

    /** Whether the names it read are of what is written now. */
    async function leer() {
        const mio = ++turno;
        const datos = await api.post("getDatos", Object.fromEntries(campos.map((campo) => [campo, filtros[campo]])), { quiet: true });
        if (!datos.status) {
            alert({ title: datos.msg, tone: "danger" });
            return false;
        }
        centros.value = (datos.centros ?? []).map(opcionDe);
        if (mio !== turno) {
            return false;
        }
        campos.forEach((campo) => { nombres[campo] = filtros[campo] === "" ? null : datos[`nombre_${campo}`]; });
        return true;
    }

    const pista = (campo) => {
        if (nombres[campo] !== "") {
            return nombres[campo] ?? "";
        }
        return campo === "tercero" ? "Ningún tercero tiene ese documento" : "No es una cuenta auxiliar";
    };

    return {
        centros, nombres, leer,
        /** What <campo-cuenta> or <campo-tercero> needs, for its v-bind. */
        campo: (campo) => ({
            api,
            modelValue: filtros[campo],
            hint: pista(campo),
            "onUpdate:modelValue": (codigo) => {
                turno++;
                filtros[campo] = codigo;
                nombres[campo] = null;
            },
            onElegido: ({ name }) => { nombres[campo] = name; },
            onChange: async () => {
                if (filtros[campo] !== "" && await leer()) {
                    alCambiar(campo);
                }
            },
        }),
    };
}
