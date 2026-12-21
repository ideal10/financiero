/**
 * Presupuesto > Reportes > Ejecución de gastos - general. Los datos, el PDF y
 * el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosGeneralController.php
 * (ver docs/es/presupuesto/ejecucion-gastos-general.md).
 */
const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/gastos-general/");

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
const CLASES = { todas: "Todo", funcionamiento: "Funcionamiento y deuda", inversion: "Inversión" };
const VISTAS = { todas: "Todas", rubros: "Solo rubros", alertas: "En amarillo" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    unidad: "",
    seccion: "",
    medio_pago: "",
    vigencia_gasto: "1",
    tipo_gasto: "",
    clasificador: "",
    fuentes: [],
});
const valoresVacios = () => Object.fromEntries(COLUMNAS.map((columna) => [columna.clave, 0]));

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`, como lo leen los auxiliares legacy. */
const fechaLegacy = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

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

const app = {
    data() {
        return {
            columnas: COLUMNAS,
            clases: CLASES,
            vistas: VISTAS,
            medios: MEDIOS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            arrUnidades: [],
            arrVigenciasGasto: [],
            arrTiposGasto: [],
            arrClasificadores: [],
            arrFuentes: [],
            strVigencia: "",
            strBuscarFuente: "",
            arrFilas: [],
            arrTotales: [],
            arrSinLeer: [],
            objGenerado: null,
            strBuscar: "",
            strClase: "todas",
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
        fuentesVisibles() {
            const texto = this.strBuscarFuente.trim().toLowerCase();
            return texto ? this.arrFuentes.filter((fuente) => (fuente.codigo + " " + fuente.nombre).toLowerCase().includes(texto)) : this.arrFuentes;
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
                if (this.strClase != "todas" && fila.clase != this.strClase) {
                    return false;
                }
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
        this.arrTiposGasto = respuesta.tipos_gasto;
        this.arrClasificadores = respuesta.clasificadores;
        this.arrFuentes = respuesta.fuentes;
        this.strVigencia = respuesta.vigencia;
        this.objPorDefecto = { ...filtrosVacios(), unidad: respuesta.unidad, fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final };
        this.objFiltros = { ...this.objPorDefecto, fuentes: [] };
    },
    methods: {
        formato(valor) {
            return new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor ?? 0);
        },
        porcentaje(valor) {
            const definitivo = this.objTotal.definitivo;
            return definitivo ? new Intl.NumberFormat("es-CO", { style: "percent", maximumFractionDigits: 1 }).format(valor / definitivo) : "—";
        },
        nombreFuente(codigo) {
            return this.arrFuentes.find((fuente) => fuente.codigo == codigo)?.nombre ?? "";
        },
        quitarFuente(codigo) {
            this.objFiltros.fuentes = this.objFiltros.fuentes.filter((fuente) => fuente != codigo);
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
            this.objFiltros = { ...this.objPorDefecto, fuentes: [] };
            this.cambiarVigencia();
        },

        async generar() {
            if (!this.objFiltros.fecha_inicial || !this.objFiltros.fecha_final) {
                alerta("Escoja la fecha inicial y la fecha final.");
                return;
            }
            if (this.$refs.fuentes) {
                this.$refs.fuentes.open = false;
            }
            this.blnCargando = true;
            const filtros = { ...this.objFiltros, fuentes: [...this.objFiltros.fuentes] };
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

        /** Doble clic en el rubro: el auxiliar por cuenta de gastos de ese rubro (ver docs/es/presupuesto/auxiliar-presupuestal.md). */
        auxiliarRubro(fila) {
            if (fila.tipo != "C" || !this.objGenerado) {
                return;
            }
            const inversion = fila.clase == "inversion";
            const rubro = inversion
                ? [fila.programatico, fila.bpim, fila.fuente, fila.seccion, fila.vigencia_gasto, fila.medio_pago]
                : [String(fila.cuenta).replaceAll("-", "_"), fila.fuente, fila.seccion, fila.vigencia_gasto, fila.medio_pago];
            const parametros = new URLSearchParams({
                fecha_inicial: this.objGenerado.fecha_inicial,
                fecha_final: this.objGenerado.fecha_final,
                rubro: rubro.join("-"),
                tipo: inversion ? "proyecto_bpin" : "rubro_gasto",
            });
            window.open(url("presupuesto/reportes/auxiliar/gastos?" + parametros.toString()), "_blank");
        },

        /** Doble clic en un valor de ejecución: el auxiliar por comprobante con la dependencia, el medio y la vigencia del rubro. */
        auxiliarComprobantes(fila, tipo) {
            if (fila.tipo != "C" || !this.objGenerado) {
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
                bpim_inv: fila.clase == "inversion" ? fila.bpim : "",
                programatico_inv: fila.clase == "inversion" ? fila.programatico : "",
                cuenta_f: fila.clase == "inversion" ? "2.3" : fila.cuenta,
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
                tipo_gasto: this.arrTiposGasto.find((tipo) => tipo.codigo == this.objGenerado.tipo_gasto)?.nombre,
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
