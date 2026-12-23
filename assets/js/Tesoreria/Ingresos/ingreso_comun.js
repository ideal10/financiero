/**
 * Tesorería > Recursos > Menú de ingresos: lo que comparten Recaudo Impuestos
 * (ingresos_otros_tributos.js), Venta de bienes y servicios
 * (ingresos_ventas.js) y también Retenciones Pagos: el buscador de rubros
 * de ingresos, de donde salen la cuenta presupuestal, la fuente y la sección,
 * el de cuentas clasificadoras y la lista de fuentes. Va como mixin de cada
 * pantalla, que pone sus datos, su guardado y `isFuenteEnLista` (si la fuente
 * del rubro va a la lista de fuentes o a la línea). Las vistas comunes son
 * _buscador.php, _rubro.php y _fuentes.php de Vistas/Tesoreria/Ingresos/.
 */
import { enMiles } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { confirmarDescartar, permitirSalida } from "../../utils/cambios_sin_guardar.js";

/** Tipos de página que envía el controlador (tipo_pagina). */
export const CREAR = 1;
export const BUSCAR = 3;
/** Editar (4) de quien solo tiene lectura: los mismos datos, sin guardar. */
export const CONSULTAR = 5;

export const vacio = () => ({ code: "", name: "" });

/** Un valor del servidor como lo muestra un campo de dinero: con comas de miles. */
export const dinero = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

const filtrosRubro = () => ({ dependencia: "", vigencia_gasto: "", medio_pago: "" });

/**
 * @param {string} urlBase la URL de la pantalla, terminada en "/"
 */
export const ingresoComun = (urlBase) => ({
    data() {
        return {
            isLoading: false,

            intEspera: null,
            intPeticion: 0,

            // Crear y editar
            isCargado: false,
            strError: "",
            strGuardado: "",
            strCodigo: "",
            strSiguiente: "",
            objVecinos: { previous: null, next: null },
            objClasificadores: {},
            /** Dónde se crean y modifican los conceptos contables (ConceptosContables). */
            objProgramacion: { puede_modificar: false, menu: "", tipos: {} },
            arrFuentes: [],

            // Buscador de rubros de ingresos: para la línea o para la lista de fuentes.
            isModalRubro: false,
            strRubroDestino: "linea",
            strBuscarRubro: "",
            objFiltrosRubro: filtrosRubro(),
            objOpcionesRubro: { dependencias: [], vigencias: [] },
            arrRubros: [],
            intPaginaRubro: 1,
            intPaginasRubro: 1,
            intTotalRubro: 0,
            isBuscandoRubro: false,
            isEligiendoRubro: false,

            // Ventana de búsqueda de la cuenta clasificadora
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            isBuscandoModal: false,
        };
    },
    computed: {
        tituloModal() {
            return "Buscar " + (this.objClasificadores[this.objLinea?.clasificador] ?? "");
        },
        hayFiltrosRubro() {
            return this.strBuscarRubro.trim() !== "" || Object.values(this.objFiltrosRubro).some((valor) => valor !== "");
        },
    },
    methods: {
        enMiles,
        dinero,

        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            return Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({ icon: "question", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "Cancelar" });
            return result.isConfirmed;
        },

        abrir(codigo) {
            window.location.href = urlBase + "editar/" + encodeURIComponent(codigo);
        },

        // ---------- Crear y editar ----------

        /** Las flechas: el código anterior o el siguiente, en la misma página. */
        async irA(codigo) {
            if (!codigo || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            permitirSalida();
            this.abrir(codigo);
        },

        conNombre(item) {
            return item.code && item.name ? `${item.code} - ${item.name}` : item.code;
        },

        // ---------- Conceptos contables ----------

        consultarConcepto(tipo, codigo) {
            return this.post("concepto", { tipo, codigo });
        },

        /** Al volver de crear o modificar un concepto: la lista, con lo nuevo. */
        async recargarConceptos() {
            const objData = await this.post("datos-iniciales");
            if (objData.status) {
                this.arrConceptos = objData.conceptos;
            }
        },

        /** Los [tipo, codigo] escogidos, sin vacíos ni repetidos, como los recibe ConceptosContables. */
        conceptosSinRepetir(pares) {
            const claves = new Set(pares.filter(([, codigo]) => codigo !== "").map((par) => par.join("|")));
            return [...claves].map((clave) => ({ tipo: clave.slice(0, clave.indexOf("|")), codigo: clave.slice(clave.indexOf("|") + 1) }));
        },

        // ---------- Rubro de ingresos ----------

        /**
         * El buscador de la modificación presupuestal. Para agregar una
         * fuente empieza con los rubros de la cuenta del ingreso.
         */
        abrirRubros(destino = "linea") {
            this.strRubroDestino = destino;
            this.strBuscarRubro = destino === "lista" ? this.objLinea.cuenta.code.split("-")[0] : "";
            this.objFiltrosRubro = filtrosRubro();
            this.arrRubros = [];
            this.isModalRubro = true;
            this.buscarRubros(1, true);
            this.$nextTick(() => this.$refs.buscarRubro?.focus());
        },

        buscarRubrosAlEscribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.buscarRubros(), 300);
        },

        limpiarFiltrosRubro() {
            this.strBuscarRubro = "";
            this.objFiltrosRubro = filtrosRubro();
            this.buscarRubros();
        },

        async buscarRubros(pagina = 1, conFiltros = false) {
            clearTimeout(this.intEspera);
            const peticion = ++this.intPeticion;
            this.intPaginaRubro = pagina;
            this.isBuscandoRubro = true;
            const objData = await this.post("rubros", { texto: this.strBuscarRubro, ...this.objFiltrosRubro, page: pagina, con_filtros: conFiltros ? "1" : "" });
            if (objData.filtros) {
                this.objOpcionesRubro = objData.filtros;
            }
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscandoRubro = false;
            this.arrRubros = objData.status ? objData.data : [];
            this.intTotalRubro = objData.status ? objData.total : 0;
            this.intPaginasRubro = objData.status ? objData.paginas : 1;
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        /** El rubro de la línea o, en la lista de fuentes, uno que ya está. */
        esRubroElegido(rubro) {
            const linea = this.objLinea;
            if (rubro.cuenta !== linea.cuenta.code) {
                return false;
            }
            return this.isFuenteEnLista
                ? this.arrFuentes.some((fuente) => fuente.code === rubro.fuente)
                : rubro.fuente === linea.fuente.code && rubro.dependencia === linea.seccion;
        },

        /** Lleva al formulario la cuenta, la fuente y la sección del rubro. */
        async elegirRubro(rubro) {
            if (this.isEligiendoRubro) {
                return;
            }
            const anterior = this.objLinea.cuenta.code;
            const isOtraCuenta = rubro.cuenta !== anterior;
            if (this.strRubroDestino === "lista" && anterior !== "" && isOtraCuenta) {
                this.alerta("Ese rubro es de la cuenta " + rubro.cuenta + " y el ingreso usa la " + anterior + ". Para cambiar la cuenta, cambie el rubro.", "warning");
                return;
            }
            this.isEligiendoRubro = true;
            const [objCuenta, objFuente] = await Promise.all([this.post("cuenta", { codigo: rubro.cuenta }), this.post("fuente", { codigo: rubro.fuente })]);
            this.isEligiendoRubro = false;
            const error = [objCuenta, objFuente].find((respuesta) => !respuesta.status);
            if (error) {
                this.alerta(error.msg, "warning");
                return;
            }
            const fuente = { code: objFuente.fuente.code, name: objFuente.fuente.name };
            if (this.isFuenteEnLista) {
                const isCambio = anterior !== "" && isOtraCuenta && this.arrFuentes.length > 0;
                if (isCambio && !(await this.confirmar("¿Cambiar la cuenta presupuestal?", "Se quitan las fuentes de la cuenta " + anterior + " (" + this.arrFuentes.map((e) => e.code).join(", ") + ") y queda la del rubro elegido."))) {
                    return;
                }
                const fuentes = isCambio ? [] : this.arrFuentes;
                this.arrFuentes = fuentes.some((e) => e.code === fuente.code) ? fuentes : [...fuentes, fuente];
            } else {
                this.objLinea.fuente = fuente;
                this.objLinea.seccion = rubro.dependencia;
            }
            if (isOtraCuenta) {
                this.objLinea.clasificadora = vacio();
            }
            this.objLinea.cuenta = { code: objCuenta.cuenta.code, name: objCuenta.cuenta.name };
            this.objLinea.clasificador = objCuenta.clasificador;
            this.isModalRubro = false;
        },

        quitarRubro() {
            Object.assign(this.objLinea, { cuenta: vacio(), clasificador: "", clasificadora: vacio() });
            if (!this.isFuenteEnLista) {
                Object.assign(this.objLinea, { fuente: vacio(), seccion: this.otraLinea().seccion });
            }
        },

        /** Abre Creación de rubros en otra pestaña, para no perder lo que se lleva aquí. */
        crearRubro() {
            window.open(base_url + "/presupuesto/procesos/creacion-rubros/crear?tipo=I", "_blank", "noopener");
        },

        // ---------- Cuenta clasificadora ----------

        async abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            await this.buscarModal();
        },

        buscarModalAlEscribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.buscarModal(), 300);
        },

        async buscarModal() {
            clearTimeout(this.intEspera);
            const peticion = ++this.intPeticion;
            this.isBuscandoModal = true;
            const objData = await this.post("clasificadoras", { buscar: this.strBuscarModal, clasificador: this.objLinea.clasificador });
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscandoModal = false;
            this.arrModal = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        elegirModal(item) {
            this.objLinea.clasificadora = { code: item.code, name: item.name };
            this.strModal = "";
        },

        /** La cuenta clasificadora digitada. */
        async buscarClasificadora() {
            const codigo = this.objLinea.clasificadora.code.trim();
            this.objLinea.clasificadora = vacio();
            if (codigo === "") {
                return;
            }
            const objData = await this.post("clasificadoras", { codigo, clasificador: this.objLinea.clasificador });
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objLinea.clasificadora = { ...objData.cuenta };
        },

        /** Avisa lo que falta para guardar; true cuando está completo. */
        async estaCompleto() {
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                await this.alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return false;
            }
            return true;
        },
    },
});
