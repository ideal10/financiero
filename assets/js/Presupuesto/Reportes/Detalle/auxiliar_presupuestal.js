/**
 * Presupuesto > Reportes > Auxiliar por cuenta de gastos / de ingresos. Los
 * datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Detalle/AuxiliarPresupuestalController.php
 * (ver docs/es/presupuesto/auxiliar-presupuestal.md). Los reportes de ejecución abren
 * esta pantalla con `fecha_inicial`, `fecha_final`, `rubro` y `tipo` en la
 * URL: entonces genera el auxiliar de ese rubro al cargar.
 */
const TIPOS_GASTO = { 1: "Funcionamiento", 2: "Servicio de la deuda", 4: "Comercialización", inversion: "Inversión" };
const NOMBRES_CLASE = { gasto: "gastos", inversion: "inversión", ingreso: "ingresos" };

const filtrosModalVacios = () => ({ dependencia: "", vigencia_gasto: "", medio_pago: "", sector: "", programa: "", producto: "" });

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `aaaa-mm-dd` a `dd/mm/aaaa`. */
const fechaMostrada = (iso) => (iso ? iso.split("-").reverse().join("/") : "");

/** El tipo de gasto de una cuenta (2.2 servicio de la deuda, 2.4 comercialización, lo demás funcionamiento). */
const tipoGastoDe = (cuenta) => ({ "2.2": "2", "2.4": "4" })[String(cuenta).substring(0, 3)] || "1";

const app = {
    data() {
        return {
            strUrl: "",
            arrClases: [],
            tiposGasto: TIPOS_GASTO,
            strTipoGasto: "1",
            objFiltros: { fecha_inicial: "", fecha_final: "" },
            objFormatos: {},
            objRubro: null,
            objErrores: {},
            arrFilas: [],
            arrResumen: [],
            objGenerado: null,
            strRubroGenerado: "",
            strBuscar: "",
            blnCargando: false,
            blnGenerado: false,
            blnModal: false,
            strBuscarModal: "",
            objFiltrosModal: filtrosModalVacios(),
            objOpcionesModal: { dependencias: [], vigencias: [], sectores: [], programas: [], productos: [] },
            strClaseOpciones: "",
            arrModal: [],
            intTotalModal: 0,
            intPaginaModal: 1,
            intPaginasModal: 1,
            blnBuscandoRubro: false,
            intPausa: null,
        };
    },
    computed: {
        esIngresos() {
            return this.arrClases.includes("ingreso");
        },
        strClase() {
            if (this.esIngresos) {
                return "ingreso";
            }
            return this.strTipoGasto == "inversion" ? "inversion" : "gasto";
        },
        nombreClase() {
            return NOMBRES_CLASE[this.strClase];
        },
        vigenciaBusqueda() {
            return (this.objFiltros.fecha_inicial || "").substring(0, 4) || new Date().getFullYear();
        },
        programasModal() {
            const sector = this.objFiltrosModal.sector;
            return sector ? this.objOpcionesModal.programas.filter((p) => p.sector == sector) : this.objOpcionesModal.programas;
        },
        productosModal() {
            const programa = this.objFiltrosModal.programa;
            return programa ? this.objOpcionesModal.productos.filter((p) => p.programa == programa) : this.objOpcionesModal.productos;
        },
        strRango() {
            return this.objGenerado ? fechaMostrada(this.objGenerado.fecha_inicial) + " a " + fechaMostrada(this.objGenerado.fecha_final) : "";
        },
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            if (!texto) {
                return this.arrFilas;
            }
            return this.arrFilas.filter((fila) => fila.tipo == "T" || [fila.comprobante, fila.consecutivo, fila.tercero, fila.objeto].join(" ").toLowerCase().includes(texto));
        },
    },
    async mounted() {
        this.strUrl = base_url + "/" + this.$refs.urlAuxiliar.value + "/";
        this.arrClases = this.$refs.clases.value.split(",");
        const parametros = new URLSearchParams(window.location.search);
        const respuesta = await this.post("opciones", {
            rubro: parametros.get("rubro") || "",
            tipo: parametros.get("tipo") || "",
            fecha_inicial: parametros.get("fecha_inicial") || "",
            fecha_final: parametros.get("fecha_final") || "",
        });
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.objFiltros = { fecha_inicial: respuesta.fecha_inicial, fecha_final: respuesta.fecha_final };
        this.objFormatos = respuesta.formatos || {};
        if (respuesta.rubro) {
            this.objRubro = respuesta.rubro;
            this.strTipoGasto = respuesta.rubro.clase == "inversion" ? "inversion" : tipoGastoDe(respuesta.rubro.cuenta);
            await this.generar();
        } else if (parametros.get("rubro")) {
            alerta("No se pudo leer el rubro del enlace: búsquelo con el filtro de rubro.");
        }
    },
    methods: {
        async post(ruta, datos) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(this.strUrl + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        /** Los filtros como los lee FiltrosAuxiliar::desde(). */
        datosFiltros() {
            const rubro = this.objRubro || {};
            return {
                ...this.objFiltros,
                clase: rubro.clase || this.strClase,
                cuenta: rubro.cuenta || "",
                fuente: rubro.fuente || "",
                dependencia: rubro.dependencia || "",
                vigencia_gasto: rubro.vigencia_gasto || "",
                medio_pago: rubro.medio_pago || "",
                bpin: rubro.bpin || "",
                indicador: rubro.indicador || "",
                meta: rubro.meta || "",
            };
        },
        elegirTipoGasto(codigo) {
            if (this.strTipoGasto == codigo) {
                return;
            }
            const cambiaClase = (codigo == "inversion") != (this.strTipoGasto == "inversion");
            this.strTipoGasto = codigo;
            if (this.objRubro && (cambiaClase || (codigo != "inversion" && tipoGastoDe(this.objRubro.cuenta) != codigo))) {
                this.objRubro = null;
            }
        },
        async generar() {
            this.objErrores = {};
            const datos = this.datosFiltros();
            this.blnCargando = true;
            const respuesta = await this.post("datos", datos);
            this.blnCargando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(Object.values(respuesta.errores || {})[0]?.[0] || respuesta.msg);
                return;
            }
            this.arrFilas = respuesta.filas;
            this.arrResumen = respuesta.resumen;
            this.strRubroGenerado = respuesta.rubro;
            this.objGenerado = datos;
            this.blnGenerado = true;
        },
        exportar(formato) {
            if (!this.objGenerado) {
                alerta("Genere el auxiliar antes de exportarlo.");
                return;
            }
            window.open(this.strUrl + formato + "?" + new URLSearchParams(this.objGenerado).toString(), "_blank");
        },
        abrir(fila) {
            if (fila.enlace) {
                window.open(base_url + "/" + fila.enlace, "_blank");
            }
        },
        async abrirModal() {
            this.blnModal = true;
            await this.buscarRubros(1);
            this.$nextTick(() => this.$refs.buscarRubro?.focus());
        },
        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.buscarRubros(1), 350);
        },
        async buscarRubros(pagina) {
            const conFiltros = this.strClaseOpciones != this.strClase;
            if (conFiltros) {
                this.objFiltrosModal = filtrosModalVacios();
            }
            this.blnBuscandoRubro = true;
            const respuesta = await this.post("rubros", {
                clase: this.strClase,
                tipo_gasto: this.strTipoGasto,
                texto: this.strBuscarModal,
                vigencia: this.vigenciaBusqueda,
                page: pagina,
                per_page: 25,
                con_filtros: conFiltros ? "1" : "0",
                ...this.objFiltrosModal,
            });
            this.blnBuscandoRubro = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            if (respuesta.filtros) {
                this.objOpcionesModal = respuesta.filtros;
                this.strClaseOpciones = this.strClase;
            }
            this.arrModal = respuesta.data;
            this.intTotalModal = respuesta.total;
            this.intPaginasModal = respuesta.paginas;
            this.intPaginaModal = pagina;
        },
        esElegido(rubro) {
            return !!this.objRubro && this.objRubro.rubro_sin_formato == rubro.rubro_sin_formato;
        },
        elegirRubro(rubro) {
            this.objRubro = { ...rubro, clase: this.strClase, nombre_rubro: rubro.nombre_rubro || rubro.nombre };
            this.objErrores = {};
            this.blnModal = false;
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
