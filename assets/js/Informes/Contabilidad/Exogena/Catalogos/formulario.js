/** El formato, el concepto o la columna. Si ya está en uso solo cambia su nombre: la configuración lo guarda por su código. */
import { page } from "../../../../stylebook/index.js";
import { propsFormulario } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { opcionesCon } from "../comun/api.js";
import { isColumna, isConcepto } from "./catalogo.js";

const { largoCodigo, largoNombre } = page.screen;

export const FormularioCatalogo = {
    props: propsFormulario,
    data: () => ({ isColumna, isConcepto, largoCodigo, largoNombre }),
    computed: {
        isFijo() {
            return !isColumna && Boolean(this.registro?.used);
        },
        formatos() {
            return opcionesCon(this.opciones.formatos ?? [], this.form.formato);
        },
    },
    template: `
        <ui-panel v-if="editable" title="Datos" :description="isFijo ? 'Ya está en uso en la configuración: solo se puede cambiar su nombre.' : ''">
            <ui-form-grid :columns="3">
                <ui-combobox v-if="isConcepto" v-model="form.formato" class="ui-span-2" label="Formato" required placeholder="Seleccione" :options="formatos" :disabled="isFijo" :error="errores.formato" />
                <ui-input v-else-if="!isColumna" v-model="form.formato" label="Formato" required :maxlength="largoCodigo" placeholder="Por ejemplo: 1001" autocomplete="off" :disabled="isFijo" :error="errores.formato" />
                <ui-input v-if="isConcepto" v-model="form.codigo" label="Código" required :maxlength="largoCodigo" autocomplete="off" :disabled="isFijo" :error="errores.codigo" />
                <ui-input v-model="form.nombre" class="ui-span-full" label="Nombre" required :maxlength="largoNombre" autocomplete="off" :error="errores.nombre" />
            </ui-form-grid>
        </ui-panel>`,
};
