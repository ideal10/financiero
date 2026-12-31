/**
 * Las listas de Programación contable que se editan en su misma tabla (sectores y cuentas CCPET):
 * cargan todo, filtran en el navegador y solo envían las filas que cambiaron.
 */
import { alert, page, server, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { useGuardar } from "../../Nomina/comun/guardar.js";

const { computed, onMounted, reactive, ref } = Vue;

/**
 * @param {string} ruta
 * @param {{lista: string, llave: string, campos: string[]}} datos  dónde vienen las filas en `registro`, su código y lo que se edita
 */
export function useListaEditable(ruta, { lista, llave, campos }) {
    const api = server(ruta);
    const filas = ref([]);
    const opciones = ref({});
    const isCargando = ref(true);
    /** Lo que se edita, por la llave de la fila. */
    const form = reactive({ valores: {} });
    let guardados = {};
    const cambios = reactive(useUnsavedChanges(() => form.valores));
    const cambiadas = computed(() => Object.keys(form.valores).filter((codigo) => campos.some((campo) => JSON.stringify(form.valores[codigo][campo]) !== JSON.stringify(guardados[codigo]?.[campo]))));
    const copia = (valores) => JSON.parse(JSON.stringify(valores));

    const { guardar } = useGuardar(form, {
        api, faltantesDe: () => ({}),
        paraServidor: () => ({ filas: JSON.stringify(cambiadas.value.map((codigo) => ({ [llave]: codigo, ...form.valores[codigo] }))) }),
    });

    onMounted(async () => {
        const respuesta = await api.post("getDatos");
        isCargando.value = false;
        if (!respuesta.status) {
            alert({ title: respuesta.msg, tone: "danger" });
            return;
        }
        filas.value = respuesta.data.registro[lista];
        opciones.value = respuesta.data.opciones;
        guardados = Object.fromEntries(filas.value.map((fila) => [fila[llave], Object.fromEntries(campos.map((campo) => [campo, fila[campo]]))]));
        form.valores = copia(guardados);
        cambios.markSaved();
    });

    return {
        titulo: page.screen.titulo, filas, opciones, isCargando, form, cambiadas,
        async hacer() {
            if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
                return;
            }
            const respuesta = await guardar(1);
            if (respuesta) {
                guardados = copia(form.valores);
                form.valores = copia(guardados);
                cambios.markSaved();
                toast.success(respuesta.msg);
            }
        },
    };
}
