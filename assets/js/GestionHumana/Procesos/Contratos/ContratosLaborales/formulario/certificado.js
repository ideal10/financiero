/**
 * La pestaña Certificado laboral: lo que va a decir, lo que se escoge al expedirlo y los ya
 * expedidos (docs/es/gestion-humana/certificado-laboral.md). El texto lo arma el servidor con
 * lo guardado en el contrato.
 */
import { BotonNorma } from "../../../../../Parametrizacion/Nomina/comun/norma.js";
import { alert, read, server, toast } from "../../../../../stylebook/index.js";

const RUTA = "gestion-humana/procesos/contratos/certificado-laboral";

const COLUMNAS = [
    { key: "numero", label: "Número", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", align: "center", fit: true },
    { key: "cargo", label: "Cargo" },
    { key: "dirigido_a", label: "Dirigido a" },
    { key: "salario", label: "Salario", align: "center", fit: true },
    { key: "funciones", label: "Funciones", align: "center", fit: true },
    { key: "pdf", label: "PDF", align: "center", fit: true },
];

export const PanelCertificado = {
    components: { BotonNorma },
    props: { numero: { type: Number, required: true } },
    data: () => ({ COLUMNAS, api: server(RUTA), datos: null, isConSalario: false, dirigidoA: "", funciones: "", isGuardando: false }),
    computed: {
        parrafos() {
            return this.isConSalario ? this.datos.con_salario : this.datos.sin_salario;
        },
        expedidos() {
            return (this.datos.expedidos ?? []).map((certificado) => ({ ...certificado, salario: certificado.con_salario ? "Sí" : "No", funciones: certificado.con_funciones ? "Sí" : "No" }));
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        async cargar() {
            this.datos = await read(`${RUTA}/datos/${this.numero}`);
            this.funciones ||= this.datos.funciones ?? "";
        },
        async expedir() {
            this.isGuardando = true;
            const respuesta = await this.api.post("expedir", { contrato: this.numero, con_salario: this.isConSalario ? 1 : 0, dirigido_a: this.dirigidoA, funciones: this.funciones });
            this.isGuardando = false;
            if (!respuesta.status) {
                alert({ title: "No se expidió", message: respuesta.msg, tone: "warning" });
                return;
            }
            await this.cargar();
            toast.success(`Certificado ${respuesta.numero} expedido.`);
            // El navegador puede impedir abrir otra pestaña después de esperar: el PDF queda en la lista.
            window.open(this.pdf(respuesta.numero), "_blank");
        },
        pdf(numero) {
            return this.api.urlOf(`pdf/${numero}`);
        },
    },
    template: `
        <ui-skeleton v-if="!datos" />
        <template v-else>
            <ui-alert v-if="!datos.status" tone="warning">{{ datos.msg }}</ui-alert>
            <ui-panel v-else title="El certificado dirá" description="Sale con lo que está guardado en el contrato.">
                <template #actions><boton-norma v-for="(norma, clave) in datos.normas" :key="clave" :norma="norma" /></template>
                <p v-for="(parrafo, orden) in parrafos" :key="orden">{{ parrafo }}</p>
            </ui-panel>
            <ui-panel v-if="datos.status && datos.puede_expedir" title="Expedir">
                <ui-input v-model="dirigidoA" label="Dirigido a" maxlength="200" placeholder="Opcional: un banco, otra entidad" />
                <ui-switch v-model="isConSalario" label="Incluir el salario" />
                <ui-textarea v-model="funciones" rows="6" :max="6000" label="Funciones, una por renglón" hint="Son obligatorias solo si es para acreditar experiencia. Quedan para el próximo certificado de este cargo." />
                <template #footer><ui-button variant="primary" icon="badge" :loading="isGuardando" @click="expedir">Expedir certificado</ui-button></template>
            </ui-panel>
            <ui-panel v-if="expedidos.length" title="Certificados expedidos" :count="expedidos.length">
                <ui-table :columns="COLUMNAS" :rows="expedidos" row-key="numero">
                    <template #cell-pdf="{ row }"><ui-button size="sm" icon="pdf" :href="pdf(row.numero)" target="_blank" :aria-label="'Ver el certificado ' + row.numero">Ver PDF</ui-button></template>
                </ui-table>
            </ui-panel>
        </template>`,
};
