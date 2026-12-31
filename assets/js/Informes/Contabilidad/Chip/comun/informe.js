/**
 * <informe-chip>: un <informe-contable> de una vigencia y un periodo CHIP, que dan el servidor
 * (PeriodoReporteChip::reportScreen()). Lo que no es suyo pasa al informe.
 */
import { page } from "../../../../stylebook/index.js";
import { pedidos } from "../../../../Contabilidad/Reportes/comun/reporte.js";
import { InformeContable } from "../../comun/informe.js";
import { RUTA, apiDe } from "./api.js";

const { reactive } = Vue;

export { tabla, valor } from "../../comun/informe.js";

/** Para lo que un informe pide además de generarse. */
export const api = apiDe(page.screen.ruta);

export const COLUMNAS_CUENTA = [
    { key: "account", label: "Código", nowrap: true, fit: true },
    { key: "name", label: "Cuenta" },
];

export const InformeChip = {
    components: { InformeContable },
    props: {
        /** Si muestra el código con que la entidad reporta. */
        conEntidad: { type: Boolean, default: false },
    },
    setup({ conEntidad }, { slots }) {
        const { vigencias, vigencia, periodos, entidad } = page.screen;
        const filtros = reactive({ vigencia: pedidos.get("vigencia") ?? String(vigencia), periodo: pedidos.get("periodo") ?? "" });

        return {
            filtros,
            chip: {
                api, base: RUTA, filtros,
                obligatorios: { vigencia: "Escoja la vigencia", periodo: "Escoja el periodo" },
                pendiente: "Escoja la vigencia y el periodo, y genere el informe.",
                entidad: conEntidad ? [{ label: "Código de la entidad", value: entidad.code }, { label: "NIT", value: entidad.nit }, { label: "Entidad", value: entidad.name }] : [],
            },
            vigencias: vigencias.map(String),
            periodos: periodos.map(({ id, name }) => ({ value: String(id), label: name })),
            otros: Object.keys(slots).filter((nombre) => nombre !== "filtros"),
        };
    },
    template: `
        <informe-contable v-bind="chip">
            <template #filtros="{ errores }">
                <ui-select v-model="filtros.vigencia" label="Vigencia" required :options="vigencias" :error="errores.vigencia" />
                <ui-select v-model="filtros.periodo" label="Periodo" required placeholder="Seleccione" :options="periodos" :error="errores.periodo" />
                <slot name="filtros" />
            </template>
            <template v-for="nombre in otros" :key="nombre" #[nombre]="alcance"><slot :name="nombre" v-bind="alcance" /></template>
        </informe-contable>`,
};
