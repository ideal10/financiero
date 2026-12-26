/**
 * Presupuesto > Reportes > Ejecución de gastos - CPC - Funcionamiento. Los
 * datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosCpcController.php
 * (ver docs/es/presupuesto/ejecucion-gastos-cpc.md).
 */
const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/reportes/ejecuciones/gastos-cpc/");

/** Las columnas de valores; el desglose por CPC solo tiene la ejecución. */
const COLUMNAS = [
    { clave: "inicial", nombre: "Inicial" },
    { clave: "adicion", nombre: "Adición" },
    { clave: "reduccion", nombre: "Reducción" },
    { clave: "credito", nombre: "Crédito" },
    { clave: "contracredito", nombre: "Contracrédito" },
    { clave: "definitivo", nombre: "Definitivo" },
    { clave: "cdp", nombre: "Disponibilidad", cpc: true },
    { clave: "rp", nombre: "Compromisos", cpc: true },
    { clave: "cxp", nombre: "Obligaciones", cpc: true },
    { clave: "egreso", nombre: "Pagos", cpc: true },
    { clave: "saldo", nombre: "Saldo" },
];
const VISTAS = { todas: "Todas", rubros: "Solo rubros", sin_cpc: "Sin el desglose por CPC" };
const MEDIOS = { "": "Todos", CSF: "CSF", SSF: "SSF" };

const filtrosVacios = () => ({
    fecha_inicial: "",
    fecha_final: "",
    unidad: "",
    seccion: "",
    medio_pago: "",
    vigencia_gasto: "",
    clasificador: "",
    solo_bienes_servicios: false,
    fuentes: [],
});
const valoresVacios = () => Object.fromEntries(COLUMNAS.map((columna) => [columna.clave, 0]));

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`, como lo lee el auxiliar legacy. */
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
            vistas: VISTAS,
            medios: MEDIOS,
            objFiltros: filtrosVacios(),
            objPorDefecto: filtrosVacios(),
            objErrores: {},
            arrUnidades: [],
            arrVigenciasGasto: [],
            arrClasificadores: [],
            arrFuentes: [],
            strVigencia: "",
            strBuscarFuente: "",
            arrFilas: [],
            objTotal: valoresVacios(),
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
        intColumnasTexto() {
            return 7 + (this.blnRed ? 1 : 0);
        },
        intAlertas() {
            return this.arrFilas.filter((fila) => fila.alerta).length;
        },
        arrSecciones() {
            const unidades = this.objFiltros.unidad ? this.arrUnidades.filter((unidad) => unidad.codigo == this.objFiltros.unidad) : this.arrUnidades;
            const secciones = new Map();
            unidades.forEach((unidad) => unidad.secciones.forEach((seccion) => secciones.set(seccion.codigo, seccion)));
            return [...secciones.values()].sort((a, b) => a.codigo.localeCompare(b.codigo, undefined, { numeric: true }));
        },
        fuentesVisibles() {
            const texto = this.strBuscarFuente.trim().toLowerCase();
            return texto ? this.arrFuentes.filter((fuente) => (fuente.codigo + " " + fuente.nombre).toLowerCase().includes(texto)) : this.arrFuentes;
        },
        strRango() {
            return this.objGenerado ? fechaLegacy(this.objGenerado.fecha_inicial) + " a " + fechaLegacy(this.objGenerado.fecha_final) : "";
        },
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrFilas.filter((fila) => {
                if (this.strVista == "rubros" && fila.tipo == "A") {
                    return false;
                }
                if (this.strVista == "sin_cpc" && fila.tipo == "P") {
                    return false;
                }
                return !texto || [fila.codigo, fila.nombre, fila.fuente, fila.nombre_fuente, fila.cpc, fila.nombre_cpc].join(" ").toLowerCase().includes(texto);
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
        /** Un valor del total sobre el definitivo, en porcentaje. */
        porcentajeDelDefinitivo(valor) {
            const porcentaje = this.objTotal.definitivo ? (valor / this.objTotal.definitivo) * 100 : 0;
            return new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(porcentaje) + " %";
        },
        /** El valor de una celda; el desglose por CPC solo muestra la ejecución. */
        valor(fila, columna) {
            if (fila.tipo == "P" && !columna.cpc) {
                return "";
            }
            return this.formato(fila.valores[columna.clave]);
        },
        nombreFuente(codigo) {
            return this.arrFuentes.find((fuente) => fuente.codigo == codigo)?.nombre ?? "";
        },
        nombreUnidad(codigo) {
            return this.arrUnidades.find((unidad) => unidad.codigo == codigo)?.nombre ?? "";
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
            this.objTotal = respuesta.total;
            this.arrSinLeer = respuesta.sin_leer;
            this.objGenerado = filtros;
            this.blnGenerado = true;
        },

        /** Doble clic en un rubro o en un CPC: ccp-ejecuGastosAuxiliar.php con la llave de la legacy. */
        auxiliar(fila) {
            if (fila.tipo == "A" || !this.objGenerado) {
                return;
            }
            const parametros = new URLSearchParams({
                vig: fila.vigencia_gasto,
                sec: fila.seccion,
                cuenta: fila.codigo,
                fuente: fila.fuente,
                medio: fila.medio_pago,
                cpc: fila.cpc,
                fechaIni: fechaLegacy(this.objGenerado.fecha_inicial),
                fechaFin: fechaLegacy(this.objGenerado.fecha_final),
            });
            window.open(url("ccp-ejecuGastosAuxiliar.php?" + parametros.toString()), "_blank");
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
