/** <graficas-reporte :graficas :contratistas>: lo contratado por tipo, modalidad y contratista, y los contratos de cada mes. */
import { pesos, pesosCortos } from "../comun/contratos.js";
import { GraficaBarras } from "../comun/graficas.js";

const { computed } = Vue;

const contar = (cuantos) => `${cuantos} ${cuantos === 1 ? "contrato" : "contratos"}`;
const barras = (filas) => filas.map(({ nombre, cantidad, valor }) => ({ clave: nombre, nombre, valor, nota: contar(cantidad) }));

export const GraficasReporte = {
    components: { GraficaBarras },
    props: { graficas: { type: Object, required: true }, contratistas: { type: Array, required: true } },
    setup: (props) => ({
        pesos, pesosCortos, contar, entero: String,
        tipos: computed(() => barras(props.graficas.tipos)),
        modalidades: computed(() => barras(props.graficas.modalidades)),
        mayores: computed(() => props.contratistas.map(({ documento, contratista, contratos, total }) => ({ clave: documento, nombre: contratista || documento, valor: total, nota: contar(contratos) }))),
        meses: (campo) => props.graficas.meses.map((mes) => ({ clave: mes.mes, nombre: mes.mes, valor: mes[campo] })),
    }),
    template: `
        <ui-panels>
            <div class="ui-page__column">
                <grafica-barras titulo="Valor por tipo de contrato" :datos="tipos" categoria="Tipo" :formato="pesos" :corto="pesosCortos" />
                <grafica-barras titulo="Valor por contratista" descripcion="Los diez con mayor valor; todos, en la tabla" :datos="mayores" categoria="Contratista" :formato="pesos" :corto="pesosCortos" />
            </div>
            <div class="ui-page__column">
                <grafica-barras titulo="Valor por modalidad de selección" :datos="modalidades" categoria="Modalidad" :formato="pesos" :corto="pesosCortos" />
                <grafica-barras titulo="Contratos que inician cada mes" :datos="meses('inician')" vertical categoria="Mes" medida="Contratos" :formato="contar" :corto="entero" />
                <grafica-barras titulo="Contratos que terminan cada mes" :datos="meses('terminan')" vertical categoria="Mes" medida="Contratos" :formato="contar" :corto="entero" />
            </div>
        </ui-panels>`,
};
