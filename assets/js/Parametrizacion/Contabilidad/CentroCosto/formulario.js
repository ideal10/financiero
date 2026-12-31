/** El código, el nombre, de quién es el centro de costo y su cuenta de patrimonio. */
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, textoCuenta } from "../comun/cuentas.js";
import { CENTRO, TIPOS, nombreTipo } from "./centro.js";

export const FormularioCentro = {
    components: { CampoCuenta },
    props: propsFormulario,
    data: () => ({ TIPOS, api: CENTRO.api }),
    computed: {
        leidos() {
            const { nombre, tipo, cuenta } = this.form;
            return [{ label: "Nombre", value: nombre, wide: true }, { label: "Tipo", value: nombreTipo(tipo) }, { label: "Cuenta de patrimonio", value: textoCuenta(cuenta), wide: true }];
        },
    },
    template: `
        <ui-panel title="El centro de costo">
            <ui-form-grid v-if="editable" :columns="2">
                <ui-input v-if="!registro" v-model="form.codigo" label="Código" required inputmode="numeric" maxlength="2" autocomplete="off" hint="Dos cifras. No se puede cambiar después." :error="errores.codigo" />
                <ui-input v-model="form.nombre" label="Nombre" required maxlength="100" autocomplete="off" :error="errores.nombre" />
                <ui-segmented v-model="form.tipo" label="Tipo" required :options="TIPOS" hint="Externo es el de otra entidad que se consolida, como el concejo o la personería." :error="errores.tipo" />
                <campo-cuenta v-model="form.cuenta" :api="api" label="Cuenta de patrimonio" clearable hint="La usan los traslados bancarios entre centros de costo." :error="errores.cuenta" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>`,
};
