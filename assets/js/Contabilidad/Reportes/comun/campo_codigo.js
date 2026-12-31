/**
 * <campo-cuenta> and <campo-tercero> :api v-model label: a code that is typed,
 * as a filter takes any and not only one of the catalog, or picked in a window
 * that its button or a double click opens. @elegido gives the row picked there,
 * {code, name}. Everything else goes on to <ui-input>.
 */
import { useRowBlocks } from "../../../stylebook/index.js";

const { ref, shallowRef, watch } = Vue;

/** Milliseconds without typing before it searches. */
const ESPERA = 300;

/**
 * @param {object} catalogo
 * @param {string} catalogo.ruta  the endpoint that takes `buscar` and answers {data}
 * @param {string} catalogo.titulo
 * @param {string} catalogo.codigo  the name of the code
 * @param {string} catalogo.vacio
 * @param {(item: object) => {code: string, name: string, isMayor?: boolean}} catalogo.leer
 * @param {object[]} [catalogo.columnas]  of the window, after the code and the name
 * @param {string|((fila: object) => string)} [catalogo.clave]  what tells its rows apart
 */
export const campoCodigo = ({ ruta, titulo, codigo, vacio, leer, columnas = [], clave = "code" }) => ({
    props: {
        /** What server() gives. */
        api: { type: Object, required: true },
        modelValue: { type: String, default: "" },
        label: { type: String, required: true },
        /** The Mayor accounts are shown but cannot be picked. */
        soloAuxiliares: { type: Boolean, default: false },
    },
    emits: ["update:modelValue", "elegido"],
    setup(props, { emit }) {
        const isAbierta = ref(false);
        const isBuscando = ref(false);
        const texto = ref("");
        const problema = ref("");
        const filas = shallowRef([]);
        const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => filas.value);
        let reloj = null;
        /** Only the answer to the last search counts, whatever order they come in. */
        let turno = 0;

        async function buscar() {
            clearTimeout(reloj);
            const mio = ++turno;
            isBuscando.value = true;
            const respuesta = await props.api.post(ruta, { buscar: texto.value }, { quiet: true });
            if (mio !== turno) {
                return;
            }
            isBuscando.value = false;
            filas.value = (respuesta.data ?? []).map(leer);
            problema.value = respuesta.data ? "" : respuesta.msg;
        }

        watch(texto, () => {
            clearTimeout(reloj);
            reloj = setTimeout(buscar, ESPERA);
        });

        return {
            COLUMNAS: [{ key: "code", label: codigo, nowrap: true, fit: true }, { key: "name", label: "Nombre" }, ...columnas],
            clave, titulo, codigo, vacio, isAbierta, isBuscando, texto, problema, visibles, mostrarMas, buscar,
            isApagada: ({ isMayor }) => props.soloAuxiliares && isMayor,
            abrir() {
                isAbierta.value = true;
                buscar();
            },
            elegir(fila) {
                emit("update:modelValue", fila.code);
                emit("elegido", fila);
                isAbierta.value = false;
            },
            /** Runs before the field reads what was typed. */
            soloNumeros({ target }) {
                const digitos = target.value.replace(/\D/g, "");
                if (digitos !== target.value) {
                    target.value = digitos;
                }
            },
        };
    },
    template: `
        <ui-input :label="label" inputmode="numeric" autocomplete="off" placeholder="Digite o busque" :model-value="modelValue" @input="soloNumeros" @update:model-value="$emit('update:modelValue', $event)" @dblclick="abrir">
            <template #after>
                <ui-modal v-model="isAbierta" size="xl" :title="titulo" :description="soloAuxiliares ? 'Clic en una cuenta auxiliar para elegirla.' : 'Clic en una fila para elegirla.'">
                    <ui-input v-model="texto" type="search" icon="search" autofocus autocomplete="off" label="Buscar" :placeholder="codigo + ' o nombre'" @keydown.enter.prevent="buscar" />
                    <ui-table clickable dense :row-key="clave" max-height="50vh" :caption="titulo" :columns="COLUMNAS" :rows="visibles" :row-disabled="isApagada" :loading="isBuscando" :empty="problema || vacio" @row-click="elegir" @end="mostrarMas">
                        <template v-for="{ key } in COLUMNAS" #[\`cell-\${key}\`]="{ row, value }"><strong v-if="row.isMayor">{{ value }}</strong><template v-else>{{ value }}</template></template>
                    </ui-table>
                </ui-modal>
                <ui-button icon="search" icon-only :label="'Buscar: ' + label" aria-haspopup="dialog" @click="abrir" />
            </template>
        </ui-input>`,
});

/** The auxiliary accounts under their Mayor ones, in bold (CuentaSearch::searchAuxiliaryWithParents). */
export const CampoCuenta = campoCodigo({
    ruta: "getCuentas", titulo: "Cuentas contables", codigo: "Código", vacio: "No se encontraron cuentas.",
    leer: ({ code, name, type }) => ({ code, name, isMayor: type !== "Auxiliar" }),
});

/** The active third parties (TerceroSearch::search). */
export const CampoTercero = campoCodigo({
    ruta: "getTerceros", titulo: "Terceros", codigo: "Documento", vacio: "No se encontraron terceros.",
    leer: ({ document: code, name }) => ({ code, name }),
});
