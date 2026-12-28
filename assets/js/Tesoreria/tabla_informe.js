/**
 * Lo que comparten las pantallas de informes de Tesorería: el periodo, las
 * tablas en pestañas que llegan armadas del servidor
 * (Modules\Tesoreria\Informe\TablaInforme) y el PDF y el Excel. Va como mixin de
 * cada pantalla; las vistas son Vistas/Tesoreria/_documento/{periodo_informe,tabla_informe}.php.
 *
 * La pantalla pone filtros(), lo que recibe el servidor; un valor que sea
 * arreglo se envía como "clave[]". Los de objFiltros quedan en la dirección: al
 * recargarla o compartirla se genera el mismo informe.
 */
import { formatNumber } from "../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { ymd } from "../utils/buscador.js";

const hoy = new Date();
const anio = hoy.getFullYear();
const mes = hoy.getMonth();

/** Filas que se dibujan de una vez: un año completo trae miles. */
const FILAS_POR_TANDA = 200;

/** El primero y el último día del mes y del año en curso. */
export const inicioMes = ymd(new Date(anio, mes, 1));
export const finMes = ymd(new Date(anio, mes + 1, 0));
export const inicioAnio = ymd(new Date(anio, 0, 1));
export const finAnio = ymd(new Date(anio, 11, 31));

/** Un valor de la dirección o, si no viene, el de por defecto. */
export const deLaDireccion = (clave, porDefecto = "") => new URLSearchParams(window.location.search).get(clave) ?? porDefecto;

/**
 * @param {{urlDatos: string, urlExportar: string}} opciones
 */
export const tablaInforme = ({ urlDatos, urlExportar }) => ({
    data() {
        return {
            isLoading: false,
            isFiltrosOcultos: false,
            arrPeriodos: [
                { nombre: "Mes anterior", desde: ymd(new Date(anio, mes - 1, 1)), hasta: ymd(new Date(anio, mes, 0)) },
                { nombre: "Este mes", desde: inicioMes, hasta: finMes },
                { nombre: "Este año", desde: inicioAnio, hasta: finAnio },
            ],

            /** Los filtros con que se generó lo que se ve; null mientras no se genere. */
            objGenerado: null,
            arrTablas: [],
            strTabla: "",
            strLetras: "",
            intVisibles: FILAS_POR_TANDA,
        };
    },
    computed: {
        isCambiado() {
            return this.objGenerado !== null && JSON.stringify(this.objGenerado) !== JSON.stringify(this.filtros());
        },
        objTabla() {
            return this.arrTablas.find((tabla) => tabla.key === this.strTabla) ?? null;
        },
        intColumnas() {
            return this.objTabla?.columns.length ?? 1;
        },
        /** La tabla en una sola lista: el título de cada grupo, sus filas y su subtotal. */
        arrFilas() {
            return (this.objTabla?.groups ?? []).flatMap((grupo) => (grupo.title === "" ? grupo.rows : [{ grupo: grupo.title }, ...grupo.rows, { subtotal: grupo.totals }]));
        },
        arrFilasVisibles() {
            return this.arrFilas.slice(0, this.intVisibles);
        },
        textoVacio() {
            return this.objGenerado === null ? "Elija los filtros y oprima Generar." : "No hay registros con esos filtros.";
        },
    },
    methods: {
        esPeriodo(periodo) {
            return this.objFiltros.fecha_inicial === periodo.desde && this.objFiltros.fecha_final === periodo.hasta;
        },
        elegirPeriodo(periodo) {
            this.objFiltros.fecha_inicial = periodo.desde;
            this.objFiltros.fecha_final = periodo.hasta;
        },

        /**
         * Pide el informe y muestra sus tablas. Devuelve la respuesta, o null si
         * no se pudo generar.
         */
        async pedirInforme() {
            // Un informe a una fecha de corte no tiene fecha inicial.
            const { fecha_inicial: desde, fecha_final: hasta } = this.objFiltros;
            const isIncompleto = desde === "" || !hasta;
            if (isIncompleto || (desde && desde > hasta)) {
                this.isFiltrosOcultos = false;
                Swal.fire("Atención!", isIncompleto ? "Complete las fechas del informe." : "La fecha inicial no puede ser mayor que la final.", "warning");
                return null;
            }
            const filtros = this.filtros();
            this.isLoading = true;
            try {
                const response = await fetch(urlDatos, { method: "POST", body: this.formulario(filtros) });
                const objData = await response.json();
                if (!objData.status) {
                    Swal.fire("Atención!", objData.msg, "warning");
                    return null;
                }
                this.objGenerado = filtros;
                this.arrTablas = Object.freeze(objData.tablas);
                this.elegirTabla(this.objTabla?.key ?? this.arrTablas[0].key);
                return objData;
            } catch (error) {
                Swal.fire("Error", "No se pudo generar el informe. Intente de nuevo.", "error");
                return null;
            } finally {
                this.isLoading = false;
            }
        },

        /** Deja en la dirección los filtros que tienen valor. */
        guardarDireccion(url, filtros) {
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => (valor ?? "") !== ""));
            window.history.replaceState(null, "", url + "?" + params.toString());
        },

        elegirTabla(clave) {
            this.strTabla = clave;
            this.intVisibles = FILAS_POR_TANDA;
            this.$refs.contenedor.scrollTop = 0;
        },

        /** Dibuja otra tanda al acercarse al final. */
        ajustarFilas() {
            const { scrollTop, clientHeight, scrollHeight } = this.$refs.contenedor;
            if (this.intVisibles < this.arrFilas.length && scrollTop + clientHeight > scrollHeight - 800) {
                this.intVisibles += FILAS_POR_TANDA;
            }
        },

        /** El PDF o el Excel de la pestaña abierta, con los filtros de lo que se ve. */
        exportar(formato) {
            if (this.objGenerado === null || !this.arrFilas.length) {
                Swal.fire("Atención!", this.objGenerado === null ? "Genere el informe primero." : "No hay datos para exportar.", "warning");
                return;
            }
            if (formato === "pdf" && this.objTabla.pdf === false) {
                Swal.fire("Atención!", `«${this.objTabla.name}» no cabe en una hoja: expórtela a Excel o escoja otra pestaña.`, "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlExportar;
            this.formulario({ ...this.objGenerado, tabla: this.strTabla, formato }).forEach((valor, clave) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        formulario(filtros) {
            const formData = new FormData();
            Object.entries(filtros).forEach(([clave, valor]) => {
                if (Array.isArray(valor)) {
                    valor.forEach((uno) => formData.append(clave + "[]", uno));
                } else {
                    formData.append(clave, valor);
                }
            });
            return formData;
        },

        abrir(fila) {
            if (fila.path) {
                window.open(base_url + fila.path);
            }
        },

        textoCelda(valor, tipo) {
            if (tipo === "amount") {
                return "$" + formatNumber(valor);
            }
            return (tipo === "date" ? String(valor).split("-").reverse().join("/") : valor) || "—";
        },
        claseCelda(tipo) {
            return { amount: "text-right text-nowrap", text: "", code: "text-center text-nowrap", number: "text-center text-nowrap", date: "text-center text-nowrap" }[tipo];
        },
    },
});
