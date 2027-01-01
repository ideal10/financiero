/** Kardex > los cuatro reportes (docs/es/almacen/kardex.md). Cada uno tiene sus filtros y sus columnas. */
import { dateRange, formatDate, mountScreen, page, server } from "../../../stylebook/index.js";
import { bandera, cuantos, pedidos, useReporte } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { URL_KARDEX, cantidadDe, comoOpciones, deCatalogo, urlDocumento } from "./comun.js";

const { computed, onMounted, reactive } = Vue;

const { reporte: REPORTE, titulo, hoy } = page.screen;
const api = server(page.screen.base);
const isReporte = (...cuales) => cuales.includes(REPORTE);

const numero = (key, label) => ({ key, label, align: "right", fit: true, format: cantidadDe });
const dinero = (key, label) => ({ key, label, format: "money", fit: true });
const DOCUMENTO = [{ key: "fecha", label: "Fecha", format: "date", align: "center", fit: true }, { key: "documento", label: "Documento", nowrap: true }];
const ARTICULO = [{ key: "articulo", label: "Artículo" }, { key: "bodega", label: "Bodega" }];
const COLUMNAS = {
    existencias: [{ key: "codigo", label: "Código", align: "center", fit: true }, { key: "articulo", label: "Artículo", secondary: "categoria" }, { key: "bodega", label: "Bodega" }, { key: "metodo", label: "Método", fit: true }, { key: "flujo", label: "Flujo", nowrap: true, fit: true },
        { key: "unidad", label: "Unidad", align: "center", fit: true }, numero("cantidad", "Existencia"), dinero("unitario", "Costo unitario"), dinero("valor", "Valor")],
    kardex: [...DOCUMENTO, { key: "detalle", label: "Detalle" }, numero("entrada_cantidad", "Entra"), dinero("entrada_unitario", "Costo unitario"), dinero("entrada_valor", "Valor"), numero("salida_cantidad", "Sale"), dinero("salida_unitario", "Costo unitario"), dinero("salida_valor", "Valor"),
        numero("saldo_cantidad", "Saldo"), dinero("saldo_unitario", "Costo unitario"), dinero("saldo_valor", "Valor del saldo")],
    movimientos: [...DOCUMENTO, { key: "estado_nombre", label: "Estado", align: "center", nowrap: true, fit: true }, ...ARTICULO, { key: "flujo", label: "Flujo", nowrap: true, fit: true }, numero("cantidad", "Cantidad"), dinero("unitario", "Costo unitario"), dinero("valor", "Valor"), { key: "usuario", label: "Usuario", nowrap: true, fit: true }],
    correcciones: [...DOCUMENTO, { key: "original", label: "Corrige a", nowrap: true }, ...ARTICULO, numero("movido", "Cantidad original"), numero("cantidad", "Corregida"), numero("pendiente", "Sin corregir"), dinero("valor", "Valor"), { key: "motivo", label: "Motivo" }, { key: "usuario", label: "Usuario", nowrap: true, fit: true }],
}[REPORTE];

const opciones = (lista) => lista.map(deCatalogo).map(({ value, label }) => ({ value: String(value), label }));

mountScreen({
    setup() {
        const filtros = reactive({
            desde: isReporte("existencias") ? "" : pedidos.get("desde") ?? `${hoy.slice(0, 4)}-01-01`, hasta: pedidos.get("hasta") ?? hoy, articulo: pedidos.get("articulo") ?? "", categoria: pedidos.get("categoria") ?? "", bodega: pedidos.get("bodega") ?? "",
            flujo: pedidos.get("flujo") ?? (isReporte("kardex") ? "contable" : ""), tipo: pedidos.get("tipo") ?? "", estado: pedidos.get("estado") ?? "", texto: pedidos.get("texto") ?? "", con_ceros: pedidos.get("con_ceros") === "1",
        });
        const tabla = useReporte(api, {
            ruta: REPORTE, base: `${URL_KARDEX}/reportes`,
            leerFiltros: () => ({ ...filtros, con_ceros: bandera(filtros.con_ceros) }),
            leer: ({ filas: lineas, totales }) => ({ lineas, totales }),
            notas: {
                inicial: isReporte("kardex") ? "Escoja el artículo y la bodega, y pulse Generar." : "Escoja los filtros y pulse Generar.",
                generado: () => (isReporte("existencias") ? "Doble clic en una fila para ver su kardex." : "Doble clic en una fila para abrir el documento."),
            },
            formatos: ["pdf", "excel"],
        });
        onMounted(() => {
            if (!isReporte("kardex") || (filtros.articulo && filtros.bodega)) {
                tabla.generar();
            }
        });
        return {
            ...tabla, filtros, titulo, COLUMNAS, isReporte, urlDocumento,
            ARTICULOS: opciones(page.screen.articulos), BODEGAS: opciones(page.screen.bodegas), CATEGORIAS: opciones(page.screen.categorias), TIPOS: opciones(page.screen.tipos), FLUJOS: comoOpciones(page.screen.flujos), ESTADOS: comoOpciones(page.screen.estados),
            abrir(fila) {
                if (isReporte("existencias")) {
                    window.open(`${URL_KARDEX}/reportes/kardex?${new URLSearchParams({ articulo: fila.articulo_id, bodega: fila.bodega_id, flujo: fila.flujo_valor, desde: `${hoy.slice(0, 4)}-01-01`, hasta: tabla.reporte.value.filtros.hasta })}`, "_blank");
                } else if (fila.documento_id) {
                    window.open(urlDocumento(fila.documento_id), "_blank");
                }
            },
            resultado: computed(() => {
                const generado = tabla.reporte.value;
                if (generado === null) {
                    return titulo;
                }
                const { lineas, filtros: { desde, hasta } } = generado;
                return isReporte("existencias") ? `${cuantos(lineas.length, "existencia", "existencias")} al ${formatDate(hasta)}` : `${cuantos(lineas.length - (isReporte("kardex") ? 1 : 0), "movimiento", "movimientos")} ${dateRange(desde, hasta)}`;
            }),
            vacio: computed(() => (tabla.reporte.value ? "No hay nada con esos filtros." : "Genere el reporte para verlo.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="chart" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <ui-date-input v-if="isReporte('existencias')" v-model="filtros.hasta" label="Fecha de corte" required />
                        <period-field v-else class="ui-span-2" v-model:from="filtros.desde" v-model:to="filtros.hasta" required />
                        <ui-combobox label="Artículo" :class="{ 'ui-span-2': isReporte('kardex') }" :required="isReporte('kardex')" clearable :placeholder="isReporte('kardex') ? 'Escoja el artículo' : 'Todos'" :options="ARTICULOS" :model-value="filtros.articulo" @update:model-value="filtros.articulo = $event ?? ''" />
                        <ui-combobox label="Bodega" :required="isReporte('kardex')" clearable :placeholder="isReporte('kardex') ? 'Escoja la bodega' : 'Todas'" :options="BODEGAS" :model-value="filtros.bodega" @update:model-value="filtros.bodega = $event ?? ''" />
                        <ui-select v-model="filtros.flujo" label="Flujo" :placeholder="isReporte('kardex') ? '' : 'Todos'" :options="FLUJOS" />
                        <ui-combobox v-if="!isReporte('kardex')" label="Categoría" clearable placeholder="Todas" :options="CATEGORIAS" :model-value="filtros.categoria" @update:model-value="filtros.categoria = $event ?? ''" />
                        <ui-combobox v-if="!isReporte('kardex')" :label="isReporte('existencias') ? 'Con movimientos de' : isReporte('correcciones') ? 'Tipo corregido' : 'Tipo'" clearable placeholder="Todos" :options="TIPOS" :model-value="filtros.tipo" @update:model-value="filtros.tipo = $event ?? ''" />
                        <ui-select v-if="isReporte('movimientos')" v-model="filtros.estado" label="Estado" placeholder="Todos" :options="ESTADOS" />
                        <ui-input v-if="isReporte('movimientos', 'correcciones')" v-model="filtros.texto" label="Buscar" type="search" placeholder="Documento, motivo o usuario" />
                        <ui-switch v-if="isReporte('existencias')" v-model="filtros.con_ceros" label="Incluir lo agotado" />
                        <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                    </ui-form-grid>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ resultado }}</h2></div>
                <ui-table fill :caption="titulo" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" openable @open="abrir" @end="mostrarMas">
                    <template #cell-estado_nombre="{ row }"><ui-status :tone="row.estado_tono" :label="row.estado_nombre" /></template>
                </ui-table>
            </div>
        </app-frame>`,
});
