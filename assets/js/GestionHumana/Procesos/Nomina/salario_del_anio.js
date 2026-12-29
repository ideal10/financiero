/**
 * El salario con que se liquidan unas vacaciones o una incapacidad: el que el nivel
 * del cargo tiene en el año en que empiezan. Lo decide el servidor
 * (Modules\GestionHumana\NivelSalarial\NivelSalarialRepository::valorSql).
 */
import { formatNumber } from "../../../utils/generales.js";

/** El año de una fecha AAAA-MM-DD; "" si todavía no está completa. */
export const anioDe = (fecha) => (/^[1-9]\d{3}-/.test(fecha ?? "") ? fecha.slice(0, 4) : "");

/**
 * Si la fecha inicial pasó a otro año, trae los contratos con el salario de ese año y
 * actualiza el escogido. Sin cambio de año no hace nada: un registro guardado conserva
 * el salario con que se liquidó.
 *
 * @param {object} pantalla  la aplicación de Vue, con strVigenciaSalario
 * @param {string} url  el getData de la pantalla
 * @returns {Promise<boolean>}  false si no se pudieron traer
 */
export async function usarSalarioDelAnio(pantalla, url) {
    const vigencia = anioDe(pantalla.txtFechaInicial);
    if (vigencia === "" || vigencia === pantalla.strVigenciaSalario) {
        return true;
    }
    const formData = new FormData();
    formData.append("vigencia", vigencia);
    try {
        const response = await fetch(url, { method: "POST", body: formData });
        pantalla.arrContratos = (await response.json()).contratos;
    } catch (error) {
        return false;
    }
    pantalla.arrContratosCopy = pantalla.arrContratos;
    pantalla.strVigenciaSalario = vigencia;
    const contrato = pantalla.arrContratos.find((e) => e.codigo == pantalla.objContrato.codigo);
    if (contrato) {
        pantalla.objContrato.salario = contrato.salario;
        pantalla.objContrato.salario_formato = formatNumber(contrato.salario);
    }
    return true;
}
