/**
 * Almacén > Inventario permanente > Kardex por artículo (docs/es/almacen/inventario.md).
 * Abierto con ?articulo=&bodega=&control=&fecha_inicial=&fecha_final=, como lo
 * hace Existencias, se genera de una vez.
 */
import { PagedLookup, alert, formatMoney, mountScreen, page } from "../../stylebook/index.js";
import { cuantos, pedidos, useReporte } from "../../Contabilidad/Reportes/comun/reporte.js";
import { CONTROLES, api, cantidad, opcion, urlDocumento } from "./comun.js";

const { computed, onMounted, reactive, ref } = Vue;
const { base, hoy, bodegas } = page.screen;

const COLUMNAS = [
    { key: "fecha", label: "Fecha", format: "date", nowrap: true, fit: true },
    { key: "documento", label: "Documento", secondary: "descripcion" },
    { key: "referencia", label: "Serie o lote", fit: true },
    { key: "unitario", label: "Costo unitario", format: "money", fit: true },
    { key: "entra_cantidad", label: "Entra", align: "right", fit: true, format: cantidad },
    { key: "entra_costo", label: "Valor que entra", format: "money", fit: true },
    { key: "sale_cantidad", label: "Sale", align: "right", fit: true, format: cantidad },
    { key: "sale_costo", label: "Valor que sale", format: "money", fit: true },
    { key: "saldo_cantidad", label: "Saldo", align: "right", fit: true, format: cantidad },
    { key: "saldo_unitario", label: "Unitario del saldo", format: "money", fit: true },
    { key: "saldo_costo", label: "Valor del saldo", format: "money", fit: true },
];

const ARTICULOS = {
    api,
    route: "articulos",
    read: ({ codigo, nombre, unidad, grupo }) => ({ code: codigo, name: nombre, unidad, grupo }),
    columns: [{ key: "code", label: "Código", fit: true }, { key: "name", label: "Nombre" }, { key: "grupo", label: "Grupo" }, { key: "unidad", label: "Unidad", fit: true }],
    title: "Artículos",
    searchPlaceholder: "Código o nombre",
};

mountScreen({
    components: { PagedLookup },
    setup() {
        const pedido = page.screen.articulo;
        const articulo = ref(pedido ? { code: pedido.codigo, name: pedido.nombre } : null);
        const filtros = reactive({
            bodega: pedidos.get("bodega") ?? (bodegas.length === 1 ? String(bodegas[0].id) : ""),
            control: pedidos.get("control") ?? "contable",
            fecha_inicial: pedidos.get("fecha_inicial") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha_final: pedidos.get("fecha_final") ?? hoy,
        });
        const { generar, ...tabla } = useReporte(api, {
            base: `${page.url}/${base}`,
            ruta: "buscar",
            leerFiltros: () => ({ articulo: articulo.value?.code ?? "", ...filtros, bodega: String(filtros.bodega) }),
            leer: ({ inicial, filas, totales }) => ({
                lineas: [{ id: 0, documento: "Saldo anterior", saldo_cantidad: inicial.cantidad, saldo_unitario: inicial.unitario, saldo_costo: inicial.costo }, ...filas],
                totales: { documento: "Total", ...totales },
                final: filas.length ? { cantidad: filas.at(-1).saldo_cantidad, costo: filas.at(-1).saldo_costo } : inicial,
                nombre: `${articulo.value.code} ${articulo.value.name}`,
            }),
            notas: {
                inicial: "Escoja el artículo, la bodega y el periodo, y pulse Generar.",
                generado: () => "Doble clic en un movimiento para abrir su documento.",
            },
            formatos: ["pdf", "excel"],
            rutaDe: (formato) => formato,
        });
        const { reporte } = tabla;

        function pedir() {
            if (articulo.value && filtros.bodega && filtros.fecha_inicial && filtros.fecha_final) {
                generar();
            } else {
                alert({ title: "Escoja el artículo, la bodega y el periodo.", tone: "warning" });
            }
        }

        onMounted(() => {
            if (articulo.value && filtros.bodega) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, ARTICULOS, CONTROLES, articulo, filtros, pedir,
            BODEGAS: bodegas.map((bodega) => ({ ...opcion(bodega), value: String(bodega.id) })),
            titulo: computed(() => (reporte.value ? `${cuantos(reporte.value.lineas.length - 1, "movimiento", "movimientos")} de ${reporte.value.nombre}` : "Movimientos")),
            saldo: computed(() => (reporte.value ? [{ label: "Existencia", value: cantidad(reporte.value.final.cantidad) }, { label: "Valor", value: formatMoney(reporte.value.final.costo), strong: true }] : [])),
            isInicial: ({ id }) => id === 0,
            abrir: ({ lado, documento_id: id }) => window.open(urlDocumento(lado, id), "_blank"),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Kardex por Artículo" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="pedir">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <paged-lookup v-bind="ARTICULOS" v-model="articulo" class="ui-span-2" label="Artículo" required placeholder="Clic para buscar el artículo" />
                        <ui-select v-model="filtros.bodega" label="Bodega" required placeholder="Seleccione" :options="BODEGAS" />
                        <ui-select v-model="filtros.control" label="Control" :options="CONTROLES" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" required />
                        <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                    </ui-form-grid>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-summary v-if="saldo.length" :items="saldo" />
                </div>
                <ui-table fill caption="Kardex por artículo" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :row-disabled="isInicial" empty="Genere el Kardex para ver los movimientos." openable open-text="Doble clic para abrir el documento" @open="abrir" @end="mostrarMas" />
            </div>
        </app-frame>`,
});
