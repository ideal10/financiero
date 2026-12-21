/**
 * Lo que comparten Crear, Ver y Buscar de Presupuesto > Modificación a la
 * programación presupuestal: las llamadas al controlador
 * (app/Http/Controllers/Presupuesto/Procesos/ModificacionPresupuestal/ModificacionPresupuestalController.php),
 * los formatos de números y el formulario con los rubros, que usan Crear y
 * Ver (ver docs/es/presupuesto/modificacion-presupuestal.md).
 */

export const urlBase = base_url + "/presupuesto/procesos/modificacion-programacion-presupuestal/";

/** Dos decimales y comas de miles. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Un número escrito con comas de miles. */
export const parseNumber = (texto) => {
    const valor = Number(String(texto ?? "").replace(/,/g, "").trim());
    return Number.isFinite(valor) ? valor : 0;
};

/** Redondea a dos decimales sin arrastrar errores de coma flotante. */
export const redondear = (valor) => Math.round((Number(valor) + Number.EPSILON) * 100) / 100;

export const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

export const TIPOS_MODIFICACION = { 1: "Adición", 2: "Reducción", 3: "Traslado" };

/** Lo que hace cada modificación, para las tarjetas de Crear. */
export const DESCRIPCIONES_MODIFICACION = {
    1: "Aumenta ingresos y gastos por el valor del acto",
    2: "Disminuye ingresos y gastos; ninguno pasa de su saldo",
    3: "Mueve valor entre gastos: del contracrédito al crédito",
};

/** Los tipos de línea de cada modificación (LineaModificacion::TIPOS). */
export const TIPOS_LINEA = {
    1: { I: "Ingreso", G: "Gasto" },
    2: { I: "Ingreso", G: "Gasto" },
    3: { R: "Contracrédito", C: "Crédito" },
};

/** Los tipos de gasto y el comienzo de su cuenta (BusquedaRubroQuery::PREFIJOS_GASTO); 3 es inversión. */
export const TIPOS_GASTO = { 1: "Funcionamiento", 2: "Servicio a la deuda", 4: "Gastos de comercialización", 3: "Inversión" };

/** Largo de la justificación para guardar con fuentes descuadradas (NuevaModificacion::LARGO_*_JUSTIFICACION). */
export const JUSTIFICACION = { minimo: 10, maximo: 300 };

export const ESTADOS = {
    S: { nombre: "Activo", clase: "badge-success" },
    F: { nombre: "Finalizado", clase: "badge-warning" },
    N: { nombre: "Anulado", clase: "badge-danger" },
};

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

/**
 * Envía los campos a uno de los endpoints JSON del controlador.
 *
 * @returns {Promise<{status: boolean, msg?: string}>}
 */
export async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => agregar(formData, clave, valor));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/** Abre en otra pestaña el Excel o el PDF que arma el servidor con estos campos. */
export function enviarFormulario(ruta, campos) {
    const form = document.createElement("form");
    form.method = "post";
    form.target = "_blank";
    form.action = urlBase + ruta;
    Object.entries(campos).forEach(([nombre, valor]) => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = nombre;
        input.value = valor ?? "";
        form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

/** Una línea como la edita la pantalla: el valor como texto con comas de miles. */
const lineaEditable = (linea, origen = "") => ({ ...linea, valor_formato: formatNumber(linea.valor), origen });

/** Los filtros del buscador de rubros, vacíos (FiltrosRubro::fromInput()). */
const filtrosVacios = () => ({ dependencia: "", vigencia_gasto: "", medio_pago: "", sector: "", programa: "", producto: "" });

/** La llave de un rubro sin el tipo de línea: para saber si ya está en el detalle o es el elegido. */
const llaveRubro = (r) => [r.seccion, r.dependencia, r.vigencia_gasto, r.medio_pago, r.fuente, r.bpin, r.indicador, r.meta, r.cuenta].join("|");

/** El formulario de agregar un rubro, vacío. */
const nuevaVacia = (tipoLinea, seccion) => ({ tipo: tipoLinea, tipo_gasto: "1", seccion, rubro: null, valor: "" });

/**
 * El formulario de la modificación y sus rubros
 * (Vistas/Presupuesto/Procesos/ModificacionPresupuestal/_formulario.php).
 */
export const modificacionMixin = {
    data() {
        return {
            isLoading: false,
            blnGuardando: false,
            tiposModificacion: TIPOS_MODIFICACION,
            descripcionesModificacion: DESCRIPCIONES_MODIFICACION,
            tiposGasto: TIPOS_GASTO,
            estados: ESTADOS,
            arrSecciones: [],
            blnUsaMeta: false,
            objFormatosRubro: { gasto: "cuenta-fuente-dependencia-vigencia-medio", ingreso: "cuenta-fuente-dependencia-vigencia-medio", inversion: "indicador-bpin-fuente-dependencia-vigencia-medio" },
            strTipo: "",
            intActo: 0,
            objActo: null,
            floValorActo: 0,
            arrActosPlaneacion: [],
            intActoPlaneacion: 0,
            blnPlaneacionFija: false,
            blnFinalizar: false,
            arrLineas: [],
            arrLineasGuardadas: [],
            arrSinLeer: [],
            strJustificacionFuentes: "",
            intLineasGuardadas: 0,
            blnPuedeEditar: true,
            objNueva: nuevaVacia("I", ""),
            strRubroCodigo: "",
            objErrores: {},
            blnModal: false,
            strBuscarModal: "",
            arrModal: [],
            intPaginaModal: 1,
            intPaginasModal: 1,
            intTotalModal: 0,
            isBuscandoRubro: false,
            objFiltrosModal: filtrosVacios(),
            objOpcionesModal: { dependencias: [], vigencias: [], sectores: [], programas: [], productos: [] },
            pausaModal: null,
        };
    },
    computed: {
        soloLectura() {
            return !this.blnPuedeEditar;
        },
        tiposLinea() {
            return TIPOS_LINEA[this.strTipo] ?? {};
        },
        etiquetaCredito() {
            return this.strTipo == 3 ? "Crédito" : "Ingreso";
        },
        etiquetaContracredito() {
            return this.strTipo == 3 ? "Contracrédito" : "Gasto";
        },
        /** Si el rubro nuevo es de ingresos, de gastos o de inversión (para el buscador). */
        claseRubro() {
            if (this.objNueva.tipo === "I") {
                return "ingreso";
            }
            return this.objNueva.tipo_gasto == 3 ? "inversion" : "gasto";
        },
        /** Los programas del sector elegido en el buscador, como la solicitud de CDP. */
        programasModal() {
            const sector = this.objFiltrosModal.sector;
            return this.objOpcionesModal.programas.filter((p) => sector === "" || p.sector === sector);
        },
        /** Los productos del programa elegido en el buscador. */
        productosModal() {
            const programa = this.objFiltrosModal.programa;
            return this.objOpcionesModal.productos.filter((p) => programa === "" || p.programa === programa);
        },
        /** Si hay algún filtro puesto en el buscador, para ofrecer limpiarlos. */
        hayFiltrosModal() {
            return this.strBuscarModal.trim() !== "" || Object.values(this.objFiltrosModal).some((v) => v !== "");
        },
        /** Las llaves de los rubros que ya están en el detalle de la sección elegida. */
        llavesAgregadas() {
            return new Set(this.arrLineas.map((l) => llaveRubro(l)));
        },
        /** Si el rubro nuevo no puede pasar de su saldo: reducciones y contracréditos. */
        exigeSaldo() {
            return this.strTipo == 2 || (this.strTipo == 3 && this.objNueva.tipo === "R");
        },
        totales() {
            let credito = 0;
            let contracredito = 0;
            this.arrLineas.forEach((linea) => {
                const valor = parseNumber(linea.valor_formato);
                if (linea.tipo === "I" || linea.tipo === "C") {
                    credito += valor;
                } else {
                    contracredito += valor;
                }
            });
            return { credito: redondear(credito), contracredito: redondear(contracredito), diferencia: redondear(credito - contracredito) };
        },
        /** El control de fuentes: lo que suma cada fuente de cada lado. */
        fuentes() {
            const fuentes = {};
            this.arrLineas.forEach((linea) => {
                const fuente = (fuentes[linea.fuente] ??= { codigo: linea.fuente, nombre: linea.nombre_fuente, credito: 0, contracredito: 0 });
                const valor = parseNumber(linea.valor_formato);
                if (linea.tipo === "I" || linea.tipo === "C") {
                    fuente.credito += valor;
                } else {
                    fuente.contracredito += valor;
                }
            });
            return Object.values(fuentes).map((f) => ({ ...f, credito: redondear(f.credito), contracredito: redondear(f.contracredito), diferencia: redondear(f.credito - f.contracredito) }));
        },
        /**
         * Solo se finaliza el acto si los rubros suman su valor: el total de
         * ingresos (créditos) y el de gastos (contracréditos) iguales al valor
         * del acto para esa modificación (ModificacionRecorder lo revisa de nuevo).
         */
        puedeFinalizar() {
            const igual = (a, b) => Math.abs(redondear(a) - redondear(b)) < 0.005;
            return this.arrLineas.length > 0 && igual(this.totales.credito, this.floValorActo) && igual(this.totales.contracredito, this.floValorActo);
        },
        /** Por qué no se puede finalizar, para el título del interruptor. */
        motivoNoFinaliza() {
            if (this.puedeFinalizar) {
                return "Finaliza el acto al guardar: no se le podrán registrar más modificaciones";
            }
            return "Para finalizar, los rubros deben sumar el valor del acto ($" + formatNumber(this.floValorActo) + "): "
                + this.etiquetaCredito.toLowerCase() + " $" + formatNumber(this.totales.credito) + ", "
                + this.etiquetaContracredito.toLowerCase() + " $" + formatNumber(this.totales.contracredito) + ".";
        },
        /** Los dos lados de la modificación con su avance hacia el valor del acto (panel Resumen). */
        ladosResumen() {
            const avance = (valor) => (this.floValorActo > 0 ? Math.min(100, Math.round((valor / this.floValorActo) * 100)) : 0);
            return [
                { clave: "credito", nombre: this.etiquetaCredito, valor: this.totales.credito, avance: avance(this.totales.credito) },
                { clave: "contracredito", nombre: this.etiquetaContracredito, valor: this.totales.contracredito, avance: avance(this.totales.contracredito) },
            ];
        },
        erroresGenerales() {
            return ["modificacion", "acto_id", "detalle", "diferencia", "fuentes", "finalizar", "saldo"].flatMap((campo) => this.objErrores[campo] ?? []);
        },
    },
    watch: {
        /** Si los rubros dejan de sumar el valor del acto, se apaga Finalizar. */
        puedeFinalizar(puede) {
            if (!puede) {
                this.blnFinalizar = false;
            }
        },
    },
    methods: {
        async cargarDatos() {
            const respuesta = await post("datos");
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrSecciones = respuesta.secciones;
            this.blnUsaMeta = respuesta.usa_meta;
            this.objFormatosRubro = respuesta.formatos_rubro ?? this.objFormatosRubro;
            this.objNueva.seccion = this.arrSecciones[0]?.codigo ?? "";
        },

        /** Carga el acto, sus rubros guardados y los de Planeación que le faltan. */
        async cargarDetalle() {
            this.isLoading = true;
            const respuesta = await post("detalle", { tipo: this.strTipo, acto: this.intActo, acto_planeacion: this.intActoPlaneacion });
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return null;
            }
            this.objActo = respuesta.acto;
            this.floValorActo = respuesta.valor;
            this.intActoPlaneacion = respuesta.acto_planeacion;
            this.blnPlaneacionFija = respuesta.acto.acto_planeacion > 0;
            this.arrSinLeer = respuesta.sin_leer;
            this.strJustificacionFuentes = respuesta.justificacion_fuentes ?? "";
            this.intLineasGuardadas = respuesta.lineas.length;
            this.arrLineasGuardadas = respuesta.lineas;
            this.arrLineas = [
                ...respuesta.lineas.map((linea) => lineaEditable(linea)),
                ...respuesta.lineas_planeacion.map((linea) => lineaEditable(linea, "planeacion")),
            ];
            this.objErrores = {};
            return respuesta;
        },

        reiniciarNueva() {
            this.objNueva = nuevaVacia(Object.keys(this.tiposLinea)[0] ?? "I", this.objNueva.seccion || (this.arrSecciones[0]?.codigo ?? ""));
            this.strRubroCodigo = "";
        },

        elegirTipoLinea(codigo) {
            if (this.objNueva.tipo === codigo) {
                return;
            }
            this.objNueva.tipo = codigo;
            this.cambiarTipoLinea();
        },

        cambiarTipoLinea() {
            this.quitarRubroElegido();
            if (this.objNueva.tipo === "I") {
                this.objNueva.tipo_gasto = "1";
            }
        },

        /**
         * Abre Creación de rubros en otra pestaña, para no perder lo que se
         * lleva de la modificación; al volver, el rubro se busca de nuevo.
         */
        crearRubro() {
            const tipo = { ingreso: "I", inversion: "IN" }[this.claseRubro] || "G";
            window.open(base_url + "/presupuesto/procesos/creacion-rubros/crear?tipo=" + tipo, "_blank", "noopener");
        },

        abrirModal() {
            if (!this.objNueva.seccion) {
                alerta("Seleccione la sección.");
                return;
            }
            this.blnModal = true;
            this.strBuscarModal = "";
            this.objFiltrosModal = filtrosVacios();
            this.buscarRubros(1, "", true);
            this.$nextTick(() => this.$refs.buscarRubro?.focus());
        },

        /** Busca mientras se escribe, con una pausa para no consultar en cada tecla. */
        buscarConPausa() {
            clearTimeout(this.pausaModal);
            this.pausaModal = setTimeout(() => this.buscarRubros(1), 300);
        },

        cambiarSectorModal() {
            this.objFiltrosModal.programa = this.objFiltrosModal.producto = "";
            this.buscarRubros(1);
        },

        cambiarProgramaModal() {
            this.objFiltrosModal.producto = "";
            this.buscarRubros(1);
        },

        limpiarFiltrosModal() {
            this.strBuscarModal = "";
            this.objFiltrosModal = filtrosVacios();
            this.buscarRubros(1);
        },

        /**
         * Una página de rubros de la sección. Con un rubro escrito completo no
         * se usan el texto ni los filtros del buscador; con conFiltros llegan
         * también las opciones de los filtros.
         */
        async buscarRubros(pagina = 1, rubro = "", conFiltros = false) {
            clearTimeout(this.pausaModal);
            this.intPaginaModal = pagina;
            this.isBuscandoRubro = true;
            const respuesta = await post("rubros", {
                seccion: this.objNueva.seccion, clase: this.claseRubro, tipo_gasto: this.objNueva.tipo_gasto,
                texto: rubro ? "" : this.strBuscarModal, rubro, page: pagina, per_page: 25,
                ...(rubro ? {} : this.objFiltrosModal), con_filtros: conFiltros ? "1" : "",
            });
            this.isBuscandoRubro = false;
            if (!respuesta.status) {
                this.arrModal = [];
                this.intTotalModal = 0;
                alerta(respuesta.msg, "error");
                return [];
            }
            this.arrModal = respuesta.data;
            this.intPaginasModal = respuesta.paginas;
            this.intTotalModal = respuesta.total;
            if (respuesta.filtros) {
                this.objOpcionesModal = respuesta.filtros;
            }
            return respuesta.data;
        },

        elegirRubro(rubro) {
            this.objNueva.rubro = { ...rubro, seccion: this.objNueva.seccion };
            this.blnModal = false;
            this.$nextTick(() => this.$refs.valorRubro?.focus());
        },

        quitarRubroElegido() {
            this.objNueva.rubro = null;
            this.objNueva.valor = "";
        },

        /** Si la fila del buscador es el rubro elegido. */
        esRubroElegido(rubro) {
            return this.objNueva.rubro !== null && llaveRubro({ ...rubro, seccion: this.objNueva.seccion }) === llaveRubro(this.objNueva.rubro);
        },

        /** Si la fila del buscador ya está en el detalle de la modificación. */
        yaAgregado(rubro) {
            return this.llavesAgregadas.has(llaveRubro({ ...rubro, seccion: this.objNueva.seccion }));
        },

        /**
         * Busca el rubro escrito completo, como se muestra según la
         * parametrización o sin formato (CatalogoRubros::coincideCon()). Por
         * su comienzo se sabe si es de ingresos (cuenta 1.x), de gastos (2.1,
         * 2.2 o 2.4) o de inversión (lo demás: empieza por el indicador).
         */
        async buscarPorCodigo() {
            const codigo = this.strRubroCodigo.trim();
            if (!codigo) {
                return;
            }
            const gasto = codigo.match(/^2\.([124])(?![0-9])/);
            const [tipo, tipoGasto] = /^1\./.test(codigo) ? ["I", "1"] : (gasto ? ["G", gasto[1]] : ["G", "3"]);
            if (this.strTipo != 3) {
                this.objNueva.tipo = tipo;
            } else if (tipo === "I") {
                alerta("Un traslado no lleva rubros de ingresos.");
                return;
            }
            this.objNueva.tipo_gasto = tipoGasto;
            const filas = await this.buscarRubros(1, codigo);
            if (!filas.length) {
                alerta("No se encontró el rubro " + codigo + " en la sección elegida.");
                return;
            }
            this.objNueva.rubro = { ...filas[0], seccion: this.objNueva.seccion };
            this.strRubroCodigo = "";
        },

        /** Deja solo dígitos, una coma de miles cada tres y hasta dos decimales. */
        escribirValor(objeto, campo) {
            const limpio = String(objeto[campo] ?? "").replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const decimales = resto.join("").slice(0, 2);
            const conMiles = (entero || "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            objeto[campo] = limpio.includes(".") ? (conMiles || "0") + "." + decimales : conMiles;
        },

        llave(linea) {
            return [linea.seccion, linea.tipo, linea.dependencia, linea.vigencia_gasto, linea.medio_pago, linea.fuente, linea.bpin, linea.indicador, linea.meta, linea.cuenta].join("|");
        },

        agregar() {
            const nueva = this.objNueva;
            if (!this.strTipo || !this.intActo) {
                alerta("Seleccione el tipo de modificación y el acto administrativo.");
                return;
            }
            if (!nueva.rubro) {
                alerta("Seleccione un rubro.");
                return;
            }
            const valor = parseNumber(nueva.valor);
            if (valor <= 0) {
                alerta("El valor debe ser mayor a cero.");
                return;
            }
            if (this.exigeSaldo && valor > Number(nueva.rubro.saldo)) {
                alerta("El valor no puede ser mayor al saldo ($" + formatNumber(nueva.rubro.saldo) + ").");
                return;
            }
            const seccion = this.arrSecciones.find((s) => s.codigo === nueva.seccion);
            const linea = {
                ...nueva.rubro,
                seccion: nueva.seccion,
                nombre_seccion: seccion?.nombre ?? "",
                tipo: nueva.tipo,
                tipo_gasto: nueva.tipo === "I" ? "" : String(nueva.tipo_gasto),
                valor,
            };
            if (this.arrLineas.some((l) => this.llave(l) === this.llave(linea))) {
                alerta("Este rubro ya está en el detalle; cambie su valor en la tabla.");
                return;
            }
            this.arrLineas.push(lineaEditable(linea, "nueva"));
            this.objNueva.rubro = null;
            this.objNueva.valor = "";
        },

        quitar(indice) {
            this.arrLineas.splice(indice, 1);
            this.objErrores = {};
        },

        /**
         * Vuelve a poner en la lista los rubros guardados que se quitaron y
         * el servidor no deja quitar por su saldo (errores `quitado.<llave>`,
         * ModificacionRecorder::revisarSaldos()), con su valor guardado y el
         * error en su fila. Los demás cambios quedan como estaban. Devuelve
         * cuántos volvieron.
         *
         * @returns {number}
         */
        restaurarQuitados(errores) {
            const resto = {};
            let restaurados = 0;
            Object.entries(errores).forEach(([clave, mensajes]) => {
                if (!clave.startsWith("quitado.")) {
                    resto[clave] = mensajes;
                    return;
                }
                const llave = clave.slice("quitado.".length);
                const guardada = this.arrLineasGuardadas.find((l) => this.llave(l) === llave);
                if (!guardada || this.arrLineas.some((l) => this.llave(l) === llave)) {
                    (resto.saldo ??= []).push(...mensajes);
                    return;
                }
                this.arrLineas.push(lineaEditable(guardada, "restaurada"));
                resto["detalle." + (this.arrLineas.length - 1)] = mensajes;
                restaurados++;
            });
            this.objErrores = resto;
            return restaurados;
        },

        /** Los campos como los lee NuevaModificacion::fromInput(). */
        paraServidor(justificacionFuentes = "") {
            return {
                justificacion_fuentes: justificacionFuentes,
                modificacion: this.strTipo,
                acto_id: this.intActo,
                acto_planeacion_id: this.intActoPlaneacion || 0,
                finalizar: this.blnFinalizar ? "1" : "0",
                detalle: this.arrLineas.map((l) => ({
                    seccion: l.seccion, tipo: l.tipo, tipo_gasto: l.tipo_gasto, dependencia: l.dependencia, vigencia_gasto: l.vigencia_gasto,
                    medio_pago: l.medio_pago, cuenta: l.cuenta, fuente: l.fuente, bpin: l.bpin, indicador: l.indicador, meta: l.meta,
                    valor: String(parseNumber(l.valor_formato)),
                })),
            };
        },

        /** Revisa en pantalla lo que también revisa el servidor. */
        validar() {
            const errores = {};
            if (!this.arrLineas.length && !this.intLineasGuardadas) {
                errores.detalle = ["Agregue al menos un rubro."];
            }
            this.arrLineas.forEach((linea, i) => {
                if (parseNumber(linea.valor_formato) <= 0) {
                    errores["detalle." + i] = ["El valor debe ser mayor a cero."];
                }
            });
            if (this.arrLineas.length && this.totales.diferencia !== 0) {
                errores.diferencia = [this.strTipo == 3
                    ? "No puede haber diferencias: el total de créditos debe ser igual al de contracréditos."
                    : "No puede haber diferencias: el total de ingresos debe ser igual al de gastos."];
            }
            if (this.blnFinalizar && !this.puedeFinalizar) {
                errores.finalizar = [this.motivoNoFinaliza];
            }
            this.objErrores = errores;
            return Object.keys(errores).length === 0;
        },

        /**
         * Si alguna fuente no cuadra, pregunta si se guarda así y pide por qué.
         *
         * @returns {Promise<string|null>} "" si cuadran, la justificación, o null si no se acepta
         */
        async justificarFuentes() {
            const descuadradas = this.fuentes.filter((f) => f.diferencia !== 0);
            if (!descuadradas.length) {
                return "";
            }
            const lista = descuadradas.map((f) => f.codigo + " (diferencia $" + formatNumber(f.diferencia) + ")").join(", ");
            const respuesta = await Swal.fire({
                icon: "warning",
                title: "Fuentes descuadradas",
                text: "Las fuentes " + lista + " no cuadran. Si de todas formas quiere guardar" + (this.blnFinalizar ? " y finalizar el acto" : "") + ", escriba por qué; se mostrará en la pantalla, el PDF y el Excel.",
                input: "textarea",
                inputValue: this.strJustificacionFuentes,
                inputPlaceholder: "Motivo para guardar con fuentes descuadradas",
                inputAttributes: { maxlength: String(JUSTIFICACION.maximo) },
                showCancelButton: true,
                confirmButtonText: "Guardar con diferencia",
                cancelButtonText: "Cancelar",
                inputValidator: (valor) => {
                    const largo = (valor ?? "").trim().length;
                    if (largo < JUSTIFICACION.minimo) {
                        return "Escriba al menos " + JUSTIFICACION.minimo + " caracteres.";
                    }
                    return largo > JUSTIFICACION.maximo ? "Máximo " + JUSTIFICACION.maximo + " caracteres." : undefined;
                },
            });
            return respuesta.isConfirmed ? respuesta.value.trim() : null;
        },

        async guardar(titulo) {
            if (this.blnGuardando) {
                return null;
            }
            if (this.arrSinLeer.length) {
                alerta("No se pudo leer la base de " + this.arrSinLeer.join(", ") + ": no se puede guardar.", "error");
                return null;
            }
            if (!this.validar()) {
                alerta("Por favor, revise los campos.");
                return null;
            }
            const justificacion = await this.justificarFuentes();
            if (justificacion === null) {
                return null;
            }
            const sinRubros = !this.arrLineas.length;
            const confirmacion = justificacion !== "" ? { isConfirmed: true } : await Swal.fire(sinRubros ? {
                title: "¿Quitar todos los rubros?",
                text: "Se borrarán los " + this.intLineasGuardadas + " rubros guardados de esta modificación en todas las bases de la red. El acto quedará como si no tuviera la modificación: podrá anularlo en Actos administrativos o registrar los rubros de nuevo.",
                icon: "warning", showCancelButton: true, confirmButtonText: "Sí, quitar todos", cancelButtonText: "Cancelar",
            } : {
                title: titulo, text: this.blnFinalizar ? "El acto quedará finalizado y no se le podrán registrar más modificaciones." : "",
                icon: "question", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return null;
            }
            this.blnGuardando = true;
            const respuesta = await post("guardar", this.paraServidor(justificacion));
            this.blnGuardando = false;
            if (!respuesta.status) {
                const restaurados = this.restaurarQuitados(respuesta.errores ?? {});
                alerta(restaurados
                    ? (restaurados === 1 ? "Un rubro que quitó no se puede quitar" : restaurados + " rubros que quitó no se pueden quitar")
                        + " porque su saldo ya se usó: se volvieron a poner en la lista con su valor guardado. Revise los marcados en rojo."
                    : respuesta.msg, "error");
                return null;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            return respuesta;
        },
    },
};
