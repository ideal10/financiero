/**
 * Una lista que se reemplaza con un archivo: primero se lee todo el archivo, se confirma lo que
 * reemplaza y después se carga. Los datos los da ImportacionesChipController.
 */
import { alert, confirm, matchesWords, mountScreen, page, useRowBlocks } from "../../../../stylebook/index.js";
import { useObligatorios } from "../../../../Contabilidad/Reportes/comun/obligatorios.js";
import { cuantos } from "../../../../Contabilidad/Reportes/comun/reporte.js";
import { apiDe } from "./api.js";

const { computed, onMounted, reactive, ref, shallowRef, watch } = Vue;

/** Cuántos rechazados se nombran. */
const NOMBRADOS = 10;

/** "110505 CAJA, 111005 BANCOS…" */
function nombrar(rechazados) {
    const nombres = rechazados.slice(0, NOMBRADOS).map(({ code, name }) => `${code} ${name}`).join(", ");
    return rechazados.length > NOMBRADOS ? `${nombres}…` : nombres;
}

/**
 * @param {object} lista
 * @param {string} lista.parte  la dirección de la pantalla, después de la del índice
 * @param {string[]} lista.nombre  qué son las filas: una y varias
 * @param {string} lista.nota
 * @param {string} lista.archivo  qué debe llevar el archivo
 * @param {string} lista.aceptados  ".csv,.txt"
 * @param {(filtros: object) => string} lista.reemplaza  "el catálogo de cuentas CGN"
 * @param {object[]} lista.columnas  como en <ui-table>
 * @param {string[]} [lista.buscables]  los campos en los que busca
 * @param {string} [lista.ejemplo]
 * @param {boolean} [lista.conPeriodo]  si es la lista de una vigencia y un trimestre
 */
export function montarCarga({ parte, nombre, nota, archivo: contenido, aceptados, reemplaza, columnas, buscables = ["code", "name"], ejemplo = "Código o nombre", conPeriodo = false }) {
    const api = apiDe(parte);
    const { titulo, protocolo, puedeCargar, vigencias = [], trimestres = {} } = page.screen;

    mountScreen({
        setup() {
            const filtros = reactive(conPeriodo ? { vigencia: "", trimestre: "" } : {});
            const { errores, revisar } = useObligatorios(filtros, { vigencia: "Escoja la vigencia", trimestre: "Escoja el trimestre" });
            const hayPeriodo = computed(() => Object.values(filtros).every((valor) => valor !== ""));
            const texto = ref("");
            const filas = shallowRef([]);
            const isBuscando = ref(false);
            const encontradas = computed(() => (texto.value.trim() === "" ? filas.value : filas.value.filter((fila) => matchesWords(buscables.map((campo) => fila[campo]).join(" "), texto.value))));
            const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => encontradas.value);

            const isAbierta = ref(false);
            const archivo = ref(null);
            const isRevisado = ref(false);
            const isCargando = ref(false);
            const error = ref("");
            const resultado = ref(null);
            /** Solo cuenta la respuesta del último periodo escogido. */
            let turno = 0;

            async function listar() {
                const mio = ++turno;
                isBuscando.value = true;
                const respuesta = await api.post("datos", filtros, { quiet: true });
                if (mio !== turno) {
                    return;
                }
                isBuscando.value = false;
                filas.value = respuesta.data ?? [];
                if (!respuesta.status) {
                    alert({ title: respuesta.msg, tone: "danger" });
                }
            }

            watch(() => ({ ...filtros }), () => {
                resultado.value = null;
                filas.value = [];
                if (hayPeriodo.value) {
                    listar();
                }
            });
            onMounted(() => hayPeriodo.value && listar());

            /** El navegador no vuelve a enviar un archivo que cambió después de escogerlo. */
            function terminar(respuesta) {
                error.value = respuesta.status ? "" : respuesta.msg;
                archivo.value = null;
                isRevisado.value = false;
            }

            async function cargar() {
                isRevisado.value = true;
                if (isCargando.value || !archivo.value) {
                    return;
                }
                const datos = { ...filtros, archivo: archivo.value };
                isCargando.value = true;
                const revision = await api.post("revisar", datos);
                isCargando.value = false;
                if (!revision.status) {
                    terminar(revision);
                    return;
                }
                const omitidas = revision.omitidas ? ` Líneas que no son un registro y se omiten: ${revision.omitidas}.` : "";
                const isSeguro = await confirm({
                    title: `¿Reemplazar ${reemplaza(filtros)}?`,
                    message: `Se eliminan ${cuantos(revision.actuales, "registro", "registros")} y se cargan ${revision.registros} del archivo.${omitidas}`,
                    tone: "warning", confirmText: "Reemplazar",
                });
                if (!isSeguro) {
                    return;
                }
                isCargando.value = true;
                const respuesta = await api.post("cargar", datos);
                isCargando.value = false;
                terminar(respuesta);
                if (respuesta.status) {
                    isAbierta.value = false;
                    resultado.value = respuesta;
                    listar();
                }
            }

            return {
                titulo, protocolo, puedeCargar, nota, contenido, aceptados, columnas, ejemplo, conPeriodo, filtros, errores, texto, visibles, mostrarMas, isBuscando,
                isAbierta, archivo, isRevisado, isCargando, error, resultado, cargar, nombrar,
                vigencias: vigencias.map(String),
                trimestres: Object.entries(trimestres).map(([value, label]) => ({ value, label })),
                abrir() {
                    if (revisar()) {
                        isAbierta.value = true;
                        terminar({ status: true });
                    }
                },
                queReemplaza: computed(() => `Reemplaza ${reemplaza(filtros)}.`),
                resumen: computed(() => (encontradas.value.length === filas.value.length ? cuantos(filas.value.length, ...nombre) : `${encontradas.value.length} de ${cuantos(filas.value.length, ...nombre)}`)),
                vacio: computed(() => {
                    if (!hayPeriodo.value) {
                        return "Escoja la vigencia y el trimestre.";
                    }
                    return filas.value.length ? `No se encontraron ${nombre[1]}.` : `No hay ${nombre[1]} cargados todavía.`;
                }),
            };
        },
        template: `
            <app-frame>
                <div class="ui-page">
                    <ui-page-title :title="titulo" icon="upload">
                        <template #actions>
                            <ui-button icon="download" label="Descargar protocolo" :href="protocolo" download />
                            <ui-button v-if="puedeCargar" variant="primary" icon="upload" label="Cargar archivo" @click="abrir" />
                        </template>
                    </ui-page-title>
                    <ui-alert tone="warning" hint>{{ nota }}</ui-alert>
                    <ui-alert v-if="resultado" tone="success" title="Archivo cargado.">Registros antes: {{ resultado.anteriores }} · Cargados: {{ resultado.cargados }} · Rechazados por repetidos: {{ resultado.rechazados.length }}<template v-if="resultado.rechazados.length"> ({{ nombrar(resultado.rechazados) }})</template></ui-alert>
                    <ui-filters :buttons="false">
                        <template v-if="conPeriodo">
                            <ui-select v-model="filtros.vigencia" label="Vigencia" required placeholder="Seleccione" :options="vigencias" :error="errores.vigencia" />
                            <ui-select v-model="filtros.trimestre" label="Trimestre" required placeholder="Seleccione" :options="trimestres" :error="errores.trimestre" />
                        </template>
                        <ui-input v-model="texto" class="ui-span-2" label="Buscar" type="search" icon="search" autocomplete="off" :placeholder="ejemplo" />
                    </ui-filters>
                    <div class="ui-page__results"><h2 class="ui-page__title">{{ resumen }}</h2></div>
                    <ui-table fill :caption="titulo" :columns="columnas" :rows="visibles" :loading="isBuscando" :empty="vacio" @end="mostrarMas" />
                    <ui-modal v-model="isAbierta" title="Cargar archivo" :description="queReemplaza">
                        <ui-alert v-if="error" tone="danger" title="No se cargó nada.">{{ error }}</ui-alert>
                        <ui-file-input v-model="archivo" label="Archivo" required :accept="aceptados" :hint="contenido" :error="isRevisado && !archivo ? 'Elija el archivo' : ''" />
                        <template #footer="{ close }">
                            <ui-button label="Cancelar" @click="close" />
                            <ui-button variant="primary" icon="upload" label="Cargar archivo" :loading="isCargando" @click="cargar" />
                        </template>
                    </ui-modal>
                </div>
            </app-frame>`,
    });
}
