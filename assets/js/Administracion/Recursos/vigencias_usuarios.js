/**
 * Administración > Recursos > Vigencias usuarios
 * (docs/es/administracion/vigencias-usuarios.md): from what date each user can
 * change documents and in what year they work. A user marked in "Bloqueo
 * general" takes the general date and year. The filter only hides rows: what was
 * changed in a hidden one is saved too, and the question says so.
 */
import { alert, can, confirm, matchesWords, mountScreen, page, server, toast, useUnsavedChanges } from "../../stylebook/index.js";

const { computed, reactive, ref } = Vue;
const api = server("adm-bloqueos");
const isEditable = can("save");

const COLUMNAS = [
    { key: "nombre", label: "Nombre", secondary: "documento", nowrap: true },
    { key: "usuario", label: "Usuario", nowrap: true },
    { key: "perfil", label: "Perfil" },
    { key: "fecha", label: "Fecha bloqueo", format: "date", width: "11rem" },
    { key: "anio", label: "Vigencia de trabajo", width: "10rem" },
    ...(isEditable ? [{ key: "marcado", label: "Bloqueo general", align: "center", fit: true }] : []),
];

mountScreen({
    setup() {
        const general = reactive({ fecha: "", anio: "" });
        const usuarios = ref([]);
        const guardados = ref(null);
        const error = ref("");
        const isGuardando = ref(false);
        const cambios = reactive(useUnsavedChanges(() => [general, usuarios.value]));

        function mostrar(respuesta) {
            Object.assign(general, respuesta.general);
            usuarios.value = respuesta.usuarios.map((usuario) => ({ ...usuario, marcado: false }));
            guardados.value = respuesta;
            cambios.markSaved();
        }

        const valoresDe = ({ marcado, fecha, anio }) => (marcado ? { ...general } : { fecha, anio });
        const isIgual = (a, b) => a.fecha === b.fecha && a.anio === b.anio;
        const cambiados = computed(() => usuarios.value.filter((usuario, indice) => !isIgual(valoresDe(usuario), guardados.value.usuarios[indice])));
        const filtro = ref("");
        const visibles = computed(() => usuarios.value.filter(({ nombre, documento, usuario }) => matchesWords(`${nombre} ${documento} ${usuario}`, filtro.value)));
        const marcados = computed(() => usuarios.value.filter(({ marcado }) => marcado).length);

        async function guardar() {
            if (isGuardando.value || guardados.value === null) {
                return;
            }
            if (!cambiados.value.length && isIgual(general, guardados.value.general)) {
                alert({ title: "No se actualizó", message: "No hay cambios por guardar.", tone: "warning" });
                return;
            }
            isGuardando.value = true;
            const cuantos = cambiados.value.length;
            const ocultos = cambiados.value.filter((usuario) => !visibles.value.includes(usuario)).length;
            if (await confirm({
                title: "¿Guardar las vigencias?",
                message: cuantos ? `Cambia la vigencia de ${cuantos} ${cuantos === 1 ? "usuario" : "usuarios"}.${ocultos ? ` El filtro oculta ${ocultos} de ellos.` : ""}` : "Cambian los valores generales. Ningún usuario cambia.",
                tone: "warning", confirmText: "Guardar las vigencias",
            })) {
                const respuesta = await api.post("guardar", { ...general, usuarios: JSON.stringify(cambiados.value.map((usuario) => ({ documento: usuario.documento, ...valoresDe(usuario), general: usuario.marcado }))) });
                if (respuesta.status) {
                    mostrar(respuesta);
                    toast.success(respuesta.msg);
                } else {
                    alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                }
            }
            isGuardando.value = false;
        }

        api.post("datos").then((respuesta) => {
            if (respuesta.status) {
                mostrar(respuesta);
            } else {
                error.value = respuesta.msg;
            }
        });

        return {
            COLUMNAS, isEditable, general, usuarios, guardados, error, cambios, marcados, valoresDe, filtro, visibles,
            isTodos: computed(() => visibles.value.length > 0 && visibles.value.every(({ marcado }) => marcado)),
            isAlguno: computed(() => visibles.value.some(({ marcado }) => marcado)),
            /** One that is out of the range is kept as an option: it is not lost on saving. */
            aniosPara: (anio) => (!anio || page.screen.anios.includes(anio) ? page.screen.anios : [anio, ...page.screen.anios]),
            /** Only the ones on the table: with a filter, the others stay as they are. */
            marcarTodos: (marcado) => visibles.value.forEach((usuario) => Object.assign(usuario, { marcado })),
            hacer: (accion) => ({ save: guardar }[accion]?.()),
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title icon="clock" title="Vigencias de usuarios" :dirty="cambios.isDirty" />
                <ui-alert v-if="error" tone="danger" :message="error" />
                <template v-if="guardados">
                    <ui-alert v-if="isEditable" tone="warning" hint message="Los usuarios marcados en «Bloqueo general» toman la fecha y la vigencia generales al guardar. Los demás conservan las suyas." />
                    <ui-form-grid :columns="4">
                        <ui-date-input v-model="general.fecha" label="Fecha general" required :disabled="!isEditable" />
                        <ui-select v-model="general.anio" label="Vigencia de trabajo general" required placeholder="Seleccione" :options="aniosPara(guardados.general.anio)" :disabled="!isEditable" />
                        <ui-input v-model="filtro" class="ui-span-2" label="Buscar usuario" type="search" icon="search" placeholder="Nombre, documento o usuario" autocomplete="off" />
                    </ui-form-grid>
                    <div class="ui-page__results">
                        <span class="ui-secondary">Usuarios: {{ filtro.trim() ? visibles.length + ' de ' + usuarios.length : usuarios.length }}{{ marcados ? ' · Marcados: ' + marcados : '' }}</span>
                    </div>
                    <ui-table fill caption="Usuarios" :columns="COLUMNAS" :rows="visibles" :empty="usuarios.length ? 'Ningún usuario coincide con la búsqueda.' : 'Ningún usuario tiene vigencia.'">
                        <template #head-marcado><ui-checkbox :model-value="isTodos" :indeterminate="isAlguno && !isTodos" label="Bloqueo general" @update:model-value="marcarTodos" /></template>
                        <template v-if="isEditable" #cell-fecha="{ row }">
                            <ui-date-input v-if="row.marcado" :model-value="general.fecha" disabled :aria-label="'Fecha de bloqueo de ' + row.nombre" />
                            <ui-date-input v-else v-model="row.fecha" :aria-label="'Fecha de bloqueo de ' + row.nombre" />
                        </template>
                        <template v-if="isEditable" #cell-anio="{ row }">
                            <ui-select v-if="row.marcado" :model-value="general.anio" :options="aniosPara(general.anio)" disabled :aria-label="'Vigencia de ' + row.nombre" />
                            <ui-select v-else v-model="row.anio" placeholder="Seleccione" required :options="aniosPara(row.anio)" :aria-label="'Vigencia de ' + row.nombre" />
                        </template>
                        <template #cell-marcado="{ row }"><ui-checkbox v-model="row.marcado" :aria-label="'Bloqueo general para ' + row.nombre" /></template>
                    </ui-table>
                </template>
            </div>
        </app-frame>`,
});
