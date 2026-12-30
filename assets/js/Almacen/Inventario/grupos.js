/** Parametrización > Almacén > Grupos del inventario: el método de valoración y la cuenta de cada uno (docs/es/almacen/inventario.md). */
import { mountScreen, page } from "../../stylebook/index.js";
import { CatalogoInventario } from "./catalogo.js";

mountScreen({
    components: { CatalogoInventario },
    data: () => ({
        COLUMNAS: [
            { key: "codigo", label: "Código", align: "center", fit: true },
            { key: "nombre", label: "Nombre" },
            { key: "metodo_nombre", label: "Método de valoración" },
            { key: "cuenta", label: "Cuenta de inventario", secondary: "concepto_nombre" },
            { key: "activo", label: "Estado", align: "center", fit: true },
        ],
        METODOS: page.screen.metodos,
        CONCEPTOS: page.screen.conceptos.map(({ codigo, nombre, cuenta }) => ({ value: codigo, label: `${codigo} - ${nombre} (${cuenta || "sin cuenta"})` })),
        nuevo: () => ({ codigo: "", nombre: "", metodo: "promedio", concepto: "" }),
        leer: ({ codigo, nombre, metodo, concepto, activo }) => ({ codigo, nombre, metodo, concepto, activo }),
    }),
    template: `
        <catalogo-inventario titulo="Buscar Grupos del Inventario" uno="el grupo" muchos="grupos" nota="Los artículos de un grupo se valoran con el mismo método y van a la misma cuenta. El método queda fijo con el primer movimiento." :columnas="COLUMNAS" :nuevo="nuevo" :leer="leer">
            <template #default="{ datos, isNuevo }">
                <ui-input v-model="datos.codigo" label="Código" required inputmode="numeric" maxlength="4" autocomplete="off" hint="Cuatro cifras" :disabled="!isNuevo" />
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="100" autocomplete="off" />
                <ui-select v-model="datos.metodo" class="ui-span-full" label="Método de valoración" required :options="METODOS" />
                <ui-combobox class="ui-span-full" label="Concepto contable" clearable placeholder="Sin concepto: solo control administrativo" hint="De él sale la cuenta de inventario. 1514 es para lo que se consume; 1510, para lo que se vende o se entrega gratis."
                    :options="CONCEPTOS" :model-value="datos.concepto" @update:model-value="datos.concepto = $event ?? ''" />
            </template>
        </catalogo-inventario>`,
});
