/** Almacén > Inventario permanente > Artículos (docs/es/almacen/inventario.md). */
import { mountScreen, page } from "../../stylebook/index.js";
import { CatalogoInventario } from "./catalogo.js";
import { opcion } from "./comun.js";

const CLASES = [{ value: "consumo", label: "De consumo" }, { value: "devolutivo", label: "Devolutivo" }];

mountScreen({
    components: { CatalogoInventario },
    data: () => ({
        COLUMNAS: [
            { key: "codigo", label: "Código", align: "center", fit: true },
            { key: "nombre", label: "Nombre" },
            { key: "grupo", label: "Grupo" },
            { key: "unidad", label: "Unidad", fit: true },
            { key: "unspsc", label: "UNSPSC", align: "center", fit: true },
            { key: "clase", label: "Clase", fit: true, format: (clase) => CLASES.find(({ value }) => value === clase)?.label ?? "" },
            { key: "activo", label: "Estado", align: "center", fit: true },
        ],
        CLASES,
        GRUPOS: page.screen.grupos.map(opcion),
        UNIDADES: page.screen.unidades,
        nuevo: () => ({ grupo: "", codigo: "", nombre: "", unspsc: "", unidad: "", clase: "consumo" }),
        leer: ({ grupo_id: grupo, codigo, nombre, unspsc, unidad, clase, activo }) => ({ grupo, codigo, nombre, unspsc, unidad, clase, activo }),
    }),
    template: `
        <catalogo-inventario titulo="Buscar Artículos del Inventario" uno="el artículo" muchos="artículos" nota="El código es el del grupo y el número que sigue en él. La unidad queda fija con el primer movimiento." :columnas="COLUMNAS" :nuevo="nuevo" :leer="leer">
            <template #default="{ datos, isNuevo }">
                <ui-combobox v-if="isNuevo" v-model="datos.grupo" label="Grupo" required placeholder="Seleccione" :options="GRUPOS" />
                <ui-input v-else label="Código" disabled :model-value="datos.codigo" />
                <ui-select v-model="datos.clase" label="Clase" required :options="CLASES" />
                <ui-input v-model="datos.nombre" class="ui-span-full" label="Nombre" required maxlength="300" autocomplete="off" />
                <ui-input v-model="datos.unidad" label="Unidad" required maxlength="50" list="unidades" placeholder="UNIDAD, CAJA, RESMA…" />
                <ui-input v-model="datos.unspsc" label="Código UNSPSC" inputmode="numeric" maxlength="8" autocomplete="off" hint="Ocho cifras" />
                <datalist id="unidades"><option v-for="unidad in UNIDADES" :key="unidad" :value="unidad"></option></datalist>
            </template>
        </catalogo-inventario>`,
});
