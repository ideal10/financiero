/** Kardex > Parámetros (docs/es/almacen/kardex.md). */
import { alert, mountScreen, page, server, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { comoOpciones } from "./comun.js";

const { reactive, ref } = Vue;

const { parametros, metodos: METODOS, editable: isEditable, hoy } = page.screen;
const api = server(page.screen.base);

mountScreen({
    setup() {
        const datos = reactive({ ...parametros, metodos: parametros.metodos.split(","), separa_flujos: Boolean(Number(parametros.separa_flujos)), cerrado_hasta: parametros.cerrado_hasta ?? "", decimales: String(parametros.decimales) });
        const cambios = reactive(useUnsavedChanges(() => datos));
        const isOcupado = ref(false);
        cambios.markSaved();

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("guardar", { ...datos, metodos: datos.metodos.join(","), separa_flujos: Number(datos.separa_flujos) });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            cambios.markSaved();
            toast.success(respuesta.msg);
        }

        return {
            METODOS, isEditable, hoy, datos, cambios, guardar,
            OPCIONES: Object.fromEntries(Object.entries(page.screen.opciones).map(([campo, nombres]) => [campo, comoOpciones(nombres)])),
            DECIMALES: ["0", "1", "2"].map((value) => ({ value, label: value })),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page icon="settings" title="Parámetros del kardex" :dirty="cambios.isDirty" note="Rigen desde que se guardan: lo que ya se movió no se vuelve a calcular. Revise con Contabilidad cuáles le aplican a la entidad.">
                <ui-panel title="Entidad y costo">
                    <ui-form-grid>
                        <ui-segmented v-model="datos.entidad" label="Tipo de entidad" hint="Es informativo: no cambia los cálculos." :options="OPCIONES.entidad" :disabled="!isEditable" />
                        <ui-input v-model="datos.moneda" label="Moneda" required maxlength="3" autocomplete="off" :disabled="!isEditable" />
                        <ui-segmented v-model="datos.decimales" label="Decimales de la moneda" :options="DECIMALES" :disabled="!isEditable" />
                        <ui-select v-model="datos.impuesto" class="ui-span-2" label="El impuesto de una compra" :options="OPCIONES.impuesto" :disabled="!isEditable" />
                    </ui-form-grid>
                </ui-panel>
                <ui-panel title="Métodos de valuación que puede usar una bodega">
                    <ui-checkbox v-for="metodo in METODOS" :key="metodo.value" v-model="datos.metodos" :value="metodo.value" :label="metodo.label" :description="metodo.description" :disabled="!isEditable" />
                </ui-panel>
                <ui-panel title="Controles">
                    <ui-form-grid :columns="2">
                        <ui-select v-model="datos.stock_negativo" label="Si una salida pide más de lo que hay" :options="OPCIONES.stock_negativo" :disabled="!isEditable" />
                        <ui-select v-model="datos.soporte_duplicado" label="Si un soporte se repite en el mismo tercero" :options="OPCIONES.soporte_duplicado" :disabled="!isEditable" />
                        <ui-select v-model="datos.entrada_usada" label="Revertir una entrada con salidas posteriores, en promedio" :options="OPCIONES.entrada_usada" :disabled="!isEditable" />
                        <ui-select v-model="datos.metodos_distintos" label="Un mismo artículo en bodegas de distinto método" :options="OPCIONES.metodos_distintos" :disabled="!isEditable" />
                        <ui-date-input v-model="datos.cerrado_hasta" label="Kardex cerrado hasta" :max="hoy" hint="Opcional. Se suma al cierre de Contabilidad." :disabled="!isEditable" />
                        <ui-switch v-model="datos.separa_flujos" class="ui-span-full" label="Llevar por aparte lo contable y lo no contable" :disabled="!isEditable" />
                    </ui-form-grid>
                </ui-panel>
            </ui-form-page>
        </app-frame>`,
});
