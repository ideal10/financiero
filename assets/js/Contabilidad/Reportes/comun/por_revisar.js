/**
 * <por-revisar>: el aviso de una cuenta con saldo contrario a su naturaleza, con
 * el burro contador que los usuarios pidieron conservar. Al cambiar la imagen, suba
 * la v: los navegadores guardan la anterior.
 */
import { page } from "../../../stylebook/index.js";

export const POR_REVISAR = "Revisar saldo o naturaleza de la cuenta";

export const PorRevisar = {
    setup: () => ({ burro: `${page.url}/imagenes/burro_contador_sin_fondo.png?v=2`, POR_REVISAR }),
    template: `<span class="ui-record__line"><img :src="burro" width="60" height="60" alt=""><ui-status tone="warning" :label="POR_REVISAR" /></span>`,
};
