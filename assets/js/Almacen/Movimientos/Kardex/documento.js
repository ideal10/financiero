/** Kardex > Documentos: Crear, Editar y Ver (docs/es/almacen/kardex.md). */
import { PagedLookup, alert, confirm, formatDate, mountScreen, page, round2, server, sumOf, useUnsavedChanges } from "../../../stylebook/index.js";
import { cantidadDe, comoOpciones, deCatalogo, urlDocumento } from "./comun.js";
import { VentanaCorreccion } from "./ventana_correccion.js";
import { VentanaLinea } from "./ventana_linea.js";

const { computed, reactive, ref, watch } = Vue;

/** El documento guardado; null al crear. */
const { documento, editable: isEditable, vecinos = {}, hoy, parametros, tipos } = page.screen;
const api = server(page.screen.base);

const NATURALEZAS = { entrada: "Entrada", salida: "Salida", traslado: "Traslado" };
const TERCEROS = {
    api, route: "terceros", read: ({ document: code, name }) => ({ code, name }),
    columns: [{ key: "code", label: "CC/NIT", fit: true }, { key: "name", label: "Nombre" }], title: "Buscar tercero", searchPlaceholder: "Documento o nombre",
};
const BODEGAS = page.screen.bodegas.map(deCatalogo);
const MOVIMIENTOS = [
    { key: "articulo", label: "Artículo" }, { key: "bodega", label: "Bodega", nowrap: true }, { key: "metodo", label: "Método", fit: true, format: (metodo) => (metodo === "promedio" ? "Promedio" : metodo.toUpperCase()) },
    { key: "cantidad", label: "Cantidad", align: "right", fit: true, format: cantidadDe }, { key: "unitario", label: "Costo unitario", format: "money", fit: true }, { key: "valor", label: "Valor", format: "money", fit: true },
    { key: "pendiente", label: "Sin revertir", align: "right", fit: true },
];
const RELACIONADOS = [
    { key: "nombre", label: "Documento", nowrap: true, fit: true }, { key: "fecha", label: "Fecha", format: "date", fit: true }, { key: "motivo", label: "Motivo" }, { key: "usuario", label: "Usuario", nowrap: true, fit: true },
    { key: "estado_nombre", label: "Estado", fit: true },
];

/** Una fecha con su hora, sin segundos. */
const momento = (valor) => valor && `${formatDate(valor.slice(0, 10))} ${valor.slice(11, 16)}`;

const pedida = new URLSearchParams(window.location.search).get("naturaleza");

mountScreen({
    components: { PagedLookup, VentanaCorreccion, VentanaLinea },
    setup() {
        const naturaleza = ref(documento?.naturaleza ?? (pedida in NATURALEZAS ? pedida : "entrada"));
        const datos = reactive({
            tipo: documento?.tipo_id ?? null, fecha: documento?.fecha ?? hoy, flujo: documento?.flujo ?? "contable", tercero: documento?.tercero ? { code: documento.tercero, name: documento.tercero_nombre } : null,
            soporte: documento?.soporte ?? "", soporte_fecha: documento?.soporte_fecha ?? "", observacion: documento?.observacion ?? "",
        });
        let consecutivo = 0;
        const lineas = ref((documento?.lineas ?? []).map((linea) => ({
            id: ++consecutivo, articulo: { id: linea.articulo_id, code: linea.codigo, name: linea.articulo, sigla: linea.sigla, decimales: linea.decimales }, bodega: linea.bodega_id, destino: linea.destino_id, cantidad: linea.cantidad,
            origen: linea.origen_id ? { id: linea.origen_id, code: linea.origen, name: linea.articulo, bodega: linea.bodega, pendiente: linea.cantidad } : null, unitario: linea.costo_unitario, impuesto: linea.impuesto, suma_impuesto: linea.suma_impuesto,
        })));
        const tipo = computed(() => tipos.find(({ id }) => id === datos.tipo) ?? null);
        const tiposDe = computed(() => tipos.filter((uno) => uno.naturaleza === naturaleza.value).map(({ id, nombre }) => ({ value: id, label: nombre })));
        const cambios = reactive(useUnsavedChanges(() => [datos, lineas.value]));
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        const isVentana = ref(false);
        const abierta = ref(null);
        const correccion = ref("");
        watch(naturaleza, () => { datos.tipo = tiposDe.value.length === 1 ? tiposDe.value[0].value : null; });
        if (!documento && tiposDe.value.length === 1) {
            datos.tipo = tiposDe.value[0].value;
        }
        cambios.markSaved();

        const isFijo = computed(() => documento !== null || lineas.value.length > 0);
        const errores = computed(() => (isRevisado.value ? {
            tipo: datos.tipo ? "" : "Escoja el tipo",
            fecha: !datos.fecha ? "Escriba la fecha" : datos.fecha > hoy ? "No puede ser futura" : "",
            tercero: tipo.value?.pide_tercero && !datos.tercero ? "Escoja el tercero" : "",
            soporte: tipo.value?.pide_soporte && !datos.soporte.trim() ? "Escriba el número del soporte" : "",
            soporte_fecha: tipo.value?.pide_soporte && !datos.soporte_fecha ? "Escriba la fecha del soporte" : "",
        } : {}));
        const costoDe = ({ cantidad, unitario, impuesto, suma_impuesto: suma }) => {
            const isSumado = parametros.impuesto === "sumar" || (parametros.impuesto === "linea" && suma);
            return round2((cantidad ?? 0) * (unitario ?? 0) * (isSumado ? 1 + (impuesto ?? 0) / 100 : 1));
        };
        const nombreBodega = (id) => BODEGAS.find(({ value }) => value === id)?.label ?? "—";

        function abrir(linea) {
            if (!tipo.value) {
                isRevisado.value = true;
                alert({ title: "Escoja primero el tipo de documento.", tone: "warning" });
                return;
            }
            abierta.value = linea;
            isVentana.value = true;
        }

        function aplicar(linea) {
            if (abierta.value) {
                lineas.value.splice(lineas.value.findIndex(({ id }) => id === abierta.value.id), 1, linea);
            } else {
                lineas.value.push({ ...linea, id: ++consecutivo });
            }
        }

        /** Envía y, si se hizo, abre el documento como quedó. */
        async function enviar(ruta, enviado) {
            isOcupado.value = true;
            const respuesta = await api.post(ruta, enviado);
            isOcupado.value = false;
            if (respuesta.aviso) {
                const aceptados = [...(enviado.aceptados ? enviado.aceptados.split(",") : []), respuesta.aviso];
                if (await confirm({ title: "Revise antes de seguir", message: `${respuesta.msg} ¿Confirmar de todas formas?`, tone: "warning", confirmText: "Confirmar de todas formas" })) {
                    await enviar(ruta, { ...enviado, aceptados: aceptados.join(",") });
                }
                return;
            }
            await alert(respuesta.status ? { title: "Listo", message: respuesta.msg, tone: "success" } : { title: "No se pudo completar", message: respuesta.msg, tone: "danger" });
            if (respuesta.status) {
                cambios.leaveTo(urlDocumento(respuesta.id ?? documento.id));
            }
        }

        async function guardar(isConfirmado) {
            isRevisado.value = true;
            const { tipo: sinTipo, fecha: sinFecha } = errores.value;
            const falta = (isConfirmado ? Object.values(errores.value).find((error) => error) : sinTipo || sinFecha) || (lineas.value.length ? "" : "Agregue al menos un artículo.");
            if (falta) {
                alert({ title: "No se puede guardar todavía", message: falta, tone: "warning" });
                return;
            }
            if (isConfirmado && !await confirm({ title: "¿Confirmar el documento?", message: "Mueve el kardex y ya no se puede cambiar: un error se corrige con una reversión o una anulación.", confirmText: "Confirmar" })) {
                return;
            }
            await enviar("guardar", {
                ...datos, id: documento?.id ?? "", tercero: datos.tercero?.code ?? "", llave: page.screen.llave, confirmar: Number(isConfirmado),
                lineas: JSON.stringify(lineas.value.map(({ articulo, origen, bodega, destino, cantidad, unitario, impuesto, suma_impuesto: suma }) => ({ articulo: articulo.id, origen: origen?.id, bodega, destino, cantidad, unitario, impuesto, suma_impuesto: suma ? 1 : 0 }))),
            });
        }

        async function irA(numero) {
            if (!await cambios.canDiscard()) {
                return;
            }
            const respuesta = await api.post("numero", { tipo: documento.tipo_id, numero });
            if (respuesta.status) {
                cambios.leaveTo(urlDocumento(respuesta.id));
            } else {
                alert({ title: respuesta.msg, tone: "warning" });
            }
        }

        const acciones = {
            save: () => guardar(false), confirm: () => guardar(true),
            reverse: () => { correccion.value = "revertir"; },
            void: () => { correccion.value = documento.estado === "borrador" ? "descartar" : "anular"; },
        };
        const enlaceDe = (otro) => otro && { texto: otro.nombre, href: urlDocumento(otro.id) };
        return {
            documento, isEditable, vecinos, hoy, NATURALEZAS: comoOpciones(NATURALEZAS), FLUJOS: [{ value: "contable", label: "Contable" }, { value: "no_contable", label: "No contable" }], TERCEROS, BODEGAS, MOVIMIENTOS, RELACIONADOS,
            separaFlujos: Boolean(Number(parametros.separa_flujos)), naturaleza, datos, lineas, tipo, tiposDe, cambios, isVentana, abierta, correccion, errores, isFijo, abrir, aplicar, enviar, irA, nombreBodega, cantidadDe, urlDocumento,
            quitar: (linea) => { lineas.value = lineas.value.filter(({ id }) => id !== linea.id); },
            hacer: (accion) => (isOcupado.value ? null : acciones[accion]()),
            titulo: `${documento ? (isEditable ? "Editar" : "Ver") : "Crear"} Documento del kardex`,
            estado: documento && { label: documento.estado_nombre, tone: documento.estado_tono },
            nota: {
                borrador: "Es un borrador: todavía no mueve el kardex. Se puede cambiar, confirmar o anular.",
                confirmado: documento?.accion === "normal" ? `Ya movió el kardex: no se cambia. Un error se corrige con ${documento.naturaleza === "traslado" ? "Anular" : "Revertir o Anular"}.` : "Es una corrección: no se revierte. Si hace falta, registre un documento nuevo.",
                anulado: "Anulado: solo se puede consultar.",
            }[documento?.estado] ?? "Guardar lo deja como borrador; Confirmar mueve el kardex. El número lo asigna el sistema.",
            ficha: documento ? [{ label: "Fecha", value: documento.fecha, format: "date" }, { label: "Flujo", value: documento.flujo_nombre }, { label: "Valor", value: documento.total, format: "money" }, { label: "Registró", value: documento.usuario }] : [],
            leidos: documento ? [
                { label: "Tercero", value: documento.tercero && `${documento.tercero} - ${documento.tercero_nombre}`, wide: true },
                { label: "Soporte", value: documento.soporte && `${documento.soporte}${documento.soporte_fecha ? ` del ${formatDate(documento.soporte_fecha)}` : ""}` },
                { label: "Observación", value: documento.observacion, wide: true }, { label: "Motivo", value: documento.motivo, wide: true },
                { label: "Autorización", value: documento.autorizado && "Se autorizó con salidas posteriores" }, { label: "Registrado el", value: momento(documento.creado_en) }, { label: "Confirmado el", value: momento(documento.confirmado_en) },
            ].filter(({ value }) => value) : [],
            vinculos: [["Corrige", enlaceDe(documento?.corrige)], ["Devuelve", enlaceDe(documento?.origen)]].filter(([, enlace]) => enlace),
            filas: computed(() => lineas.value.map((linea) => ({ ...linea, total: costoDe(linea) }))),
            totales: computed(() => (tipo.value?.costo === "digitado" ? { total: sumOf(lineas.value.map((linea) => ({ value: costoDe(linea) }))) } : null)),
            COLUMNAS: computed(() => [
                { key: "articulo", label: "Artículo" }, { key: "bodega", label: naturaleza.value === "traslado" ? "Sale de" : "Bodega", nowrap: true },
                ...(naturaleza.value === "traslado" ? [{ key: "destino", label: "Entra a", nowrap: true }] : []),
                ...(tipo.value?.costo === "origen" ? [{ key: "origen", label: "Devuelve", nowrap: true }] : []),
                { key: "cantidad", label: "Cantidad", align: "right", fit: true },
                ...(tipo.value?.costo === "digitado" ? [{ key: "unitario", label: "Costo unitario", format: "money", fit: true }, { key: "impuesto", label: "Impuesto", align: "right", nowrap: true, fit: true }, { key: "total", label: "Costo", format: "money", fit: true }] : []),
                ...(isEditable ? [{ key: "editar", label: "", fit: true }] : []),
            ]),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page icon="box" :title="titulo" :dirty="cambios.isDirty" :label="documento?.tipo ?? ''" :number="documento?.numero ?? null" :previous="vecinos.previous ?? null" :next="vecinos.next ?? null" :status="estado" :data="ficha" :note="nota" @go="irA">
                <ui-panel title="Datos del documento">
                    <template v-if="!isEditable">
                        <ui-details :items="leidos" />
                        <ui-button v-for="[nombre, enlace] in vinculos" :key="nombre" size="sm" icon-end="external" :label="nombre + ' ' + enlace.texto" :href="enlace.href" />
                    </template>
                    <ui-form-grid v-else>
                        <ui-segmented v-model="naturaleza" class="ui-span-full" label="Qué se registra" :options="NATURALEZAS" :disabled="isFijo" />
                        <ui-select v-model="datos.tipo" label="Tipo" required placeholder="Seleccione" :options="tiposDe" :disabled="isFijo" :hint="isFijo && !documento ? 'Para cambiarlo, quite los artículos.' : ''" :error="errores.tipo" />
                        <ui-date-input v-model="datos.fecha" label="Fecha" required quick :max="hoy" :error="errores.fecha" />
                        <ui-segmented v-if="separaFlujos" v-model="datos.flujo" label="Flujo" :options="FLUJOS" :disabled="lineas.length > 0" />
                        <paged-lookup v-bind="TERCEROS" v-model="datos.tercero" class="ui-span-full" label="Tercero" :required="Boolean(tipo?.pide_tercero)" clearable placeholder="Clic para buscar el tercero" :error="errores.tercero" />
                        <ui-input v-model="datos.soporte" label="Número del soporte" :required="Boolean(tipo?.pide_soporte)" maxlength="50" autocomplete="off" placeholder="Factura, acta u orden" :error="errores.soporte" />
                        <ui-date-input v-model="datos.soporte_fecha" label="Fecha del soporte" :required="Boolean(tipo?.pide_soporte)" :error="errores.soporte_fecha" />
                        <ui-textarea v-model="datos.observacion" class="ui-span-full" label="Observación" rows="2" :max="1000" maxlength="1000" />
                    </ui-form-grid>
                </ui-panel>
                <ui-panel v-if="isEditable || documento.movimientos.length === 0" flush title="Artículos" :count="lineas.length">
                    <template v-if="isEditable" #actions><ui-button icon="add" label="Agregar artículo" @click="abrir(null)" /></template>
                    <ui-table caption="Artículos" :columns="COLUMNAS" :rows="filas" :totals="totales" :openable="isEditable" open-text="Doble clic para editar el artículo" :removable="isEditable" remove-text="Quitar el artículo" empty="Agregue los artículos." @open="abrir" @remove="quitar">
                        <template #cell-articulo="{ row }"><strong>{{ row.articulo.code }}</strong><span class="ui-secondary">{{ row.articulo.name }}</span></template>
                        <template #cell-bodega="{ row }">{{ row.origen?.bodega ?? nombreBodega(row.bodega) }}</template>
                        <template #cell-destino="{ row }">{{ nombreBodega(row.destino) }}</template>
                        <template #cell-origen="{ row }">{{ row.origen?.code }}</template>
                        <template #cell-cantidad="{ row }">{{ cantidadDe(row.cantidad) }} {{ row.articulo.sigla }}</template>
                        <template #cell-impuesto="{ row }">{{ row.impuesto ? cantidadDe(row.impuesto) + ' %' : '' }}</template>
                        <template #cell-editar="{ row }"><ui-button variant="ghost" size="sm" icon="edit" icon-only label="Editar el artículo" @click="abrir(row)" /></template>
                    </ui-table>
                </ui-panel>
                <ui-panel v-else flush title="Lo que movió en el kardex" :count="documento.movimientos.length">
                    <ui-table caption="Movimientos" :columns="MOVIMIENTOS" :rows="documento.movimientos">
                        <template #cell-articulo="{ row }">{{ row.articulo }}<span v-if="row.clase === 'regularizacion'" class="ui-secondary">Corrige el costo de lo que salió sin existencia</span><span v-for="capa in row.capas" :key="capa" class="ui-secondary">{{ capa }}</span></template>
                        <template #cell-pendiente="{ row }">{{ row.clase === 'normal' ? cantidadDe(row.pendiente) : '' }}</template>
                    </ui-table>
                </ui-panel>
                <ui-panel v-if="documento?.relacionados.length" flush title="Documentos que lo corrigen o lo devuelven" :count="documento.relacionados.length">
                    <ui-table caption="Documentos relacionados" :columns="RELACIONADOS" :rows="documento.relacionados"><template #cell-nombre="{ row }"><a :href="urlDocumento(row.id)">{{ row.nombre }}</a></template></ui-table>
                </ui-panel>
            </ui-form-page>
            <ventana-linea v-if="isEditable && tipo" v-model="isVentana" :linea="abierta" :tipo="tipo" :flujo="datos.flujo" :bodegas="BODEGAS" @aplicar="aplicar" />
            <ventana-correccion v-if="correccion" :model-value="true" :accion="correccion" :documento="documento" :enviar="enviar" @update:model-value="correccion = ''" />
        </app-frame>`,
});
