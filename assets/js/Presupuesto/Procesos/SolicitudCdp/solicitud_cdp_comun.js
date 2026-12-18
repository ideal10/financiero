/**
 * Presupuesto > Solicitud de CDP: what the create and view screens share.
 * The line editor adds budget lines to a request with the balance the
 * server validates (SaldoSolicitudQuery), the investment line picker
 * (RubroInversionQuery) and the lists of the legacy modals; the future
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
    program: "", project: "", project_id: 0, goal: "", sectoral_detail: "0", sectoral_expense: "0", public_policy: "1",
    names: { budgetSection: "", expenseValidity: "", account: "", source: "", cpc: "", project: "", program: "" },
});

/** A line of SolicitudCdpQuery::find() as the editor keeps it. */
export const lineaDesdeServidor = (linea) => ({
    budget_section: linea.budgetSection, payment_method: linea.paymentMethod, expense_validity: linea.expenseValidity,
    account: linea.account, source: linea.source, cpc: linea.cpc, value: Number(linea.value), program: linea.program,
    project: linea.project, project_id: Number(linea.projectId), goal: linea.goal, sectoral_detail: linea.sectoralDetail,
    sectoral_expense: linea.sectoralExpense, public_policy: linea.publicPolicy, names: { ...linea.names },
});

/** The fields of a line the server reads, without the names. */
export const lineaParaServidor = ({ names, ...linea }) => linea;

/** The budget line a line takes its balance from, as LineaSolicitud::budgetKey(). */
export const claveRubro = (l) => [l.budget_section, l.payment_method, l.expense_validity, l.program !== "" ? "" : l.account, l.source, l.program, l.project, l.goal].join("|");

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

/**
 * <selector-rubro-inversion @elegir @cerrar>: the investment budget lines of
 * the projects (RubroInversionQuery), searched and filtered by sector,
 * program and product, as the legacy modalProyectosBpin.
 */
export const SelectorRubroInversion = {
    emits: ["elegir", "cerrar"],
    data() {
        return {
            texto: "", sector: "", programa: "", producto: "", filas: [], total: 0, pagina: 1, paginas: 1, cargando: false, pausa: null,
            filtros: { sectors: [], programs: [], products: [] },
        };
    },
    computed: {
        programas() {
            return this.filtros.programs.filter((p) => this.sector === "" || p.sector === this.sector);
        },
        productos() {
            return this.filtros.products.filter((p) => this.programa === "" || p.program === this.programa);
        },
    },
    mounted() {
        this.buscar(1, true);
    },
    methods: {
        formatNumber,
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(1), 300);
        },
        async buscar(pagina = 1, conFiltros = false) {
            this.cargando = true;
            const respuesta = await post("rubros-inversion", {
                keyword: this.texto, sector: this.sector, program: this.programa, product: this.producto, per_page: 50, page: pagina, with_filters: conFiltros ? "1" : "",
            });
            this.cargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.filas = respuesta.data;
            this.total = respuesta.total;
            this.pagina = pagina;
            this.paginas = respuesta.paginas;
            if (respuesta.filtros) {
                this.filtros = respuesta.filtros;
            }
        },
        cambiarSector() {
            this.programa = this.producto = "";
            this.buscar(1);
        },
        cambiarPrograma() {
            this.producto = "";
            this.buscar(1);
        },
    },
    template: `
        <div class="modal" style="display: flex;">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Rubros de inversión</h5>
                        <button type="button" @click="$emit('cerrar')" class="btn btn-close"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-wrap">
                            <div class="form-control" style="flex: 2 1 0;">
                                <label class="form-label">Buscar:</label>
                                <input type="search" v-model="texto" placeholder="Inicio del BPIN o de la fuente" @input="buscarConPausa()">
                            </div>
                            <div class="form-control" style="flex: 1 1 0;">
                                <label class="form-label">Sector:</label>
                                <select v-model="sector" @change="cambiarSector()">
                                    <option value="">Todos</option>
                                    <option v-for="s in filtros.sectors" :key="s.code" :value="s.code">{{ s.code }} - {{ s.name }}</option>
                                </select>
                            </div>
                            <div class="form-control" style="flex: 1 1 0;">
                                <label class="form-label">Programa:</label>
                                <select v-model="programa" @change="cambiarPrograma()">
                                    <option value="">Todos</option>
                                    <option v-for="p in programas" :key="p.code" :value="p.code">{{ p.code }} - {{ p.name }}</option>
                                </select>
                            </div>
                            <div class="form-control" style="flex: 1 1 0;">
                                <label class="form-label">Producto:</label>
                                <select v-model="producto" @change="buscar(1)">
                                    <option value="">Todos</option>
                                    <option v-for="p in productos" :key="p.code" :value="p.code">{{ p.code }} - {{ p.name }}</option>
                                </select>
                            </div>
                        </div>
                        <p class="m-0">Resultados: {{ total }}</p>
                        <div class="overflow-auto max-vh-50">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>BPIN</th><th>Proyecto</th><th>Sector</th><th>Programa</th><th>Producto</th><th>Indicador</th><th>Meta</th>
                                        <th>Dependencia</th><th>Fuente</th><th>Vig. gasto</th><th>Medio</th><th>Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(fila, indice) in filas" :key="indice" class="cursor-pointer" title="Clic para escoger el rubro" @click="$emit('elegir', fila)">
                                        <td class="text-center">{{ fila.project }}</td>
                                        <td>{{ fila.projectName }}</td>
                                        <td>{{ fila.sector }} - {{ fila.sectorName }}</td>
                                        <td>{{ fila.program }} - {{ fila.programName }}</td>
                                        <td>{{ fila.product }} - {{ fila.productName }}</td>
                                        <td>{{ fila.indicator }} - {{ fila.indicatorName }}</td>
                                        <td>{{ fila.goal }}<span v-if="fila.goalName"> - {{ fila.goalName }}</span></td>
                                        <td>{{ fila.budgetSectionName }}</td>
                                        <td>{{ fila.source }} - {{ fila.sourceName }}</td>
                                        <td>{{ fila.expenseValidityName }}</td>
                                        <td class="text-center">{{ fila.paymentMethod }}</td>
                                        <td class="text-right text-nowrap">\${{ formatNumber(fila.balance) }}</td>
                                    </tr>
                                    <tr v-if="!filas.length"><td colspan="12" class="text-center">{{ cargando ? 'Buscando…' : 'Sin resultados.' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-if="paginas > 1" class="list-pagination-container">
                            <p>Página {{ pagina }} de {{ paginas }}</p>
                            <ul class="list-pagination">
                                <li v-show="pagina > 1" @click="buscar(pagina - 1)">&lt;</li>
                                <li v-show="pagina < paginas" @click="buscar(pagina + 1)">&gt;</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>`,
};

/**
 * <editor-lineas v-model="lineas" :catalogos :tipo-presupuesto :tipo-gasto
 * :solicitud @sector>: the table of budget lines and the form that adds
 * one. The balance shown is the server's (excluding the request itself
 * when it is being edited) less what the other lines on screen already
 * take from the same budget line; the server checks it again on save.
 */
export const EditorLineas = {
    components: { ModalLista, SelectorRubroInversion },
    props: {
        modelValue: { type: Array, required: true },
        catalogos: { type: Object, required: true },
        tipoPresupuesto: { type: String, default: "" },
        tipoGasto: { type: String, default: "" },
        sector: { type: String, default: "" },
        solicitud: { type: Number, default: 0 },
        editable: { type: Boolean, default: true },
    },
    emits: ["update:modelValue", "sector"],
    data() {
        return {
            linea: lineaVacia(), tipoLinea: "", tipoGastoLinea: "", tiposGastoLinea: [], valorTexto: "", saldo: null, consultandoSaldo: false,
            cuentas: [], cpcs: [], fuentes: [], modal: "", formulario: false,
        };
    },
    computed: {
        lineas() {
            return this.modelValue;
        },
        /** "1" operating (also debt and operation expenses) or "2" investment. */
        tipo() {
            if (this.tipoPresupuesto === "3") {
                return this.tipoLinea;
            }
            if (this.tipoPresupuesto === "2") {
                return "2";
            }
            return this.tipoPresupuesto === "" ? "" : "1";
        },
        esInversion() {
            return this.tipo === "2";
        },
        /** The expense type the accounts are searched under: the header's, or the line's in a mixed request. */
        gastoCuentas() {
            if (this.tipoPresupuesto === "3") {
                return this.tipoGastoLinea;
            }
            return conTipoGasto(this.tipoPresupuesto) ? this.tipoGasto : "";
        },
        total() {
            return round2(this.lineas.reduce((suma, l) => suma + Number(l.value), 0));
        },
        /** The balance less the other lines on screen on the same budget line. */
        disponible() {
            if (this.saldo === null) {
                return null;
            }
            const clave = claveRubro(this.linea);
            return round2(this.saldo - this.lineas.filter((l) => claveRubro(l) === clave).reduce((suma, l) => suma + Number(l.value), 0));
        },
        sectorDetallado() {
            const entidad = this.catalogos.entidad ?? {};
            return ["19", "22"].includes(this.sector) && entidad.order === "Dptal" && entidad.entityType === "EG";
        },
        tituloModal() {
            return { cuenta: "Cuentas CCPET", cpc: "CPC", fuente: "Fuentes", detalle: "Detalle sectorial", gasto: "Sectorial de gasto", politica: "Políticas públicas" }[this.modal] ?? "";
        },
        filasModal() {
            return {
                cuenta: this.cuentas, cpc: this.cpcs, fuente: this.fuentes, detalle: this.catalogos.detalles_sectoriales ?? [],
                gasto: this.catalogos.sectoriales_gasto ?? [], politica: this.catalogos.politicas_publicas ?? [],
            }[this.modal] ?? [];
        },
        columnasModal() {
            if (this.modal === "fuente") {
                return [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }, { campo: "saldo", titulo: "Saldo" }];
            }
            if (this.modal === "detalle") {
                return [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }, { campo: "group", titulo: "Grupo" }, { campo: "sector", titulo: "Sector" }];
            }
            return [{ campo: "code", titulo: "Código" }, { campo: "name", titulo: "Nombre" }];
        },
    },
    watch: {
        tipoPresupuesto() {
            this.limpiar();
        },
        tipoGasto() {
            this.linea.account = this.linea.cpc = "";
            this.cuentas = [];
            this.consultarSaldo();
        },
    },
    methods: {
        formatNumber,
        enMiles,
        nombre(lista, codigo) {
            return (this.catalogos[lista] ?? []).find((item) => item.code === codigo)?.name ?? "";
        },
        limpiar() {
            this.linea = lineaVacia();
            this.tipoLinea = "";
            this.tipoGastoLinea = "";
            this.valorTexto = "";
            this.saldo = null;
            this.cuentas = this.cpcs = this.fuentes = [];
        },
        abrirFormulario() {
            if (this.tipoPresupuesto === "") {
                alerta("Debe seleccionar primero el tipo de presupuesto");
                return;
            }
            this.formulario = true;
        },
        async cambiarTipoLinea() {
            const tipo = this.tipoLinea;
            this.limpiar();
            this.tipoLinea = tipo;
            if (tipo === "1" && !this.tiposGastoLinea.length) {
                const respuesta = await post("tipos-gasto", { budget_type: "1" });
                this.tiposGastoLinea = respuesta.status ? respuesta.data : [];
            }
        },
        /** Another expense type: the account, its CPC and the source go. */
        cambiarTipoGastoLinea() {
            this.quitarCuenta();
        },
        quitarCuenta() {
            this.linea.account = this.linea.cpc = this.linea.names.account = this.linea.names.cpc = "";
            this.cuentas = this.cpcs = [];
            this.quitarFuente();
        },
        quitarFuente() {
            this.linea.source = this.linea.names.source = "";
            this.fuentes = [];
            this.saldo = null;
        },
        async abrirCuentas() {
            if (this.tipo === "") {
                alerta("Debe seleccionar primero el tipo de presupuesto");
                return;
            }
            if (this.tipo === "1" && (conTipoGasto(this.tipoPresupuesto) || this.tipoPresupuesto === "3") && this.gastoCuentas === "") {
                alerta("Debe seleccionar primero el tipo de gasto");
                return;
            }
            const respuesta = await post("cuentas", { line_type: this.tipo, expense_type: this.tipo === "1" ? this.gastoCuentas : "" });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.cuentas = respuesta.data;
            this.modal = "cuenta";
        },
        async elegirCuenta(cuenta) {
            this.linea.account = cuenta.code;
            this.linea.names.account = cuenta.name;
            this.linea.cpc = this.linea.names.cpc = "";
            if (!this.esInversion) {
                this.quitarFuente();
            }
            const respuesta = await post("cpc", { account: cuenta.code });
            this.cpcs = respuesta.status ? respuesta.data : [];
            this.consultarSaldo();
        },
        /** The sources with a balance on the chosen account, section, payment method and expense validity. */
        async abrirFuentes() {
            const l = this.linea;
            if (!l.budget_section || !l.payment_method || !l.expense_validity || !l.account) {
                alerta("Seleccione primero la dependencia, el medio de pago, la vigencia del gasto y la cuenta CCPET");
                return;
            }
            const respuesta = await post("fuentes", { ...lineaParaServidor(l), source: "", value: 0, request_id: this.solicitud || "" });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            if (!respuesta.data.length) {
                alerta("La cuenta " + l.account + " no tiene fuentes con saldo para esa dependencia, medio de pago y vigencia del gasto.", "info");
                return;
            }
            this.fuentes = respuesta.data.map((fuente) => ({ ...fuente, saldo: "$" + formatNumber(fuente.balance) }));
            this.modal = "fuente";
        },
        abrirCpc() {
            if (this.linea.account === "") {
                alerta("Debe seleccionar primero una cuenta ccpet");
                return;
            }
            if (!this.cpcs.length) {
                alerta("La cuenta no lleva CPC", "info");
                return;
            }
            this.modal = "cpc";
        },
        elegir(fila) {
            const campo = { cuenta: null, cpc: "cpc", fuente: "source", detalle: "sectoral_detail", gasto: "sectoral_expense", politica: "public_policy" }[this.modal];
            if (this.modal === "cuenta") {
                this.elegirCuenta(fila);
            } else {
                if (this.modal === "detalle" && this.sectorDetallado && String(fila.code) === "0") {
                    alerta("El detalle sectorial debe ser distinto a 0");
                    return;
                }
                if (this.modal === "gasto" && this.sector === "19" && String(fila.code) === "0") {
                    alerta("El sectorial gasto debe ser distinto a 0");
                    return;
                }
                this.linea[campo] = String(fila.code);
                if (this.modal === "cpc" || this.modal === "fuente") {
                    this.linea.names[this.modal === "cpc" ? "cpc" : "source"] = fila.name;
                }
                if (this.modal === "fuente") {
                    this.consultarSaldo();
                }
            }
            this.modal = "";
        },
        /** An investment line of the picker: its project, indicator, goal, section, source, validity and payment method. */
        elegirRubro(fila) {
            Object.assign(this.linea, {
                budget_section: fila.budgetSection, payment_method: fila.paymentMethod, expense_validity: fila.expenseValidity, source: fila.source,
                program: fila.indicator, project: fila.project, project_id: fila.projectId, goal: fila.goal,
            });
            Object.assign(this.linea.names, {
                budgetSection: fila.budgetSectionName, expenseValidity: fila.expenseValidityName, source: fila.sourceName,
                project: fila.projectName, program: fila.indicatorName,
            });
            this.$emit("sector", fila.sector, fila.sectorName);
            this.modal = "";
            this.consultarSaldo();
        },
        cambiarSeccion() {
            this.linea.names.budgetSection = this.nombre("dependencias", this.linea.budget_section);
            this.quitarFuente();
        },
        cambiarVigenciaGasto() {
            this.linea.names.expenseValidity = this.nombre("vigencias_gasto", this.linea.expense_validity);
            this.quitarFuente();
        },
        /** The balance of the budget line once the codes that pick it are set. */
        async consultarSaldo() {
            const l = this.linea;
            const completa = l.budget_section && l.payment_method && l.expense_validity && l.source && (this.esInversion ? l.project && l.program : l.account);
            if (!completa) {
                this.saldo = null;
                return;
            }
            this.consultandoSaldo = true;
            const respuesta = await post("saldo", { ...lineaParaServidor(l), value: 0, request_id: this.solicitud || "" });
            this.consultandoSaldo = false;
            this.saldo = respuesta.status ? Number(respuesta.saldo) : null;
        },
        agregar() {
            const l = { ...this.linea, names: { ...this.linea.names }, value: round2(parseNumber(this.valorTexto)) };
            if (this.lineas.some((otra) => mismaLinea(otra, l))) {
                alerta("Este detalle ya ha sido agregado");
                return;
            }
            if (l.account === "") {
                alerta("Falta incluir valor CCPET. ");
                return;
            }
            const faltan = [l.budget_section, l.payment_method, l.expense_validity, l.source].some((v) => v === "") || l.value <= 0
                || (this.esInversion && (l.program === "" || l.project === "" || l.sectoral_detail === "" || l.public_policy === ""));
            if (faltan) {
                alerta("Todos los campos con (*) son obligatorios");
                return;
            }
            if (this.cpcs.length && l.cpc === "") {
                alerta("Falta incluir el cpc");
                return;
            }
            if (this.esInversion && this.sectorDetallado && l.sectoral_detail === "0") {
                alerta("El detalle sectorial debe ser distinto a 0");
                return;
            }
            if (this.esInversion && this.sectorDetallado && this.sector === "19" && l.sectoral_expense === "0") {
                alerta("El sectorial gasto debe ser distinto a 0");
                return;
            }
            if (this.disponible !== null && l.value > this.disponible) {
                alerta("El valor no puede ser mayor al saldo: quedan $" + formatNumber(this.disponible) + " en el rubro.");
                return;
            }
            this.$emit("update:modelValue", [...this.lineas, l]);
            const [tipo, gasto] = [this.tipoLinea, this.tipoGastoLinea];
            this.limpiar();
            this.tipoLinea = tipo;
            this.tipoGastoLinea = gasto;
        },
        quitar(indice) {
            this.$emit("update:modelValue", this.lineas.filter((_, i) => i !== indice));
        },
        cambiarValor(indice, texto) {
            const lineas = this.lineas.map((l, i) => (i === indice ? { ...l, value: round2(parseNumber(texto)) } : l));
            this.$emit("update:modelValue", lineas);
        },
    },
    template: `
        <div>
            <modal-lista v-if="modal && modal !== 'rubro'" :titulo="tituloModal" :filas="filasModal" :columnas="columnasModal" @elegir="elegir" @cerrar="modal = ''"></modal-lista>
            <selector-rubro-inversion v-if="modal === 'rubro'" @elegir="elegirRubro" @cerrar="modal = ''"></selector-rubro-inversion>

            <div v-if="editable && !formulario" class="d-flex" style="justify-content: flex-end;">
                <button type="button" class="btn btn-primary btn-sm" @click="abrirFormulario()">+ Agregar rubro</button>
            </div>
            <div v-if="editable && formulario" class="border rounded p-2 mb-2">
                <div class="d-flex flex-wrap">
                    <div v-if="tipoPresupuesto === '3'" class="form-control" style="flex: 1 1 0; min-width: 10rem;">
                        <label class="form-label">Tipo de rubro<span class="text-danger fw-bolder">*</span></label>
                        <select v-model="tipoLinea" @change="cambiarTipoLinea()">
                            <option value="">Seleccione</option>
                            <option value="1">Funcionamiento</option>
                            <option value="2">Inversión</option>
                        </select>
                    </div>
                    <div v-if="tipoPresupuesto === '3' && tipoLinea === '1'" class="form-control" style="flex: 2 1 0; min-width: 12rem;">
                        <label class="form-label">Tipo de gasto<span class="text-danger fw-bolder">*</span></label>
                        <select v-model="tipoGastoLinea" @change="cambiarTipoGastoLinea()">
                            <option value="">Seleccione</option>
                            <option v-for="t in tiposGastoLinea" :key="t.code" :value="t.code">{{ t.code }} - {{ t.name }}</option>
                        </select>
                    </div>
                    <div v-if="esInversion" class="form-control" style="flex: 3 1 0; min-width: 16rem;">
                        <label class="form-label">Proyecto / indicador / fuente<span class="text-danger fw-bolder">*</span></label>
                        <input type="text" class="colordobleclik" readonly title="Doble clic para escoger el rubro de inversión" @dblclick="modal = 'rubro'"
                            :value="linea.project ? linea.project + ' · ' + linea.program + (linea.goal ? ' · meta ' + linea.goal : '') + ' · ' + linea.source : ''"
                            placeholder="Doble clic para escoger">
                    </div>
                    <template v-if="tipo === '1'">
                        <div class="form-control" style="flex: 1.5 1 0; min-width: 10rem;">
                            <label class="form-label">Dependencia<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="linea.budget_section" @change="cambiarSeccion()">
                                <option value="">Seleccione</option>
                                <option v-for="d in catalogos.dependencias" :key="d.code" :value="d.code">{{ d.code }} - {{ d.name }}</option>
                            </select>
                        </div>
                        <div class="form-control" style="flex: 0.6 1 0; min-width: 6rem;">
                            <label class="form-label">Medio de pago<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="linea.payment_method" @change="quitarFuente()">
                                <option value="CSF">CSF</option>
                                <option value="SSF">SSF</option>
                            </select>
                        </div>
                        <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
                            <label class="form-label">Vigencia del gasto<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="linea.expense_validity" @change="cambiarVigenciaGasto()">
                                <option value="">Seleccione</option>
                                <option v-for="v in catalogos.vigencias_gasto" :key="v.code" :value="v.code">{{ v.name }}</option>
                            </select>
                        </div>
                    </template>
                </div>
                <div v-if="tipo !== ''" class="d-flex flex-wrap">
                    <div class="form-control" style="flex: 1.2 1 0; min-width: 10rem;">
                        <label class="form-label">Cuenta CCPET<span class="text-danger fw-bolder">*</span></label>
                        <input type="text" class="text-center colordobleclik" readonly :value="linea.account" :title="linea.names.account" placeholder="Doble clic" @dblclick="abrirCuentas()">
                    </div>
                    <div v-if="tipo === '1'" class="form-control" style="flex: 1 1 0; min-width: 8rem;">
                        <label class="form-label">Fuente<span class="text-danger fw-bolder">*</span></label>
                        <input type="text" class="text-center colordobleclik" readonly :value="linea.source" :title="linea.names.source || 'Doble clic: fuentes con saldo en la cuenta'"
                            placeholder="Doble clic" @dblclick="abrirFuentes()">
                    </div>
                    <div class="form-control" style="flex: 0.8 1 0; min-width: 7rem;">
                        <label class="form-label">CPC<span v-if="cpcs.length" class="text-danger fw-bolder">*</span></label>
                        <input type="text" class="text-center colordobleclik" readonly :value="linea.cpc" :title="linea.names.cpc" placeholder="Doble clic" @dblclick="abrirCpc()">
                    </div>
                    <template v-if="esInversion">
                        <div class="form-control" style="flex: 0.7 1 0; min-width: 6rem;">
                            <label class="form-label">Det. sectorial<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center colordobleclik" readonly :value="linea.sectoral_detail" @dblclick="modal = 'detalle'">
                        </div>
                        <div class="form-control" style="flex: 0.7 1 0; min-width: 6rem;">
                            <label class="form-label">Sectorial gasto<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center colordobleclik" readonly :value="linea.sectoral_expense" @dblclick="modal = 'gasto'">
                        </div>
                        <div class="form-control" style="flex: 0.7 1 0; min-width: 6rem;">
                            <label class="form-label">Política pública<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-center colordobleclik" readonly :value="linea.public_policy" @dblclick="modal = 'politica'">
                        </div>
                    </template>
                    <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
                        <label class="form-label">Saldo disponible</label>
                        <input type="text" class="text-right" readonly :value="consultandoSaldo ? 'Consultando…' : (disponible === null ? '' : '$' + formatNumber(disponible))">
                    </div>
                    <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
                        <label class="form-label">Valor<span class="text-danger fw-bolder">*</span></label>
                        <input type="text" class="text-right" :value="valorTexto" @input="valorTexto = enMiles($event)" inputmode="decimal" placeholder="0.00" @keyup.enter="agregar()">
                    </div>
                    <div class="form-control justify-end" style="width: auto;">
                        <div class="d-flex">
                            <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
                            <button type="button" class="btn btn-white ms-1" @click="formulario = false; limpiar()">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Dependencia</th><th>Medio</th><th>Vig. gasto</th><th>Cuenta</th><th>Fuente</th><th>CPC</th>
                            <th>Indicador</th><th>Meta</th><th>BPIN</th><th>Det. sectorial</th><th>Sect. gasto</th><th>Política</th>
                            <th style="min-width: 9rem;">Valor</th><th v-if="editable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(l, indice) in lineas" :key="indice" class="text-center">
                            <td :title="l.names.budgetSection">{{ l.budget_section }}</td>
                            <td>{{ l.payment_method }}</td>
                            <td>{{ l.names.expenseValidity || l.expense_validity }}</td>
                            <td :title="l.names.account">{{ l.account }}</td>
                            <td :title="l.names.source">{{ l.source }}</td>
                            <td :title="l.names.cpc">{{ l.cpc }}</td>
                            <td :title="l.names.program">{{ l.program }}</td>
                            <td>{{ l.goal }}</td>
                            <td :title="l.names.project">{{ l.project }}</td>
                            <td>{{ l.program ? l.sectoral_detail : '' }}</td>
                            <td>{{ l.program ? l.sectoral_expense : '' }}</td>
                            <td>{{ l.program ? l.public_policy : '' }}</td>
                            <td class="text-right text-nowrap">
                                <input v-if="editable" type="text" class="text-right" :value="formatNumber(l.value)" inputmode="decimal" @input="enMiles($event)" @change="cambiarValor(indice, $event.target.value)">
                                <span v-else>\${{ formatNumber(l.value) }}</span>
                            </td>
                            <td v-if="editable">
                                <button type="button" class="btn btn-danger btn-sm m-0" @click="quitar(indice)">Eliminar</button>
                            </td>
                        </tr>
                        <tr v-if="!lineas.length"><td :colspan="editable ? 14 : 13" class="text-center">Sin rubros.</td></tr>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td class="text-right" colspan="12">Total:</td>
                            <td class="text-right text-nowrap">\${{ formatNumber(total) }}</td>
                            <td v-if="editable"></td>
                        </tr>
                    </tfoot>
                </table>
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
        <div>
            <div class="d-flex flex-wrap">
                <div class="form-control" style="flex: 1 1 0;">
                    <label class="form-label">Número del acuerdo</label>
                    <input type="text" :value="modelValue.agreement_number" :readonly="!editable" @input="cambiar('agreement_number', $event.target.value)">
                </div>
                <div class="form-control" style="flex: 3 1 0;">
                    <label class="form-label">Objeto del acuerdo</label>
                    <input type="text" :value="modelValue.agreement_purpose" :readonly="!editable" @input="cambiar('agreement_purpose', $event.target.value)">
                </div>
            </div>
            <div v-if="editable" class="d-flex flex-wrap">
                <div class="form-control" style="flex: 0.6 1 0;"><label class="form-label">Vigencia</label><input type="number" v-model="nueva.year"></div>
                <div class="form-control" style="flex: 0.6 1 0;"><label class="form-label">Sector</label><input type="text" v-model="nueva.sector"></div>
                <div class="form-control" style="flex: 1 1 0;"><label class="form-label">Fuente</label><input type="text" v-model="nueva.source"></div>
                <div class="form-control" style="flex: 1.5 1 0;"><label class="form-label">Proyecto</label><input type="text" v-model="nueva.project"></div>
                <div class="form-control" style="flex: 1 1 0;"><label class="form-label">Valor</label><input type="text" class="text-right" :value="nueva.value" @input="nueva.value = enMiles($event)" inputmode="decimal" placeholder="0.00"></div>
                <div class="form-control justify-end" style="width: auto;"><button type="button" class="btn btn-primary" @click="agregar()">Agregar</button></div>
            </div>
            <table class="table table-hover fw-normal">
                <thead><tr class="text-center"><th>Vigencia</th><th>Sector</th><th>Fuente</th><th>Proyecto</th><th>Valor</th><th v-if="editable"></th></tr></thead>
                <tbody>
                    <tr v-for="(l, indice) in modelValue.lines" :key="indice" class="text-center">
                        <td>{{ l.year }}</td><td>{{ l.sector }}</td><td>{{ l.source }}</td><td>{{ l.project }}</td>
                        <td class="text-right">\${{ formatNumber(l.value) }}</td>
                        <td v-if="editable"><button type="button" class="btn btn-danger btn-sm m-0" @click="quitar(indice)">Eliminar</button></td>
                    </tr>
                    <tr v-if="!(modelValue.lines ?? []).length"><td :colspan="editable ? 6 : 5" class="text-center">Sin vigencias futuras.</td></tr>
                </tbody>
                <tfoot><tr class="fw-bold"><td colspan="4" class="text-right">Total:</td><td class="text-right">\${{ formatNumber(total) }}</td><td v-if="editable"></td></tr></tfoot>
            </table>
        </div>`,
};
