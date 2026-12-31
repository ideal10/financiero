/** Información Exógena > Carga de información base: la plantilla con los tres catálogos y su cargue (docs/es/contabilidad/informacion-exogena.md). */
import { confirm, mountScreen, page } from "../../../stylebook/index.js";
import { apiDe } from "./comun/api.js";

const api = apiDe("carga");

const HOJAS = [
    { label: "Formatos", value: "El código del formato y su nombre.", wide: true },
    { label: "Conceptos", value: "El formato, el código del concepto y su nombre. El formato debe estar en la hoja Formatos.", wide: true },
    { label: "Columnas", value: "El tipo (1 fija, 2 calculada) y el nombre. Las fijas son 13 y van en el orden de la plantilla: el informe las llena por su posición.", wide: true },
    { label: "Códigos con cero a la izquierda", value: "Escríbalos como texto, por ejemplo 01.", wide: true },
];

mountScreen({
    data: () => ({ titulo: page.screen.titulo, urlPlantilla: api.urlOf("plantilla"), HOJAS, archivo: null, isRevisado: false, isCargando: false, error: "", cambios: null }),
    methods: {
        elegir(archivo) {
            Object.assign(this, { archivo, error: "", cambios: null });
        },
        async cargar() {
            this.isRevisado = true;
            if (this.isCargando || !this.archivo) {
                return;
            }
            if (!await confirm({ title: "¿Cargar este archivo?", message: "Los formatos, conceptos y columnas que no estén en él se eliminan.", tone: "warning", confirmText: "Cargar archivo" })) {
                return;
            }
            this.isCargando = true;
            const respuesta = await api.post("cargar", { archivo: this.archivo });
            // El navegador no vuelve a enviar un archivo que cambió después de escogerlo.
            Object.assign(this, { isCargando: false, isRevisado: false, archivo: null, error: respuesta.status ? "" : respuesta.msg, cambios: respuesta.cambios ?? null });
        },
    },
    template: `
        <app-frame>
            <ui-form-page :title="titulo" icon="upload" note="Carga de una vez los formatos, los conceptos y las columnas. Los catálogos quedan como el archivo: lo que no esté en él se elimina, salvo lo que ya está configurado, que no puede faltar." @submit="cargar">
                <ui-panel title="1. Descargue la plantilla con lo que hay hoy">
                    <template #actions><ui-button icon="download" label="Descargar plantilla" :href="urlPlantilla" /></template>
                </ui-panel>
                <ui-panel title="2. Agregue, cambie o quite filas, y suba el archivo">
                    <ui-file-input label="Archivo de Excel" required accept=".xls,.xlsx" :model-value="archivo" :error="isRevisado && !archivo ? 'Elija el archivo' : ''" @update:model-value="elegir" />
                    <ui-alert v-if="error" tone="danger" title="No se cargó nada.">{{ error }}</ui-alert>
                    <ui-alert v-if="cambios" tone="success" title="Archivo cargado.">Agregados: {{ cambios.added }} · Renombrados: {{ cambios.updated }} · Eliminados: {{ cambios.removed }}</ui-alert>
                    <template #footer><ui-button type="submit" variant="primary" icon="upload" label="Cargar archivo" :loading="isCargando" /></template>
                </ui-panel>
                <template #aside><ui-panel title="Qué lleva cada hoja"><ui-details :items="HOJAS" /></ui-panel></template>
            </ui-form-page>
        </app-frame>`,
});
