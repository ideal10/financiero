/**
 * Los datos de un contrato laboral en Crear y Ver: lo que se escribe, lo que se propone y lo
 * que falta (docs/es/gestion-humana/contratos.md). Las reglas las revisa otra vez ContratoForm.
 */
import { formatNumber, page, server, sumOf, toDateInput } from "../../../../stylebook/index.js";
import { nuevaFila, sinId } from "../../../../Parametrizacion/Nomina/comun/filas.js";

const { computed, reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/contratos/contratos-laborales");

export const { vinculaciones, norma } = page.screen;

export const ENTIDADES = { eps: "EPS", arl: "ARL", afp: "Fondo de pensiones", fondo: "Fondo de cesantías" };
export const TIPOS_PRESUPUESTO = [{ value: "F", label: "Funcionamiento" }, { value: "I", label: "Inversión" }, { value: "G", label: "Gastos de comercialización" }];
export const CARGOS = [{ value: "P", label: "Permanente" }, { value: "T", label: "Temporal" }];
export const CESANTIAS = [{ value: "A", label: "Anual" }, { value: "M", label: "Mensual" }];
export const JORNADAS = [{ value: 1, label: "Lunes a viernes" }, { value: 2, label: "Lunes a sábado" }, { value: 3, label: "Lunes a domingo" }];
/** Cada tramo del horario, con la jornada desde la que se pide. */
export const TRAMOS = [
    { jornada: 1, dias: "Lunes a viernes", inicio: "inicio", final: "final" },
    { jornada: 2, dias: "Sábado", inicio: "inicio_sabado", final: "final_sabado" },
    { jornada: 3, dias: "Domingo", inicio: "inicio_domingo", final: "final_domingo" },
];

const FIJO = 2;
const APRENDIZAJE = 4;

export const nombreDe = (opciones, valor) => opciones.find(({ value }) => value === valor)?.label ?? "";
/** Para <ui-select>, con su código si `conCodigo`. */
export const lista = (filas, conCodigo = true) => (filas ?? []).map(({ codigo, nombre }) => ({ value: codigo, label: conCodigo ? `${codigo} - ${nombre}` : nombre }));
export const personaTexto = (persona) => (persona ? `${persona.code} - ${persona.name || "(no está en Terceros)"}` : "");
const cuentaTexto = ({ banco, nombre, cuenta }) => `${cuenta} · ${nombre || `Banco ${banco}`}`;
const claveCuenta = ({ banco, cuenta }) => `${banco}|${cuenta}`;

const vacio = () => ({
    cargo: null, tercero: null, tipo_vinculacion: "", tipo: "", fecha_ingreso: toDateInput(new Date()), fecha_terminacion: "", periodo: "", cuenta: "",
    vinculacion: "P", ptto_salario: "F", ptto_pago: "F", ptto_para: "F", unidad: "", seccion: "", centro: "", proyecto: null, fuente: null, forma_pago: [],
    eps: null, arl: null, afp: null, fondo: null, fecha_eps: "", fecha_arl: "", fecha_afp: "", fecha_fondo: "", cesantias: "A", riesgo: "", salud: 0, pension: 0,
    documento: { jornada: 1, horario: {}, empleador: [], trabajador: [], clausulas: [] }, pdf: null,
});

const documentoEnFilas = (documento) => ({
    ...documento, horario: { ...documento.horario },
    empleador: documento.empleador.map((texto) => nuevaFila({ texto })),
    trabajador: documento.trabajador.map((texto) => nuevaFila({ texto })),
    clausulas: documento.clausulas.map(nuevaFila),
});
const documentoParaServidor = (documento) => ({
    ...documento, empleador: documento.empleador.map(({ texto }) => texto), trabajador: documento.trabajador.map(({ texto }) => texto), clausulas: documento.clausulas.map(sinId),
});

export function useContrato() {
    const form = reactive(vacio());
    const opciones = ref({});
    const cuentas = ref([]);
    /** La cuenta guardada, aunque ya no esté en Terceros. */
    const cuentaGuardada = ref("");
    /** Lo propuesto, para no cambiar lo que escribió el usuario. */
    const propuesto = { tercero: "", pension: null };

    const vinculacion = computed(() => vinculaciones.find(({ codigo }) => codigo === form.tipo_vinculacion) ?? null);
    const tieneContrato = computed(() => Boolean(form.tipo_vinculacion) && vinculacion.value.contratos.some(({ codigo }) => codigo !== 0));
    const tiposContrato = computed(() => (form.tipo_vinculacion ? vinculacion.value.contratos.map(({ codigo, nombre, ayuda }) => ({ value: codigo, label: nombre, ayuda })) : []));
    /** Se pide si es a término; sin contrato de trabajo es opcional, como la de un periodo de gobierno. */
    const terminacion = computed(() => {
        if (!form.tipo_vinculacion) {
            return "";
        }
        return !tieneContrato.value ? "opcional" : [FIJO, APRENDIZAJE].includes(form.tipo) ? "obligatoria" : "";
    });
    const esInversion = computed(() => form.ptto_salario === "I");
    const totalPago = computed(() => sumOf(form.forma_pago.map(({ porcentaje }) => ({ value: porcentaje || 0 }))));
    const seccionesDe = (unidad) => (opciones.value.secciones ?? []).filter((seccion) => String(seccion.unidad) === String(unidad));
    const centrosDe = (seccion) => (opciones.value.centros ?? []).filter((centro) => String(centro.seccion) === String(seccion));

    async function cargarOpciones() {
        const respuesta = await api.post("opciones");
        if (respuesta.status) {
            opciones.value = respuesta.opciones;
        }
        return respuesta;
    }

    /** Lo que se puede dar por hecho en uno nuevo. */
    function proponer() {
        const { periodos, unidades, aportes, documento } = opciones.value;
        Object.assign(form, { periodo: periodos[0]?.codigo ?? "", riesgo: "", salud: aportes.salud, pension: aportes.pension, documento: documentoEnFilas(documento) });
        propuesto.pension = aportes.pension;
        const conSecciones = unidades.filter(({ codigo }) => seccionesDe(codigo).length);
        if (conSecciones.length === 1) {
            escogerUnidad(form, conSecciones[0].codigo);
        }
        form.forma_pago = [nuevaFila({ unidad: form.unidad, seccion: form.seccion, centro: form.centro, porcentaje: 100 })];
    }

    async function cargarCuentas() {
        cuentas.value = [];
        const documento = form.tercero?.code;
        if (!documento) {
            return;
        }
        const respuesta = await api.post("cuentas", { tercero: documento }, { quiet: true });
        if (documento === form.tercero?.code) {
            cuentas.value = respuesta.data ?? [];
            form.cuenta = cuentas.value.length === 1 ? claveCuenta(cuentas.value[0]) : "";
        }
    }

    function escogerPersona(persona) {
        form.tercero = persona;
        form.cuenta = "";
        cargarCuentas();
    }

    /** Propone a quien lo ocupa, si no se ha escogido a otra persona. */
    function escogerCargo(cargo) {
        form.cargo = cargo;
        if (cargo?.persona && (!form.tercero || form.tercero.code === propuesto.tercero)) {
            propuesto.tercero = cargo.persona.code;
            escogerPersona(cargo.persona);
        }
    }

    /** El tipo de contrato depende de la vinculación: si solo admite uno, queda puesto. A un pensionado no se le descuenta pensión. */
    function escogerVinculacion(codigo) {
        form.tipo_vinculacion = codigo;
        const posibles = tiposContrato.value;
        form.tipo = posibles.length === 1 ? posibles[0].value : posibles.some(({ value }) => value === form.tipo) ? form.tipo : "";
        if (propuesto.pension !== null && form.pension === propuesto.pension) {
            propuesto.pension = codigo === "pensionado" ? 0 : opciones.value.aportes.pension;
            form.pension = propuesto.pension;
        }
    }

    /** La sección es de la unidad y el centro, de la sección: si solo hay una, queda puesta. */
    function escogerSeccion(donde, seccion) {
        const centros = centrosDe(seccion);
        Object.assign(donde, { seccion, centro: centros.length === 1 ? centros[0].codigo : "" });
    }
    function escogerUnidad(donde, unidad) {
        const secciones = seccionesDe(unidad);
        donde.unidad = unidad;
        escogerSeccion(donde, secciones.length === 1 ? secciones[0].codigo : "");
    }

    /** Con salario de funcionamiento lo demás también lo es, y comercialización es para todo o para nada. */
    function escogerPresupuesto(campo, tipo) {
        form[campo] = tipo;
        const todos = ["ptto_salario", "ptto_pago", "ptto_para"];
        if (form.ptto_salario === "F" || tipo === "G") {
            todos.forEach((otro) => { form[otro] = campo === "ptto_salario" || tipo === "G" ? tipo : form.ptto_salario; });
        } else if (campo === "ptto_salario") {
            todos.forEach((otro) => { form[otro] = form[otro] === "G" ? "F" : form[otro]; });
            form.ptto_salario = tipo;
        } else if (form.ptto_salario === "G") {
            todos.forEach((otro) => { form[otro] = tipo; });
        }
    }

    function escogerProyecto(proyecto) {
        form.proyecto = proyecto;
        form.fuente = proyecto?.fuente ? { code: proyecto.fuente, name: proyecto.nombre_fuente } : form.fuente;
    }

    // Mientras haya una sola forma de pago al 100 %, sigue lo que se escoja en el presupuesto.
    watch(() => [form.unidad, form.seccion, form.centro], ([unidad, seccion, centro], [unidadAntes, seccionAntes, centroAntes]) => {
        const [pago] = form.forma_pago;
        if (form.forma_pago.length === 1 && Number(pago.porcentaje) === 100 && pago.unidad === unidadAntes && pago.seccion === seccionAntes && pago.centro === centroAntes) {
            Object.assign(pago, { unidad, seccion, centro });
        }
    }, { flush: "sync" });

    const contrato = reactive({
        form, opciones, cuentas, vinculacion, tieneContrato, tiposContrato, terminacion, esInversion, totalPago, seccionesDe, centrosDe,
        escogerPersona, escogerCargo, escogerVinculacion, escogerUnidad, escogerSeccion, escogerPresupuesto, escogerProyecto, cargarOpciones, proponer,
        opcionesCuenta: computed(() => {
            const actuales = cuentas.value.map((cuenta) => ({ value: claveCuenta(cuenta), label: cuentaTexto(cuenta) }));
            const guardada = cuentaGuardada.value;
            return !guardada || actuales.some(({ value }) => value === guardada) ? actuales : [...actuales, { value: guardada, label: `${guardada.split("|")[1]} (ya no está en Terceros)` }];
        }),
        nombreEnLista: (nombre, codigo) => lista(opciones.value[nombre]).find(({ value }) => String(value) === String(codigo))?.label ?? String(codigo ?? ""),

        /** Pone el guardado (ContratoReader::leer()). */
        abrir(guardado) {
            const { banco, cuenta, documento, forma_pago, ...datos } = guardado.form;
            cuentaGuardada.value = cuenta ? claveCuenta({ banco, cuenta }) : "";
            cuentas.value = guardado.cuentas;
            Object.assign(form, vacio(), datos, { cargo: guardado.cargo, cuenta: cuentaGuardada.value, documento: documentoEnFilas(documento), forma_pago: forma_pago.map(nuevaFila) });
        },

        paraServidor(id) {
            const { cargo, tercero, cuenta, proyecto, fuente, forma_pago, documento, pdf, ...datos } = form;
            const [banco, numero] = cuenta.split("|");
            const entidades = Object.fromEntries(Object.keys(ENTIDADES).map((campo) => [campo, form[campo]?.code ?? ""]));
            return {
                id,
                ...(pdf ? { pdf } : {}),
                datos: JSON.stringify({
                    ...datos, ...entidades, cargo: cargo.code, tercero: tercero.code, banco, cuenta: numero, fuente: fuente?.code ?? "", proyecto: proyecto && { id: proyecto.id, indicador: proyecto.indicador, meta: proyecto.meta },
                    fecha_terminacion: terminacion.value ? form.fecha_terminacion : "", forma_pago: forma_pago.map(sinId), documento: documentoParaServidor(documento),
                }),
            };
        },
    });
    return contrato;
}

/** Lo que hace falta para guardar: en qué parte, el campo que se señala y cómo se llama. */
export function requisitos({ form, tieneContrato, terminacion, esInversion, totalPago }, isNuevo) {
    const { documento } = form;
    const horario = TRAMOS.every(({ jornada, inicio, final }) => jornada > documento.jornada || (documento.horario[inicio] && documento.horario[final]));
    const algo = (filas) => filas.some(({ texto }) => texto.trim());
    return [
        ["cargo", "cargo", "el cargo", form.cargo],
        ["cargo", "tercero", "la persona", form.tercero],
        ["pago", "tipo_vinculacion", "el tipo de vinculación", form.tipo_vinculacion || !isNuevo],
        ["pago", "tipo", "el tipo de contrato", !form.tipo_vinculacion || form.tipo !== ""],
        ["pago", "fecha_ingreso", "la fecha de ingreso", form.fecha_ingreso],
        ["pago", "fecha_terminacion", "la fecha de terminación", terminacion !== "obligatoria" || form.fecha_terminacion],
        ["pago", "periodo", "el periodo de pago", form.periodo],
        ["pago", "cuenta", "la cuenta bancaria", form.cuenta],
        ["presupuesto", "unidad", "la unidad ejecutora", form.unidad],
        ["presupuesto", "seccion", "la sección presupuestal", form.seccion],
        ["presupuesto", "centro", "el centro de costo", form.centro],
        ["presupuesto", "proyecto", "el proyecto", !esInversion || form.proyecto],
        ["presupuesto", "fuente", "la fuente", !esInversion || form.fuente],
        ["presupuesto", "forma_pago", `la forma de pago al 100 % (suma ${formatNumber(totalPago)} %)`, form.forma_pago.every(({ centro, porcentaje }) => centro && Number(porcentaje) > 0) && totalPago === 100],
        ["seguridad", "riesgo", "el nivel de riesgo", form.riesgo !== ""],
        ["seguridad", "salud", "el porcentaje de salud", form.salud !== null && form.salud !== ""],
        ["seguridad", "pension", "el porcentaje de pensión", form.pension !== null && form.pension !== ""],
        ...(tieneContrato ? [
            ["documento", "horario", "el horario", horario],
            ["documento", "obligaciones", "una obligación de cada parte", algo(documento.empleador) && algo(documento.trabajador)],
        ] : []),
    ].map(([parte, campo, name, isReady]) => ({ parte, campo, name, isReady: Boolean(isReady) }));
}

/** En qué parte del formulario está cada campo que el servidor puede no aceptar. */
export function parteDe(campo) {
    if (["cargo", "tercero"].includes(campo)) {
        return "cargo";
    }
    if (["vinculacion", "ptto_salario", "ptto_pago", "ptto_para", "unidad", "seccion", "centro", "proyecto", "fuente", "forma_pago"].includes(campo)) {
        return "presupuesto";
    }
    if (["cesantias", "riesgo", "salud", "pension"].includes(campo) || Object.keys(ENTIDADES).some((entidad) => [entidad, `fecha_${entidad}`].includes(campo))) {
        return "seguridad";
    }
    return ["jornada", "horario", "obligaciones", "pdf"].includes(campo) ? "documento" : "pago";
}

export const propsParte = {
    /** useContrato(). */
    contrato: { type: Object, required: true },
    /** Los mensajes, por campo. */
    errores: { type: Object, default: () => ({}) },
    /** Sin ella solo se lee. */
    editable: { type: Boolean, default: false },
};
