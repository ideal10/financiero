/** Cargo y persona. Al crear se escogen; después el cargo se cambia con su botón. */
import { CampoTercero } from "../../../../../Parametrizacion/Nomina/comun/campo_tercero.js";
import { formatMoney } from "../../../../../stylebook/index.js";
import { api, personaTexto, propsParte } from "../contrato.js";

export const COLUMNAS_CARGO = [
    { key: "name", label: "Cargo", secondary: "dependencia" },
    { key: "nivel", label: "Nivel salarial" },
    { key: "ocupa", label: "Lo ocupa" },
    { key: "salario", label: "Salario", format: "money", fit: true },
];

/** Para <ui-lookup>. */
export async function buscarCargos(texto) {
    const respuesta = await api.post("cargos", { buscar: texto }, { quiet: true });
    if (!respuesta.status) {
        throw new Error(respuesta.msg);
    }
    return { rows: respuesta.data.map((cargo) => ({ ...cargo, ocupa: cargo.persona?.name || "Vacante" })), total: respuesta.total };
}

export const PanelCargo = {
    components: { CampoTercero },
    props: propsParte,
    data: () => ({ COLUMNAS_CARGO, api }),
    computed: {
        datos() {
            const { cargo, tercero } = this.contrato.form;
            return [
                ...(this.editable ? [] : [{ label: "Persona", value: personaTexto(tercero), wide: true }, { label: "Cargo", value: cargo?.name, wide: true }]),
                { label: "Dependencia", value: cargo?.dependencia },
                { label: "Nivel salarial", value: cargo?.nivel },
                { label: "Salario del año", value: cargo ? formatMoney(cargo.salario) : "" },
            ];
        },
    },
    methods: {
        buscar: buscarCargos,
    },
    template: `
        <ui-panel title="Cargo y persona">
            <ui-form-grid v-if="editable" :columns="1">
                <ui-lookup :model-value="contrato.form.cargo" label="Cargo" required :columns="COLUMNAS_CARGO" row-key="fila" :search="buscar" search-placeholder="Cargo, código o quien lo ocupa" hint="Se propone a la persona que lo ocupa." :error="errores.cargo" @update:model-value="contrato.escogerCargo" />
                <campo-tercero :model-value="contrato.form.tercero" :api="api" label="Persona" required :error="errores.tercero" @update:model-value="contrato.escogerPersona" />
            </ui-form-grid>
            <ui-details v-if="contrato.form.cargo" :items="datos" />
        </ui-panel>`,
};
