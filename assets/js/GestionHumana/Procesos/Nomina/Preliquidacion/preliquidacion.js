/**
 * Una preliquidación en Crear y Ver: lo que se escribe y los valores, que calcula el servidor
 * (docs/es/gestion-humana/preliquidacion.md).
 */
import { page, server, sumOf, toDateInput } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";

const { reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/preliquidacion");
export const SUELDO = "01";
export const HORAS = "02";
/** Se pagan con el sueldo: no se agregan aparte. */
const AUXILIOS = ["04", "05"];
export const TIPOS_HORA = page.screen.horas ?? [];
export const APORTES = page.screen.aportes ?? [];
export const ESTADOS = {
    pendiente: { label: "Pendiente de pago", tone: "warning" },
    liquidada: { label: "En liquidación", tone: "success" },
    anulada: { label: "Anulada", tone: "danger" },
};

const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

/** "2026-12" → "Diciembre de 2026". */
export const mesTexto = (mes) => (mes ? `${MESES[Number(mes.slice(5)) - 1]} de ${mes.slice(0, 4)}` : "");

/** Los números que faltan por escribir no se calculan: se propondrían mientras se escriben. */
const enBlanco = (valor) => valor === "" || valor === null || valor === undefined;

/** Un pago calculado con otro valor necesita el motivo. */
export const esOtroValor = ({ calculado, valor }) => calculado !== null && calculado !== undefined && !enBlanco(valor) && Number(valor) !== Number(calculado);

const llaveSueldo = ({ contrato, cargo }) => `${contrato}|${cargo}`;
const llavePago = ({ variable, contrato }) => `${variable}|${contrato}`;
const conLlave = (filas, llave) => filas.map((fila) => ({ ...fila, id: llave(fila) }));

/** Los renglones que llegan del servidor, con la llave de cada fila de la tabla. */
const renglones = ({ sueldos, horas, pagos }) => ({
    sueldos: conLlave(sueldos, llaveSueldo),
    horas: conLlave(horas, ({ contrato }) => contrato),
    pagos: conLlave(pagos, llavePago),
});

/** Lo que espera PreliquidacionForm. Un null se llena con lo que se propone. */
const datosDe = ({ fecha, mes, descripcion, sueldos, horas, pagos }) => ({
    fecha, mes, descripcion,
    sueldos: sueldos.map(({ contrato, cargo, dias, auxilios, aportes }) => ({ contrato, cargo, dias, auxilios, aportes })),
    horas: horas.map(({ contrato, cargo, horas: cantidades, aportes }) => ({ contrato, cargo, horas: cantidades, aportes })),
    pagos: pagos.map(({ variable, contrato, dias, valor, motivo, aportes }) => ({ variable, contrato, dias, valor, motivo, aportes })),
});

/** La suma de lo que `leer` da de cada fila. */
export const sumar = (filas, leer) => sumOf(filas.map((fila) => ({ value: leer(fila) })));

export const totalSueldo = ({ sueldo = 0, alimentacion = 0, transporte = 0 }) => sueldo + alimentacion + transporte;

export function usePreliquidacion() {
    const hoy = toDateInput(new Date());
    const form = reactive({ fecha: hoy, mes: hoy.slice(0, 7), descripcion: "", sueldos: [], horas: [], pagos: [] });
    const variables = ref([]);
    const normas = ref(null);
    const contratos = ref([]);
    const horasMensuales = ref(0);
    const isLeyendoContratos = ref(false);
    const isCalculando = ref(false);
    /** Por qué no se pudo calcular: {campo, msg}. */
    const rechazo = ref(null);

    /** De qué dependen los valores. Los aportes y los motivos no los cambian. */
    const base = () => JSON.stringify([
        form.mes,
        form.sueldos.map(({ contrato, cargo, dias, auxilios }) => [contrato, cargo, dias, auxilios]),
        form.horas.map(({ contrato, cargo, horas }) => [contrato, cargo, horas]),
        form.pagos.map(({ variable, contrato }) => [variable, contrato]),
    ]);
    const isIncompleta = () => form.sueldos.some(({ dias }) => dias === "") || form.horas.some(({ horas }) => Object.values(horas).includes(""));
    let calculada = base();
    let espera = null;
    let consulta = 0;
    let pendiente = Promise.resolve();
    /** El mes de los pagos y los contratos que se ven. */
    let mes = form.mes;

    /** Lo que se escribió mientras respondía el servidor se conserva. */
    const conservar = (fila, escrita, campos) => ({ ...fila, ...Object.fromEntries(campos.filter((campo) => !enBlanco(escrita?.[campo])).map((campo) => [campo, escrita[campo]])) });

    async function calcular(actual) {
        const respuesta = await api.post("calcular", { id: preliquidacion.numero, datos: JSON.stringify(datosDe(form)) }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        rechazo.value = respuesta.status ? null : { campo: respuesta.campo ?? "", msg: respuesta.msg };
        if (!respuesta.status) {
            return;
        }
        const { sueldos, horas, pagos } = renglones(respuesta.calculo);
        const antes = { sueldos: form.sueldos, horas: form.horas, pagos: form.pagos };
        Object.assign(form, {
            sueldos: sueldos.map((fila) => conservar(fila, antes.sueldos.find(({ id }) => id === fila.id) ?? antes.sueldos.find(({ contrato }) => contrato === fila.contrato), ["aportes"])),
            horas: horas.map((fila) => conservar(fila, antes.horas.find(({ id }) => id === fila.id), ["aportes"])),
            pagos: pagos.map((fila) => {
                const escrito = antes.pagos.find(({ id }) => id === fila.id);
                // La que tiene el valor calculado sigue al cálculo, que cambia con las novedades.
                if (fila.calculado !== null && escrito && !enBlanco(escrito.calculado) && !esOtroValor(escrito)) {
                    return conservar({ ...fila, valor: fila.calculado }, escrito, ["aportes", "dias"]);
                }
                // Sin cálculo del sistema el valor se escribe: no se propone un cero.
                return conservar(fila.calculado === null && enBlanco(escrito?.valor) ? { ...fila, valor: null } : fila, escrito, ["aportes", "dias", "valor", "motivo"]);
            }),
        });
        calculada = base();
    }

    function programar(actual, demora) {
        rechazo.value = null;
        isCalculando.value = true;
        pendiente = new Promise((resolve) => { espera = setTimeout(() => calcular(actual).then(resolve), demora); });
    }

    const isVacia = () => !form.sueldos.length && !form.horas.length && !form.pagos.length;

    /** Al volver a la pestaña del navegador: en otra se pudo cambiar un contrato o una novedad. */
    function actualizar() {
        if (form.mes && !isCalculando.value && !isVacia() && !isIncompleta()) {
            programar(++consulta, 0);
        }
    }

    async function leerContratos() {
        const pedido = form.mes;
        contratos.value = [];
        if (!pedido) {
            return;
        }
        isLeyendoContratos.value = true;
        const respuesta = await api.post("contratos", { mes: pedido, id: preliquidacion.numero }, { quiet: true });
        if (pedido !== form.mes) {
            return;
        }
        isLeyendoContratos.value = false;
        if (respuesta.status) {
            contratos.value = respuesta.contratos;
            horasMensuales.value = respuesta.horasMensuales;
        } else {
            rechazo.value = { campo: respuesta.campo ?? "", msg: respuesta.msg };
        }
    }

    /** Otro mes tiene otros días, otros cargos y otras prestaciones: solo queda lo que no depende de él. */
    function cambiarMes() {
        mes = form.mes;
        const vistos = new Set();
        Object.assign(form, {
            sueldos: form.sueldos.filter(({ contrato }) => !vistos.has(contrato) && vistos.add(contrato))
                .map(({ contrato, documento, nombre, auxilios, aportes }) => ({ id: llaveSueldo({ contrato }), contrato, documento, nombre, auxilios, aportes, dias: null })),
            horas: form.horas.map((fila) => ({ ...fila, cargo: null })),
            pagos: form.pagos.map((fila) => (fila.calculado === null || fila.motivo ? fila : { ...fila, valor: null, dias: null })),
        });
        rechazo.value = null;
        leerContratos();
    }

    watch(base, () => {
        if (form.mes !== mes) {
            cambiarMes();
        }
        clearTimeout(espera);
        const actual = ++consulta;
        const ahora = base();
        if (ahora === calculada || !form.mes || isVacia() || isIncompleta()) {
            isCalculando.value = false;
            if (isVacia() && rechazo.value?.campo !== "mes") {
                rechazo.value = null;
            }
            return;
        }
        programar(actual, 400);
    });

    const preliquidacion = reactive({
        form, variables, normas, contratos, horasMensuales, isLeyendoContratos, isCalculando, rechazo,
        /** 0 al crear. */
        numero: 0,
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                variables.value = respuesta.variables.filter(({ code }) => !AUXILIOS.includes(code));
                normas.value = respuesta.normas;
            }
            return respuesta;
        },
        leerContratos, actualizar,
        /** Espera el cálculo que esté en curso y dice por qué no se pudo, si no se pudo. */
        async calculado() {
            await Vue.nextTick();
            while (isCalculando.value) {
                await pendiente;
            }
            return rechazo.value;
        },
        /** Lo que cambia al editar, con los valores: también cambian si cambió el contrato. */
        escrito: () => [datosDe(form), form.sueldos.map(totalSueldo), form.horas.map(({ total }) => total)],
        estaAgregado: (variable, contrato) => (variable === SUELDO ? form.sueldos : variable === HORAS ? form.horas : form.pagos.filter((fila) => fila.variable === variable)).some((fila) => fila.contrato === contrato),
        /** Agrega cada pago a cada contrato. Lo que ya estaba no se repite. */
        agregar(codigos, elegidos) {
            for (const variable of codigos) {
                for (const { code: contrato, name: nombre, documento } of elegidos) {
                    if (preliquidacion.estaAgregado(variable, contrato)) {
                        continue;
                    }
                    if (variable === SUELDO) {
                        form.sueldos.push({ id: llaveSueldo({ contrato }), contrato, documento, nombre, dias: null });
                    } else if (variable === HORAS) {
                        form.horas.push({ id: contrato, contrato, documento, nombre, cargo: null, horas: Object.fromEntries(TIPOS_HORA.map(({ value }) => [value, 0])) });
                    } else {
                        form.pagos.push({ id: llavePago({ variable, contrato }), variable, contrato, documento, nombre, nombreVariable: variables.value.find(({ code }) => code === variable)?.name, dias: null, valor: null, calculado: null, motivo: "" });
                    }
                }
            }
        },
        abrir(guardada, filas) {
            preliquidacion.numero = guardada.id;
            Object.assign(form, { fecha: guardada.fecha, mes: guardada.mes, descripcion: guardada.descripcion, ...renglones(filas) });
            horasMensuales.value = guardada.horasMensuales;
            rechazo.value = null;
            mes = form.mes;
            calculada = base();
        },
        total: Vue.computed(() => sumar(form.sueldos, totalSueldo) + sumar(form.horas, ({ total }) => total ?? 0) + sumar(form.pagos, ({ valor }) => Number(valor) || 0)),
    });

    return preliquidacion;
}

/** Lo que espera useGuardar(). */
export const reglas = {
    api,
    faltantesDe: ({ fecha, mes, descripcion, sueldos, horas, pagos }) => faltantes([
        ["fecha", "Escriba la fecha.", !fecha],
        ["mes", "Escoja el mes que se paga.", !mes],
        ["descripcion", "Escriba la descripción.", !descripcion.trim()],
        ["pagos", "Agregue al menos un pago.", !sueldos.length && !horas.length && !pagos.length],
        ["sueldos", "Escriba los días de cada persona.", sueldos.some(({ dias }) => enBlanco(dias))],
        ["horas", "Escriba las horas en números enteros. Si no hay, escriba 0.", horas.some(({ horas: cantidades }) => Object.values(cantidades).some((cantidad) => enBlanco(cantidad) || !Number.isInteger(Number(cantidad))))],
        ["pagos", "Escriba por qué se paga un valor distinto del calculado.", pagos.some((fila) => esOtroValor(fila) && !fila.motivo.trim())],
        ["pagos", "Escriba el valor y los días de cada pago.", pagos.some(({ dias, valor }) => enBlanco(dias) || enBlanco(valor))],
    ]),
    paraServidor: (form) => ({ datos: JSON.stringify(datosDe(form)) }),
};
