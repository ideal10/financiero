/**
 * Unsaved changes on a create or edit form: the browser asks before the page
 * is left (closing the tab, reloading, the menu or the nav buttons), the
 * screen asks before it replaces the form in place (another number or
 * movement), and the EstadoFormulario badge tells the user the form is being
 * created or edited and whether something is still unsaved. Its abierto and
 * cerrado modes mark, in green or red, a state the form shows beside it (an
 * open or closed bank reconciliation); their text comes from the slot.
 */

let salidaPermitida = false;

/** A comparable copy of the values the user can change. */
export const huella = (valor) => JSON.stringify(valor);

/**
 * Asks the browser to confirm leaving the page while hayCambios() is true.
 * The browser shows its own message; it cannot be changed.
 *
 * @param {() => boolean} hayCambios
 */
export function protegerSalida(hayCambios) {
    window.addEventListener("beforeunload", (evento) => {
        if (!salidaPermitida && hayCambios()) {
            evento.preventDefault();
            evento.returnValue = "";
        }
    });
}

/** Lets the page go without asking, after a save that moves to another page. */
export function permitirSalida() {
    salidaPermitida = true;
}

/**
 * Asks whether to drop the unsaved changes; true when there are none.
 *
 * @param {boolean} hayCambios
 * @returns {Promise<boolean>}
 */
export async function confirmarDescartar(hayCambios) {
    if (!hayCambios) {
        return true;
    }
    const respuesta = await Swal.fire({
        icon: "warning",
        title: "Hay cambios sin guardar",
        text: "Si continúa, se perderán los cambios.",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        confirmButtonText: "Descartar cambios",
        cancelButtonText: "Seguir editando",
    });
    return respuesta.isConfirmed;
}

const estilos = `
.estado-formulario { display: inline-flex; align-items: center; gap: 6px; padding: 3px 12px; border-radius: 999px; border: 1px solid;
    font-size: 12px; font-weight: 600; line-height: 18px; white-space: nowrap; }
.estado-formulario--creacion { background: #e6f4ea; color: #137333; border-color: #a8dab5; }
.estado-formulario--edicion { background: #e8f0fe; color: #1a56db; border-color: #a4c2f4; }
.estado-formulario--abierto { background: #e6f4ea; color: #137333; border-color: #a8dab5; }
.estado-formulario--cerrado { background: #fdecea; color: #b42318; border-color: #f5b5ae; }
.estado-formulario--pendiente { background: #fff4e5; color: #b45309; border-color: #f59e0b; }
.estado-formulario__punto { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
.estado-formulario--pendiente .estado-formulario__punto { animation: estado-formulario-pulso 1.2s ease-in-out infinite; }
@keyframes estado-formulario-pulso { 0%, 100% { opacity: 1; } 50% { opacity: .25; } }
`;

/**
 * <estado-formulario modo="creacion|edicion" :cambios="hayCambios">: the
 * badge that says the form is being created or edited, amber while there
 * are unsaved changes.
 */
export const EstadoFormulario = {
    props: {
        modo: { type: String, required: true },
        cambios: { type: Boolean, default: false },
    },
    beforeCreate() {
        if (!document.getElementById("estado-formulario-estilos")) {
            const style = document.createElement("style");
            style.id = "estado-formulario-estilos";
            style.textContent = estilos;
            document.head.appendChild(style);
        }
    },
    computed: {
        texto() {
            if (this.modo === "abierto" || this.modo === "cerrado") {
                return this.modo === "abierto" ? "Abierto" : "Cerrado";
            }
            const modo = this.modo === "creacion" ? "En creación" : "En edición";
            return this.cambios ? modo + " · cambios sin guardar" : modo;
        },
    },
    template: `
        <span class="estado-formulario" :class="cambios ? 'estado-formulario--pendiente' : 'estado-formulario--' + modo"
            :title="cambios ? 'Guarde para no perder los cambios.' : ''">
            <span class="estado-formulario__punto"></span><slot>{{ texto }}</slot>
        </span>`,
};
