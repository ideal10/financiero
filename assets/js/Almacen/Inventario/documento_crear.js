/** Almacén > Inventario permanente > Entradas, Salidas y Traslados: Crear (docs/es/almacen/inventario.md). */
import { PagedLookup, alert, confirm, mountScreen, page, sumOf, useUnsavedChanges } from "../../stylebook/index.js";
import { CONTROLES, api, cantidad, opcion, urlDe } from "./comun.js";
import { VentanaLinea } from "./ventana_linea.js";

const { computed, reactive, ref } = Vue;
const { titulo, lado, tipos, bodegas, centros, dependencias, hoy } = page.screen;
const isEntrada = lado === "entrada";
const isTraslado = lado === "traslado";

const TERCEROS = {
    api,
    route: "terceros",
    read: ({ document: code, name }) => ({ code, name }),
    columns: [{ key: "code", label: "CC/NIT", fit: true }, { key: "name", label: "Nombre" }],
    title: "Buscar terceros",
    searchPlaceholder: "Documento o nombre",
};

const REGISTROS = {
    api,
    route: "registros",
    read: ({ rp, vigencia, detalle, tercero, tercero_nombre, saldo }) => ({ code: `${rp} de ${vigencia}`, name: detalle, rp, vigencia, saldo, tercero: tercero_nombre ? { code: tercero, name: tercero_nombre } : null }),
    columns: [{ key: "code", label: "RP", fit: true }, { key: "name", label: "Objeto" }, { key: "saldo", label: "Por entrar", format: "money", fit: true }],
    title: "Buscar registros presupuestales",
    searchPlaceholder: "Número u objeto",
};

/** Lo que se escribe de cada línea es de la bodega, el control y el tipo escogidos. */
const DE_LAS_LINEAS = { tipo: "el tipo de documento", control: "el control", bodega: "la bodega" };

mountScreen({
    components: { PagedLookup, VentanaLinea },
    setup() {
        const datos = reactive({
            tipo: tipos.length === 1 ? tipos[0].value : "", control: "contable", fecha: hoy, bodega: bodegas.length === 1 ? bodegas[0].id : "", destino: "",
            tercero: null, rp: null, dependencia: "", soporte: "", descripcion: "",
        });
        const lineas = ref([]);
        const cambios = reactive(useUnsavedChanges(() => [datos, lineas.value]));
        const isVentana = ref(false);
        const abierta = ref(null);
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        const rechazos = ref(0);
        /** Distingue las líneas: un artículo puede ir en varias. */
        let consecutivo = 0;

        cambios.markSaved();

        const tipo = computed(() => tipos.find(({ value }) => value === datos.tipo) ?? null);
        const isContable = computed(() => Boolean(tipo.value?.comprobante) && datos.control === "contable");

        const errores = computed(() => {
            if (!isRevisado.value) {
                return {};
            }
            return {
                tipo: tipo.value ? "" : "Escoja el tipo de documento",
                fecha: datos.fecha ? "" : "Escriba la fecha",
                bodega: datos.bodega ? "" : "Escoja la bodega",
                destino: isTraslado && (!datos.destino || String(datos.destino) === String(datos.bodega)) ? "Escoja una bodega distinta de la de origen" : "",
                tercero: tipo.value?.tercero && !datos.tercero ? "Escoja el tercero" : "",
                dependencia: tipo.value?.dependencia && !datos.dependencia ? "Escoja la dependencia" : "",
                soporte: tipo.value?.soporte && !datos.soporte.trim() ? "Escriba el contrato, la factura o el acta" : "",
                descripcion: datos.descripcion.trim() ? "" : "Escriba la descripción",
            };
        });

        /** Cambia un dato del que dependen las líneas, y las quita si el usuario acepta. */
        async function cambiar(campo, valor) {
            if (lineas.value.length && !await confirm({ title: `¿Cambiar ${DE_LAS_LINEAS[campo]}?`, message: "Se quitarán los artículos que ya agregó.", tone: "danger", confirmText: "Cambiar y quitar los artículos" })) {
                // Vuelve a dibujar el campo, que ya muestra lo que no se aceptó.
                rechazos.value++;
                return;
            }
            lineas.value = [];
            datos[campo] = valor;
        }

        function abrir(linea) {
            if (!tipo.value || !datos.bodega) {
                alert({ title: "Escoja primero el tipo de documento y la bodega.", tone: "warning" });
                return;
            }
            abierta.value = linea;
            isVentana.value = true;
        }

        function aplicar(linea) {
            const indice = abierta.value ? lineas.value.findIndex(({ id }) => id === abierta.value.id) : -1;
            if (indice < 0) {
                lineas.value.push({ ...linea, id: ++consecutivo });
            } else {
                lineas.value.splice(indice, 1, linea);
            }
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            const falta = Object.values(errores.value).find((error) => error !== "") ?? (lineas.value.length ? "" : "Agregue al menos un artículo.");
            if (falta) {
                alert({ title: "No se puede guardar todavía", message: falta, tone: "warning" });
                return;
            }
            const message = `Se moverá el Kardex${isContable.value ? " y se hará el comprobante contable" : ""}. Un documento guardado no se edita: se reversa.`;
            if (!await confirm({ title: `¿Guardar ${tipo.value.label.toLowerCase()}?`, message, confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("guardar", {
                ...datos,
                tercero: datos.tercero?.code ?? "",
                rp: datos.rp?.rp ?? "",
                rp_vigencia: datos.rp?.vigencia ?? "",
                lineas: JSON.stringify(lineas.value.map((linea) => ({
                    articulo: linea.articulo.id, cantidad: linea.cantidad, costo: linea.costo, referencia: linea.referencia, capa: linea.capa,
                    centro: isContable.value ? linea.centro : "", cuenta: isContable.value ? linea.cuenta?.code : "",
                }))),
            });
            if (!respuesta.status) {
                isOcupado.value = false;
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: "Documento guardado", message: respuesta.msg, tone: "success" });
            cambios.leaveTo(urlDe(`ver/${respuesta.id}`));
        }

        return {
            titulo, lado, hoy, isEntrada, isTraslado, datos, lineas, cambios, tipo, isContable, isVentana, abierta, errores, rechazos, cambiar, abrir, aplicar, guardar, cantidad, CONTROLES, REGISTROS, TERCEROS,
            TIPOS: tipos,
            BODEGAS: bodegas.map(opcion),
            CENTROS: centros.map(opcion),
            DEPENDENCIAS: dependencias.map(({ codigo, nombre }) => ({ value: codigo, label: nombre })),
            /** El RP ya dice a quién se le compró. */
            escogerRp(registro) {
                datos.rp = registro;
                datos.tercero = registro?.tercero ?? datos.tercero;
            },
            quitar: ({ id }) => { lineas.value = lineas.value.filter((linea) => linea.id !== id); },
            /** 1510 es de lo que se vende o se entrega gratis; no impide guardar. */
            paraDistribuir: computed(() => (isContable.value && datos.tipo === "consumo" ? lineas.value.filter(({ articulo }) => articulo.para_distribuir).map(({ articulo }) => articulo.name).join(", ") : "")),
            columnas: computed(() => [
                { key: "articulo", label: "Artículo" },
                { key: "referencia", label: "Serie o lote", fit: true },
                ...(isContable.value ? [{ key: "centro", label: "Centro de costo", fit: true }, { key: "cuenta", label: "Contrapartida" }] : []),
                { key: "cantidad", label: "Cantidad", align: "right", fit: true, format: cantidad },
                ...(isEntrada ? [{ key: "costo", label: "Valor total", format: "money", fit: true }] : []),
            ]),
            totales: computed(() => (isEntrada ? { costo: sumOf(lineas.value.map(({ costo: value }) => ({ value }))) } : null)),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page icon="box" :title="titulo" :dirty="cambios.isDirty" :note="isEntrada ? 'Escriba lo que llega y su valor total. El Kardex se mueve al guardar.' : 'Escriba lo que sale: el costo lo calcula el sistema con el método del grupo. El Kardex se mueve al guardar.'">
                <ui-panel title="Datos del documento">
                    <ui-form-grid>
                        <ui-select v-if="!isTraslado" :key="'tipo' + rechazos" label="Tipo de documento" required placeholder="Seleccione" :options="TIPOS" :error="errores.tipo" :model-value="datos.tipo" @update:model-value="cambiar('tipo', $event)" />
                        <ui-date-input v-model="datos.fecha" label="Fecha" required quick :max="hoy" :error="errores.fecha" />
                        <ui-segmented label="Control" :options="CONTROLES" :model-value="datos.control" @update:model-value="cambiar('control', $event)" />
                        <ui-select :key="'bodega' + rechazos" :label="isTraslado ? 'Bodega de origen' : 'Bodega'" required placeholder="Seleccione" :options="BODEGAS" :error="errores.bodega" :model-value="datos.bodega" @update:model-value="cambiar('bodega', $event)" />
                        <ui-select v-if="isTraslado" v-model="datos.destino" label="Bodega de destino" required placeholder="Seleccione" :options="BODEGAS" :error="errores.destino" />
                        <paged-lookup v-if="tipo?.rp" v-bind="REGISTROS" label="Registro presupuestal" placeholder="Clic para buscar el RP" :model-value="datos.rp" @update:model-value="escogerRp" />
                        <paged-lookup v-if="tipo?.tercero" v-bind="TERCEROS" v-model="datos.tercero" label="Tercero" required placeholder="Clic para buscar el tercero" :error="errores.tercero" />
                        <ui-combobox v-if="tipo?.dependencia" label="Dependencia" required placeholder="Seleccione" :options="DEPENDENCIAS" :error="errores.dependencia" :model-value="datos.dependencia" @update:model-value="datos.dependencia = $event ?? ''" />
                        <ui-input v-model="datos.soporte" label="Soporte" maxlength="100" autocomplete="off" placeholder="Contrato, factura o acta" :required="Boolean(tipo?.soporte)" :error="errores.soporte" />
                        <ui-textarea v-model="datos.descripcion" class="ui-span-full" label="Descripción" required rows="2" :max="400" :error="errores.descripcion" />
                    </ui-form-grid>
                </ui-panel>
                <template #bottom>
                    <ui-alert v-if="paraDistribuir" tone="warning">Están en la cuenta 1510, de lo que se compra para vender o entregar gratis: {{ paraDistribuir }}. Si la entidad los compra para consumirlos, revise el concepto contable de su grupo. Puede guardar así.</ui-alert>
                    <ui-panel flush title="Artículos" :count="lineas.length">
                        <template #actions><ui-button icon="add" label="Agregar artículo" @click="abrir(null)" /></template>
                        <ui-table caption="Artículos" :columns="columnas" :rows="lineas" :totals="totales" openable open-text="Doble clic para cambiar la línea" removable remove-text="Quitar el artículo" empty="Agregue los artículos del documento." @open="abrir" @remove="quitar">
                            <template #cell-articulo="{ row }"><strong>{{ row.articulo.code }}</strong><span class="ui-secondary">{{ row.articulo.name }} ({{ row.articulo.unidad }})</span></template>
                            <template #cell-cuenta="{ row }">{{ row.cuenta?.code }}<span class="ui-secondary">{{ row.cuenta?.name }}</span></template>
                        </ui-table>
                    </ui-panel>
                </template>
            </ui-form-page>
            <ventana-linea v-if="tipo" v-model="isVentana" :linea="abierta" :documento="datos" :tipo="tipo" :lado="lado" :centros="CENTROS" @aplicar="aplicar" />
        </app-frame>`,
});
