/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de ingresos / de
 * gastos: el valor inicial de cada cuenta por fuente (en ingresos, con sus
 * atributos CUIPO). Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/ (ver
 * docs/es/presupuesto/presupuesto-inicial-captura.md).
 */
import { confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const base = (catalogo) => base_url + "/presupuesto/procesos/captura-presupuesto-inicial-" + catalogo + "/";

const MEDIOS_PAGO = { CSF: "Con situación de fondos", SSF: "Sin situación de fondos" };

const VISTAS = { todas: "Todas", con_valor: "Con valor" };

/** Cuántas filas de cuentas se dibujan a la vez; el resto se encuentra con Buscar. */
const MAXIMO_FILAS = 500;

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

const formato = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const coincide = (texto, ...campos) => !texto || campos.join(" ").toLowerCase().includes(texto);

const app = {
    data() {
        return {
            catalogo: "ingresos",
            mediosPago: MEDIOS_PAGO,
            vistas: VISTAS,
            vistasFuente: { con_valor: "Con valor", todas: "Todas" },
            blnPermisoEditar: false,
            strFinalizado: "",

            arrDependencias: [],
            arrVigencias: [],
            arrVigenciasGasto: [],
            arrDetallesSectorial: [],
            arrTiposNorma: [],
            arrPoliticasPublicas: [],
            objFiltro: { vigencia: "", dependencia: "", vigencia_gasto: "1", medio_pago: "CSF" },

            arrCuentas: [],
            floTotal: 0,
            blnCargando: false,
            strBuscar: "",
            strVista: "todas",

            objCuenta: null,
            arrFuentes: [],
            blnCargandoFuentes: false,
            strBuscarFuente: "",
            strVistaFuente: "con_valor",

            blnModalValor: false,
            objFuente: null,
            objEdicion: {},
            objTercero: null,
            objErrores: {},
            blnGuardando: false,
            huellaInicial: "",

            blnModalTerceros: false,
            strBuscarTercero: "",
            arrTerceros: [],
            intPaginaTerceros: 1,
            intPaginasTerceros: 1,
            intTotalTerceros: 0,
            blnBuscandoTerceros: false,
            pausaTerceros: null,
        };
    },
    computed: {
        /** Con permiso de escritura y la vigencia sin finalizar (ver Liquidación del presupuesto inicial). */
        blnPuedeEditar() {
            return this.blnPermisoEditar && !this.strFinalizado;
        },
        esIngresos() {
            return this.catalogo === "ingresos";
        },
        urlCatalogo() {
            return base_url + "/presupuesto/herramientas/seleccion-cuentas-" + this.catalogo + "/buscar";
        },
        intCaptura() {
            return this.arrCuentas.filter((c) => c.tipo === "C").length;
        },
        intCapturaConValor() {
            return this.arrCuentas.filter((c) => c.tipo === "C" && c.valor != 0).length;
        },
        cuentasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrCuentas
                .filter((c) => (this.strVista === "todas" || c.valor != 0) && coincide(texto, c.codigo, c.nombre))
                .slice(0, MAXIMO_FILAS);
        },
        fuentesVisibles() {
            const texto = this.strBuscarFuente.trim().toLowerCase();
            return this.arrFuentes.filter((f) => (this.strVistaFuente === "todas" || f.valor != 0) && coincide(texto, f.codigo, f.nombre));
        },
        floTotalFuentes() {
            return this.arrFuentes.reduce((suma, f) => suma + Number(f.valor || 0), 0);
        },
        /** Los tipos de norma sin «No aplica», que no sirve para una destinación específica. */
        tiposNorma() {
            return this.arrTiposNorma.filter((t) => t.codigo !== "0");
        },
        hayCambios() {
            return this.blnModalValor && this.blnPuedeEditar && this.huellaActual() !== this.huellaInicial;
        },
    },
    async mounted() {
        this.catalogo = this.$refs.catalogo?.value === "gastos" ? "gastos" : "ingresos";
        protegerSalida(() => this.hayCambios);
        const respuesta = await this.post("datos");
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.blnPermisoEditar = respuesta.puede_editar;
        this.arrDependencias = respuesta.dependencias;
        this.arrVigencias = respuesta.vigencias;
        this.arrVigenciasGasto = respuesta.vigencias_gasto;
        this.arrDetallesSectorial = respuesta.detalles_sectorial ?? [];
        this.arrTiposNorma = respuesta.tipos_norma ?? [];
        this.arrPoliticasPublicas = respuesta.politicas_publicas ?? [];
        this.objFiltro.vigencia = this.arrVigencias.includes(respuesta.vigencia_actual) ? respuesta.vigencia_actual : (this.arrVigencias[this.arrVigencias.length - 1] ?? "");
        if (!this.arrVigenciasGasto.some((v) => v.codigo === this.objFiltro.vigencia_gasto)) {
            this.objFiltro.vigencia_gasto = this.arrVigenciasGasto[0]?.codigo ?? "";
        }
        if (this.arrDependencias.length === 1) {
            this.objFiltro.dependencia = this.arrDependencias[0].codigo;
        }
        await this.cargarCuentas();
    },
    methods: {
        formato,

        async post(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(base(this.catalogo) + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        async cambiarFiltro() {
            this.objCuenta = null;
            this.arrFuentes = [];
            await this.cargarCuentas();
        },

        async cargarCuentas() {
            this.arrCuentas = [];
            this.floTotal = 0;
            if (!this.objFiltro.dependencia || !this.objFiltro.vigencia) {
                return;
            }
            this.blnCargando = true;
            const filtro = { ...this.objFiltro };
            const respuesta = await this.post("cuentas", filtro);
            if (huella(filtro) !== huella(this.objFiltro)) {
                return;
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrCuentas = respuesta.cuentas;
            this.strFinalizado = respuesta.finalizado || "";
            this.floTotal = respuesta.total;
        },

        async elegirCuenta(cuenta) {
            if (cuenta.tipo !== "C") {
                return;
            }
            this.objCuenta = { codigo: cuenta.codigo, nombre: cuenta.nombre };
            this.strBuscarFuente = "";
            await this.cargarFuentes();
            this.strVistaFuente = this.arrFuentes.some((f) => f.valor != 0) ? "con_valor" : "todas";
        },

        async cargarFuentes() {
            this.blnCargandoFuentes = true;
            this.arrFuentes = [];
            const respuesta = await this.post("fuentes", { ...this.objFiltro, cuenta: this.objCuenta.codigo });
            this.blnCargandoFuentes = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrFuentes = respuesta.fuentes;
        },

        huellaActual() {
            return huella([this.objEdicion, this.objTercero?.id_entidad ?? 0]);
        },

        async abrirFuente(fuente) {
            this.objEdicion = { valor: fuente.valor != 0 ? formato(fuente.valor) : "" };
            this.objTercero = null;
            if (this.esIngresos) {
                const respuesta = await this.post("atributos", { dependencia: this.objFiltro.dependencia, cuenta: this.objCuenta.codigo, fuente: fuente.codigo });
                if (!respuesta.status) {
                    alerta(respuesta.msg, "error");
                    return;
                }
                const atributos = respuesta.atributos;
                this.objEdicion = {
                    ...this.objEdicion,
                    detalle_sectorial: atributos.detalle_sectorial,
                    politica_publica: atributos.politica_publica,
                    destinacion_especifica: atributos.destinacion_especifica,
                    tipo_norma: atributos.tipo_norma === "0" ? "" : atributos.tipo_norma,
                    numero_norma: atributos.numero_norma,
                    fecha_norma: atributos.fecha_norma,
                };
                this.objTercero = respuesta.tercero ? { id_entidad: atributos.id_entidad, ...respuesta.tercero } : null;
            }
            this.objFuente = fuente;
            this.objErrores = {};
            this.huellaInicial = this.huellaActual();
            this.blnModalValor = true;
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        async cerrarValor() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.blnModalValor = false;
        },

        /** Deja el valor con separador de miles y hasta dos decimales mientras se escribe. */
        escribirValor() {
            const limpio = String(this.objEdicion.valor ?? "").replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const decimales = resto.join("").slice(0, 2);
            const conMiles = (entero || "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.objEdicion.valor = limpio.includes(".") ? (conMiles || "0") + "." + decimales : conMiles;
        },

        async guardar() {
            if (this.blnGuardando || !this.blnPuedeEditar) {
                return;
            }
            const valor = String(this.objEdicion.valor || "0").replace(/,/g, "");
            const errores = {};
            if (this.objEdicion.destinacion_especifica === "S") {
                if (!this.objEdicion.tipo_norma) {
                    errores.tipo_norma = ["Seleccione el tipo de norma de la destinación específica."];
                }
                if (!String(this.objEdicion.numero_norma || "").trim()) {
                    errores.numero_norma = ["Escriba el número de la norma."];
                }
                if (!this.objEdicion.fecha_norma) {
                    errores.fecha_norma = ["Escriba la fecha de la norma."];
                }
            }
            this.objErrores = errores;
            if (Object.keys(errores).length) {
                alerta("Por favor, revise los campos marcados.");
                return;
            }
            this.blnGuardando = true;
            const datos = { ...this.objFiltro, cuenta: this.objCuenta.codigo, fuente: this.objFuente.codigo, ...this.objEdicion, valor };
            if (this.esIngresos) {
                datos.id_entidad = this.objTercero?.id_entidad ?? 0;
            }
            const respuesta = await this.post("guardar", datos);
            this.blnGuardando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(respuesta.msg, "error");
                return;
            }
            this.blnModalValor = false;
            Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar", timer: 1500 });
            const cuenta = this.objCuenta;
            await this.cargarCuentas();
            this.objCuenta = cuenta;
            await this.cargarFuentes();
        },

        abrirTerceros() {
            this.strBuscarTercero = "";
            this.blnModalTerceros = true;
            this.buscarTerceros(1);
            this.$nextTick(() => this.$refs.buscarTercero?.focus());
        },

        buscarTercerosConPausa() {
            clearTimeout(this.pausaTerceros);
            this.pausaTerceros = setTimeout(() => this.buscarTerceros(1), 300);
        },

        async buscarTerceros(pagina) {
            clearTimeout(this.pausaTerceros);
            this.blnBuscandoTerceros = true;
            const respuesta = await this.post("terceros", { buscar: this.strBuscarTercero, pagina });
            this.blnBuscandoTerceros = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrTerceros = respuesta.terceros;
            this.intTotalTerceros = respuesta.total;
            this.intPaginasTerceros = respuesta.paginas;
            this.intPaginaTerceros = respuesta.pagina;
        },

        elegirTercero(tercero) {
            this.objTercero = tercero;
            this.blnModalTerceros = false;
        },

        /** El PDF o el Excel de lo capturado en la vigencia y la vigencia del gasto, de todas las dependencias. */
        exportar(formatoArchivo) {
            if (!this.objFiltro.vigencia) {
                alerta("Seleccione la vigencia.");
                return;
            }
            const parametros = new URLSearchParams({ vigencia: this.objFiltro.vigencia, vigencia_gasto: this.objFiltro.vigencia_gasto });
            window.open(base(this.catalogo) + formatoArchivo + "?" + parametros.toString(), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
