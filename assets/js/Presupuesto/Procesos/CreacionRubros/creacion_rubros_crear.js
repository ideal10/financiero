/**
 * Presupuesto > Creación de rubros: elige el tipo de cuenta, arma los rubros
 * nuevos (cuenta o proyecto, indicador y meta, fuente, dependencia, vigencia
 * del gasto y medio de pago), muestra los que ya existen en la vigencia y
 * crea los nuevos. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/CreacionRubros/CreacionRubrosController.php
 * (ver docs/es/presupuesto/creacion-rubros.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/presupuesto/procesos/creacion-rubros/";

/** Los tipos de cuenta (TipoRubro) y lo que se arma en cada uno. */
const TIPOS = {
    I: { nombre: "Ingresos", descripcion: "Cuenta de ingresos CCPET" },
    G: { nombre: "Funcionamiento", descripcion: "Cuenta de gastos CCPET" },
    IN: { nombre: "Inversión", descripcion: "Proyecto, indicador y meta" },
};

const MEDIOS_PAGO = { CSF: "Con situación de fondos", SSF: "Sin situación de fondos" };

/** Las listas del buscador (CatalogoCreacionQuery::LISTAS) y lo que muestran. */
const LISTAS = {
    cuentas_gastos: { titulo: "Cuentas de gastos marcadas para la dependencia", ayuda: "Inicio del código o del nombre" },
    cuentas_ingresos: { titulo: "Cuentas de ingresos (CCPET)", ayuda: "Inicio del código o del nombre" },
    fuentes: { titulo: "Fuentes de financiación", ayuda: "Parte del código o del nombre" },
    proyectos: { titulo: "Proyectos del banco de proyectos", ayuda: "Inicio del BPIN o del objeto" },
    indicadores: { titulo: "Indicadores de producto del proyecto", ayuda: "Inicio del código o del nombre" },
    metas: { titulo: "Metas del indicador", ayuda: "Inicio del código de la meta" },
};

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

const vacio = () => ({ codigo: "", nombre: "" });

/** El formulario de un rubro nuevo, vacío. */
const rubroVacio = () => ({
    cuenta: vacio(), proyecto: { id: 0, codigo: "", nombre: "" }, indicador: vacio(), meta: vacio(), fuente: vacio(),
    dependencia: "", vigencia_gasto: "", medio_pago: "",
});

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

async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => agregar(formData, clave, valor));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

const app = {
    components: { EstadoFormulario },
    data() {
        return {
            isLoading: false,
            tipos: TIPOS,
            mediosPago: MEDIOS_PAGO,
            strTipo: "I",
            blnUsaMeta: false,
            strVigencia: "",
            objFormatos: {},
            arrDependencias: [],
            arrVigencias: [],
            arrSectores: [],
            arrProgramas: [],

            objNuevo: rubroVacio(),
            arrNuevos: [],
            objErrores: {},

            arrExistentes: [],
            strFiltroExistentes: "",
            blnCargandoExistentes: false,

            blnModal: false,
            strLista: "",
            strBuscarModal: "",
            strSectorModal: "",
            strProgramaModal: "",
            arrModal: [],
            intPaginaModal: 1,
            intPaginasModal: 1,
            intTotalModal: 0,
            blnBuscandoModal: false,
            pausaModal: null,
            huellaInicial: huella([]),
        };
    },
    watch: {
        /** Otra dependencia puede no tener marcada la cuenta elegida: se vuelve a elegir. */
        "objNuevo.dependencia"(nueva, anterior) {
            if (this.cuentaPorDependencia && nueva !== anterior && this.objNuevo.cuenta.codigo) {
                this.objNuevo.cuenta = vacio();
            }
        },
    },
    computed: {
        /** El catálogo de la entidad donde se marcan las cuentas y se crean los auxiliares (Herramientas). */
        urlCatalogo() {
            return base_url + "/presupuesto/herramientas/seleccion-cuentas-" + (this.strTipo === "I" ? "ingresos" : "gastos") + "/buscar";
        },
        esInversion() {
            return this.strTipo === "IN";
        },
        /** En gastos de funcionamiento la cuenta sale de las marcadas para la dependencia: se elige primero la dependencia. */
        cuentaPorDependencia() {
            return this.strTipo === "G";
        },
        formato() {
            return this.objFormatos[this.esInversion ? "inversion" : (this.strTipo === "I" ? "ingreso" : "gasto")] || "";
        },
        listaModal() {
            return LISTAS[this.strLista] || { titulo: "", ayuda: "" };
        },
        programasModal() {
            return this.strSectorModal ? this.arrProgramas.filter((p) => p.sector === this.strSectorModal) : this.arrProgramas;
        },
        llavesExistentes() {
            return new Set(this.arrExistentes.map((r) => r.llave));
        },
        existentesFiltrados() {
            const texto = this.strFiltroExistentes.trim().toLowerCase();
            if (!texto) {
                return this.arrExistentes;
            }
            return this.arrExistentes.filter((r) => [r.rubro, r.nombre, r.nombre_fuente, r.nombre_dependencia, r.indicador, r.nombre_indicador]
                .some((v) => String(v || "").toLowerCase().includes(texto)));
        },
        /** Las partes del código sin formato del rubro que se está armando, con las que faltan sin valor. */
        partesCodigo() {
            const n = this.objNuevo;
            const inicio = this.esInversion
                ? [{ etiqueta: "indicador", valor: n.indicador.codigo }, { etiqueta: "bpin", valor: n.proyecto.codigo }, ...(this.blnUsaMeta ? [{ etiqueta: "meta", valor: n.meta.codigo }] : [])]
                : [{ etiqueta: "cuenta", valor: n.cuenta.codigo }];
            return [
                ...inicio,
                { etiqueta: "fuente", valor: n.fuente.codigo },
                { etiqueta: "dependencia", valor: n.dependencia },
                { etiqueta: "vigencia", valor: n.vigencia_gasto },
                { etiqueta: "medio", valor: n.medio_pago },
            ];
        },
        /** Lo que le falta al rubro (NuevoRubro::errores()). */
        faltantes() {
            const n = this.objNuevo;
            const faltan = [];
            if (this.esInversion) {
                if (!n.proyecto.codigo) faltan.push("el proyecto (BPIN)");
                if (!n.indicador.codigo) faltan.push("el indicador de producto");
            } else if (!n.cuenta.codigo) {
                faltan.push("la cuenta");
            }
            if (!n.fuente.codigo) faltan.push("la fuente");
            if (!n.dependencia) faltan.push("la dependencia");
            if (!n.vigencia_gasto) faltan.push("la vigencia del gasto");
            if (!n.medio_pago) faltan.push("el medio de pago");
            return faltan;
        },
        hayCambios() {
            return huella(this.arrNuevos.map((r) => this.llave(r))) !== this.huellaInicial;
        },
    },
    async mounted() {
        this.strTipo = TIPOS[this.$refs.tipo?.value] ? this.$refs.tipo.value : "I";
        protegerSalida(() => this.hayCambios);
        this.isLoading = true;
        const respuesta = await post("datos");
        this.isLoading = false;
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.arrDependencias = respuesta.dependencias;
        this.arrVigencias = respuesta.vigencias;
        this.arrSectores = respuesta.sectores;
        this.arrProgramas = respuesta.programas;
        this.blnUsaMeta = respuesta.usa_meta;
        this.objFormatos = respuesta.formatos_rubro || {};
        this.strVigencia = respuesta.vigencia;
        this.objNuevo = this.rubroInicial();
        await this.cargarExistentes();
    },
    methods: {
        /** Lo que identifica al rubro (NuevoRubro::llave()). */
        llave(r) {
            const inicio = this.esInversion ? [r.bpin, r.indicador, this.blnUsaMeta ? r.meta : ""] : [r.cuenta];
            return [...inicio, r.fuente, r.dependencia, r.vigencia_gasto, r.medio_pago].join("|");
        },

        /** Un rubro vacío, con la dependencia y la vigencia del gasto ya puestas si solo hay una para elegir. */
        rubroInicial() {
            const unica = (lista) => (lista.length === 1 ? lista[0].codigo : "");
            return { ...rubroVacio(), dependencia: unica(this.arrDependencias), vigencia_gasto: unica(this.arrVigencias) };
        },

        /** Si la fila del buscador es la que ya está elegida en el rubro. */
        esElegido(fila) {
            const n = this.objNuevo;
            const elegido = {
                cuentas_gastos: n.cuenta, cuentas_ingresos: n.cuenta, fuentes: n.fuente,
                proyectos: n.proyecto, indicadores: n.indicador, metas: n.meta,
            }[this.strLista];
            return !!elegido && elegido.codigo === fila.codigo;
        },

        nombreDe(lista, codigo) {
            return (lista.find((e) => e.codigo === codigo) || {}).nombre || "";
        },

        async elegirTipo(tipo) {
            if (tipo === this.strTipo || !(await confirmarDescartar(this.arrNuevos.length > 0))) {
                return;
            }
            this.strTipo = tipo;
            this.arrNuevos = [];
            this.objErrores = {};
            this.objNuevo = this.rubroInicial();
            this.huellaInicial = huella([]);
            await this.cargarExistentes();
        },

        async cargarExistentes() {
            this.blnCargandoExistentes = true;
            this.arrExistentes = [];
            const respuesta = await post("existentes", { tipo: this.strTipo });
            this.blnCargandoExistentes = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrExistentes = respuesta.rubros;
        },

        abrirLista(lista) {
            if ((lista === "indicadores" && !this.objNuevo.proyecto.id) || (lista === "metas" && !this.objNuevo.indicador.codigo)
                || (lista === "cuentas_gastos" && !this.objNuevo.dependencia)) {
                return;
            }
            this.strLista = lista;
            this.strBuscarModal = "";
            this.blnModal = true;
            this.buscarModal(1);
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        buscarConPausa() {
            clearTimeout(this.pausaModal);
            this.pausaModal = setTimeout(() => this.buscarModal(1), 300);
        },

        cambiarSectorModal() {
            this.strProgramaModal = "";
            this.buscarModal(1);
        },

        async buscarModal(pagina) {
            clearTimeout(this.pausaModal);
            this.blnBuscandoModal = true;
            const lista = this.strLista;
            const respuesta = await post("catalogo", {
                lista,
                buscar: this.strBuscarModal,
                pagina,
                sector: this.strSectorModal,
                programa: this.strProgramaModal,
                proyecto: this.objNuevo.proyecto.id,
                indicador: this.objNuevo.indicador.codigo,
                dependencia: this.objNuevo.dependencia,
            });
            if (lista !== this.strLista) {
                return;
            }
            this.blnBuscandoModal = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrModal = respuesta.filas;
            this.intTotalModal = respuesta.total;
            this.intPaginasModal = respuesta.paginas;
            this.intPaginaModal = pagina;
        },

        elegir(fila) {
            const elegido = { codigo: fila.codigo, nombre: fila.nombre };
            switch (this.strLista) {
                case "cuentas_gastos":
                case "cuentas_ingresos":
                    this.objNuevo.cuenta = elegido;
                    break;
                case "fuentes":
                    this.objNuevo.fuente = elegido;
                    break;
                case "proyectos":
                    if (this.objNuevo.proyecto.codigo !== fila.codigo) {
                        this.objNuevo.indicador = vacio();
                        this.objNuevo.meta = vacio();
                    }
                    this.objNuevo.proyecto = { id: Number(fila.id), ...elegido };
                    break;
                case "indicadores":
                    if (this.objNuevo.indicador.codigo !== fila.codigo) {
                        this.objNuevo.meta = vacio();
                    }
                    this.objNuevo.indicador = elegido;
                    break;
                case "metas":
                    this.objNuevo.meta = elegido;
                    break;
            }
            this.blnModal = false;
        },

        agregarRubro() {
            if (this.faltantes.length) {
                alerta("Seleccione " + this.faltantes.join(", ") + ".");
                return;
            }
            const n = this.objNuevo;
            const rubro = {
                cuenta: this.esInversion ? "" : n.cuenta.codigo,
                nombre: this.esInversion ? n.proyecto.nombre : n.cuenta.nombre,
                bpin: this.esInversion ? n.proyecto.codigo : "",
                indicador: this.esInversion ? n.indicador.codigo : "",
                nombre_indicador: this.esInversion ? n.indicador.nombre : "",
                meta: this.esInversion && this.blnUsaMeta ? n.meta.codigo : "",
                nombre_meta: this.esInversion && this.blnUsaMeta ? n.meta.nombre : "",
                fuente: n.fuente.codigo,
                nombre_fuente: n.fuente.nombre,
                dependencia: n.dependencia,
                nombre_dependencia: this.nombreDe(this.arrDependencias, n.dependencia),
                vigencia_gasto: n.vigencia_gasto,
                nombre_vigencia: this.nombreDe(this.arrVigencias, n.vigencia_gasto),
                medio_pago: n.medio_pago,
            };
            const llave = this.llave(rubro);
            if (this.llavesExistentes.has(llave)) {
                alerta("Ese rubro ya existe en la vigencia " + this.strVigencia + ": búsquelo en la lista de rubros existentes.");
                return;
            }
            if (this.arrNuevos.some((r) => this.llave(r) === llave)) {
                alerta("Ese rubro ya está en la lista de rubros por crear.");
                return;
            }
            this.arrNuevos.unshift(rubro);
            this.objErrores = {};
            // Deja la cuenta o el proyecto para crear la misma con otra fuente o dependencia (en gastos, cambiar la dependencia quita la cuenta).
            this.objNuevo.fuente = vacio();
            this.objNuevo.medio_pago = "";
        },

        quitarRubro(i) {
            this.arrNuevos.splice(i, 1);
            this.objErrores = {};
        },

        async save() {
            if (!this.arrNuevos.length) {
                alerta("Agregue al menos un rubro a la lista de rubros por crear.");
                return;
            }
            const cantidad = this.arrNuevos.length;
            const confirmacion = await Swal.fire({
                icon: "question",
                title: cantidad === 1 ? "¿Crear el rubro?" : "¿Crear los " + cantidad + " rubros?",
                text: "Se crean en la vigencia " + this.strVigencia + " con valor cero, para usarlos en las modificaciones presupuestales.",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, crear",
                cancelButtonText: "No, cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const respuesta = await post("guardar", { tipo: this.strTipo, rubros: this.arrNuevos.map((r) => ({ ...r })) });
            this.isLoading = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(respuesta.msg, "error");
                return;
            }
            this.objErrores = {};
            this.arrNuevos = [];
            this.huellaInicial = huella([]);
            Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            await this.cargarExistentes();
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
