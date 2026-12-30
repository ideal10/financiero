/** The filters that Generar needs, pointed out in their fields once it is pressed. */
const { computed, ref } = Vue;

/**
 * @param {Object<string, string>} filtros  the filters, reactive
 * @param {Object<string, string>} mensajes  {filter: what its field says while it is empty}
 */
export function useObligatorios(filtros, mensajes) {
    const isRevisado = ref(false);
    const faltas = computed(() => Object.fromEntries(Object.entries(mensajes).filter(([clave]) => filtros[clave] === "")));

    return {
        errores: computed(() => (isRevisado.value ? faltas.value : {})),
        /** Whether there is everything; from here on the fields say what is missing. */
        revisar() {
            isRevisado.value = true;
            return Object.keys(faltas.value).length === 0;
        },
    };
}
