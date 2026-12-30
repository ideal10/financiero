/** De qué presupuesto se paga y cómo se reparte. */
import { nuevaFila, quitarFila } from "../../../../../Parametrizacion/Nomina/comun/filas.js";
import { formatNumber } from "../../../../../stylebook/index.js";
import { CARGOS, TIPOS_PRESUPUESTO, api, lista, nombreDe, propsParte } from "../contrato.js";

const PROYECTOS = [
    { key: "code", label: "Código", fit: true },
    { key: "name", label: "Proyecto" },
    { key: "indicador", label: "Indicador", secondary: "nombre_indicador" },
    { key: "fuente", label: "Fuente", secondary: "nombre_fuente" },
    { key: "meta", label: "Meta", fit: true },
];
const FUENTES = [{ key: "code", label: "Código", fit: true }, { key: "name", label: "Fuente" }];
const PAGOS = [
    { key: "unidad", label: "Unidad ejecutora" },
    { key: "seccion", label: "Sección presupuestal" },
    { key: "centro", label: "Centro de costo" },
    { key: "porcentaje", label: "Porcentaje", align: "right", fit: true },
];
const RUBROS = [["ptto_salario", "Salarios"], ["ptto_pago", "Otros pagos"], ["ptto_para", "Parafiscales"]];

const buscarEn = (ruta) => async (texto) => {
    const respuesta = await api.post(ruta, { buscar: texto }, { quiet: true });
    if (!respuesta.status) {
        throw new Error(respuesta.msg);
    }
    return { rows: respuesta.data, total: respuesta.total };
};

export const PanelPresupuesto = {
    props: propsParte,
    data: () => ({ CARGOS, TIPOS_PRESUPUESTO, PROYECTOS, FUENTES, PAGOS, RUBROS, buscarProyecto: buscarEn("proyectos"), buscarFuente: buscarEn("fuentes") }),
    computed: {
        datos() {
            const { form, nombreEnLista } = this.contrato;
            return [
                { label: "El cargo es", value: nombreDe(CARGOS, form.vinculacion) },
                ...RUBROS.map(([campo, nombre]) => ({ label: nombre, value: nombreDe(TIPOS_PRESUPUESTO, form[campo]) })),
                { label: "Unidad ejecutora", value: nombreEnLista("unidades", form.unidad) },
                { label: "Sección presupuestal", value: nombreEnLista("secciones", form.seccion) },
                { label: "Centro de costo", value: nombreEnLista("centros", form.centro) },
            ];
        },
        delProyecto() {
            const { proyecto, fuente } = this.contrato.form;
            return proyecto ? [
                ...(this.editable ? [] : [{ label: "Proyecto", value: `${proyecto.code} - ${proyecto.name}`, wide: true }, { label: "Fuente", value: fuente && `${fuente.code} - ${fuente.name}`, wide: true }]),
                { label: "Indicador", value: `${proyecto.indicador} - ${proyecto.nombre_indicador}`, wide: true },
                { label: "Meta", value: proyecto.meta },
            ] : [];
        },
        pagos() {
            const { form, nombreEnLista } = this.contrato;
            return form.forma_pago.map((pago) => ({
                id: pago.id, unidad: nombreEnLista("unidades", pago.unidad), seccion: nombreEnLista("secciones", pago.seccion), centro: nombreEnLista("centros", pago.centro), porcentaje: `${formatNumber(pago.porcentaje)} %`,
            }));
        },
        total() {
            return `Suma ${formatNumber(this.contrato.totalPago)} %. Debe sumar 100 %.`;
        },
    },
    methods: {
        lista,
        repartir() {
            this.contrato.form.forma_pago.push(nuevaFila({ unidad: "", seccion: "", centro: "", porcentaje: Math.max(0, 100 - this.contrato.totalPago) }));
        },
        quitar(pago) {
            quitarFila(this.contrato.form.forma_pago, pago, "¿Quitar esta forma de pago?", pago.centro && `${this.contrato.nombreEnLista("centros", pago.centro)}, ${formatNumber(pago.porcentaje)} %`);
        },
    },
    template: `
        <ui-panel title="Presupuesto">
            <ui-form-grid v-if="editable">
                <ui-select v-model="contrato.form.vinculacion" class="ui-span-full" label="El cargo es" required :options="CARGOS" :error="errores.vinculacion" />
                <ui-select v-for="[campo, nombre] in RUBROS" :key="campo" :model-value="contrato.form[campo]" :label="nombre" required :options="TIPOS_PRESUPUESTO" :disabled="campo !== 'ptto_salario' && !contrato.esInversion" :error="errores[campo]" @update:model-value="contrato.escogerPresupuesto(campo, $event)" />
                <ui-select :model-value="contrato.form.unidad" label="Unidad ejecutora" required placeholder="Seleccione" :options="lista(contrato.opciones.unidades)" :error="errores.unidad" @update:model-value="contrato.escogerUnidad(contrato.form, $event)" />
                <ui-select :model-value="contrato.form.seccion" label="Sección presupuestal" required placeholder="Seleccione" :options="lista(contrato.seccionesDe(contrato.form.unidad))" :error="errores.seccion" @update:model-value="contrato.escogerSeccion(contrato.form, $event)" />
                <ui-select v-model="contrato.form.centro" label="Centro de costo" required placeholder="Seleccione" :options="lista(contrato.centrosDe(contrato.form.seccion))" :error="errores.centro" />
            </ui-form-grid>
            <ui-details v-else :items="datos" />
        </ui-panel>
        <ui-panel v-if="contrato.esInversion" title="Proyecto de inversión">
            <ui-form-grid v-if="editable" :columns="1">
                <ui-lookup :model-value="contrato.form.proyecto" label="Proyecto" required :columns="PROYECTOS" row-key="fila" :search="buscarProyecto" search-placeholder="Código, nombre, indicador o fuente" :error="errores.proyecto" @update:model-value="contrato.escogerProyecto" />
                <ui-lookup v-model="contrato.form.fuente" label="Fuente" required :columns="FUENTES" :search="buscarFuente" search-placeholder="Código o nombre" :error="errores.fuente" />
            </ui-form-grid>
            <ui-details v-if="delProyecto.length" :items="delProyecto" />
        </ui-panel>
        <ui-panel title="Forma de pago" :description="editable ? 'A qué centro de costo se carga. Se puede repartir entre varios.' : ''">
            <template v-if="editable" #actions><ui-button size="sm" icon="plus" @click="repartir">Agregar</ui-button></template>
            <template v-if="editable">
                <ui-form-grid v-for="(pago, orden) in contrato.form.forma_pago" :key="pago.id" :columns="4">
                    <ui-select :model-value="pago.unidad" label="Unidad ejecutora" placeholder="Seleccione" :options="lista(contrato.opciones.unidades)" @update:model-value="contrato.escogerUnidad(pago, $event)" />
                    <ui-select :model-value="pago.seccion" label="Sección presupuestal" placeholder="Seleccione" :options="lista(contrato.seccionesDe(pago.unidad))" @update:model-value="contrato.escogerSeccion(pago, $event)" />
                    <ui-select v-model="pago.centro" label="Centro de costo" placeholder="Seleccione" :options="lista(contrato.centrosDe(pago.seccion))" />
                    <ui-money-input v-model="pago.porcentaje" symbol="%" label="Porcentaje">
                        <template v-if="contrato.form.forma_pago.length > 1" #after><ui-button variant="ghost" icon="trash" icon-only :label="'Quitar la forma de pago ' + (orden + 1)" @click="quitar(pago)" /></template>
                    </ui-money-input>
                </ui-form-grid>
                <ui-alert v-if="errores.forma_pago || contrato.totalPago !== 100" :tone="errores.forma_pago ? 'danger' : 'warning'">{{ total }}</ui-alert>
            </template>
            <ui-table v-else :columns="PAGOS" :rows="pagos" />
        </ui-panel>`,
};
