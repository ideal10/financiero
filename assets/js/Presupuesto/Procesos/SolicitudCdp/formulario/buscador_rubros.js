/**
 * <buscador-rubros :formulario :tipo :model-value>: finds a budget line with
 * the balance the request is checked against (BusquedaRubroSolicitud), by
 * words and filters or by its whole code.
 */
import { FUNCIONAMIENTO, INVERSION, MIXTO, TIPOS_PRESUPUESTO, api, conCodigo, conTipoGasto, nombreDe } from "../solicitud.js";
import { claveRubro, codigoDeRubro, esDeInversion, lineaDesdeRubro } from "./linea.js";

const COLUMNAS = [
    { key: "rubro", label: "Rubro", secondary: "detalle" },
    { key: "source", label: "Fuente", secondary: "nombre_fuente" },
    { key: "budget_section", label: "Dep.", align: "center", fit: true },
    { key: "expense_validity", label: "Vig.", align: "center", fit: true },
    { key: "payment_method", label: "Medio", align: "center", fit: true },
    { key: "saldo", label: "Saldo", format: "money" },
];
const POR_PAGINA = 100;
const filtrosVacios = () => ({ dependencia: "", vigencia_gasto: "", medio_pago: "", sector: "", programa: "", producto: "" });
/** A whole code starts with digits and is long; the words of a search are not. */
const pareceCodigo = (texto) => /^\d[\w.-]{14,}$/.test(texto);

const conNombre = (lista) => lista.map(({ codigo, nombre }) => ({ value: codigo, label: `${codigo} - ${nombre}` }));

/** The rows of `rubros` with what the form tells them apart by. */
const filasDe = (respuesta) => respuesta.data.map((rubro) => ({
    ...rubro,
    clave: claveRubro(lineaDesdeRubro(rubro)),
    detalle: [rubro.nombre, rubro.program && `Indicador ${rubro.program} - ${rubro.nombre_indicador}`, rubro.goal && `Meta ${rubro.goal}`].filter(Boolean).join(" · "),
}));

/** @throws {Error} with the message of the server */
async function pedirRubros(formulario, tipo, datos) {
    const respuesta = await api.post("rubros", {
        budget_type: tipo, expense_type: tipo !== INVERSION && conTipoGasto(formulario.datos.budget_type) ? formulario.datos.expense_type : "",
        page: 1, per_page: POR_PAGINA, request_id: formulario.guardada?.id, ...datos,
    }, { quiet: true });
    if (!respuesta.status) {
        throw new Error(respuesta.msg);
    }
    return respuesta;
}

/**
 * The budget line a line of the form was made from, with its balance.
 *
 * @throws {Error} with the message of the server, or that it has no budget
 */
export async function rubroDe(formulario, linea) {
    const { budget_type: tipo } = formulario.datos;
    // One of investment is looked up by its data: in an entity that budgets with goals, the code the server knows has the goal.
    const respuesta = await (esDeInversion(linea)
        ? pedirRubros(formulario, INVERSION, { texto: linea.project, producto: linea.program.slice(0, 7), dependencia: linea.budget_section, vigencia_gasto: linea.expense_validity, medio_pago: linea.payment_method })
        : pedirRubros(formulario, tipo === MIXTO ? FUNCIONAMIENTO : tipo, { rubro: codigoDeRubro(linea) }));
    const rubro = filasDe(respuesta).find(({ clave }) => clave === claveRubro(linea));
    if (!rubro) {
        throw new Error(`El rubro ${codigoDeRubro(linea)} no tiene presupuesto en la vigencia.`);
    }
    return rubro;
}

export const BuscadorRubros = {
    /** tipo: the budget type of the line; in a mixed request, the one chosen for this line. */
    props: { formulario: { type: Object, required: true }, tipo: { type: String, required: true }, modelValue: { type: Object, default: null } },
    emits: ["update:modelValue"],
    data: () => ({ filtros: filtrosVacios(), gasto: "", opciones: null, tiposGasto: [], COLUMNAS }),
    computed: {
        esInversion() {
            return this.tipo === INVERSION;
        },
        esMixta() {
            return this.formulario.datos.budget_type === MIXTO;
        },
        /** The filters of this type of line, each with what it offers. */
        listas() {
            const { dependencias = [], vigencias = [], sectores = [], programas = [], productos = [] } = this.opciones ?? {};
            const { sector, programa } = this.filtros;
            return [
                { campo: "dependencia", label: "Dependencia", options: conNombre(dependencias) },
                { campo: "vigencia_gasto", label: "Vigencia del gasto", options: conNombre(vigencias) },
                { campo: "medio_pago", label: "Medio de pago", options: ["CSF", "SSF"] },
                ...(this.esInversion ? [
                    { campo: "sector", label: "Sector", options: conNombre(sectores), limpia: ["programa", "producto"] },
                    { campo: "programa", label: "Programa", options: conNombre(programas.filter((opcion) => !sector || opcion.sector === sector)), limpia: ["producto"] },
                    { campo: "producto", label: "Producto", options: conNombre(productos.filter((opcion) => !programa || opcion.programa === programa)) },
                ] : []),
            ];
        },
        clavesAgregadas() {
            return this.formulario.lineas.map(claveRubro);
        },
    },
    watch: {
        tipo() {
            Object.assign(this, { filtros: filtrosVacios(), gasto: "", opciones: null });
        },
    },
    methods: {
        filtrar({ campo, limpia = [] }, valor, buscar) {
            Object.assign(this.filtros, Object.fromEntries(limpia.map((otro) => [otro, ""])), { [campo]: valor ?? "" });
            this.$nextTick(buscar);
        },
        tono(rubro) {
            return rubro.saldo <= 0 ? "danger" : this.clavesAgregadas.includes(rubro.clave) ? "success" : "";
        },
        /** The rows, saying which ones the request already has: what is added comes from the same balance. */
        conMarca(filas) {
            return filas.map((fila) => (this.clavesAgregadas.includes(fila.clave) ? { ...fila, detalle: `Ya agregado · ${fila.detalle}` } : fila));
        },
        async buscar(texto) {
            const faltaGasto = conTipoGasto(this.formulario.datos.budget_type) && this.formulario.datos.expense_type === "";
            if (faltaGasto) {
                throw new Error("Escoja primero el tipo de gasto, en el paso Soporte.");
            }
            await this.leerTiposGasto();
            const { tipo } = this;
            const codigo = texto.trim();
            const respuesta = await pedirRubros(this.formulario, tipo, { ...this.filtros, texto: codigo, ...(this.gasto ? { expense_type: this.gasto } : {}), con_filtros: this.opciones ? "" : "1" });
            if (tipo === this.tipo) {
                this.opciones ??= respuesta.filtros;
            }
            return respuesta.total === 0 && pareceCodigo(codigo) ? this.buscarCodigo(codigo) : { rows: this.conMarca(filasDe(respuesta)), total: respuesta.total };
        },
        /** One that starts with an account (2.) is of expenses; the others start with the program and are of investment. */
        async buscarCodigo(codigo) {
            const isInversion = !codigo.startsWith("2.");
            if (!this.esMixta && isInversion !== this.esInversion) {
                throw new Error(`El código es de un rubro de ${isInversion ? "inversión" : "gastos"} y la solicitud es de ${nombreDe(TIPOS_PRESUPUESTO, this.formulario.datos.budget_type).toLowerCase()}.`);
            }
            const filas = filasDe(await pedirRubros(this.formulario, this.esMixta ? (isInversion ? INVERSION : FUNCIONAMIENTO) : this.tipo, { rubro: codigo }));
            if (!filas.length) {
                throw new Error(`No se encontró el rubro ${codigo}${this.formulario.datos.expense_type ? " para el tipo de gasto escogido" : ""}.`);
            }
            return this.conMarca(filas);
        },
        /** Only in a mixed request the expense type is a filter; in the others it is the one of the request. */
        async leerTiposGasto() {
            if (this.esMixta && !this.esInversion && !this.tiposGasto.length) {
                const respuesta = await api.post("tipos-gasto", { budget_type: FUNCIONAMIENTO }, { quiet: true });
                this.tiposGasto = conCodigo(respuesta.data ?? []);
            }
        },
    },
    template: `
        <ui-lookup :label="esInversion ? 'Rubro de inversión' : 'Rubro de gastos'" required :title="esInversion ? 'Rubros de inversión' : 'Rubros de gastos'" code-key="rubro" name-key="nombre" row-key="clave" :columns="COLUMNAS" :model-value="modelValue" :search="buscar" :row-tone="tono"
            :placeholder="esInversion ? 'Clic para buscar por BPIN, proyecto o fuente, o por el código completo' : 'Clic para buscar por cuenta, nombre o fuente, o por el código completo'"
            :hint="'Código: ' + (esInversion ? 'programático-BPIN' : 'cuenta') + '-fuente-dependencia-vigencia del gasto-medio de pago'"
            :search-placeholder="esInversion ? 'Inicio del BPIN, del proyecto o de la fuente, o el código completo' : 'Inicio del código, del nombre o de la fuente, o el código completo'"
            @update:model-value="$emit('update:modelValue', $event)">
            <template #filters="{ search }">
                <ui-select v-if="esMixta && !esInversion" v-model="gasto" label="Tipo de gasto" placeholder="Todos" :options="tiposGasto" @update:model-value="$nextTick(search)" />
                <ui-combobox v-for="lista in listas" :key="lista.campo" clearable :label="lista.label" placeholder="Todos" :options="lista.options" :model-value="filtros[lista.campo]" @update:model-value="filtrar(lista, $event, search)" />
            </template>
        </ui-lookup>`,
};
