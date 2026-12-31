/** Las cuentas del plan en los parámetros de Contabilidad: cómo se buscan, se escogen y se leen. */
const COLUMNAS = [{ key: "code", label: "Código", nowrap: true, fit: true }, { key: "name", label: "Nombre" }, { key: "type", label: "Tipo", fit: true }];

/** La que espera <campo-cuenta>: null si no hay. */
export const escogida = (cuenta) => (cuenta?.code ? cuenta : null);

/** <campo-cuenta :api v-model label>: una cuenta, {code, name}, que se busca en `cuentas`. Lo demás pasa a <ui-lookup>. */
export const CampoCuenta = {
    inheritAttrs: false,
    props: {
        /** Lo que da server(). */
        api: { type: Object, required: true },
        /** Lo que el servidor necesita además de lo escrito. */
        datos: { type: Object, default: () => ({}) },
        label: { type: String, required: true },
    },
    data: () => ({ COLUMNAS }),
    computed: {
        ayuda() {
            const cuenta = this.$attrs.modelValue;
            return cuenta && !cuenta.name ? "No está en el plan de cuentas" : this.$attrs.hint;
        },
    },
    methods: {
        async buscar(texto) {
            const respuesta = await this.api.post("cuentas", { ...this.datos, buscar: texto }, { quiet: true });
            if (!respuesta.status) {
                throw new Error(respuesta.msg);
            }
            return { rows: respuesta.data, total: respuesta.total };
        },
    },
    template: '<ui-lookup v-bind="$attrs" :label="label" :hint="ayuda" :title="$attrs.title ?? label" :columns="COLUMNAS" :search="buscar" search-placeholder="Código o nombre" />',
};

/** <cuenta-leida :cuenta>: para quien solo consulta. */
export const CuentaLeida = {
    props: { cuenta: { type: Object, default: null } },
    template: `
        <span v-if="cuenta">{{ cuenta.code }}<span class="ui-secondary">{{ cuenta.name || 'No está en el plan de cuentas' }}</span></span>
        <ui-status v-else tone="warning" label="Sin cuenta" />`,
};

/** Para <ui-details>. */
export const textoCuenta = (cuenta) => (cuenta ? `${cuenta.code} ${cuenta.name || "(no está en el plan de cuentas)"}` : "Sin cuenta");
