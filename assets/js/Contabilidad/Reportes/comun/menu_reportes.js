/** The menu of an option, with its pages in groups. */
import { mountScreen, page } from "../../../stylebook/index.js";

/** @param {string} ruta  the whole address, after the one of the site */
export const enlace = (ruta, name, icon, text = "") => ({ name, icon, text, href: `${page.url}/${ruta}` });

/** @param {string} ruta  under contabilidad/reportes */
export const reporte = (ruta, ...tarjeta) => enlace(`contabilidad/reportes/${ruta}`, ...tarjeta);

/**
 * @param {string} titulo
 * @param {{titulo?: string, reportes: object[]}[]} grupos  what enlace() or reporte() give
 * @param {string} [icono]
 */
export function montarMenu(titulo, grupos, icono = "book") {
    mountScreen({
        setup: () => ({ titulo, grupos, icono }),
        template: `
            <app-frame>
                <div class="ui-page">
                    <ui-page-title :title="titulo" :icon="icono" />
                    <div class="ui-page__body">
                        <div class="ui-home-panels">
                            <ui-panel plain v-for="(grupo, indice) in grupos" :key="indice" :title="grupo.titulo">
                                <div class="ui-modules"><ui-module-card v-for="tarjeta in grupo.reportes" :key="tarjeta.href" row v-bind="tarjeta" /></div>
                            </ui-panel>
                        </div>
                    </div>
                </div>
            </app-frame>`,
    });
}
