/**
 * Presupuesto > Reportes > Ejecución de inversión. Los datos, el PDF y el
 * Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionInversionController.php
 * (ver docs/es/presupuesto/ejecucion-inversion.md).
 */
const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/inversion/");

/** Las columnas de valores; `comprobante` es el tipo que abre el auxiliar por comprobante con doble clic. */
const COLUMNAS = [
    { clave: "inicial", nombre: "Inicial" },
    { clave: "adicion", nombre: "Adición" },
    { clave: "reduccion", nombre: "Reducción" },
    { clave: "credito", nombre: "Crédito" },
    { clave: "contracredito", nombre: "Contracrédito" },
    { clave: "definitivo", nombre: "Definitivo" },
    { clave: "cdp", nombre: "Disponibilidad", comprobante: "disponibilidad" },
    { clave: "rp", nombre: "Compromisos", comprobante: "compromiso" },
    { clave: "cxp", nombre: "Obligaciones", comprobante: "obligacion" },
    { clave: "egreso", nombre: "Pagos", comprobante: "egreso" },
    { clave: "saldo", nombre: "Saldo" },
];
const VISTAS = { todas: "Todas", rubros: "Solo detalle", alertas: "En amarillo" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };
/** Cuántas opciones muestra a la vez la lista de un selector (los productos pasan de dos mil). */
const LIMITE_OPCIONES = 200;

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    unidad: "",
    seccion: "",
    medio_pago: "",
    vigencia_gasto: "",
    clasificador: "",
    nivel: "0",
    fuentes: [],
    sectores: [],
    programas: [],
    subprogramas: [],
    productos: [],
});
const LISTAS = ["fuentes", "sectores", "programas", "subprogramas", "productos"];
const copiar = (filtros) => ({ ...filtros, ...Object.fromEntries(LISTAS.map((lista) => [lista, [...filtros[lista]]])) });
const valoresVacios = () => Object.fromEntries(COLUMNAS.map((columna) => [columna.clave, 0]));

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`, como lo leen los auxiliares legacy. */
const fechaLegacy = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

/** Si un código empieza con alguno de los elegidos (ninguno elegido: todos entran). */
const empiezaCon = (codigo, elegidos) => !elegidos.length || elegidos.some((elegido) => codigo.startsWith(elegido));

async function post(ruta, datos) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => {
        if (Array.isArray(valor)) {
            valor.forEach((item) => formData.append(clave + "[]", item));
        } else {
            formData.append(clave, valor ?? "");
        }
    });
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/**
 * Elige varios códigos de una lista con buscador; muestra los elegidos como
 * fichas. `opciones` es una lista de `{codigo, nombre}`.
 */
const SelectorCodigos = {
    props: {
        modelValue: { type: Array, required: true },
        opciones: { type: Array, required: true },
        vacio: { type: String, default: "Todos" },
    },
    emits: ["update:modelValue"],
    data() {
        return { strBuscar: "" };
    },
    computed: {
        coincidencias() {
            const texto = this.strBuscar.trim().toLowerCase();
            return texto ? this.opciones.filter((opcion) => (opcion.codigo + " " + opcion.nombre).toLowerCase().includes(texto)) : this.opciones;
        },
        visibles() {
            return this.coincidencias.slice(0, LIMITE_OPCIONES);
        },
    },
    methods: {
        nombre(codigo) {
            return this.opciones.find((opcion) => opcion.codigo == codigo)?.nombre ?? "";
        },
        alternar(codigo, elegido) {
            this.$emit("update:modelValue", elegido ? [...this.modelValue, codigo] : this.modelValue.filter((actual) => actual != codigo));
        },
        cerrar() {
            this.$refs.caja.open = false;
        },
    },
    template: `
        <details class="ejecucion-gastos__fuentes" ref="caja">
            <summary>
                <span v-if="!modelValue.length">{{ vacio }}</span>
                <span v-else class="ejecucion-gastos__elegidas">
                    <span v-for="codigo in modelValue" :key="codigo" class="ejecucion-gastos__ficha" :title="nombre(codigo)">
                        {{ codigo }}
                        <button type="button" aria-label="Quitar" @click.prevent.stop="alternar(codigo, false)">×</button>
                    </span>
                </span>
            </summary>
            <div class="ejecucion-gastos__lista">
                <input type="search" v-model="strBuscar" placeholder="Buscar por código o nombre">
                <label v-for="opcion in visibles" :key="opcion.codigo">
                    <input type="checkbox" :checked="modelValue.includes(opcion.codigo)" @change="alternar(opcion.codigo, $event.target.checked)">
                    <strong>{{ opcion.codigo }}</strong> {{ opcion.nombre }}
                </label>
                <span v-if="coincidencias.length > visibles.length" class="ejecucion-inversion__mas">
                    {{ coincidencias.length - visibles.length }} más: escriba para buscar.
                </span>
                <span v-if="!coincidencias.length" class="celda-secundaria">Ninguna opción coincide.</span>
            </div>
        </details>`,
};

const app = {
    components: { SelectorCodigos },
    data() {
        return {
            columnas: COLUMNAS,
            vistas: VISTAS,
            medios: MEDIOS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            arrUnidades: [],
            arrVigenciasGasto: [],
            arrClasificadores: [],
            objNiveles: {},
            arrFuentes: [],
            arrSectores: [],
            arrProgramas: [],
            arrSubprogramas: [],
            arrProductos: [],
            strVigencia: "",
            arrFilas: [],
            arrTotales: [],
            arrSinLeer: [],
            objGenerado: null,
            strBuscar: "",
            strVista: "todas",
            blnCargando: false,
            blnGenerado: false,
        };
    },
    computed: {
        blnRed() {
            return this.arrUnidades.length > 1;
        },
        arrSecciones() {
            const unidades = this.objFiltros.unidad ? this.arrUnidades.filter((unidad) => unidad.codigo == this.objFiltros.unidad) : this.arrUnidades;
            const secciones = new Map();
            unidades.forEach((unidad) => unidad.secciones.forEach((seccion) => secciones.set(seccion.codigo, seccion)));
            return [...secciones.values()].sort((a, b) => a.codigo.localeCompare(b.codigo));
        },
        /** Los programas de los sectores elegidos, como changeSector() de la legacy. */
        programasVisibles() {
            return this.arrProgramas.filter((programa) => empiezaCon(programa.codigo, this.objFiltros.sectores));
        },
        /** Los subprogramas de los programas (o sectores) elegidos. */
        subprogramasVisibles() {
            return this.arrSubprogramas.filter((subprograma) => empiezaCon(subprograma.programa, this.objFiltros.sectores) && empiezaCon(subprograma.programa, this.objFiltros.programas));
        },
        /** Los productos de los sectores, programas y subprogramas elegidos (de un subprograma, los de su programa). */
        productosVisibles() {
            const programasDeSubprogramas = [...new Set(this.objFiltros.subprogramas.map((codigo) => codigo.slice(0, 4)))];
            return this.arrProductos.filter((producto) => empiezaCon(producto.codigo, this.objFiltros.sectores)
                && empiezaCon(producto.codigo, this.objFiltros.programas)
                && empiezaCon(producto.codigo, programasDeSubprogramas));
        },
        objTotal() {
            return this.arrTotales[0]?.valores ?? valoresVacios();
        },
        intAlertas() {
            return this.arrFilas.filter((fila) => fila.alerta).length;
        },
        strRango() {
            return this.objGenerado ? fechaLegacy(this.objGenerado.fecha_inicial) + " a " + fechaLegacy(this.objGenerado.fecha_final) : "";
        },
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrFilas.filter((fila) => {
                if (this.strVista == "rubros" && fila.tipo != "C") {
                    return false;
                }
                if (this.strVista == "alertas" && !fila.alerta) {
                    return false;
                }
                return !texto || [fila.codigo, fila.nombre, fila.fuente, fila.nombre_fuente, fila.bpim].join(" ").toLowerCase().includes(texto);
            });
        },
    },
    watch: {
        /** Al cambiar un clasificador se quitan los elegidos de debajo que ya no caben, como la cascada de la legacy. */
        programasVisibles(visibles) {
            this.objFiltros.programas = this.objFiltros.programas.filter((codigo) => visibles.some((programa) => programa.codigo == codigo));
        },
        subprogramasVisibles(visibles) {
            this.objFiltros.subprogramas = this.objFiltros.subprogramas.filter((codigo) => visibles.some((subprograma) => subprograma.codigo == codigo));
        },
        productosVisibles(visibles) {
            this.objFiltros.productos = this.objFiltros.productos.filter((codigo) => visibles.some((producto) => producto.codigo == codigo));
        },
    },
    async mounted() {
        this.blnCargando = true;
        const respuesta = await post("opciones", {});
        this.blnCargando = false;
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.arrUnidades = respuesta.unidades;
        this.arrVigenciasGasto = respuesta.vigencias_gasto;
        this.arrClasificadores = respuesta.clasificadores;
        this.objNiveles = respuesta.niveles;
        this.arrFuentes = respuesta.fuentes;
        this.arrSectores = respuesta.sectores;
        this.arrProgramas = respuesta.programas;
        this.arrSubprogramas = respuesta.subprogramas;
        this.arrProductos = respuesta.productos;
        this.strVigencia = respuesta.vigencia;
        this.objPorDefecto = { ...filtrosVacios(), unidad: respuesta.unidad, fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final };
        this.objFiltros = copiar(this.objPorDefecto);
    },
    methods: {
        formato(valor) {
            return new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor ?? 0);
        },
        porcentaje(valor) {
            const definitivo = this.objTotal.definitivo;
            return definitivo ? new Intl.NumberFormat("es-CO", { style: "percent", maximumFractionDigits: 1 }).format(valor / definitivo) : "—";
        },
        esProyecto(fila) {
            return fila.nivel == "proyecto";
        },

        /** Las fuentes son las de la vigencia de la fecha inicial, como en la legacy. */
        async cambiarVigencia() {
            const vigencia = (this.objFiltros.fecha_inicial || "").slice(0, 4);
            if (!/^\d{4}$/.test(vigencia) || vigencia == this.strVigencia) {
                return;
            }
            const respuesta = await post("fuentes", { vigencia });
            if (respuesta.status) {
                this.strVigencia = vigencia;
                this.arrFuentes = respuesta.fuentes;
                this.objFiltros.fuentes = this.objFiltros.fuentes.filter((codigo) => this.arrFuentes.some((fuente) => fuente.codigo == codigo));
            }
        },

        limpiar() {
            this.objFiltros = copiar(this.objPorDefecto);
            this.cambiarVigencia();
        },

        async generar() {
            if (!this.objFiltros.fecha_inicial || !this.objFiltros.fecha_final) {
                alerta("Escoja la fecha inicial y la fecha final.");
                return;
            }
            document.querySelectorAll(".ejecucion-gastos__filtros details[open]").forEach((caja) => (caja.open = false));
            this.blnCargando = true;
            const filtros = copiar(this.objFiltros);
            const respuesta = await post("datos", filtros);
            this.blnCargando = false;
            this.objErrores = respuesta.errores ?? {};
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrFilas = respuesta.filas;
            this.arrTotales = respuesta.totales;
            this.arrSinLeer = respuesta.sin_leer;
            this.objGenerado = filtros;
            this.blnGenerado = true;
        },

        /** Doble clic en un proyecto: el auxiliar por cuenta de gastos del proyecto (ver docs/es/presupuesto/auxiliar-presupuestal.md). */
        auxiliarRubro(fila) {
            if (!this.esProyecto(fila) || !this.objGenerado) {
                return;
            }
            const parametros = new URLSearchParams({
                fecha_inicial: this.objGenerado.fecha_inicial,
                fecha_final: this.objGenerado.fecha_final,
                rubro: [fila.programatico, fila.bpim, fila.fuente, fila.seccion, fila.vigencia_gasto, fila.medio_pago].join("-"),
                tipo: "proyecto_bpin",
            });
            window.open(url("presupuesto/reportes/auxiliar/gastos?" + parametros.toString()), "_blank");
        },

        /** Doble clic en un valor de ejecución de un proyecto: el auxiliar por comprobante con la dependencia, el medio y la vigencia de la fila. */
        auxiliarComprobantes(fila, tipo) {
            if (!this.esProyecto(fila) || !this.objGenerado) {
                return;
            }
            const parametros = new URLSearchParams({
                tipo_comprobante: tipo,
                fechaIni: fechaLegacy(this.objGenerado.fecha_inicial),
                fechaFin: fechaLegacy(this.objGenerado.fecha_final),
                seccion_presupuestal: fila.seccion,
                medio_pago: fila.medio_pago,
                vigencia_gasto: fila.vigencia_gasto,
                vigencia_fiscal: this.objGenerado.fecha_inicial.slice(0, 4),
                fuente: fila.fuente,
                bpim_inv: fila.bpim,
                programatico_inv: fila.programatico,
                cuenta_f: "2.3",
            });
            window.open(url("presupuesto/reportes/auxiliar/comprobantes?" + parametros.toString()), "_blank");
        },

        exportar(formatoArchivo) {
            if (!this.objGenerado) {
                alerta("Genere la ejecución antes de exportarla.");
                return;
            }
            const parametros = new URLSearchParams();
            Object.entries(this.objGenerado).forEach(([clave, valor]) => {
                if (Array.isArray(valor)) {
                    valor.forEach((item) => parametros.append(clave + "[]", item));
                } else {
                    parametros.append(clave, valor);
                }
            });
            const nombres = {
                unidad: this.arrUnidades.find((unidad) => unidad.codigo == this.objGenerado.unidad)?.nombre,
                seccion: this.arrSecciones.find((seccion) => seccion.codigo == this.objGenerado.seccion)?.nombre,
                vigencia_gasto: this.arrVigenciasGasto.find((vigencia) => vigencia.codigo == this.objGenerado.vigencia_gasto)?.nombre,
                clasificador: this.arrClasificadores.find((clasificador) => clasificador.codigo == this.objGenerado.clasificador)?.nombre,
            };
            Object.entries(nombres).forEach(([clave, nombre]) => {
                if (nombre) {
                    parametros.append("nombre_" + clave, nombre);
                }
            });
            window.open(urlBase + formatoArchivo + "?" + parametros.toString(), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
