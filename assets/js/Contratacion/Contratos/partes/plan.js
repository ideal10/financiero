/** <panel-plan :contrato>: a qué proyectos, indicadores y metas del plan de desarrollo va el contrato. */
import { pesos, pesosCortos } from "../../comun/contratos.js";
import { GraficaBarras } from "../../comun/graficas.js";

export const PanelPlan = {
    components: { GraficaBarras },
    props: { contrato: { type: Object, required: true } },
    setup: () => ({
        pesos, pesosCortos,
        METAS: [{ key: "codigo", label: "Meta", fit: true, nowrap: true }, { key: "nombre", label: "Nombre" }, { key: "programado", label: "Programado en el año", format: "number" }, { key: "certificado", label: "Certificado", format: "number" }, { key: "avance", label: "Avance registrado", format: "number" }, { key: "cuatrienio", label: "Meta del cuatrienio", format: "number" }],
        datosDe: (aporte) => [
            { label: "Plan de desarrollo", value: aporte.plan }, { label: "Línea estratégica", value: aporte.lineas.join("; ") }, { label: "Sector", value: aporte.sector }, { label: "Programa", value: aporte.programa },
            { label: "Producto", value: aporte.producto }, { label: "Indicador", value: `${aporte.indicador} - ${aporte.nombreIndicador}` },
            { label: "Fuentes", value: Object.entries(aporte.fuentes).map(([codigo, nombre]) => `${codigo} - ${nombre}`).join("; "), wide: true },
        ],
    }),
    computed: {
        barras() {
            const proyectos = new Map();
            this.contrato.aportes.forEach(({ bpin, proyecto, compromiso, cdp }) => {
                const barra = proyectos.get(bpin) ?? { clave: bpin, nombre: `${bpin} ${proyecto}`, valor: 0 };
                barra.valor += compromiso || cdp;
                proyectos.set(bpin, barra);
            });
            return [...proyectos.values()].sort((uno, otro) => otro.valor - uno.valor);
        },
    },
    template: `
        <div class="ui-page__column">
            <ui-panel v-if="!contrato.aportes.length"><ui-empty icon="map" title="No afecta el plan de desarrollo" text="Su CDP no tiene proyecto ni indicador: es un gasto de funcionamiento." /></ui-panel>
            <grafica-barras v-if="barras.length > 1" titulo="Cuánto va a cada proyecto" :datos="barras" categoria="Proyecto" :formato="pesos" :corto="pesosCortos" />
            <ui-panel v-for="aporte in contrato.aportes" :key="aporte.bpin + aporte.indicador" :title="aporte.bpin + ' - ' + aporte.proyecto" icon="map">
                <template v-if="aporte.enlace" #actions><ui-button size="sm" variant="ghost" icon="external" :href="aporte.enlace.url" target="_blank">{{ aporte.enlace.texto }}</ui-button></template>
                <ui-details :items="datosDe(aporte)" />
                <div class="ui-stats"><ui-stat label="CDP" :value="aporte.cdp" format="money" /><ui-stat label="Comprometido" :value="aporte.compromiso" format="money" /><ui-stat label="Ejecutado" :value="aporte.obligacion" format="money" /><ui-stat label="Pagado" :value="aporte.pago" format="money" /></div>
                <ui-table :columns="METAS" :rows="aporte.metas" row-key="codigo" empty="El proyecto no tiene una meta con este indicador en el banco de proyectos." />
            </ui-panel>
        </div>`,
};
