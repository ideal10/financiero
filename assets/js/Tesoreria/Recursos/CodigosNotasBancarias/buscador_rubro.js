/**
 * <buscador-rubro :linea :clasificadores :presupuesto>: el rubro de
 * ingresos con su fuente y, si la cuenta la pide, la cuenta clasificadora.
 */
import { alert } from "../../../stylebook/index.js";
import { api, conNombre } from "./codigo.js";
import { vacio } from "./linea.js";

const COLUMNAS = [
    { key: "rubro", label: "Rubro", secondary: "nombre" },
    { key: "fuente", label: "Fuente", secondary: "nombre_fuente" },
    { key: "dependencia", label: "Dep.", align: "center", fit: true },
    { key: "vigencia_gasto", label: "Vig.", align: "center", fit: true },
    { key: "medio_pago", label: "Medio", align: "center", fit: true },
    { key: "saldo", label: "Saldo", format: "money" },
];
const COLUMNAS_CLASIFICADORA = [{ key: "code", label: "Código", width: "20%" }, { key: "name", label: "Nombre" }];
/** Las que da el servidor de una vez (IngresoCatalog::SEARCH_LIMIT). */
const LIMITE = 200;

const claveDe = ({ cuenta, fuente, dependencia, vigencia_gasto: vigencia, medio_pago: medio }) => [cuenta, fuente, dependencia, vigencia, medio].join("|");
const opciones = (lista) => lista.map(({ codigo, nombre }) => ({ value: codigo, label: `${codigo} - ${nombre}` }));

/** @throws {Error} con el mensaje del servidor, que muestra la ventana */
async function pedir(ruta, datos) {
    const respuesta = await api.post(ruta, datos, { quiet: true });
    if (!respuesta.status) {
        throw new Error(respuesta.msg);
    }
    return respuesta;
}

export const BuscadorRubro = {
    props: {
        /** La línea del formulario (linea.js): se le cambian la cuenta, la fuente y la clasificadora. */
        linea: { type: Object, required: true },
        clasificadores: { type: Object, required: true },
        /** La dependencia, el medio y la vigencia con que la nota registra el ingreso. */
        presupuesto: { type: Object, required: true },
    },
    data() {
        return { filtros: { ...this.presupuesto }, texto: "", listas: null, pagina: 1, paginas: 1, isCortada: false, COLUMNAS, COLUMNAS_CLASIFICADORA };
    },
    computed: {
        elegido() {
            const { cuenta, fuente } = this.linea;
            return cuenta.code === "" ? null : {
                clave: claveDe({ ...this.presupuesto, cuenta: cuenta.code, fuente: fuente.code }), rubro: [cuenta.code, fuente.code].filter(Boolean).join("-"), nombre: cuenta.name,
            };
        },
        detalle() {
            const { dependencia } = this.presupuesto;
            const seccion = this.listas?.dependencias.find(({ codigo }) => codigo === dependencia);
            return this.elegido ? `Fuente: ${conNombre(this.linea.fuente) || "sin fuente"} · Sección: ${seccion ? `${seccion.codigo} - ${seccion.nombre}` : dependencia}` : "";
        },
        campos() {
            return [
                { campo: "dependencia", label: "Dependencia", placeholder: "Todas", options: opciones(this.listas?.dependencias ?? []) },
                { campo: "vigencia_gasto", label: "Vigencia del gasto", placeholder: "Todas", options: opciones(this.listas?.vigencias ?? []) },
                { campo: "medio_pago", label: "Medio de pago", placeholder: "Todos", options: ["CSF", "SSF"] },
            ];
        },
    },
    methods: {
        async buscar(texto) {
            if (texto !== this.texto) {
                Object.assign(this, { texto, pagina: 1 });
            }
            const respuesta = await pedir("rubros", { texto, ...this.filtros, page: this.pagina, con_filtros: this.listas ? "" : "1" });
            this.listas ??= respuesta.filtros;
            this.paginas = respuesta.paginas;
            return { rows: respuesta.data.map((rubro) => ({ ...rubro, clave: claveDe(rubro) })), total: respuesta.total };
        },
        /** Otra página u otros filtros: busca cuando ya cambiaron. */
        cambiar(cambios, search) {
            Object.assign(this, { pagina: 1 }, cambios);
            this.$nextTick(search);
        },

        /** La nota siempre registra el ingreso en la misma sección, medio y vigencia: otro rubro quedaría mal. */
        async elegir(rubro) {
            const { dependencia, medio_pago: medio, vigencia_gasto: vigencia } = this.presupuesto;
            if (rubro.dependencia !== dependencia || rubro.medio_pago !== medio || String(rubro.vigencia_gasto) !== vigencia) {
                alert({
                    title: "Ese rubro no sirve para una nota bancaria", tone: "warning",
                    message: `Las notas bancarias registran el ingreso en la dependencia ${dependencia}, medio de pago ${medio} y vigencia del gasto ${vigencia}. Escoja un rubro con esos datos.`,
                });
                return;
            }
            const [cuenta, fuente] = await Promise.all([api.post("cuenta", { codigo: rubro.cuenta }), api.post("fuente", { codigo: rubro.fuente })]);
            const fallo = [cuenta, fuente].find(({ status }) => !status);
            if (fallo) {
                alert({ title: fallo.msg, tone: "warning" });
                return;
            }
            Object.assign(this.linea, {
                cuenta: { code: cuenta.cuenta.code, name: cuenta.cuenta.name }, fuente: { code: fuente.fuente.code, name: fuente.fuente.name }, clasificador: cuenta.clasificador,
                clasificadora: cuenta.cuenta.code === this.linea.cuenta.code ? this.linea.clasificadora : vacio(),
            });
            Object.assign(this, { filtros: { ...this.presupuesto }, pagina: 1 });
        },
        async buscarClasificadora(texto) {
            const { data } = await pedir("clasificadoras", { buscar: texto, clasificador: this.linea.clasificador });
            this.isCortada = data.length >= LIMITE;
            return data;
        },
    },
    template: `
        <ui-lookup label="Rubro de ingresos" required title="Rubros de ingresos" placeholder="Clic para buscar el rubro con filtros" search-placeholder="Rubro completo o una parte, nombre o fuente" code-key="rubro" name-key="nombre" row-key="clave"
            :columns="COLUMNAS" :search="buscar" :model-value="elegido" :hint="detalle" @update:model-value="elegir">
            <template #filters="{ search }">
                <ui-select v-for="{ campo, label, placeholder, options } in campos" :key="campo" :label="label" :placeholder="placeholder" :options="options" :model-value="filtros[campo]" @update:model-value="cambiar({ filtros: { ...filtros, [campo]: $event } }, search)" />
                <ui-button label="Limpiar filtros" @click="cambiar({ filtros: { dependencia: '', vigencia_gasto: '', medio_pago: '' } }, search)" />
                <ui-pagination v-if="paginas > 1" class="ui-span-full" :page="pagina" :pages="paginas" @change="cambiar({ pagina: $event }, search)" />
            </template>
        </ui-lookup>
        <ui-lookup v-if="linea.clasificador" required placeholder="Clic para buscar" search-placeholder="Código o nombre" :label="clasificadores[linea.clasificador]" :title="'Buscar ' + clasificadores[linea.clasificador]"
            :columns="COLUMNAS_CLASIFICADORA" :search="buscarClasificadora" :model-value="linea.clasificadora.code ? linea.clasificadora : null" @update:model-value="linea.clasificadora = { code: $event.code, name: $event.name }">
            <template #filters><ui-alert v-if="isCortada" class="ui-span-full" message="Se muestran los primeros resultados; precise la búsqueda." /></template>
        </ui-lookup>`,
};
