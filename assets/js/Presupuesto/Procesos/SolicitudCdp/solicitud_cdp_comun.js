/**
 * Presupuesto > Solicitud de CDP: what the create and view screen shares with others.
 * The line editor picks each budget line as the CDP básico and the budget
 * modifications do (BusquedaRubroSolicitud), with the balance the server
 * validates (SaldoSolicitudQuery) and the lists of the legacy modals; the future
 * years editor keeps the agreement and its years. Both screens post the
 * lines with the field names LineaSolicitud::fromInput() reads.
 */
export const urlBase = base_url + "/presupuesto/procesos/solicitud-cdp/";

/** Two decimals and comma thousands. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** A number typed with thousands commas. */
export const parseNumber = (texto) => {
    const valor = Number(String(texto ?? "").replace(/,/g, "").trim());
    return Number.isFinite(valor) ? valor : 0;
};

/** Two-decimal rounding, as the server compares values. */
export const round2 = (valor) => Math.round(Number(valor || 0) * 100) / 100;

/**
 * @input handler of a money field: keeps digits and up to 2 decimals, puts
 * the thousands commas while the user types and keeps the caret after the
 * same digit. Returns the formatted text, for the field's model.
 *
 * @param {InputEvent} evento
 * @returns {string}
 */
export function enMiles(evento) {
    const input = evento.target;
    const caret = input.selectionStart ?? input.value.length;
    const antes = input.value.slice(0, caret).replace(/[^\d.]/g, "").length;
    let limpio = input.value.replace(/[^\d.]/g, "");
    const punto = limpio.indexOf(".");
    if (punto >= 0) {
        limpio = limpio.slice(0, punto + 1) + limpio.slice(punto + 1).replace(/\./g, "").slice(0, 2);
    }
    const [entero, decimales] = limpio.split(".");
    let texto = entero.replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    if (decimales !== undefined) {
        texto += "." + decimales;
    }
    input.value = texto;
    let posicion = 0;
    for (let contados = 0; posicion < texto.length && contados < antes; posicion++) {
        if (texto[posicion] !== ",") {
            contados++;
        }
    }
    if (document.activeElement === input) {
        input.setSelectionRange(posicion, posicion);
    }
    return texto;
}

/**
 * The expiry of a request dated on that Y-m-d day, as
 * NuevaSolicitudCdp::expiryFor(): 120 days later, but never past December 31
 * of its year (the budget is annual).
 */
export function vencimiento(fecha) {
    if (!fecha) {
        return "";
    }
    const [anio, mes, dia] = fecha.split("-").map(Number);
    const limite = new Date(anio, mes - 1, dia + 120);
    const fin = new Date(anio, 11, 31);
    const elegido = limite > fin ? fin : limite;
    return [elegido.getFullYear(), String(elegido.getMonth() + 1).padStart(2, "0"), String(elegido.getDate()).padStart(2, "0")].join("-");
}

/** d/m/Y of a Y-m-d date. */
export const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

/**
 * POSTs the fields to one of the controller's JSON endpoints.
 *
 * @returns {Promise<{status: boolean, msg?: string}>}
 */
export async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

export const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

export const TIPOS_PRESUPUESTO = { 1: "Funcionamiento", 2: "Inversión", 3: "Funcionamiento/Inversión", 4: "Servicio a la deuda", 5: "Gastos de operación" };

export const TIPOS_CONTRATO = { 1: "Obra", 2: "Consultoría servicio", 3: "Suministro y/o compraventa", 4: "Prestación de servicios", 5: "Otro" };

/** Budget types that need an expense type (operating, debt, operation expenses). */
export const conTipoGasto = (tipo) => ["1", "4", "5"].includes(String(tipo));

/** An empty line, with the default codes of the legacy screen. */
const lineaVacia = () => ({
    budget_section: "", payment_method: "CSF", expense_validity: "", account: "", source: "", cpc: "", value: 0,
    program: "", project: "", project_id: 0, goal: "", sectoral_detail: "0", sectoral_expense: "0", public_policy: "1", certificate: 0,
    names: { budgetSection: "", expenseValidity: "", account: "", source: "", cpc: "", project: "", program: "" },
});

/** A line of SolicitudCdpQuery::find() as the editor keeps it. */
export const lineaDesdeServidor = (linea) => ({
    budget_section: linea.budgetSection, payment_method: linea.paymentMethod, expense_validity: linea.expenseValidity,
    account: linea.account, source: linea.source, cpc: linea.cpc, value: Number(linea.value), program: linea.program,
    project: linea.project, project_id: Number(linea.projectId), goal: linea.goal, sectoral_detail: linea.sectoralDetail,
    sectoral_expense: linea.sectoralExpense, public_policy: linea.publicPolicy, certificate: Number(linea.certificate ?? 0), names: { ...linea.names },
});

/** The fields of a line the server reads, without the names. */
export const lineaParaServidor = ({ names, ...linea }) => linea;

/** The budget line a line takes its balance from, as LineaSolicitud::budgetKey(). */
export const claveRubro = (l) => [l.budget_section, l.payment_method, l.expense_validity, l.program !== "" ? "" : l.account, l.source, l.program, l.project, l.goal].join("|");

/** La cuenta y el CPC no vienen en el certificado de proyecto: se escogen aquí. */
export const estaIncompleta = (l) => l.account === "";

/** El código completo del rubro, sin la meta: como lo busca `rubros` si es de funcionamiento, y para los mensajes. */
const codigoDeRubro = (l) => [...(l.program !== "" ? [l.program, l.project] : [l.account]), l.source, l.budget_section, l.expense_validity, l.payment_method].join("-");

/** The same line, as LineaSolicitud::sameAs(): every code but the value. */
const mismaLinea = (a, b) => ["budget_section", "payment_method", "expense_validity", "account", "source", "cpc", "program", "project", "goal", "sectoral_detail", "sectoral_expense", "public_policy"]
    .every((campo) => String(a[campo]) === String(b[campo]));

/**
 * <modal-lista titulo :filas columnas @elegir @cerrar>: a searchable list
 * of {code, name, ...} rows, as the legacy modals of the screen.
 */
export const ModalLista = {
    props: {
        titulo: { type: String, required: true },
        filas: { type: Array, required: true },
        columnas: { type: Array, default: () => [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }] },
    },
    emits: ["elegir", "cerrar"],
    data() {
        return { texto: "" };
    },
    computed: {
        filtradas() {
            const texto = this.texto.trim().toLowerCase();
            if (texto === "") {
                return this.filas;
            }
            return this.filas.filter((fila) => this.columnas.some((columna) => String(fila[columna.campo] ?? "").toLowerCase().includes(texto)));
        },
    },
    mounted() {
        this.$nextTick(() => this.$refs.buscar?.focus());
    },
    template: `
        <div class="modal" style="display: flex;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ titulo }}</h5>
                        <button type="button" @click="$emit('cerrar')" class="btn btn-close"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-control m-0 mb-3">
                            <input ref="buscar" type="search" v-model="texto" placeholder="Buscar código o nombre">
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr><th v-for="columna in columnas" :key="columna.campo">{{ columna.titulo }}</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(fila, indice) in filtradas" :key="indice" class="cursor-pointer" @click="$emit('elegir', fila)">
                                        <td v-for="columna in columnas" :key="columna.campo">{{ fila[columna.campo] }}</td>
                                    </tr>
                                    <tr v-if="!filtradas.length"><td :colspan="columnas.length" class="text-center">Sin resultados.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>`,
};

/** Los filtros del buscador de rubros (FiltrosRubro), vacíos. */
const filtrosRubroVacios = () => ({ dependencia: "", vigencia_gasto: "", medio_pago: "", sector: "", programa: "", producto: "" });

/** Un rubro del buscador con los campos de la línea que forman su clave. */
const lineaDeRubro = (r) => ({
    budget_section: r.budget_section, payment_method: r.payment_method, expense_validity: r.expense_validity, account: r.account,
    source: r.source, program: r.program, project: r.project, project_id: r.project_id, goal: r.goal,
});

/**
 * <buscador-rubros :tipo :tipo-gasto :tipos-gasto :solicitud :elegido
 * :agregados :texto-inicial @elegir @cerrar>: el buscador de rubros con
 * filtros del CDP básico y de las modificaciones presupuestales, con el
 * saldo de la solicitud. `tipo` es el tipo de presupuesto del rubro y
 * `tipoGasto`, el de la solicitud, que limita las cuentas; en una solicitud
 * mixta se escoge aquí, entre `tiposGasto`. `elegido` y `agregados` son
 * claves de rubro (claveRubro()).
 */
export const BuscadorRubros = {
    props: {
        tipo: { type: String, required: true },
        tipoGasto: { type: String, default: "" },
        tiposGasto: { type: Array, default: () => [] },
        solicitud: { type: Number, default: 0 },
        elegido: { type: String, default: "" },
        agregados: { type: Array, default: () => [] },
        textoInicial: { type: String, default: "" },
    },
    emits: ["elegir", "cerrar"],
    data() {
        return {
            texto: this.textoInicial, gasto: "", filtros: filtrosRubroVacios(), filas: [], total: 0, pagina: 1, paginas: 1, cargando: true, pausa: null, consulta: 0,
            opciones: { dependencias: [], vigencias: [], sectores: [], programas: [], productos: [] },
        };
    },
    computed: {
        esInversion() {
            return this.tipo === "2";
        },
        programas() {
            return this.opciones.programas.filter((p) => !this.filtros.sector || p.sector === this.filtros.sector);
        },
        productos() {
            return this.opciones.productos.filter((p) => !this.filtros.programa || p.programa === this.filtros.programa);
        },
        hayFiltros() {
            return this.texto !== "" || this.gasto !== "" || Object.values(this.filtros).some((valor) => valor !== "");
        },
    },
    mounted() {
        this.buscar(1, true);
        this.$nextTick(() => this.$refs.buscar?.focus());
    },
    beforeUnmount() {
        clearTimeout(this.pausa);
    },
    methods: {
        formatNumber,
        clave(rubro) {
            return claveRubro(lineaDeRubro(rubro));
        },
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(1), 300);
        },
        limpiar() {
            this.texto = this.gasto = "";
            this.filtros = filtrosRubroVacios();
            this.buscar(1);
        },
        /** Una página de rubros; si mientras tanto se pidió otra, no se muestra. */
        async buscar(pagina = 1, conFiltros = false) {
            clearTimeout(this.pausa);
            const consulta = ++this.consulta;
            this.cargando = true;
            const respuesta = await post("rubros", {
                budget_type: this.tipo, expense_type: this.tipoGasto || this.gasto, texto: this.texto, page: pagina, per_page: 25, ...this.filtros,
                con_filtros: conFiltros ? "1" : "", request_id: this.solicitud || "",
            });
            if (respuesta.filtros) {
                this.opciones = respuesta.filtros;
            }
            if (consulta !== this.consulta) {
                return;
            }
            this.cargando = false;
            if (!respuesta.status) {
                this.filas = [];
                this.total = 0;
                alerta(respuesta.msg, "error");
                return;
            }
            this.filas = respuesta.data;
            this.total = respuesta.total;
            this.pagina = pagina;
            this.paginas = respuesta.paginas;
        },
    },
    template: `
        <div class="modal" style="display: flex;">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Rubros de {{ esInversion ? 'inversión' : 'gastos' }}<template v-if="tipoGasto"> · tipo de gasto {{ tipoGasto }}</template></h5>
                        <button type="button" @click="$emit('cerrar')" class="btn btn-close"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="formulario-fila">
                            <div class="form-control campo-xl">
                                <label class="form-label">Buscar:</label>
                                <input ref="buscar" type="search" v-model="texto" :placeholder="esInversion ? 'Inicio del BPIN, del proyecto o de la fuente' : 'Inicio del código, del nombre o de la fuente'"
                                    @input="buscarConPausa()" @keyup.enter="buscar(1)">
                            </div>
                            <div class="form-control campo-lg">
                                <label class="form-label">Dependencia:</label>
                                <select v-model="filtros.dependencia" @change="buscar(1)">
                                    <option value="">Todas</option>
                                    <option v-for="d in opciones.dependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-md">
                                <label class="form-label">Vigencia del gasto:</label>
                                <select v-model="filtros.vigencia_gasto" @change="buscar(1)">
                                    <option value="">Todas</option>
                                    <option v-for="v in opciones.vigencias" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-sm">
                                <label class="form-label">Medio de pago:</label>
                                <select v-model="filtros.medio_pago" @change="buscar(1)">
                                    <option value="">Todos</option>
                                    <option value="CSF">CSF</option>
                                    <option value="SSF">SSF</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="!esInversion && !tipoGasto && tiposGasto.length" class="formulario-fila">
                            <div class="form-control campo-lg">
                                <label class="form-label">Tipo de gasto:</label>
                                <select v-model="gasto" @change="buscar(1)">
                                    <option value="">Todos</option>
                                    <option v-for="t in tiposGasto" :key="t.code" :value="t.code">{{ t.code }} - {{ t.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="esInversion" class="formulario-fila">
                            <div class="form-control campo-lg">
                                <label class="form-label">Sector:</label>
                                <select v-model="filtros.sector" @change="filtros.programa = filtros.producto = ''; buscar(1)">
                                    <option value="">Todos</option>
                                    <option v-for="s in opciones.sectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-lg">
                                <label class="form-label">Programa:</label>
                                <select v-model="filtros.programa" @change="filtros.producto = ''; buscar(1)">
                                    <option value="">Todos</option>
                                    <option v-for="p in programas" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-lg">
                                <label class="form-label">Producto:</label>
                                <select v-model="filtros.producto" @change="buscar(1)">
                                    <option value="">Todos</option>
                                    <option v-for="p in productos" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="resumen-busqueda">
                            <span>Resultados: <strong>{{ total }}</strong> · clic en una fila para escoger el rubro</span>
                            <button v-if="hayFiltros" type="button" class="btn btn-primary btn-sm" @click="limpiar()">Limpiar filtros</button>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Rubro</th>
                                        <th>Fuente</th>
                                        <th style="width: 1%;">Dep.</th>
                                        <th style="width: 1%;">Vig.</th>
                                        <th style="width: 1%;">Medio</th>
                                        <th style="width: 1%;">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(rubro, i) in filas" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': clave(rubro) === elegido, 'fila-agregada': agregados.includes(clave(rubro)) }"
                                        :title="agregados.includes(clave(rubro)) ? 'Ya está en la solicitud: lo que agregue sale del mismo saldo' : 'Clic para escoger el rubro'" @click="$emit('elegir', rubro)">
                                        <td>
                                            <div class="fw-bold">{{ rubro.rubro }}
                                                <span v-if="clave(rubro) === elegido" class="badge badge-success">Elegido</span>
                                                <span v-else-if="agregados.includes(clave(rubro))" class="badge badge-warning">Ya agregado</span>
                                            </div>
                                            <div class="celda-secundaria">{{ rubro.nombre }}</div>
                                            <div v-if="rubro.program" class="celda-secundaria">Indicador {{ rubro.program }} - {{ rubro.nombre_indicador }}<template v-if="rubro.goal"> · Meta {{ rubro.goal }}</template></div>
                                        </td>
                                        <td>{{ rubro.source }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                                        <td class="text-center" :title="rubro.nombre_dependencia">{{ rubro.budget_section }}</td>
                                        <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.expense_validity }}</td>
                                        <td class="text-center">{{ rubro.payment_method }}</td>
                                        <td class="text-right text-nowrap" :class="{ 'text-danger': rubro.saldo <= 0 }">\${{ formatNumber(rubro.saldo) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-if="cargando" class="text-center fw-normal">Cargando…</p>
                            <p v-else-if="!filas.length" class="text-center fw-normal">No hay rubros con presupuesto en la vigencia que coincidan con la búsqueda.</p>
                        </div>
                        <div v-if="paginas > 1" class="list-pagination-container">
                            <p>Página {{ pagina }} de {{ paginas }}</p>
                            <ul class="list-pagination">
                                <li v-show="pagina > 1" @click="buscar(pagina - 1)">&lt;</li>
                                <li class="active">{{ pagina }}</li>
                                <li v-show="pagina < paginas" @click="buscar(pagina + 1)">&gt;</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>`,
};

/**
 * <campo-codigo etiqueta :codigo :nombre @codigo @abrir>: un clasificador
 * del rubro, como en el CDP básico: el código se escribe o se busca con
 * doble clic, y al lado va su nombre.
 */
const CampoCodigo = {
    props: {
        etiqueta: { type: String, required: true },
        codigo: { type: String, default: "" },
        nombre: { type: String, default: "" },
    },
    emits: ["codigo", "abrir"],
    template: `
        <div class="form-control">
            <label class="form-label">{{ etiqueta }}<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar" :value="codigo" :aria-label="etiqueta" autocomplete="off"
                    @change="$emit('codigo', $event.target.value.trim(), $event.target)" @dblclick="$emit('abrir')" @keydown.enter.prevent="$event.target.blur()">
                <input type="text" :value="nombre" :title="nombre" disabled>
            </div>
        </div>`,
};

/**
 * <editor-lineas v-model="lineas" :catalogos :tipo-presupuesto :tipo-gasto
 * :solicitud @sector>: the table of budget lines and the form that adds
 * one, with the steps of the CDP básico (Vistas/…/Cdp/_rubro.php): the
 * expense type, the whole budget line, and its classifiers and value. The balance shown is the server's (excluding the request itself
 * when it is being edited) less what the other lines on screen already
 * take from the same budget line; the server checks it again on save.
 */
export const EditorLineas = {
    components: { ModalLista, BuscadorRubros, CampoCodigo },
    props: {
        modelValue: { type: Array, required: true },
        catalogos: { type: Object, required: true },
        tipoPresupuesto: { type: String, default: "" },
        tipoGasto: { type: String, default: "" },
        sector: { type: String, default: "" },
        solicitud: { type: Number, default: 0 },
        editable: { type: Boolean, default: true },
        /** Los certificados de proyecto de la solicitud (CertificadoParaSolicitud::toArray()): limitan los rubros que salen de ellos. */
        certificados: { type: Array, default: () => [] },
    },
    emits: ["update:modelValue", "sector"],
    data() {
        return {
            linea: lineaVacia(), tipoLinea: "1", tiposGastoLinea: [], rubro: null, codigoRubro: "", leyendo: false, textoBuscador: "", valorTexto: "",
            cuentas: [], cpcs: [], modal: "", formulario: false,
            /** El renglón que se completa o corrige; -1 si se agrega uno. */
            indiceEditado: -1,
            /** Los renglones en que ya se repartió el rubro abierto, uno por cuenta y CPC. */
            partes: [],
        };
    },
    computed: {
        lineas() {
            return this.modelValue;
        },
        /** El tipo de presupuesto del rubro: el de la solicitud o, en una mixta, "1" o "2" según el botón. */
        tipo() {
            if (this.tipoPresupuesto === "3") {
                return this.tipoLinea;
            }
            return this.tipoPresupuesto;
        },
        esInversion() {
            return this.tipo === "2";
        },
        /** Los botones del tipo de gasto: en una solicitud mixta se escoge; en las demás lo fija el encabezado. */
        tiposRubro() {
            const nombres = { 1: "Funcionamiento", 2: "Inversión", 4: "Servicio de la deuda", 5: "Gastos de operación" };
            const tipos = this.tipoPresupuesto === "3" ? ["1", "2"] : [this.tipoPresupuesto];
            return tipos.map((id) => ({ id, nombre: nombres[id] ?? "" }));
        },
        /** El tipo de gasto del encabezado (cuenta de nivel 3), que limita las cuentas de los rubros. */
        gastoCuentas() {
            return conTipoGasto(this.tipoPresupuesto) ? this.tipoGasto : "";
        },
        clavesAgregadas() {
            return this.lineas.map(claveRubro);
        },
        total() {
            return round2(this.lineas.reduce((suma, l) => suma + Number(l.value), 0));
        },
        /** The balance less the other lines on screen on the same budget line. */
        disponible() {
            if (this.rubro === null) {
                return 0;
            }
            const clave = claveRubro(this.linea);
            const saldo = round2(Number(this.rubro.saldo) - this.otras.filter((l) => claveRubro(l) === clave).reduce((suma, l) => suma + Number(l.value), 0));
            return Math.min(saldo, this.restanteCertificado(this.linea, this.otras));
        },
        isEditando() {
            return this.indiceEditado >= 0;
        },
        /** Las demás líneas: todas, menos la que se está editando, y las partes ya repartidas. */
        otras() {
            return [...this.lineas.filter((_, i) => i !== this.indiceEditado), ...this.partes];
        },
        repartido() {
            return round2(this.partes.reduce((suma, l) => suma + l.value, 0));
        },
        /** Lo que falta repartir del valor que tenía el renglón que se edita. */
        porRepartir() {
            return this.isEditando ? Math.max(0, round2(Number(this.lineas[this.indiceEditado]?.value ?? 0) - this.repartido)) : 0;
        },
        /** Un rubro de gastos cuya cuenta no lleva CPC es un solo renglón. */
        puedeRepartir() {
            return this.esInversion || this.cpcs.length > 0;
        },
        sectorDetallado() {
            const entidad = this.catalogos.entidad ?? {};
            return ["19", "22"].includes(this.sector) && entidad.order === "Dptal" && entidad.entityType === "EG";
        },
        tituloModal() {
            return { cuenta: "Cuentas CCPET", cpc: "CPC", detalle: "Detalle sectorial", gasto: "Sectorial de gasto", politica: "Políticas públicas" }[this.modal] ?? "";
        },
        filasModal() {
            return {
                cuenta: this.cuentas, cpc: this.cpcs, detalle: this.catalogos.detalles_sectoriales ?? [],
                gasto: this.catalogos.sectoriales_gasto ?? [], politica: this.catalogos.politicas_publicas ?? [],
            }[this.modal] ?? [];
        },
        columnasModal() {
            if (this.modal === "detalle") {
                return [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }, { campo: "group", titulo: "Grupo" }, { campo: "sector", titulo: "Sector" }];
            }
            return [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }];
        },
    },
    watch: {
        tipoPresupuesto() {
            this.tipoLinea = "1";
            this.limpiar();
        },
        tipoGasto() {
            this.limpiar();
        },
    },
    methods: {
        formatNumber,
        enMiles,
        claveDe: claveRubro,
        nombre(lista, codigo) {
            return (this.catalogos[lista] ?? []).find((item) => String(item.code) === String(codigo))?.name ?? "";
        },
        /** Descarta el rubro elegido y sus clasificadores. */
        limpiar() {
            this.linea = lineaVacia();
            this.rubro = null;
            this.valorTexto = "";
            this.cpcs = [];
            this.indiceEditado = -1;
            this.partes = [];
        },
        cerrarFormulario() {
            this.formulario = false;
            this.limpiar();
        },
        certificadoDe(linea) {
            return this.certificados.find((certificado) => certificado.id === linea.certificate) ?? null;
        },
        /** Lo que le queda por solicitar al certificado de la línea, sin las otras; sin certificado no hay límite. */
        restanteCertificado(linea, otras) {
            if (!linea.certificate) {
                return Infinity;
            }
            const clave = claveRubro(linea);
            const rubro = this.certificadoDe(linea)?.lines.find((item) => claveRubro(lineaDesdeServidor(item.line)) === clave);
            return round2(Number(rubro?.available ?? 0) - otras.filter((l) => l.certificate === linea.certificate && claveRubro(l) === clave).reduce((suma, l) => suma + Number(l.value), 0));
        },
        superaCertificado(linea, indice) {
            return this.editable && Number(linea.value) > this.restanteCertificado(linea, this.lineas.filter((_, i) => i !== indice));
        },
        estaIncompleta,
        /** Completa o corrige un renglón: su rubro no cambia, sí la cuenta, los clasificadores y el valor. */
        async editar(indice) {
            if (this.leyendo) {
                return;
            }
            const linea = this.lineas[indice];
            this.leyendo = true;
            const deInversion = linea.program !== "";
            // El de inversión se busca por sus datos y no por su código: si la entidad maneja metas, el código que reconoce el servidor lleva la meta.
            const respuesta = await post("rubros", {
                ...(deInversion
                    ? { budget_type: "2", expense_type: "", texto: linea.project, producto: linea.program.slice(0, 7), dependencia: linea.budget_section, vigencia_gasto: linea.expense_validity, medio_pago: linea.payment_method }
                    : { budget_type: this.tipoPresupuesto === "3" ? "1" : this.tipoPresupuesto, expense_type: this.gastoCuentas, rubro: codigoDeRubro(linea) }),
                page: 1,
                per_page: 100,
                request_id: this.solicitud || "",
            });
            this.leyendo = false;
            const rubro = respuesta.status ? respuesta.data.find((r) => claveRubro(lineaDeRubro(r)) === claveRubro(linea)) : null;
            if (!rubro) {
                alerta(respuesta.status ? "El rubro " + codigoDeRubro(linea) + " no tiene presupuesto en la vigencia." : respuesta.msg, "error");
                return;
            }
            this.tipoLinea = linea.program !== "" ? "2" : "1";
            this.limpiar();
            this.rubro = rubro;
            this.indiceEditado = indice;
            this.linea = { ...linea, names: { ...linea.names } };
            this.valorTexto = formatNumber(linea.value);
            this.formulario = true;
            if (this.esInversion) {
                this.$emit("sector", rubro.sector, rubro.nombre_sector);
            }
            if (linea.account !== "") {
                await this.leerCpcs();
            }
            this.$nextTick(() => this.$refs.formulario?.scrollIntoView({ block: "start" }));
        },
        abrirFormulario() {
            if (this.tipoPresupuesto === "") {
                alerta("Debe seleccionar primero el tipo de presupuesto");
                return;
            }
            this.formulario = true;
        },
        elegirTipoLinea(tipo) {
            if (tipo !== this.tipo) {
                this.tipoLinea = tipo;
                this.limpiar();
            }
        },
        /** Si falta el tipo de gasto del encabezado, lo dice: sin él no se sabe qué cuentas se pueden usar. */
        faltaTipoGasto() {
            if (conTipoGasto(this.tipoPresupuesto) && this.tipoGasto === "") {
                alerta("Debe seleccionar primero el tipo de gasto");
                return true;
            }
            return false;
        },
        async abrirRubros(texto = "") {
            if (this.faltaTipoGasto()) {
                return;
            }
            if (this.tipoPresupuesto === "3" && !this.esInversion && !this.tiposGastoLinea.length) {
                const respuesta = await post("tipos-gasto", { budget_type: "1" });
                this.tiposGastoLinea = respuesta.status ? respuesta.data : [];
            }
            this.textoBuscador = texto;
            this.modal = "rubro";
        },
        /**
         * Busca el rubro escrito completo, como se muestra o sin formato
         * (CatalogoRubros::coincideCon()). El que empieza por cuenta (2.) es
         * de gastos; los demás empiezan por el programático y son de
         * inversión. Enter y salir del campo llegan los dos: solo se lee una vez.
         */
        async leerRubro() {
            const codigo = this.codigoRubro.trim();
            if (codigo === "" || this.leyendo || this.faltaTipoGasto()) {
                return;
            }
            const inversion = !/^2\./.test(codigo);
            if (this.tipoPresupuesto === "3") {
                this.elegirTipoLinea(inversion ? "2" : "1");
            } else if (inversion !== this.esInversion) {
                alerta("El código es de un rubro de " + (inversion ? "inversión" : "gastos") + " y la solicitud es de " + TIPOS_PRESUPUESTO[this.tipoPresupuesto].toLowerCase() + ".");
                return;
            }
            this.leyendo = true;
            const respuesta = await post("rubros", { budget_type: this.tipo, expense_type: this.gastoCuentas, rubro: codigo, page: 1, per_page: 25, request_id: this.solicitud || "" });
            this.leyendo = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            if (!respuesta.data.length) {
                this.limpiar();
                alerta("No se encontró el rubro " + codigo + " con presupuesto en la vigencia" + (this.gastoCuentas ? " para el tipo de gasto " + this.gastoCuentas : "") + ".");
                return;
            }
            this.codigoRubro = "";
            if (respuesta.data.length > 1) {
                this.abrirRubros(respuesta.data[0].project || respuesta.data[0].account);
                return;
            }
            this.elegirRubro(respuesta.data[0]);
        },
        /** Llena la línea con el rubro: sus códigos, sus nombres y su saldo; la cuenta de inversión se escoge aparte. */
        async elegirRubro(rubro) {
            this.modal = "";
            this.limpiar();
            this.rubro = rubro;
            Object.assign(this.linea, lineaDeRubro(rubro));
            Object.assign(this.linea.names, {
                budgetSection: rubro.nombre_dependencia, expenseValidity: rubro.nombre_vigencia, source: rubro.nombre_fuente,
                account: this.esInversion ? "" : rubro.nombre, project: this.esInversion ? rubro.nombre : "", program: rubro.nombre_indicador,
            });
            if (this.esInversion) {
                // Si es de un certificado de la solicitud, sale de él mientras le quede.
                this.linea.certificate = this.certificados.find((certificado) => this.restanteCertificado({ ...this.linea, certificate: certificado.id }, this.lineas) > 0)?.id ?? 0;
                this.$emit("sector", rubro.sector, rubro.nombre_sector);
            } else {
                await this.leerCpcs();
            }
            this.$nextTick(() => this.$refs.valorRubro?.focus());
        },
        /** Los CPC de la cuenta elegida, vacío si no lleva. */
        async leerCpcs() {
            const cuenta = this.linea.account;
            const respuesta = await post("cpc", { account: cuenta });
            if (cuenta === this.linea.account) {
                this.cpcs = respuesta.status ? respuesta.data : [];
            }
        },
        /** Las cuentas CCPET de inversión, que se leen la primera vez que hacen falta. */
        async leerCuentas() {
            if (this.cuentas.length) {
                return true;
            }
            const respuesta = await post("cuentas", { line_type: "2", expense_type: "" });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return false;
            }
            this.cuentas = respuesta.data;
            return true;
        },
        async abrirLista(modal) {
            if (modal === "cuenta" && !(await this.leerCuentas())) {
                return;
            }
            this.modal = modal;
        },
        /** Un código escrito a mano: debe estar en la lista que abre el doble clic; si no, vuelve el anterior. */
        async escribirCodigo(modal, codigo, input) {
            const campo = { cuenta: "account", cpc: "cpc", detalle: "sectoral_detail", gasto: "sectoral_expense", politica: "public_policy" }[modal];
            const anterior = this.linea[campo];
            if (modal === "cuenta" && !(await this.leerCuentas())) {
                input.value = anterior;
                return;
            }
            const lista = {
                cuenta: this.cuentas, cpc: this.cpcs, detalle: this.catalogos.detalles_sectoriales ?? [],
                gasto: this.catalogos.sectoriales_gasto ?? [], politica: this.catalogos.politicas_publicas ?? [],
            }[modal];
            const fila = lista.find((item) => String(item.code) === codigo);
            if (!fila) {
                input.value = anterior;
                if (modal === "cpc" && codigo !== "" && lista.some((item) => String(item.code).startsWith(codigo))) {
                    alerta("El código " + codigo + " tiene códigos más largos: escoja uno de ellos, el CPC va siempre en el último nivel.");
                } else if (codigo !== "") {
                    alerta("Código incorrecto. El código " + codigo + " no existe o no se puede usar en este rubro.");
                }
                return;
            }
            this.elegir(fila, modal);
            input.value = this.linea[campo];
        },
        elegir(fila, modal = this.modal) {
            const codigo = String(fila.code);
            this.modal = "";
            if (modal === "cuenta") {
                this.linea.account = codigo;
                this.linea.names.account = fila.name;
                this.linea.cpc = this.linea.names.cpc = "";
                this.leerCpcs();
                return;
            }
            if (modal === "detalle" && this.sectorDetallado && codigo === "0") {
                alerta("El detalle sectorial debe ser distinto a 0");
                return;
            }
            if (modal === "gasto" && this.sector === "19" && codigo === "0") {
                alerta("El sectorial gasto debe ser distinto a 0");
                return;
            }
            if (modal === "cpc") {
                this.linea.names.cpc = fila.name;
            }
            this.linea[{ cpc: "cpc", detalle: "sectoral_detail", gasto: "sectoral_expense", politica: "public_policy" }[modal]] = codigo;
        },
        /** Con partes ya repartidas, cómo terminar sin repartir el valor que queda escrito. */
        pistaReparto() {
            return this.partes.length ? "Escójalo para los $" + this.valorTexto + " que faltan, o borre ese valor para dejar solo lo repartido." : "";
        },
        /** El renglón del formulario, revisado; null, con el motivo a la vista, si le falta algo. */
        lineaRevisada() {
            if (this.rubro === null) {
                alerta("Falta escoger el rubro presupuestal.");
                return null;
            }
            const l = { ...this.linea, names: { ...this.linea.names }, value: round2(parseNumber(this.valorTexto)) };
            if (this.otras.some((otra) => mismaLinea(otra, l))) {
                alerta("Este detalle ya ha sido agregado");
                return null;
            }
            if (l.account === "") {
                alerta("Falta incluir valor CCPET. " + this.pistaReparto());
                return null;
            }
            const faltan = [l.budget_section, l.payment_method, l.expense_validity, l.source].some((v) => v === "") || l.value <= 0
                || (this.esInversion && (l.program === "" || l.project === "" || l.sectoral_detail === "" || l.public_policy === ""));
            if (faltan) {
                alerta("Todos los campos con (*) son obligatorios");
                return null;
            }
            if (this.cpcs.length && l.cpc === "") {
                alerta("Falta incluir el cpc. " + this.pistaReparto());
                return null;
            }
            if (this.esInversion && this.sectorDetallado && l.sectoral_detail === "0") {
                alerta("El detalle sectorial debe ser distinto a 0");
                return null;
            }
            if (this.esInversion && this.sectorDetallado && this.sector === "19" && l.sectoral_expense === "0") {
                alerta("El sectorial gasto debe ser distinto a 0");
                return null;
            }
            if (l.value > this.disponible) {
                alerta("El valor no puede ser mayor al disponible: quedan $" + formatNumber(this.disponible) + " en el rubro" + (l.certificate ? ", entre su saldo y lo que le falta por solicitar al certificado" : "") + ".");
                return null;
            }
            return l;
        },
        /** Pasa el renglón a las partes y deja el formulario listo para el siguiente: la misma cuenta con otro CPC, u otra cuenta. */
        otraParte() {
            const l = this.lineaRevisada();
            if (l === null) {
                return;
            }
            this.partes.push(l);
            this.linea.cpc = this.linea.names.cpc = "";
            if (!this.cpcs.length) {
                this.linea.account = this.linea.names.account = "";
            }
            this.valorTexto = this.porRepartir > 0 ? formatNumber(this.porRepartir) : "";
        },
        quitarParte(indice) {
            this.partes.splice(indice, 1);
            if (this.isEditando) {
                this.valorTexto = formatNumber(this.porRepartir);
            }
        },
        /** Lleva a la tabla las partes y el renglón del formulario, si se empezó otro. */
        agregar() {
            const sinEmpezar = this.partes.length > 0 && parseNumber(this.valorTexto) === 0 && (this.linea.account === "" || this.linea.cpc === "");
            const ultima = sinEmpezar ? null : this.lineaRevisada();
            if (!sinEmpezar && ultima === null) {
                return;
            }
            const nuevas = ultima === null ? this.partes : [...this.partes, ultima];
            if (!this.isEditando) {
                this.$emit("update:modelValue", [...this.lineas, ...nuevas]);
                this.limpiar();
                return;
            }
            const lineas = this.lineas.flatMap((otra, i) => (i === this.indiceEditado ? nuevas : [otra]));
            this.$emit("update:modelValue", lineas);
            this.cerrarFormulario();
            // Al completar uno sigue con el próximo que falte.
            const siguiente = lineas.findIndex(estaIncompleta);
            if (siguiente >= 0) {
                this.$nextTick(() => this.editar(siguiente));
            }
        },
        quitar(indice) {
            this.cerrarFormulario();
            this.$emit("update:modelValue", this.lineas.filter((_, i) => i !== indice));
        },
        cambiarValor(indice, texto) {
            const lineas = this.lineas.map((l, i) => (i === indice ? { ...l, value: round2(parseNumber(texto)) } : l));
            this.$emit("update:modelValue", lineas);
        },
    },
    template: `
        <div class="solicitud-cdp__editor">
            <modal-lista v-if="modal && modal !== 'rubro'" :titulo="tituloModal" :filas="filasModal" :columnas="columnasModal" @elegir="elegir" @cerrar="modal = ''"></modal-lista>
            <buscador-rubros v-if="modal === 'rubro'" :tipo="tipo" :tipo-gasto="gastoCuentas" :tipos-gasto="tiposGastoLinea" :solicitud="solicitud" :texto-inicial="textoBuscador"
                :elegido="rubro ? claveDe(linea) : ''" :agregados="clavesAgregadas" @elegir="elegirRubro" @cerrar="modal = ''"></buscador-rubros>

            <div v-if="editable && formulario" ref="formulario" class="solicitud-cdp__rubro">
                <header class="panel-formulario__encabezado">
                    <h2>{{ isEditando ? (estaIncompleta(lineas[indiceEditado]) ? 'Completar el rubro' : 'Editar el rubro') : 'Agregar rubro' }}</h2>
                    <span class="panel-formulario__etiqueta" title="Formato del código del rubro">{{ esInversion ? 'Programático-BPIN-fuente-dependencia-vigencia del gasto-medio de pago' : 'Cuenta-fuente-dependencia-vigencia del gasto-medio de pago' }}</span>
                    <button type="button" class="btn btn-white" @click="cerrarFormulario()">Cerrar</button>
                </header>

                <template v-if="!isEditando">
                <p class="panel-formulario__paso"><span>1</span>Tipo de gasto</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <div class="segmentado" role="radiogroup" aria-label="Tipo de gasto">
                            <button v-for="t in tiposRubro" :key="t.id" type="button" role="radio" :aria-checked="tipo === t.id"
                                :class="{ 'segmentado--activo': tipo === t.id }" @click="elegirTipoLinea(t.id)">{{ t.nombre }}</button>
                        </div>
                        <p v-if="tipoPresupuesto !== '3'" class="celda-secundaria">Es el de la solicitud<template v-if="gastoCuentas">, con las cuentas {{ gastoCuentas }}</template>.</p>
                    </div>
                </div>

                <p class="panel-formulario__paso"><span>2</span>Rubro</p>
                <div class="panel-formulario__rejilla">
                    <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': rubro }" role="button" tabindex="0"
                        @click="abrirRubros()" @keydown.enter.prevent="abrirRubros()" @keydown.space.prevent="abrirRubros()">
                        <span class="selector-catalogo__etiqueta">Rubro de {{ esInversion ? 'inversión' : 'gastos' }}<span class="text-danger">*</span></span>
                        <span v-if="rubro" class="selector-catalogo__valor"><strong>{{ rubro.rubro }}</strong>{{ rubro.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="rubro-codigo">O escriba el código completo</label>
                        <input id="rubro-codigo" type="text" v-model="codigoRubro" :placeholder="esInversion ? 'p. ej. 170201000-202500000039031-1.2.4.3.03-16-1-CSF' : 'p. ej. 2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF'"
                            title="Como se muestra o sin formato; Enter para buscarlo" autocomplete="off" @keyup.enter="leerRubro()" @change="leerRubro()">
                    </div>
                </div>

                </template>
                <p v-else class="m-0"><strong>{{ rubro.rubro }}</strong> {{ rubro.nombre }}</p>

                <template v-if="rubro">
                    <p v-if="!isEditando" class="panel-formulario__paso"><span>3</span>Clasificadores y valor</p>
                    <div class="rubro-elegido" :key="rubro.rubro">
                        <dl class="datos-rubro">
                            <div><dt>Fuente</dt><dd :title="linea.names.source">{{ linea.source }} - {{ linea.names.source }}</dd></div>
                            <div><dt>Dependencia</dt><dd :title="linea.names.budgetSection">{{ linea.budget_section }} - {{ linea.names.budgetSection }}</dd></div>
                            <div><dt>Vig. del gasto</dt><dd :title="linea.names.expenseValidity">{{ linea.expense_validity }} - {{ linea.names.expenseValidity }}</dd></div>
                            <div><dt>Medio</dt><dd>{{ linea.payment_method }}</dd></div>
                            <div><dt>Saldo disponible</dt><dd class="text-right">\${{ formatNumber(disponible) }}</dd></div>
                        </dl>
                        <div v-if="esInversion" class="celda-secundaria mb-1">Indicador {{ linea.program }} - {{ linea.names.program }}<template v-if="linea.goal"> · Meta {{ linea.goal }}</template></div>
                        <div v-if="certificadoDe(linea)" class="celda-secundaria mb-1">Sale del certificado de proyecto {{ certificadoDe(linea).number }}. El disponible es lo menor entre el saldo del rubro y lo que le falta por solicitar al certificado.</div>

                        <div v-if="partes.length" class="overflow-auto">
                            <table class="table fw-normal">
                                <thead><tr><th>Cuenta CCPET</th><th>CPC</th><th class="text-right">Valor</th><th></th></tr></thead>
                                <tbody>
                                    <tr v-for="(parte, indice) in partes" :key="indice">
                                        <td>{{ parte.account }}<div class="celda-secundaria">{{ parte.names.account }}</div></td>
                                        <td><template v-if="parte.cpc">{{ parte.cpc }}<div class="celda-secundaria">{{ parte.names.cpc }}</div></template><span v-else class="celda-secundaria">No lleva</span></td>
                                        <td class="text-right text-nowrap">\${{ formatNumber(parte.value) }}</td>
                                        <td class="text-center"><button type="button" class="btn btn-danger btn-sm" title="Quitar esta parte" @click="quitarParte(indice)">Quitar</button></td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td class="text-right" colspan="2">Repartido<template v-if="isEditando"> de \${{ formatNumber(lineas[indiceEditado].value) }}</template></td>
                                        <td class="text-right text-nowrap">\${{ formatNumber(repartido) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div v-if="esInversion || cpcs.length" class="panel-formulario__rejilla">
                            <campo-codigo v-if="esInversion" class="campo-ancho" etiqueta="Cuenta CCPET" :codigo="linea.account" :nombre="linea.names.account"
                                @codigo="(codigo, input) => escribirCodigo('cuenta', codigo, input)" @abrir="abrirLista('cuenta')"></campo-codigo>
                            <campo-codigo v-if="cpcs.length" class="campo-ancho" etiqueta="CPC" :codigo="linea.cpc" :nombre="linea.names.cpc"
                                @codigo="(codigo, input) => escribirCodigo('cpc', codigo, input)" @abrir="abrirLista('cpc')"></campo-codigo>
                            <template v-if="esInversion">
                                <campo-codigo etiqueta="Detalle sectorial" :codigo="linea.sectoral_detail" :nombre="nombre('detalles_sectoriales', linea.sectoral_detail)"
                                    @codigo="(codigo, input) => escribirCodigo('detalle', codigo, input)" @abrir="abrirLista('detalle')"></campo-codigo>
                                <campo-codigo etiqueta="Sectorial de gasto" :codigo="linea.sectoral_expense" :nombre="nombre('sectoriales_gasto', linea.sectoral_expense)"
                                    @codigo="(codigo, input) => escribirCodigo('gasto', codigo, input)" @abrir="abrirLista('gasto')"></campo-codigo>
                                <campo-codigo etiqueta="Política pública" :codigo="linea.public_policy" :nombre="nombre('politicas_publicas', linea.public_policy)"
                                    @codigo="(codigo, input) => escribirCodigo('politica', codigo, input)" @abrir="abrirLista('politica')"></campo-codigo>
                            </template>
                        </div>

                        <div class="rubro-elegido__valor">
                            <label class="campo-moneda">
                                <span>$</span>
                                <input ref="valorRubro" type="text" :value="valorTexto" @input="valorTexto = enMiles($event)" inputmode="decimal" placeholder="0.00" aria-label="Valor del rubro" @keyup.enter="agregar()">
                            </label>
                            <button type="button" class="btn btn-primary" @click="agregar()">{{ isEditando ? 'Aplicar al rubro' : 'Agregar a la lista' }}</button>
                            <button v-if="puedeRepartir" type="button" class="btn btn-white" title="Guarda esta parte y deja escoger otra, con su propio valor" @click="otraParte()">{{ esInversion ? 'Agregar otra cuenta o CPC' : 'Agregar otro CPC' }}</button>
                            <button v-if="!isEditando" type="button" class="btn btn-white" title="Descartar el rubro elegido" @click="limpiar()">Quitar</button>
                        </div>
                        <p class="celda-secundaria">No puede pasar del saldo disponible del rubro.<template v-if="puedeRepartir"> Para repartirlo, escriba el valor de esta cuenta y CPC y agregue otra.</template></p>
                    </div>
                </template>
            </div>

            <div v-if="!lineas.length && !formulario" class="panel-formulario__vacio">
                <strong>Sin rubros</strong>
                <span v-if="editable && tipoPresupuesto === ''">Escoja primero el tipo de presupuesto para poder agregarlos.</span>
                <span v-else-if="editable">Agregue los rubros de los que sale el valor de la solicitud.</span>
                <div v-if="editable && tipoPresupuesto !== ''"><button type="button" class="btn btn-primary" @click="abrirFormulario()">Agregar rubro</button></div>
            </div>
            <div v-if="lineas.length" class="overflow-auto">
                <table class="table fw-normal cdp-tabla rp-basico__tabla">
                    <thead>
                        <tr>
                            <th>Rubro</th><th>Fuente</th><th>Dependencia</th><th>Vig. del gasto</th><th class="text-center">Medio</th><th>CPC</th>
                            <th class="text-right">Valor</th><th v-if="editable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(l, indice) in lineas" :key="indice">
                            <td>
                                <div v-if="estaIncompleta(l)" class="text-danger">Falta la cuenta CCPET</div>
                                <div v-else class="fw-bold text-nowrap">{{ l.account }}</div>
                                <div class="celda-secundaria">{{ l.names.account }}</div>
                                <div v-if="l.project" class="celda-secundaria">Proyecto {{ l.project }}<template v-if="l.names.project"> - {{ l.names.project }}</template></div>
                                <div v-if="l.program" class="celda-secundaria">Indicador {{ l.program }}<template v-if="l.names.program"> - {{ l.names.program }}</template><template v-if="l.goal"> · Meta {{ l.goal }}</template></div>
                                <div v-if="l.program" class="celda-secundaria">Detalle sectorial {{ l.sectoral_detail }} · Sectorial de gasto {{ l.sectoral_expense }} · Política pública {{ l.public_policy }}</div>
                                <div v-if="certificadoDe(l)" class="celda-secundaria">Certificado de proyecto {{ certificadoDe(l).number }}</div>
                            </td>
                            <td>{{ l.source }}<div class="celda-secundaria">{{ l.names.source }}</div></td>
                            <td>{{ l.budget_section }}<div class="celda-secundaria">{{ l.names.budgetSection }}</div></td>
                            <td>{{ l.names.expenseValidity || l.expense_validity }}</td>
                            <td class="text-center">{{ l.payment_method }}</td>
                            <td><template v-if="l.cpc">{{ l.cpc }}<div class="celda-secundaria">{{ l.names.cpc }}</div></template><span v-else class="celda-secundaria">{{ estaIncompleta(l) ? '—' : 'No lleva' }}</span></td>
                            <td class="text-right text-nowrap">
                                <label v-if="editable" class="campo-moneda">
                                    <span>$</span>
                                    <input type="text" :value="formatNumber(l.value)" inputmode="decimal" :aria-label="'Valor de ' + l.account" @input="enMiles($event)" @change="cambiarValor(indice, $event.target.value)">
                                </label>
                                <span v-else>\${{ formatNumber(l.value) }}</span>
                                <div v-if="superaCertificado(l, indice)" class="text-danger">Supera lo que queda del certificado</div>
                            </td>
                            <td v-if="editable" class="text-center text-nowrap"><button type="button" class="btn btn-sm" :class="estaIncompleta(l) ? 'btn-primary' : 'btn-white'" :disabled="leyendo" @click="editar(indice)">{{ estaIncompleta(l) ? 'Completar' : 'Editar' }}</button> <button type="button" class="btn btn-danger btn-sm" title="Quitar el rubro" @click="quitar(indice)">Quitar</button></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td class="text-right" colspan="6">Total</td>
                            <td class="text-right text-nowrap">\${{ formatNumber(total) }}</td>
                            <td v-if="editable"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div v-if="editable && lineas.length && !formulario" class="panel-formulario__pie">
                <span class="celda-secundaria">El valor de cada rubro se puede cambiar en la tabla.</span>
                <button type="button" class="btn btn-primary" @click="abrirFormulario()">Agregar rubro</button>
            </div>
        </div>`,
};

/**
 * <vigencias-futuras v-model="vigencias" :editable>: the agreement number
 * and purpose and the future years it commits, as VigenciasFuturasSolicitud.
 */
export const VigenciasFuturas = {
    props: {
        modelValue: { type: Object, required: true },
        editable: { type: Boolean, default: true },
    },
    emits: ["update:modelValue"],
    data() {
        return { nueva: { year: "", sector: "", project: "", source: "", value: "" } };
    },
    computed: {
        total() {
            return round2((this.modelValue.lines ?? []).reduce((suma, l) => suma + Number(l.value), 0));
        },
    },
    methods: {
        formatNumber,
        enMiles,
        cambiar(campo, valor) {
            this.$emit("update:modelValue", { ...this.modelValue, [campo]: valor });
        },
        agregar() {
            const linea = { ...this.nueva, value: round2(parseNumber(this.nueva.value)) };
            if (!linea.year || !linea.sector || !linea.project || !linea.source || linea.value <= 0) {
                alerta("Cada vigencia futura necesita vigencia, sector, proyecto, fuente y valor.");
                return;
            }
            this.cambiar("lines", [...(this.modelValue.lines ?? []), linea]);
            this.nueva = { year: "", sector: "", project: "", source: "", value: "" };
        },
        quitar(indice) {
            this.cambiar("lines", this.modelValue.lines.filter((_, i) => i !== indice));
        },
    },
    template: `
        <div class="solicitud-cdp__editor">
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="acuerdo-numero">Número del acuerdo</label>
                    <input id="acuerdo-numero" type="text" :value="modelValue.agreement_number" :disabled="!editable" @input="cambiar('agreement_number', $event.target.value)">
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="acuerdo-objeto">Objeto del acuerdo</label>
                    <input id="acuerdo-objeto" type="text" :value="modelValue.agreement_purpose" :disabled="!editable" @input="cambiar('agreement_purpose', $event.target.value)">
                </div>
            </div>
            <template v-if="editable">
                <p class="panel-formulario__paso panel-formulario__paso--simple">Agregar una vigencia</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control"><label class="form-label" for="futura-vigencia">Vigencia<span class="text-danger">*</span></label><input id="futura-vigencia" type="number" v-model="nueva.year" placeholder="Año"></div>
                    <div class="form-control"><label class="form-label" for="futura-sector">Sector<span class="text-danger">*</span></label><input id="futura-sector" type="text" v-model="nueva.sector"></div>
                    <div class="form-control"><label class="form-label" for="futura-fuente">Fuente<span class="text-danger">*</span></label><input id="futura-fuente" type="text" v-model="nueva.source"></div>
                    <div class="form-control campo-doble"><label class="form-label" for="futura-proyecto">Proyecto<span class="text-danger">*</span></label><input id="futura-proyecto" type="text" v-model="nueva.project"></div>
                    <div class="form-control">
                        <label class="form-label" for="futura-valor">Valor<span class="text-danger">*</span></label>
                        <div class="campo-con-boton">
                            <input id="futura-valor" type="text" class="text-right" :value="nueva.value" @input="nueva.value = enMiles($event)" inputmode="decimal" placeholder="0.00" @keyup.enter="agregar()">
                            <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
                        </div>
                    </div>
                </div>
            </template>
            <div v-if="!(modelValue.lines ?? []).length" class="panel-formulario__vacio"><strong>Sin vigencias futuras</strong></div>
            <div v-else class="overflow-auto">
                <table class="table fw-normal cdp-tabla">
                    <thead><tr><th class="text-center">Vigencia</th><th>Sector</th><th>Fuente</th><th>Proyecto</th><th class="text-right">Valor</th><th v-if="editable"></th></tr></thead>
                    <tbody>
                        <tr v-for="(l, indice) in modelValue.lines" :key="indice">
                            <td class="text-center">{{ l.year }}</td><td>{{ l.sector }}</td><td>{{ l.source }}</td><td>{{ l.project }}</td>
                            <td class="text-right text-nowrap">\${{ formatNumber(l.value) }}</td>
                            <td v-if="editable" class="text-center"><button type="button" class="btn btn-danger btn-sm" title="Quitar la vigencia futura" @click="quitar(indice)">Quitar</button></td>
                        </tr>
                    </tbody>
                    <tfoot><tr class="fw-bold"><td colspan="4" class="text-right">Total</td><td class="text-right text-nowrap">\${{ formatNumber(total) }}</td><td v-if="editable"></td></tr></tfoot>
                </table>
            </div>
        </div>`,
};
