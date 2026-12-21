/**
 * Presupuesto > Herramientas > Catálogo de cuentas de gastos / ingresos para
 * uso de la entidad: por dependencia, marca las cuentas de captura con las
 * que trabaja la entidad y edita sus cuentas auxiliares. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Herramientas/SeleccionCuentas/SeleccionCuentasController.php
 * (ver docs/es/presupuesto/seleccion-cuentas.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const base = (catalogo) => base_url + "/presupuesto/herramientas/seleccion-cuentas-" + catalogo + "/";

const CATALOGOS = {
    ingresos: { nombre: "Cuentas de ingresos", corto: "ingresos", descripcion: "Catálogo CCPET de ingresos", url: base("ingresos") + "buscar" },
    gastos: { nombre: "Cuentas de gastos", corto: "gastos", descripcion: "Catálogo CCPET de gastos", url: base("gastos") + "buscar" },
};

const VISTAS = { todas: "Todas", usadas: "En uso", sin_usar: "Sin usar", auxiliares: "Con auxiliares" };

/** El largo de `nombre_auxiliar` (CatalogoPresupuestal::largoNombreAuxiliar()). */
const LARGO_NOMBRE = { gastos: 100, ingresos: 1000 };

/** Cuántas filas se dibujan a la vez; el resto se encuentra con Buscar. */
const MAXIMO_FILAS = 400;

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** Agrega un valor a FormData; los arreglos y objetos van como campo[i][clave]. */
const agregar = (formData, clave, valor) => {
    if (Array.isArray(valor)) {
        valor.forEach((item, i) => agregar(formData, `${clave}[${i}]`, item));
    } else if (valor !== null && typeof valor === "object") {
        Object.entries(valor).forEach(([k, v]) => agregar(formData, `${clave}[${k}]`, v));
    } else {
        formData.append(clave, valor ?? "");
    }
};

const app = {
    components: { EstadoFormulario },
    data() {
        return {
            catalogo: "gastos",
            catalogos: CATALOGOS,
            vistas: VISTAS,
            urlCreacionRubros: base_url + "/presupuesto/procesos/creacion-rubros/crear",
            blnPuedeEditar: false,
            arrDependencias: [],
            strDependencia: "",
            arrCuentas: [],
            blnCargando: false,
            strBuscar: "",
            strVista: "todas",
            objMarcando: {},

            objCuenta: null,
            blnCpc: false,
            arrAuxiliares: [],
            intAuxiliaresGuardados: 0,
            objErroresAux: {},
            blnGuardando: false,
            huellaInicial: "",

            blnModalCpc: false,
            strBuscarCpc: "",
            arrCpc: [],
            intPaginaCpc: 1,
            intPaginasCpc: 1,
            intTotalCpc: 0,
            blnBuscandoCpc: false,
            pausaCpc: null,
        };
    },
    computed: {
        largoNombre() {
            return LARGO_NOMBRE[this.catalogo];
        },
        intCaptura() {
            return this.arrCuentas.filter((c) => c.tipo === "C").length;
        },
        intSeleccionadas() {
            return this.arrCuentas.filter((c) => c.tipo === "C" && c.seleccionada).length;
        },
        cuentasFiltradas() {
            const texto = this.strBuscar.trim().toLowerCase();
            const coincide = (c) => !texto || (c.rubro + " " + c.nombre).toLowerCase().includes(texto);
            const enVista = {
                todas: () => true,
                usadas: (c) => c.tipo === "C" && c.seleccionada,
                sin_usar: (c) => c.tipo === "C" && !c.seleccionada,
                auxiliares: (c) => c.tipo === "C" && (c.auxiliares > 0 || c.codigo_auxiliar),
            }[this.strVista];
            return this.arrCuentas.filter((c) => enVista(c) && coincide(c));
        },
        cuentasVisibles() {
            return this.cuentasFiltradas.slice(0, MAXIMO_FILAS);
        },
        hayCambios() {
            return this.objCuenta !== null && this.huellaActual() !== this.huellaInicial;
        },
    },
    async mounted() {
        this.catalogo = CATALOGOS[this.$refs.catalogo?.value] ? this.$refs.catalogo.value : "gastos";
        protegerSalida(() => this.hayCambios);
        const respuesta = await this.post("datos");
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.arrDependencias = respuesta.dependencias;
        this.blnPuedeEditar = respuesta.puede_editar;
        if (this.arrDependencias.length === 1) {
            this.strDependencia = this.arrDependencias[0].codigo;
            await this.cargarCuentas();
        }
    },
    methods: {
        async post(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => agregar(formData, clave, valor));
            try {
                const response = await fetch(base(this.catalogo) + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        huellaActual() {
            return huella([this.blnCpc, this.arrAuxiliares.map((a) => [a.codigo_auxiliar, a.nombre.trim()])]);
        },

        async cambiarDependencia() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.objCuenta = null;
            this.arrCuentas = [];
            if (this.strDependencia) {
                await this.cargarCuentas();
            }
        },

        async cargarCuentas() {
            this.blnCargando = true;
            const respuesta = await this.post("cuentas", { dependencia: this.strDependencia });
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrCuentas = respuesta.cuentas;
        },

        async marcar(cuenta, seleccionar) {
            this.objMarcando = { ...this.objMarcando, [cuenta.rubro]: true };
            cuenta.seleccionada = seleccionar;
            const respuesta = await this.post("marcar", { dependencia: this.strDependencia, rubro: cuenta.rubro, seleccionada: seleccionar ? 1 : 0 });
            const { [cuenta.rubro]: _, ...resto } = this.objMarcando;
            this.objMarcando = resto;
            if (!respuesta.status) {
                cuenta.seleccionada = !seleccionar;
                alerta(respuesta.msg, "error");
            }
        },

        /** Abre los auxiliares de la cuenta en el panel derecho; recargar=true descarta lo editado. */
        async abrirAuxiliares(cuenta, recargar = false) {
            if (!recargar && !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            const respuesta = await this.post("auxiliares", { codigo: cuenta.codigo, dependencia: this.strDependencia });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.objCuenta = { codigo: cuenta.codigo, nombre: cuenta.nombre };
            this.blnCpc = respuesta.cpc;
            this.arrAuxiliares = respuesta.auxiliares;
            this.intAuxiliaresGuardados = respuesta.auxiliares.length;
            this.objErroresAux = {};
            this.huellaInicial = this.huellaActual();
        },

        async cambiarCpc(conCpc) {
            if (conCpc === this.blnCpc) {
                return;
            }
            if (this.arrAuxiliares.length) {
                const confirmacion = await Swal.fire({
                    icon: "warning",
                    title: conCpc ? "¿Pasar a auxiliares por CPC?" : "¿Pasar a auxiliares por consecutivo?",
                    text: "Los códigos cambian, así que se quitan los auxiliares de la lista. Nada se borra hasta que guarde.",
                    showCancelButton: true,
                    confirmButtonText: "Sí, cambiar",
                    cancelButtonText: "Cancelar",
                });
                if (!confirmacion.isConfirmed) {
                    return;
                }
            }
            this.blnCpc = conCpc;
            this.arrAuxiliares = [];
            this.objErroresAux = {};
        },

        agregarAuxiliar() {
            if (this.blnCpc) {
                this.strBuscarCpc = "";
                this.blnModalCpc = true;
                this.buscarCpc(1);
                this.$nextTick(() => this.$refs.buscarCpc?.focus());
                return;
            }
            const siguiente = this.arrAuxiliares.reduce((maximo, a) => Math.max(maximo, parseInt(a.codigo_auxiliar, 10) || 0), 0) + 1;
            this.arrAuxiliares.push({ codigo_auxiliar: String(siguiente).padStart(2, "0"), nombre: "" });
        },

        buscarCpcConPausa() {
            clearTimeout(this.pausaCpc);
            this.pausaCpc = setTimeout(() => this.buscarCpc(1), 300);
        },

        async buscarCpc(pagina) {
            clearTimeout(this.pausaCpc);
            this.blnBuscandoCpc = true;
            const respuesta = await this.post("cpc", { buscar: this.strBuscarCpc, pagina });
            this.blnBuscandoCpc = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrCpc = respuesta.filas;
            this.intTotalCpc = respuesta.total;
            this.intPaginasCpc = respuesta.paginas;
            this.intPaginaCpc = pagina;
        },

        yaTieneCpc(codigo) {
            return this.arrAuxiliares.some((a) => a.codigo_auxiliar === codigo);
        },

        elegirCpc(fila) {
            if (this.yaTieneCpc(fila.codigo)) {
                alerta("Ese CPC ya está en los auxiliares de la cuenta.");
                return;
            }
            this.arrAuxiliares.push({ codigo_auxiliar: fila.codigo, nombre: fila.nombre.slice(0, this.largoNombre) });
            this.blnModalCpc = false;
        },

        async guardarAuxiliares() {
            if (this.blnGuardando) {
                return;
            }
            const errores = {};
            this.arrAuxiliares.forEach((a, i) => {
                if (!a.nombre.trim()) {
                    errores["auxiliares." + i] = ["El nombre es obligatorio."];
                }
            });
            this.objErroresAux = errores;
            if (Object.keys(errores).length) {
                alerta("Por favor, revise los auxiliares.");
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Guardar los auxiliares?",
                text: this.arrAuxiliares.length
                    ? "La cuenta " + this.objCuenta.codigo + " queda con " + this.arrAuxiliares.length + " auxiliar(es) en la dependencia " + this.strDependencia + "."
                    : "La cuenta " + this.objCuenta.codigo + " queda sin auxiliares en la dependencia " + this.strDependencia + ".",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await this.post("guardar-auxiliares", {
                codigo: this.objCuenta.codigo,
                dependencia: this.strDependencia,
                cpc: this.blnCpc ? 1 : 0,
                auxiliares: this.arrAuxiliares.map((a) => ({ codigo_auxiliar: a.codigo_auxiliar, nombre: a.nombre })),
            });
            this.blnGuardando = false;
            if (!respuesta.status) {
                this.objErroresAux = respuesta.errores || {};
                alerta(respuesta.msg, "error");
                return;
            }
            Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            const cuenta = this.objCuenta;
            await this.cargarCuentas();
            await this.abrirAuxiliares(cuenta, true);
        },

        excel() {
            if (!this.strDependencia) {
                alerta("Seleccione la dependencia.");
                return;
            }
            window.open(base(this.catalogo) + "excel?dependencia=" + encodeURIComponent(this.strDependencia), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
