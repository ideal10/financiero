/**
 * Lo que toda pantalla de parametrización de Tesorería necesita: pedir datos al
 * servidor, avisar, confirmar, pasar al código vecino y revisar lo que falta
 * para guardar. Va como mixin; la pantalla pone `hayCambios` y `requisitos`.
 */
import { confirmarDescartar, permitirSalida } from "../utils/cambios_sin_guardar.js";

/** Tipos de página que envía el controlador (tipo_pagina). */
export const CREAR = 1;
export const VER = 2;
export const BUSCAR = 3;
export const EDITAR = 4;

/**
 * @param {string} urlBase la URL de la pantalla, terminada en "/"
 */
export const pantallaComun = (urlBase) => ({
    data() {
        return {
            isLoading: false,
            isCargado: false,
            strError: "",
            strGuardado: "",
            strCodigo: "",
            objVecinos: { previous: null, next: null },

            // Las búsquedas al escribir: la espera y la última pedida
            intEspera: null,
            intPeticion: 0,
        };
    },
    methods: {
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
