/** <formulario-pago>: lo que recibe cada persona, con sus aportes y descuentos, en Crear y en Ver. */
import { formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { mesTexto, sumar } from "../Preliquidacion/preliquidacion.js";
import { APORTES, RETROACTIVO, TIPOS, descuentosDe, netoDe } from "./pago.js";

/** Sin centavos: los pagos y los aportes son en pesos. */
const valor = (key, label, mas = {}) => ({ key, label, format: "money", decimals: 0, nowrap: true, fit: true, ...mas });
const COLUMNAS = [
    { key: "nombre", label: "Persona y pagos", width: "17rem" },
    valor("total", "Valor e IBC", { title: "Lo que se paga y, debajo, el ingreso base de cotización" }),
    ...Object.entries({ ...APORTES, valor_fondo: "FSP" }).map(([key, label]) => valor(key, label, { fit: false, width: "7rem", title: APORTES[key] })),
    valor("valor_retencion", "Retención"),
    valor("valor_descuento", "Otros desc.", { title: "Otros descuentos" }),
    valor("neto", "Neto a pagar", { title: "Lo que recibe y, debajo, el total de sus descuentos" }),
];
const COLUMNAS_DESCUENTOS = [
    { key: "nombre", label: "Persona", secondary: "documento" },
    { key: "descripcion", label: "Descuento" },
    valor("valor", "Valor"),
];
const COLUMNAS_APORTES = [{ key: "nombre", label: "Aporte" }, valor("valor", "Valor")];
const NORMAS = [["base_cotizacion", "Base de cotización"], ["salud", "Salud"], ["pension", "Pensión"], ["base_fondo", "Fondo de solidaridad"], ["redondeo_aportes", "Redondeo"]];

export const FormularioPago = {
    components: { BotonNorma },
    props: {
        /** usePago(). */
        pago: { type: Object, required: true },
        errores: { type: Object, default: () => ({}) },
        /** Se pueden escribir los aportes. */
        editable: { type: Boolean, default: false },
        /** En Ver, lo que ya no se cambia. */
        guardado: { type: Object, default: null },
    },
    data: () => ({ vista: "personas", APORTES, TIPOS, COLUMNAS, COLUMNAS_DESCUENTOS, COLUMNAS_APORTES }),
    computed: {
        form() {
            return this.pago.form;
        },
        esRetroactivo() {
            return this.form.tipo === RETROACTIVO;
        },
        preliquidaciones() {
            return (this.pago.opciones.preliquidaciones[this.form.tipo] ?? []).map(({ id, mes, descripcion }) => ({ value: id, label: `${id} - ${mesTexto(mes)} - ${descripcion}` }));
        },
        fijos() {
            const { preliquidacion, mes, descripcion, solicitud, planilla } = this.guardado;
            return [
                { label: "Tipo de pago", value: this.esRetroactivo ? "Retroactivo" : "Nómina" },
                { label: "Mes que se paga", value: mesTexto(mes) },
                { label: "Preliquidación", value: preliquidacion || "No se guardó" },
                { label: "Solicitud de CDP", value: solicitud ?? "No tiene" },
                { label: "Planilla", value: planilla ?? "No tiene" },
                { label: "Descripción", value: descripcion, wide: true },
            ];
        },
        normas() {
            return [...(this.esRetroactivo ? [["retroactivos", "Retroactivos"]] : []), ...NORMAS];
        },
        anio() {
            return (this.guardado?.mes ?? this.form.fecha).slice(0, 4);
        },
        descuentos() {
            return this.pago.calculado.descuentos.map((descuento, id) => ({ id, restado: true, ...descuento }));
        },
        aportes() {
            return this.pago.calculado.aportes.map((aporte, id) => ({ id, ...aporte }));
        },
        vistas() {
            return [
                { value: "personas", label: `Personas (${this.pago.personas.length})` },
                ...(this.esRetroactivo ? [] : [{ value: "descuentos", label: `Descuentos (${this.descuentos.length})` }]),
                ...(this.aportes.length ? [{ value: "aportes", label: "Aportes de la entidad" }] : []),
            ];
        },
        resumen() {
            const { total, valor_ibc: ibc, descuentos, neto } = this.pago.totales;
            return [
                { label: "Personas", value: this.pago.personas.length },
                { label: "Valor", value: total, format: "money" },
                { label: "IBC", value: ibc, format: "money" },
                { label: "Total descuentos", value: descuentos, format: "money" },
                { label: "Neto a pagar", value: neto, format: "money" },
            ];
        },
        enNegativo() {
            return this.pago.personas.filter(({ neto }) => neto < 0).map(({ nombre }) => nombre);
        },
        totales() {
            return this.pago.personas.length ? { nombre: "Total", ...this.pago.totales } : null;
        },
        vacia() {
            if (this.pago.rechazo) {
                return "No se pudo calcular.";
            }
            return this.form.preliquidacion ? "No tiene pagos." : "Escoja la preliquidación para ver sus pagos.";
        },
    },
    watch: {
        "form.preliquidacion"() {
            this.vista = "personas";
        },
    },
    methods: {
        sumar,
        pesos: (valor) => formatMoney(valor, 0),
        lineas: ({ filas }) => filas.map((fila) => ({ ...fila, fila, descuentos: descuentosDe(fila), neto: netoDe(fila) })),
        basico: ({ salario, salario_anterior: anterior, dias }) => `Básico ${formatMoney(salario, 0)}${anterior ? `, antes ${formatMoney(anterior, 0)}` : ""} · ${dias} ${dias === 1 ? "día" : "días"}`,
    },
    template: `
        <ui-panel title="Datos">
            <ui-details v-if="guardado" :items="fijos" />
            <ui-form-grid v-else>
                <ui-segmented v-model="form.tipo" class="ui-span-3" label="Tipo de pago" :options="TIPOS" />
                <ui-combobox v-model="form.preliquidacion" class="ui-span-2" label="Preliquidación" required :placeholder="esRetroactivo ? 'Escoja una ya pagada' : 'Escoja una sin pagar'" :options="preliquidaciones" :error="errores.preliquidacion" />
                <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
            </ui-form-grid>
            <ui-alert v-if="!guardado && esRetroactivo" tone="info">Paga lo que falta por el aumento del año, con el salario del cargo que la persona tenía ese mes.</ui-alert>
        </ui-panel>
        <ui-panel title="Pagos" :description="editable ? 'La salud, la pensión y el fondo se pueden corregir. Lo que se escriba queda en la auditoría.' : ''">
            <template #actions><boton-norma v-for="[concepto, etiqueta] in normas" :key="concepto" :norma="pago.opciones.normas[concepto]" :vigencia="anio" :etiqueta="etiqueta" /></template>
            <ui-alert v-if="pago.rechazo" :tone="esRetroactivo ? 'info' : 'danger'" title="No hay qué pagar">{{ pago.rechazo }}</ui-alert>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
            <ui-alert v-if="pago.calculado.avisos.length" tone="warning" title="Revise que no se paguen dos veces">
                <div v-for="aviso in pago.calculado.avisos" :key="aviso">{{ aviso }}</div>
            </ui-alert>
            <ui-alert v-if="enNegativo.length" tone="warning" title="Los descuentos son mayores que el pago">{{ enNegativo.join(", ") }}</ui-alert>
            <ui-alert v-if="pago.calculado.sin_descontar" tone="info">Hay {{ pago.calculado.sin_descontar === 1 ? "1 descuento" : pago.calculado.sin_descontar + " descuentos" }} de este mes que no se {{ pago.calculado.sin_descontar === 1 ? "resta" : "restan" }} aquí, porque esta nómina no tiene el pago del que se descuentan.</ui-alert>
            <template v-if="pago.personas.length">
                <ui-details :items="resumen" />
                <ui-segmented v-if="vistas.length > 1" v-model="vista" :options="vistas" aria-label="Qué ver" />
            </template>
            <ui-table v-if="vista === 'personas'" caption="Pagos de cada persona" :columns="COLUMNAS" :rows="pago.personas" :details="lineas" :totals="totales" :loading="pago.isCalculando" :empty="vacia">
                <template #cell-nombre="{ row }"><strong>{{ row.nombre }}</strong><span class="ui-secondary">{{ row.documento }}</span></template>
                <template #cell-total="{ row }">{{ pesos(row.total) }}<span class="ui-secondary">IBC {{ pesos(row.valor_ibc) }}</span></template>
                <template #cell-neto="{ row }"><strong>{{ pesos(row.neto) }}</strong><span class="ui-secondary">Desc. {{ pesos(row.descuentos) }}</span></template>
                <template #detail-total="{ row }">{{ pesos(row.total) }}<span class="ui-secondary">IBC {{ pesos(row.valor_ibc) }}</span></template>
                <template #detail-neto="{ row }">{{ pesos(row.neto) }}<span class="ui-secondary">Desc. {{ pesos(row.descuentos) }}</span></template>
                <template #detail-nombre="{ row }">{{ row.nombre }}<span class="ui-secondary">{{ basico(row) }}<template v-if="!row.suma"> · Ya se pagaron: solo cotizan</template></span></template>
                <template v-for="(nombre, campo) in APORTES" :key="campo" #[\`detail-\${campo}\`]="{ row }">
                    <ui-money-input v-if="editable && row.suma" v-model="row.fila[campo]" :decimals="0" :aria-label="nombre + ' de ' + row.nombre_tercero + ', ' + row.nombre" />
                    <template v-else>{{ pesos(row[campo]) }}</template>
                </template>
            </ui-table>
            <ui-table v-else-if="vista === 'descuentos'" caption="Descuentos" :columns="COLUMNAS_DESCUENTOS" :rows="descuentos" :totals="descuentos.length ? { nombre: 'Total', valor: sumar(descuentos.filter(({ restado }) => restado), ({ valor }) => valor) } : null" empty="Nadie tiene descuentos en este pago.">
                <template #cell-descripcion="{ row }">{{ row.descripcion }} <ui-badge v-if="!row.restado" tone="warning" label="Se guardó, pero no se le restó" /></template>
            </ui-table>
            <ui-table v-else caption="Aportes de la entidad" :columns="COLUMNAS_APORTES" :rows="aportes" :totals="{ nombre: 'Total', valor: sumar(aportes, ({ valor }) => valor) }" />
        </ui-panel>`,
};
