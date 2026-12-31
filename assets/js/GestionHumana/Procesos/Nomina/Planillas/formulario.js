/** <formulario-planilla>: los aportes de cada persona, en Crear y en Ver. */
import { formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { ComparacionOperador } from "./comparacion.js";
import { PARAFISCALES, SEGURIDAD, entidadDe, parafiscalesDe, totalDe } from "./planilla.js";

/** Sin centavos: los aportes son en pesos. */
const valor = (key, label, mas = {}) => ({ key, label, format: "money", decimals: 0, nowrap: true, fit: true, ...mas });
const escrito = (key, label, title) => valor(key, label, { fit: false, width: "7rem", title });
const PERSONA = { key: "nombre", label: "Persona y pagos", width: "17rem" };
const COLUMNAS = {
    seguridad: [
        PERSONA,
        valor("base_seguridad", "IBC", { title: "Ingreso base de cotización" }),
        escrito("valor_arl", "ARL", SEGURIDAD.valor_arl),
        escrito("valor_salud_empresa", "Salud", "La parte de la entidad y, debajo, la que se le descontó al empleado"),
        escrito("valor_pension_empresa", "Pensión", "La parte de la entidad y, debajo, la que se le descontó al empleado"),
        valor("valor_fondo", "FSP", { title: "Fondo de solidaridad pensional: lo paga el empleado" }),
        valor("resultado", "Total", { title: "Con los parafiscales y, debajo, lo que aporta la entidad" }),
    ],
    parafiscales: [
        PERSONA,
        valor("base_parafiscales", "Base", { title: "Base de los parafiscales" }),
        ...Object.entries({ valor_aporte_ccf: "CCF", valor_aporte_sena: "SENA", valor_aporte_icbf: "ICBF", valor_aporte_inst: "Inst. téc.", valor_aporte_esap: "ESAP" }).map(([key, label]) => escrito(key, label, PARAFISCALES[key])),
        valor("parafiscales", "Total", { title: "Total de parafiscales" }),
    ],
};
const EMPLEADO = { valor_salud_empresa: "valor_salud_empleado", valor_pension_empresa: "valor_pension_empleado" };
const NORMAS = [["base_cotizacion", "Base de cotización"], ["salud", "Salud"], ["pension", "Pensión"], ["base_fondo", "Fondo de solidaridad"], ["arl", "Riesgos laborales"], ["parafiscales", "Parafiscales"], ["redondeo_aportes", "Redondeo"]];
const COLUMNAS_PAGOS = [
    { key: "id", label: "Número", align: "center", fit: true },
    { key: "mes", label: "Mes que se paga", format: mesTexto, nowrap: true, fit: true },
    { key: "descripcion", label: "Descripción" },
    { key: "fecha", label: "Fecha", format: "date", nowrap: true, fit: true },
];

export const FormularioPlanilla = {
    components: { BotonNorma, ComparacionOperador },
    props: {
        /** usePlanilla(). */
        planilla: { type: Object, required: true },
        errores: { type: Object, default: () => ({}) },
        /** Se pueden escribir los aportes. */
        editable: { type: Boolean, default: false },
        /** En Ver, lo que ya no se cambia. */
        guardada: { type: Object, default: null },
    },
    data: () => ({ vista: "seguridad", grupo: "sueldo", SEGURIDAD, PARAFISCALES, EMPLEADO, COLUMNAS_PAGOS }),
    computed: {
        form() {
            return this.planilla.form;
        },
        fijos() {
            const { mes, solicitud, descripcion } = this.guardada;
            return [
                { label: "Mes de la planilla", value: mesTexto(mes) },
                { label: "Solicitud de CDP", value: solicitud ?? "No tiene" },
                { label: "Descripción", value: descripcion },
            ];
        },
        /** Los que se ofrecen: los de solo primas o vacaciones casi nunca llevan aportes. */
        pagos() {
            return this.planilla.opciones.pagos.filter(({ sueldo }) => sueldo === (this.grupo === "sueldo"));
        },
        grupos() {
            const conSueldo = this.planilla.opciones.pagos.filter(({ sueldo }) => sueldo).length;
            return [{ value: "sueldo", label: `Con sueldo (${conSueldo})` }, { value: "otros", label: `Los demás (${this.planilla.opciones.pagos.length - conSueldo})` }];
        },
        escogidos() {
            return this.planilla.opciones.pagos.filter(({ id }) => this.form.pagos.includes(id));
        },
        /** La planilla queda en el mes de su fecha, aunque los pagos sean de otro. */
        otroMes() {
            const meses = [...new Set(this.escogidos.map(({ mes }) => mes))].filter((mes) => mes !== this.form.fecha.slice(0, 7));
            return this.form.fecha && meses.length ? `La planilla queda en ${mesTexto(this.form.fecha.slice(0, 7)).toLowerCase()}, el mes de su fecha, y hay pagos de ${meses.map((mes) => mesTexto(mes).toLowerCase()).join(" y ")}.` : "";
        },
        anio() {
            return (this.guardada?.mes ?? this.form.fecha).slice(0, 4);
        },
        normas: () => NORMAS,
        vistas() {
            return [{ value: "seguridad", label: "Seguridad social" }, { value: "parafiscales", label: "Parafiscales" }, ...(this.guardada ? [{ value: "operador", label: "Comparar con el operador" }] : [])];
        },
        columnas() {
            return COLUMNAS[this.vista];
        },
        editables() {
            return this.vista === "seguridad" ? SEGURIDAD : PARAFISCALES;
        },
        resumen() {
            const { valor_empleado: empleado, entidad, resultado, parafiscales } = this.planilla.totales;
            return [
                { label: "Personas", value: this.planilla.personas.length },
                { label: "Aportan los empleados", value: empleado, format: "money" },
                { label: "Aporta la entidad", value: entidad, format: "money" },
                { label: "De ello, parafiscales", value: parafiscales, format: "money" },
                { label: "Total", value: resultado, format: "money" },
            ];
        },
        vacia() {
            if (this.planilla.rechazo) {
                return "No se pudo calcular.";
            }
            return this.form.pagos.length ? "No tiene aportes." : "Escoja los pagos para ver sus aportes.";
        },
    },
    methods: {
        pesos: (cantidad) => formatMoney(cantidad, 0),
        lineas: ({ filas }) => filas.map((fila) => ({ ...fila, fila, parafiscales: parafiscalesDe(fila), entidad: entidadDe(fila), resultado: totalDe(fila) })),
        basico: ({ salario, dias }) => `Básico ${formatMoney(salario, 0)} · ${dias} ${dias === 1 ? "día" : "días"}`,
        marcar({ id }) {
            const { pagos } = this.form;
            this.form.pagos = pagos.includes(id) ? pagos.filter((otro) => otro !== id) : [...pagos, id];
        },
    },
    template: `
        <ui-panel v-if="guardada" title="Datos">
            <ui-details :items="fijos" />
            <ui-table caption="Pagos que une" :columns="COLUMNAS_PAGOS" :rows="guardada.pagos" />
        </ui-panel>
        <ui-panel v-else title="Pagos que une" description="Una planilla puede unir varios: cada persona cotiza una sola vez por el mes.">
            <ui-form-grid>
                <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                <ui-segmented v-model="grupo" class="ui-span-2" label="Pagos sin planilla" :options="grupos" />
            </ui-form-grid>
            <ui-alert v-if="errores.pagos" tone="danger">{{ errores.pagos }}</ui-alert>
            <ui-alert v-if="otroMes" tone="info">{{ otroMes }}</ui-alert>
            <ui-table selectable clickable max-height="40vh" caption="Pagos sin planilla" :columns="COLUMNAS_PAGOS" :rows="pagos" :selected="form.pagos" empty="Todos los pagos ya están en una planilla." @select="form.pagos = $event" @row-click="marcar">
                <template #cell-descripcion="{ row }">{{ row.descripcion }} <ui-badge v-if="row.retroactivo" tone="info" label="Retroactivo" /></template>
            </ui-table>
        </ui-panel>
        <ui-panel title="Aportes" :description="editable ? 'Se pueden corregir los de la entidad. Lo que se escriba queda en la auditoría.' : ''">
            <template #actions><boton-norma v-for="[concepto, etiqueta] in normas" :key="concepto" :norma="planilla.opciones.normas[concepto]" :vigencia="anio" :etiqueta="etiqueta" /></template>
            <ui-alert v-if="planilla.rechazo" tone="danger" title="No se pudo calcular">{{ planilla.rechazo }}</ui-alert>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
            <ui-alert v-if="planilla.avisos.length" tone="warning" title="Revise las novedades de estas personas">
                <div v-for="aviso in planilla.avisos" :key="aviso">{{ aviso }}</div>
            </ui-alert>
            <template v-if="planilla.personas.length">
                <ui-details :items="resumen" />
                <ui-segmented v-model="vista" :options="vistas" aria-label="Qué ver" />
            </template>
            <comparacion-operador v-if="vista === 'operador'" :guardada="guardada" />
            <ui-table v-else caption="Aportes de cada persona" :columns="columnas" :rows="planilla.personas" :details="lineas" :totals="planilla.personas.length ? { nombre: 'Total', ...planilla.totales } : null" :loading="planilla.isCalculando" :empty="vacia">
                <template #cell-nombre="{ row }"><strong>{{ row.nombre }}</strong><span class="ui-secondary">{{ row.documento }}</span></template>
                <template #cell-resultado="{ row }"><strong>{{ pesos(row.resultado) }}</strong><span class="ui-secondary">Ent. {{ pesos(row.entidad) }}</span></template>
                <template #cell-parafiscales="{ row }"><strong>{{ pesos(row.parafiscales) }}</strong></template>
                <template v-for="(empleado, campo) in EMPLEADO" :key="campo" #[\`cell-\${campo}\`]="{ row }">{{ pesos(row[campo]) }}<span class="ui-secondary">Empl. {{ pesos(row[empleado]) }}</span></template>
                <template #detail-nombre="{ row }">{{ row.nombre }}<span class="ui-secondary">{{ basico(row) }}</span></template>
                <template #detail-resultado="{ row }">{{ pesos(row.resultado) }}<span class="ui-secondary">Ent. {{ pesos(row.entidad) }}</span></template>
                <template v-for="(nombre, campo) in editables" :key="campo" #[\`detail-\${campo}\`]="{ row }">
                    <ui-money-input v-if="editable" v-model="row.fila[campo]" :decimals="0" :aria-label="nombre + ' de ' + row.nombre_tercero + ', ' + row.nombre" />
                    <template v-else>{{ pesos(row[campo]) }}</template>
                    <span v-if="EMPLEADO[campo]" class="ui-secondary">Empl. {{ pesos(row[EMPLEADO[campo]]) }}</span>
                </template>
            </ui-table>
        </ui-panel>`,
};
