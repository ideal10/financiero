/**
 * Tesorería > Recursos > Notas Bancarias: Ver. Con qué se contabiliza el
 * código, a qué rubro va, desde cuándo y en cuántas notas está.
 */
import { mountScreen, page } from "../../../stylebook/index.js";
import { AdvertenciasCodigo, GASTO, api, cambiarEstado, codigoDeFicha, conNombre, fichaDe } from "./codigo.js";
import { ConceptosContables } from "./conceptos_contables.js";

const COLUMNAS_NOTAS = [
    { key: "year", label: "Año", align: "center" },
    { key: "notes", label: "Notas activas", align: "center" },
    { key: "value", label: "Valor", format: "money" },
];
const COLUMNAS_HISTORIA = [
    { key: "year", label: "Desde", align: "center", fit: true, nowrap: true },
    { key: "concept", label: "Concepto contable", secondary: "concept_name" },
    { key: "account", label: "Rubro de ingresos", secondary: "account_name" },
    { key: "source", label: "Fuente", secondary: "source_name" },
];

mountScreen({
    components: { AdvertenciasCodigo, ConceptosContables },
    data: () => ({ inicial: null, datos: null, error: "", editable: page.screen.editable, urlEditar: api.urlOf(`editar/${page.screen.codigo}`), COLUMNAS_NOTAS, COLUMNAS_HISTORIA }),
    computed: {
        codigo() {
            return this.datos?.codigo;
        },
        ficha() {
            return this.datos ? fichaDe(this.codigo, this.datos.vecinos) : {};
        },
        rige() {
            const { settings, type, centers_without_account: sinCuenta } = this.codigo;
            return [
                { label: "Concepto contable", value: `${settings.concept} - ${settings.concept_name || "ya no existe"}`, wide: true },
                ...(settings.account.code ? [
                    { label: "Rubro de ingresos", value: conNombre(settings.account), wide: true },
                    { label: "Fuente", value: conNombre(settings.source) || "Sin fuente", wide: true },
                    ...(settings.classifier ? [{ label: this.inicial.clasificadores[settings.classifier], value: conNombre(settings.classifier_account) || "Sin definir", wide: true }] : []),
                ] : [{ label: "Presupuesto", value: type === GASTO ? "No aplica: un gasto del banco solo se contabiliza" : "No entra al presupuesto", wide: true }]),
                ...(settings.concept_name && sinCuenta.length ? [{ label: "Centros de costo donde no se puede usar, porque el concepto no tiene cuenta", value: sinCuenta.map(conNombre).join(", "), wide: true }] : []),
            ];
        },
        historia() {
            return this.datos.historia.map((fila) => ({
                ...fila, concept_name: fila.concept_name || "Ya no existe", account: fila.account.code || "—", account_name: fila.account.name, source: fila.source.code || "—", source_name: fila.source.name,
            }));
        },
        totalNotas() {
            return this.datos.usos.reduce((total, { notes }) => total + notes, 0);
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        async cargar() {
            const [inicial, datos] = await Promise.all([api.post("datos-iniciales"), api.post("datos", { codigo: page.screen.codigo })]);
            const fallo = [inicial, datos].find(({ status }) => !status);
            if (fallo) {
                this.error = fallo.msg;
                return;
            }
            Object.assign(this, { inicial, datos });
            document.title = `Código ${datos.codigo.code} de nota bancaria · IDEAL 10`;
        },
        async irA(numero) {
            const codigo = await codigoDeFicha(numero, this.datos.vecinos);
            if (codigo) {
                window.location.href = api.urlOf(`ver/${encodeURIComponent(codigo)}`);
            }
        },
        cambiarEstado,
    },
    template: `
        <app-frame>
            <ui-form-page icon="money" title="Ver Código de Nota Bancaria" v-bind="ficha" :note="error || 'Así se contabiliza y se lleva al presupuesto lo que se registre con este código en Notas DB y CR Bancos.'" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="datos && editable" #actions>
                    <ui-button :label="codigo.active ? 'Desactivar' : 'Activar'" @click="cambiarEstado(codigo)" />
                    <ui-button variant="primary" label="Editar" :href="urlEditar" />
                </template>
                <template #top><advertencias-codigo v-if="datos" :advertencias="datos.advertencias" /></template>
                <template v-if="datos">
                    <ui-panel title="Lo que rige hoy">
                        <ui-details v-if="codigo.settings" :items="rige" />
                        <ui-empty v-else title="Este código no tiene configuración." />
                    </ui-panel>
                    <ui-panel title="Notas en las que está" :count="totalNotas">
                        <ui-table bare row-key="year" empty="Todavía no se ha usado." :columns="COLUMNAS_NOTAS" :rows="datos.usos" />
                    </ui-panel>
                </template>
                <template #aside><conceptos-contables v-if="datos" :codigo="codigo.settings?.concept ?? ''" :programacion="inicial.programacion" @actualizar="cargar" /></template>
                <template #bottom>
                    <ui-panel v-if="datos" title="Configuración por año" :count="historia.length">
                        <template #actions><ui-badge label="Cada nota usa la de su año o la anterior más cercana" /></template>
                        <ui-table bare row-key="year" empty="No tiene ninguna." :columns="COLUMNAS_HISTORIA" :rows="historia">
                            <template #cell-year="{ row }">{{ row.year }} <ui-badge v-if="row.current" tone="success" label="Rige hoy" /></template>
                        </ui-table>
                    </ui-panel>
                </template>
            </ui-form-page>
        </app-frame>`,
});
