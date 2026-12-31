/** CHIP > Marcar cuentas entidad recíproca (docs/es/contabilidad/chip-parametros.md). Lo que cambie queda al guardar. */
import { alert, can, confirm, formatMoney, matchesWords, mountScreen, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { campoCodigo } from "../../../Contabilidad/Reportes/comun/campo_codigo.js";
import { cuantos } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { nuevaFila, quitarFila } from "../../../Parametrizacion/Nomina/comun/filas.js";
import { apiDe } from "./comun/api.js";

const { computed, onMounted, reactive, ref, shallowRef } = Vue;

const api = apiDe("cuentas-reciprocas");

/** CuentasReciprocas::PICKED_DIGITS */
const DIGITOS = 6;

const COLUMNAS = [
    { key: "account", label: "Cuenta", secondary: "accountName" },
    { key: "entity", label: "Entidad", secondary: "entityName" },
    { key: "value", label: "Valor recíproca", align: "right", width: "16rem" },
];

const CampoCuenta = campoCodigo({
    titulo: "Cuentas contables", codigo: "Cuenta", vacio: "No se encontraron cuentas.",
    leer: (cuenta) => ({ ...cuenta, isMayor: cuenta.code.length < DIGITOS }),
    columnas: [{ key: "type", label: "Tipo", fit: true }, { key: "state", label: "Estado", align: "center", fit: true }],
});
const CampoEntidad = campoCodigo({
    titulo: "Entidades", codigo: "Entidad", vacio: "No se encontraron entidades.",
    leer: (entidad) => entidad,
    columnas: [{ key: "nit", label: "NIT", nowrap: true, fit: true }, { key: "check", label: "CV", align: "center", fit: true }],
    clave: ({ code, nit }) => `${code}-${nit}`,
});

/** La lista ya está aquí: se busca en ella en vez de pedírsela al servidor. */
const buscarEn = (leerLista, textoDe) => ({
    async post(ruta, { buscar }) {
        const texto = buscar.trim();
        return { data: leerLista().filter((fila) => fila.code.includes(texto) || matchesWords(textoDe(fila), texto)) };
    },
});

const vacia = () => ({ account: "", accountName: "", entity: "", entityName: "", value: null });

mountScreen({
    components: { CampoCuenta, CampoEntidad },
    setup() {
        const isEditable = can("save");
        const lineas = ref([]);
        const cuentas = shallowRef([]);
        const entidades = shallowRef([]);
        const nueva = reactive(vacia());
        const isRevisada = ref(false);
        const isCargado = ref(false);
        const isGuardando = ref(false);
        const cambios = reactive(useUnsavedChanges(() => lineas.value.map(({ account, entity, value }) => [account, entity, value])));
        /** Solo cuenta la última pregunta por los nombres. */
        let turno = 0;

        async function cargar() {
            const respuesta = await api.post("datos");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            cuentas.value = respuesta.cuentas;
            entidades.value = respuesta.entidades;
            lineas.value = respuesta.lineas.map(nuevaFila);
            isCargado.value = true;
            cambios.markSaved();
        }
        onMounted(cargar);

        return {
            titulo: page.screen.titulo, COLUMNAS, isEditable, lineas, nueva, cambios, isCargado, formatMoney,
            deCuentas: buscarEn(() => cuentas.value, ({ name }) => name),
            deEntidades: buscarEn(() => entidades.value, ({ nit, name }) => `${nit} ${name}`),
            errorCuenta: computed(() => (isRevisada.value && nueva.account.trim() === "" ? "Escoja la cuenta" : "")),
            resumen: computed(() => cuantos(lineas.value.length, "cuenta recíproca", "cuentas recíprocas")),
            /** El nombre de la primera cuyo código contiene lo escrito. */
            async buscarNombres() {
                const mio = ++turno;
                const respuesta = await api.post("nombres", { cuenta: nueva.account, entidad: nueva.entity }, { quiet: true });
                if (mio === turno && respuesta.status) {
                    Object.assign(nueva, { accountName: respuesta.cuenta, entityName: respuesta.entidad });
                }
            },
            elegir(campo, { name }) {
                turno++;
                nueva[campo] = name;
            },
            agregar() {
                isRevisada.value = true;
                if (!isCargado.value || nueva.account.trim() === "") {
                    return;
                }
                turno++;
                lineas.value.push(nuevaFila({ ...nueva }));
                Object.assign(nueva, vacia());
                isRevisada.value = false;
            },
            quitar: (linea) => quitarFila(lineas.value, linea, "¿Quitar la cuenta?", `${linea.account} ${linea.accountName}`),
            async guardar() {
                if (isGuardando.value || !isCargado.value) {
                    return;
                }
                if (!await confirm({ title: "¿Guardar las cuentas recíprocas?", message: `Las guardadas se reemplazan por las ${lineas.value.length} de la lista.`, tone: "warning", confirmText: "Guardar las cuentas" })) {
                    return;
                }
                isGuardando.value = true;
                const enviadas = lineas.value.map(({ account, entity, value }) => ({ account, entity, value: String(value ?? "") }));
                const respuesta = await api.post("guardar", { lineas: JSON.stringify(enviadas) });
                isGuardando.value = false;
                if (!respuesta.status) {
                    alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                    return;
                }
                toast.success(respuesta.msg);
                cargar();
            },
        };
    },
    template: `
        <app-frame @action="guardar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="edit" :dirty="cambios.isDirty" />
                <ui-alert tone="warning" hint>Las cuentas que son operación recíproca con otra entidad.{{ isEditable ? ' Los cambios quedan al guardar.' : ' Solo consulta: no tiene permiso para actualizar.' }}</ui-alert>
                <ui-filters v-if="isEditable" :buttons="false" @search="agregar">
                    <campo-cuenta v-model="nueva.account" :api="deCuentas" label="Cuenta" required solo-auxiliares :hint="nueva.accountName" :error="errorCuenta" @elegido="elegir('accountName', $event)" @change="buscarNombres" />
                    <campo-entidad v-model="nueva.entity" :api="deEntidades" label="Entidad" :hint="nueva.entityName" @elegido="elegir('entityName', $event)" @change="buscarNombres" />
                    <ui-money-input v-model="nueva.value" label="Valor" negative />
                    <ui-button type="submit" variant="primary" icon="add" label="Agregar" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ resumen }}</h2></div>
                <ui-table fill :caption="titulo" :columns="COLUMNAS" :rows="lineas" :loading="!isCargado" empty="No hay cuentas recíprocas." :removable="isEditable" remove-text="Quitar la cuenta" @remove="quitar">
                    <template #cell-value="{ row }"><ui-money-input v-if="isEditable" v-model="row.value" size="sm" negative :aria-label="'Valor de la cuenta ' + row.account" /><template v-else>{{ formatMoney(row.value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
