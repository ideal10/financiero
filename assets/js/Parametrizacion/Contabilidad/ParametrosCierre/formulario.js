/** Las cuentas de los cierres, por grupos. */
import { server } from "../../../stylebook/index.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, textoCuenta } from "../comun/cuentas.js";

/** Sus campos son los de CuentaCierre::formulario(). */
export const api = server("parametrizacion/contabilidad/parametros-cierre");

export const CuentasCierre = {
    components: { CampoCuenta },
    props: propsFormulario,
    data: () => ({ api }),
    methods: { leidas: (cuentas, form) => cuentas.map(({ campo, nombre }) => ({ label: nombre, value: textoCuenta(form[campo]), wide: true })) },
    template: `
        <ui-panel v-for="grupo in opciones.grupos" :key="grupo.titulo" :title="grupo.titulo">
            <ui-form-grid v-if="editable" :columns="2">
                <campo-cuenta v-for="cuenta in grupo.cuentas" :key="cuenta.campo" v-model="form[cuenta.campo]" :api="api" :label="cuenta.nombre" clearable :error="errores[cuenta.campo]" />
            </ui-form-grid>
            <ui-details v-else :items="leidas(grupo.cuentas, form)" />
        </ui-panel>`,
};
