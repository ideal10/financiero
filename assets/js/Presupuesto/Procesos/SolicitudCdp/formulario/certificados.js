/** The certificates a request can come from: how they are read, grouped to choose, warned about and added. */
import { alert, formatDate, formatMoney } from "../../../../stylebook/index.js";
import { api } from "../solicitud.js";

export const estaAgotado = (certificado) => !(certificado.available > 0);

const grupoDe = (certificado) => (estaAgotado(certificado) ? "solicitado" : certificado.similar.length ? "parecido" : "disponible");

/** The buttons over the list, with how many there are in each group. */
export const gruposDe = (certificados) => [["disponible", "Por solicitar"], ["parecido", "Parece ya solicitado"], ["solicitado", "Ya solicitado"], ["", "Todos"]]
    .map(([value, label]) => ({ value, label, count: enGrupo(certificados, value).length }));

export const enGrupo = (certificados, grupo) => certificados.filter((certificado) => grupo === "" || grupoDe(certificado) === grupo);

/** "la solicitud 4 pide", "las solicitudes 4, 7 piden": the ones that ask for the same as a certificate. */
const parecidas = ({ similar }) => (similar.length > 1 ? `las solicitudes ${similar.join(", ")} piden` : `la solicitud ${similar[0]} pide`);

/** The same, short, under the certificate in a list; "" without one. */
const notaDe = (certificado, dato) => [dato, certificado.similar.length ? `${parecidas(certificado).replace(/^l/, "L")} lo mismo` : ""].filter(Boolean).join(" · ");

const avisoDe = (certificado, nombre, igual) => (certificado?.similar.length
    ? `El ${nombre} ${certificado.number} parece ya solicitado: ${parecidas(certificado)} ${igual}. Revise antes de pedirlo otra vez.` : "");

/** What is said when another request asked for the same without the certificate; "" when none did. */
export const avisoPaa = (certificado) => avisoDe(certificado, "certificado PAA", "el mismo valor del mismo código del plan");
export const avisoProyecto = (certificado) => avisoDe(certificado, "certificado de proyecto", "los mismos rubros por el mismo valor");

/** @returns {Promise<object[]|null>} null if it could not be read, which is said here */
async function leer(ruta, formulario, datos = {}) {
    const respuesta = await api.post(ruta, { ...datos, request_id: formulario.guardada?.id });
    if (!respuesta.status) {
        await alert({ title: respuesta.msg, tone: "danger" });
        return null;
    }
    return respuesta.data;
}

/** The ones of the procurement plan in force; first, those of the plan code an old request has. */
export async function leerCertificadosPaa(formulario) {
    const codigo = formulario.guardada?.procurement?.code;
    const certificados = await leer("certificados-paa", formulario);
    return certificados
        ?.map((certificado) => ({ ...certificado, fecha: formatDate(certificado.date), nota: notaDe(certificado, certificado.method) }))
        .sort((a, b) => Number(b.plan_code === codigo) - Number(a.plan_code === codigo)) ?? null;
}

/** The project certificates in force, with their projects and the text they are found by. */
export async function leerCertificadosProyecto(formulario) {
    const certificados = await leer("certificados", formulario);
    return certificados?.map((certificado) => {
        const lineas = certificado.lines.map(({ line }) => line);
        return {
            ...certificado,
            fecha: formatDate(certificado.date),
            nota: notaDe(certificado, certificado.area_name),
            proyectos: [...new Map(lineas.map((linea) => [linea.project, { codigo: linea.project, nombre: linea.names.project }])).values()],
            busqueda: [certificado.number, certificado.project_request, certificado.purpose, certificado.area_name, ...lineas.flatMap((linea) => [linea.project, linea.names.project, linea.program, linea.names.program, linea.source, linea.names.source])].join(" "),
        };
    }) ?? null;
}

/**
 * Adds them to the form with their lines, and says what Presupuesto has no
 * balance for.
 *
 * @returns {Promise<boolean>} false if none was added, which is said here
 */
export async function agregarCertificados(formulario, elegidos) {
    const certificados = await leer("rubros-certificados", formulario, { ids: JSON.stringify(elegidos.map(({ id }) => id)) });
    const agotado = certificados?.find(estaAgotado);
    if (agotado) {
        alert({ title: `El certificado ${agotado.number} ya se solicitó completo`, message: "No le queda valor por pedir.", tone: "warning" });
    }
    if (!certificados || agotado) {
        return false;
    }
    const sinSaldo = certificados.flatMap((certificado) => formulario.agregarCertificado({ ...certificado, similar: elegidos.find(({ id }) => id === certificado.id).similar }));
    if (sinSaldo.length) {
        const detalle = sinSaldo.map(({ linea, valor, porSolicitar }) => `${linea.project} / ${linea.program} - ${linea.source}: faltan ${formatMoney(porSolicitar)} por solicitar y su saldo es ${formatMoney(Math.max(valor, 0))}`);
        alert({ title: "Presupuesto no tiene saldo para todo lo certificado", message: `${detalle.join(". ")}.`, tone: "warning" });
    }
    return true;
}

/** The certificates a new request is opened with, from Planeación or Almacén: their ids, or 0. */
export async function proponerCertificados(formulario, { certificado: idProyecto, certificadoPaa: idPaa }) {
    if (idProyecto) {
        const enLista = (await leerCertificadosProyecto(formulario))?.find(({ id }) => id === idProyecto);
        // One that is not in force is also asked for: the server says why it cannot be.
        await agregarCertificados(formulario, [enLista ?? { id: idProyecto, similar: [] }]);
    }
    if (idPaa) {
        const certificados = await leerCertificadosPaa(formulario);
        const paa = certificados?.find(({ id }) => id === idPaa);
        if (paa && !estaAgotado(paa)) {
            formulario.elegirPaa(paa);
        } else if (certificados) {
            alert({ title: paa ? `El certificado PAA ${paa.number} ya se solicitó completo.` : "El certificado PAA no está vigente.", tone: "warning" });
        }
    }
}

/** Another request may have taken value from the one of the plan: what is missing counts with what it has left now. */
export async function actualizarPaa(formulario) {
    if (formulario.paa) {
        const actual = (await leerCertificadosPaa(formulario))?.find(({ id }) => id === formulario.paa.id);
        formulario.ponerPaa(actual ?? formulario.paa);
    }
}
