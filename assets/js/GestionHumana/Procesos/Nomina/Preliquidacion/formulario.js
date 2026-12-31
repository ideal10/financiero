/** <formulario-preliquidacion>: los datos y los pagos, en Crear y en Ver. */
import { confirm, formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { TIPOS_HORA, esOtroValor, mesTexto, sumar, totalSueldo } from "./preliquidacion.js";
import { VentanaAgregar, VentanaAportes } from "./ventanas.js";

const COLUMNA_APORTES = { key: "aportes", label: "Aportes", align: "center", fit: true };
const COLUMNAS = {
    sueldos: [
        { key: "nombre", label: "Persona" },
        { key: "nombreCargo", label: "Cargo y salario" },
        { key: "dias", label: "Días", align: "center", width: "8rem" },
        { key: "laborados", label: "Trabajados", align: "center", fit: true },
        { key: "sueldo", label: "Sueldo", format: "money", nowrap: true, fit: true },
        { key: "auxilios", label: "Auxilios", align: "center", fit: true },
        { key: "alimentacion", label: "Alimentación", format: "money", nowrap: true, fit: true },
        { key: "transporte", label: "Transporte", format: "money", nowrap: true, fit: true },
        COLUMNA_APORTES,
    ],
    horas: [
        { key: "nombre", label: "Persona" },
        ...TIPOS_HORA.map(({ value, label }) => ({ key: value, label, align: "center", width: "8rem" })),
        { key: "total", label: "Total", format: "money", nowrap: true, fit: true },
        COLUMNA_APORTES,
    ],
    pagos: [
        { key: "nombreVariable", label: "Pago" },
        { key: "nombre", label: "Persona" },
        { key: "dias", label: "Días", align: "center", width: "8rem" },
        { key: "valor", label: "Valor", format: "money", nowrap: true, width: "11rem" },
        { key: "cuenta", label: "De dónde sale" },
        COLUMNA_APORTES,
    ],
};
const PAGO = { sueldos: "Sueldo", horas: "Horas extras" };

export const FormularioPreliquidacion = {
    components: { BotonNorma, VentanaAgregar, VentanaAportes },
    props: {
        /** usePreliquidacion(). */
        preliquidacion: { type: Object, required: true },
        errores: { type: Object, default: () => ({}) },
        editable: { type: Boolean, default: false },
    },
    data: () => ({ pestana: "sueldos", isAgregando: false, conAportes: null, COLUMNAS, TIPOS_HORA }),
    created() {
        this.alVolver = () => {
            if (this.editable && document.visibilityState === "visible") {
                this.preliquidacion.actualizar();
                this.preliquidacion.leerContratos();
            }
        };
        document.addEventListener("visibilitychange", this.alVolver);
    },
    unmounted() {
        document.removeEventListener("visibilitychange", this.alVolver);
    },
    computed: {
        form() {
            return this.preliquidacion.form;
        },
        pestanas() {
            const { sueldos, horas, pagos } = this.form;
            return [
                { key: "sueldos", label: `Sueldo y auxilios (${sueldos.length})`, icon: "money", error: Boolean(this.errores.sueldos) },
                { key: "horas", label: `Horas extras (${horas.length})`, icon: "history", error: Boolean(this.errores.horas) },
                { key: "pagos", label: `Otros pagos (${pagos.length})`, icon: "receipt", error: Boolean(this.errores.pagos) && (pagos.length > 0) },
            ];
        },
        fijos() {
            return [{ label: "Mes que se paga", value: mesTexto(this.form.mes) }, { label: "Fecha", value: this.form.fecha, format: "date" }, { label: "Descripción", value: this.form.descripcion, wide: true }];
        },
        resumen() {
            const { sueldos, horas, pagos } = this.form;
            return [
                { label: "Personas", value: new Set([...sueldos, ...horas, ...pagos].map(({ documento }) => documento)).size },
                { label: "Sueldo y auxilios", value: sumar(sueldos, totalSueldo), format: "money" },
                { label: "Horas extras", value: sumar(horas, ({ total }) => total ?? 0), format: "money" },
                { label: "Otros pagos", value: sumar(pagos, ({ valor }) => Number(valor) || 0), format: "money" },
                { label: "Total", value: this.preliquidacion.total, format: "money" },
            ];
        },
        totales() {
            const { sueldos, horas, pagos } = this.form;
            const suma = (filas, campo) => sumar(filas, (fila) => Number(fila[campo]) || 0);
            return {
                sueldos: sueldos.length ? { nombre: "Total", sueldo: suma(sueldos, "sueldo"), alimentacion: suma(sueldos, "alimentacion"), transporte: suma(sueldos, "transporte") } : null,
                horas: horas.length ? { nombre: "Total", total: suma(horas, "total") } : null,
                pagos: pagos.length ? { nombreVariable: "Total", valor: suma(pagos, "valor") } : null,
            };
        },
        /** Una por cada prestación agregada. */
        normasPagos() {
            const prestaciones = this.preliquidacion.normas?.prestaciones ?? {};
            return Object.fromEntries([...new Set(this.form.pagos.map(({ variable }) => variable))].filter((variable) => prestaciones[variable]).map((variable) => [variable, prestaciones[variable]]));
        },
        anio() {
            return this.form.mes.slice(0, 4);
        },
        /** El que se escogió en la ventana de aportes y los del mismo pago. */
        deAportes() {
            const { lista, fila } = this.conAportes ?? {};
            return !fila ? { fila: null, filas: [], pago: "" } : {
                fila,
                filas: lista === "pagos" ? this.form.pagos.filter(({ variable }) => variable === fila.variable) : this.form[lista],
                pago: PAGO[lista] ?? fila.nombreVariable,
            };
        },
    },
    methods: {
        esOtroValor, formatMoney,
        conMayuscula: (texto) => texto.charAt(0).toUpperCase() + texto.slice(1),
        novedades: ({ vacaciones = 0, incapacidad = 0 }) => [vacaciones && `${vacaciones} de vacaciones`, incapacidad && `${incapacidad} de incapacidad o licencia`].filter(Boolean).join(", "),
        cambioDias: ({ propuestos = null, dias }) => propuestos !== null && dias !== "" && Number(dias) !== propuestos,
        cargoHoras: ({ cargos = [] }) => cargos.map(({ code, name }) => ({ value: code, label: name })),
        valorHoras: ({ salario = 0 }, { factor }, horasMensuales) => (horasMensuales ? formatMoney(Math.round(salario / horasMensuales) * factor) : ""),
        verAportes(lista, fila) {
            this.conAportes = { lista, fila };
        },
        /** Una persona con dos cargos tiene dos renglones: se quita el que se escogió. */
        async quitar(lista, fila) {
            const pago = PAGO[lista] ?? fila.nombreVariable;
            if (await confirm({ title: `¿Quitar este pago?`, message: `${pago} de ${fila.nombre}.`, tone: "danger", confirmText: "Quitar" })) {
                this.form[lista] = this.form[lista].filter(({ id }) => id !== fila.id);
            }
        },
        abrirAgregar() {
            if (!this.preliquidacion.contratos.length && !this.preliquidacion.isLeyendoContratos) {
                this.preliquidacion.leerContratos();
            }
            this.isAgregando = true;
        },
    },
    template: `
        <ui-panel title="Datos">
            <ui-form-grid v-if="editable">
                <ui-input v-model="form.mes" type="month" label="Mes que se paga" required :error="errores.mes" />
                <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                <ui-input v-model="form.descripcion" class="ui-span-full" label="Descripción" required maxlength="200" :error="errores.descripcion" />
            </ui-form-grid>
            <ui-details v-else :items="fijos" />
        </ui-panel>
        <ui-panel title="Pagos">
            <template v-if="editable" #actions><ui-button variant="primary" size="sm" icon="add" label="Agregar pagos" :disabled="!form.mes" @click="abrirAgregar" /></template>
            <ui-details :items="resumen" />
            <ui-alert v-if="preliquidacion.rechazo && preliquidacion.rechazo.campo !== 'mes'" tone="danger" title="No se pudo calcular">{{ preliquidacion.rechazo.msg }}</ui-alert>
            <ui-alert v-for="campo in ['sueldos', 'horas', 'pagos'].filter((campo) => errores[campo])" :key="campo" tone="danger">{{ errores[campo] }}</ui-alert>
        </ui-panel>
        <ui-tabs v-model="pestana" label="Pagos de la preliquidación" :tabs="pestanas" lazy>
            <template #panel-sueldos>
                <ui-panel title="Sueldo y auxilios" description="Un renglón por cada cargo que la persona tuvo en el mes, con sus días y su salario.">
                    <template v-if="preliquidacion.normas" #actions><boton-norma v-for="(norma, clave) in preliquidacion.normas.sueldo" :key="clave" :norma="norma" :vigencia="anio" :etiqueta="norma.titulo" /></template>
                    <ui-table bare caption="Sueldo y auxilios" :columns="COLUMNAS.sueldos" :rows="form.sueldos" :totals="totales.sueldos" :removable="editable" empty="Nadie tiene sueldo en esta preliquidación." @remove="quitar('sueldos', $event)">
                        <template #cell-nombre="{ row }">
                            {{ row.nombre }}<span class="ui-secondary">{{ row.documento }} · Contrato {{ row.contrato }}</span>
                            <ui-badge v-for="aviso in row.avisos" :key="aviso" tone="warning" :label="conMayuscula(aviso)" />
                        </template>
                        <template #cell-nombreCargo="{ row }">{{ row.nombreCargo }}<span class="ui-secondary">{{ formatMoney(row.salario ?? 0) }}</span></template>
                        <template #cell-dias="{ row }">
                            <ui-input v-if="editable" v-model="row.dias" type="number" min="0" max="30" step="1" :aria-label="'Días de ' + row.nombre + ', ' + row.nombreCargo" />
                            <template v-else>{{ row.dias }}</template>
                            <ui-button v-if="editable && cambioDias(row)" size="sm" variant="ghost" :label="'Usar ' + row.propuestos" :aria-label="'Usar los ' + row.propuestos + ' días del contrato'" @click="row.dias = row.propuestos" />
                        </template>
                        <template #cell-laborados="{ row }">{{ row.laborados }}<span v-if="novedades(row)" class="ui-secondary">Menos {{ novedades(row) }}</span></template>
                        <template #cell-auxilios="{ row }">
                            <ui-checkbox v-if="editable" v-model="row.auxilios" :aria-label="'Pagar auxilios a ' + row.nombre" />
                            <template v-else>{{ row.auxilios ? "Sí" : "No" }}</template>
                        </template>
                        <template #cell-aportes="{ row }"><ui-button size="sm" :label="String((row.aportes ?? []).length)" :aria-label="'Aportes del sueldo de ' + row.nombre" @click="verAportes('sueldos', row)" /></template>
                    </ui-table>
                </ui-panel>
            </template>
            <template #panel-horas>
                <ui-panel title="Horas extras y recargos" :description="preliquidacion.horasMensuales ? 'El salario se divide entre ' + preliquidacion.horasMensuales + ' horas al mes.' : ''">
                    <template v-if="preliquidacion.normas" #actions><boton-norma v-for="(norma, clave) in preliquidacion.normas.horas" :key="clave" :norma="norma" :vigencia="anio" :etiqueta="norma.titulo" /></template>
                    <ui-table bare caption="Horas extras y recargos" :columns="COLUMNAS.horas" :rows="form.horas" :totals="totales.horas" :removable="editable" empty="Nadie tiene horas extras en esta preliquidación." @remove="quitar('horas', $event)">
                        <template #cell-nombre="{ row }">
                            {{ row.nombre }}<span class="ui-secondary">{{ row.documento }} · {{ formatMoney(row.salario ?? 0) }}</span>
                            <ui-select v-if="editable && cargoHoras(row).length" v-model="row.cargo" :options="cargoHoras(row)" label="Con el salario de" />
                        </template>
                        <template v-for="tipo in TIPOS_HORA" :key="tipo.value" #['cell-'+tipo.value]="{ row }">
                            <ui-input v-if="editable" v-model="row.horas[tipo.value]" type="number" min="0" step="1" :aria-label="tipo.label + ' de ' + row.nombre" />
                            <template v-else>{{ row.horas[tipo.value] }}</template>
                            <span class="ui-secondary">{{ valorHoras(row, tipo, preliquidacion.horasMensuales) }}</span>
                        </template>
                        <template #cell-aportes="{ row }"><ui-button size="sm" :label="String((row.aportes ?? []).length)" :aria-label="'Aportes de las horas de ' + row.nombre" @click="verAportes('horas', row)" /></template>
                    </ui-table>
                </ui-panel>
            </template>
            <template #panel-pagos>
                <ui-panel title="Otros pagos" description="Las prestaciones traen su valor calculado. Si se paga otro, hay que decir por qué.">
                    <template #actions><boton-norma v-for="(norma, clave) in normasPagos" :key="clave" :norma="norma" :vigencia="anio" :etiqueta="norma.titulo" /></template>
                    <ui-table bare caption="Otros pagos" :columns="COLUMNAS.pagos" :rows="form.pagos" :totals="totales.pagos" :removable="editable" empty="No hay otros pagos en esta preliquidación." @remove="quitar('pagos', $event)">
                        <template #cell-nombreVariable="{ row }">{{ row.nombreVariable }}<span class="ui-secondary">{{ row.variable }}</span></template>
                        <template #cell-nombre="{ row }">{{ row.nombre }}<span class="ui-secondary">{{ row.documento }} · Contrato {{ row.contrato }}</span></template>
                        <template #cell-dias="{ row }">
                            <ui-input v-if="editable" v-model="row.dias" type="number" min="0" max="366" step="1" :aria-label="'Días de ' + row.nombreVariable + ' de ' + row.nombre" />
                            <template v-else>{{ row.dias }}</template>
                        </template>
                        <template #cell-valor="{ row }">
                            <ui-money-input v-if="editable" v-model="row.valor" :aria-label="'Valor de ' + row.nombreVariable + ' de ' + row.nombre" />
                            <template v-else>{{ formatMoney(row.valor) }}</template>
                            <ui-button v-if="editable && esOtroValor(row)" size="sm" variant="ghost" label="Usar el calculado" @click="Object.assign(row, { valor: row.calculado, motivo: '' })" />
                        </template>
                        <template #cell-cuenta="{ row }">
                            <strong v-if="row.calculado !== null">Calculado: {{ formatMoney(row.calculado) }}</strong>
                            <span v-if="row.cuenta" class="ui-secondary">{{ row.cuenta }}</span>
                            <ui-alert v-if="row.aviso" tone="warning">{{ row.aviso }}</ui-alert>
                            <ui-input v-if="editable && esOtroValor(row)" v-model="row.motivo" label="Por qué se paga otro valor" required maxlength="250" />
                            <span v-else-if="row.motivo" class="ui-secondary">Motivo: {{ row.motivo }}</span>
                        </template>
                        <template #cell-aportes="{ row }"><ui-button size="sm" :label="String((row.aportes ?? []).length)" :aria-label="'Aportes de ' + row.nombreVariable + ' de ' + row.nombre" @click="verAportes('pagos', row)" /></template>
                    </ui-table>
                </ui-panel>
            </template>
        </ui-tabs>
        <ventana-agregar v-if="editable" v-model="isAgregando" :preliquidacion="preliquidacion" />
        <ventana-aportes :model-value="deAportes.fila" :filas="deAportes.filas" :pago="deAportes.pago" :editable="editable" @update:model-value="conAportes = null" />`,
};
