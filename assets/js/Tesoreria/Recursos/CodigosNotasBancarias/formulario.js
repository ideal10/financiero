/** Tesorería > Recursos > Notas Bancarias: Crear y Editar un código. */
import { alert, confirm, mountScreen, page, useUnsavedChanges } from "../../../stylebook/index.js";
import { BuscadorRubro } from "./buscador_rubro.js";
import { AdvertenciasCodigo, GASTO, INGRESO, api, codigoDeFicha, conNombre, fichaDe } from "./codigo.js";
import { ConceptosContables } from "./conceptos_contables.js";
import { desdeGuardado, lineaVacia, llevaRubro, nombreTipo, requisitos, sinRubro, valores } from "./linea.js";

const { computed, onMounted, reactive, ref } = Vue;

const PRESUPUESTO = [
    { value: "S", label: "Entra al presupuesto", description: "El dinero es de la entidad: la nota lo suma al recaudo del rubro." },
    { value: "N", label: "No entra", description: "El dinero es de terceros: la nota solo lo contabiliza." },
];

mountScreen({
    components: { AdvertenciasCodigo, BuscadorRubro, ConceptosContables },
    setup() {
        const { codigo: abierto, isNuevo, largoNombre } = page.screen;
        /** presupuesto: '' hasta que se diga si el ingreso entra (S) o no (N). */
        const form = reactive({ nombre: "", tipo: "", vigencia: "", presupuesto: "" });
        const linea = reactive(lineaVacia());
        const inicial = ref(null);
        const guardado = ref(null);
        const error = ref("");
        const isGuardando = ref(false);
        const cambios = reactive(useUnsavedChanges(() => valores(form, linea)));
        const isUsado = computed(() => guardado.value?.codigo.used ?? false);

        const pendientes = computed(() => requisitos(form, linea, inicial.value.conceptos, inicial.value.clasificadores));
        const conceptos = computed(() => {
            const lista = inicial.value.conceptos.map((concepto) => ({ value: concepto.code, label: `${concepto.code} - ${concepto.name}` }));
            const isPerdido = linea.concepto && !lista.some(({ value }) => value === linea.concepto);
            return isPerdido ? [{ value: linea.concepto, label: `${linea.concepto} - (ya no existe)` }, ...lista] : lista;
        });
        const resumen = computed(() => [
            { label: "Nombre", value: form.nombre.toUpperCase(), wide: true },
            { label: "Código", value: guardado.value?.codigo.code ?? (inicial.value.siguiente || "No quedan") },
            { label: "Tipo", value: nombreTipo(form.tipo) },
            { label: "Rige desde", value: form.vigencia },
            { label: "Rubro de ingresos", value: llevaRubro(form) ? conNombre(linea.cuenta) : "No lleva", wide: true },
            ...(llevaRubro(form) && linea.fuente.code ? [{ label: "Fuente", value: conNombre(linea.fuente), wide: true }] : []),
        ]);

        async function guardar() {
            if (isGuardando.value || !inicial.value) {
                return;
            }
            const faltan = pendientes.value.filter(({ done }) => !done).map(({ label }) => label);
            if (faltan.length) {
                alert({ title: "Falta información", message: `Falta: ${faltan.join(", ")}.`, tone: "warning" });
                return;
            }
            if (!(await confirm({ title: "¿Está seguro de guardar?", confirmText: "Guardar" }))) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post(isNuevo ? "guardar" : "actualizar", {
                codigo: isNuevo ? "" : abierto, ...form, concepto: linea.concepto, cuenta: linea.cuenta.code, fuente: linea.fuente.code, clasificadora: linea.clasificadora.code,
            });
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: respuesta.msg, tone: "success" });
            cambios.leaveTo(api.urlOf(`ver/${encodeURIComponent(respuesta.codigo)}`));
        }

        /** Las flechas siguen en Editar. */
        async function irA(numero) {
            const codigo = await cambios.canDiscard() && await codigoDeFicha(numero, guardado.value.vecinos);
            if (codigo) {
                cambios.leaveTo(api.urlOf(`editar/${encodeURIComponent(codigo)}`));
            }
        }

        /** Al volver de crear o modificar un concepto: la lista, con lo nuevo. */
        async function recargarConceptos() {
            const respuesta = await api.post("datos-iniciales", {}, { quiet: true });
            if (respuesta.status) {
                inicial.value.conceptos = respuesta.conceptos;
            }
        }

        onMounted(async () => {
            const [listas, datos] = await Promise.all([api.post("datos-iniciales"), isNuevo ? null : api.post("datos", { codigo: abierto })]);
            const fallo = [listas, datos].find((respuesta) => respuesta && !respuesta.status);
            if (fallo) {
                error.value = fallo.msg;
                return;
            }
            form.vigencia = listas.vigencia;
            if (datos) {
                const valor = desdeGuardado(datos.codigo, listas.vigencia);
                Object.assign(form, valor.form);
                Object.assign(linea, valor.linea);
                document.title = `Editar código ${datos.codigo.code} de nota bancaria · IDEAL 10`;
            }
            guardado.value = datos;
            inicial.value = listas;
            cambios.markSaved();
        });

        return {
            GASTO, INGRESO, PRESUPUESTO, largoNombre, isNuevo, form, linea, inicial, guardado, error, isGuardando, isUsado, cambios, pendientes, conceptos, resumen, guardar, irA, recargarConceptos,
            llevaRubro: computed(() => llevaRubro(form)),
            urlCrearRubro: `${page.url}/presupuesto/procesos/creacion-rubros/crear?tipo=I`,
            quitarRubro: () => Object.assign(linea, sinRubro()),
            titulo: isNuevo ? "Crear Código de Nota Bancaria" : "Editar Código de Nota Bancaria",
            nota: isNuevo
                ? "Cree un código por cada cosa que el banco cobra o abona. Los campos con (*) son obligatorios; el número se asigna al guardar."
                : "Lo que guarde se usa en las notas del año que escoja y de los siguientes. Las notas ya guardadas no cambian.",
            ficha: computed(() => (guardado.value ? fichaDe(guardado.value.codigo, guardado.value.vecinos) : {})),
            tipos: computed(() => [
                { value: GASTO, label: "Lo cobra", description: "Gasto: comisiones, IVA, gravamen. Sale de la cuenta bancaria." },
                { value: INGRESO, label: "Lo abona", description: "Ingreso: intereses, reintegros. Entra a la cuenta bancaria." },
            ].map((tipo) => ({ ...tipo, disabled: isUsado.value && form.tipo !== tipo.value }))),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page icon="money" :title="titulo" :dirty="cambios.isDirty" v-bind="ficha" :note="error || nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template #top><advertencias-codigo v-if="guardado" :advertencias="guardado.advertencias" /></template>
                <ui-panel v-if="inicial" title="Datos del código">
                    <ui-step-title number="1">¿Qué hace el banco?<span class="ui-field__required">*</span></ui-step-title>
                    <ui-option-cards v-model="form.tipo" aria-label="¿Qué hace el banco?" :options="tipos" :hint="isUsado ? 'Ya está en notas bancarias: no puede cambiar de gasto a ingreso ni al revés.' : ''" />

                    <ui-step-title number="2" title="Cómo se llama y con qué se contabiliza" />
                    <ui-form-grid>
                        <ui-input v-model="form.nombre" class="ui-span-2" label="Nombre" required :maxlength="largoNombre" placeholder="Por ejemplo: intereses SGP educación" autocomplete="off" />
                        <ui-select v-model="form.vigencia" label="Rige desde el año" required :options="inicial.vigencias" />
                        <ui-combobox v-model="linea.concepto" class="ui-span-full" label="Concepto contable" required placeholder="Seleccione" :options="conceptos" />
                    </ui-form-grid>

                    <ui-step-title number="3" title="Presupuesto" />
                    <ui-alert v-if="form.tipo === ''" tone="neutral" message="Escoja primero si el banco lo cobra o lo abona." />
                    <ui-alert v-else-if="form.tipo === GASTO" message="Un gasto del banco no lleva rubro: la nota solo lo contabiliza." />
                    <template v-else>
                        <ui-option-cards v-model="form.presupuesto" aria-label="¿Entra al presupuesto?" :options="PRESUPUESTO" />
                        <buscador-rubro v-if="llevaRubro" :linea="linea" :clasificadores="inicial.clasificadores" :presupuesto="inicial.presupuesto" />
                    </template>
                    <template v-if="llevaRubro" #footer>
                        <ui-button-group>
                            <ui-button label="Crear rubro" title="Abre Creación de rubros en otra pestaña, sin perder lo que lleva aquí; luego búsquelo de nuevo" :href="urlCrearRubro" target="_blank" />
                            <ui-button v-if="linea.cuenta.code" label="Quitar rubro" title="Quitar el rubro elegido" @click="quitarRubro" />
                        </ui-button-group>
                    </template>
                </ui-panel>
                <template #aside>
                    <template v-if="inicial">
                        <ui-panel title="Resumen">
                            <ui-details :items="resumen" />
                            <ui-checklist aria-label="Lo que hace falta para guardar" :items="pendientes" />
                            <ui-button block variant="primary" icon="save" :label="isNuevo ? 'Guardar código' : 'Guardar cambios'" :loading="isGuardando" :disabled="!cambios.isDirty" @click="guardar" />
                        </ui-panel>
                        <conceptos-contables :codigo="linea.concepto" :programacion="inicial.programacion" @actualizar="recargarConceptos" />
                    </template>
                </template>
            </ui-form-page>
        </app-frame>`,
});
