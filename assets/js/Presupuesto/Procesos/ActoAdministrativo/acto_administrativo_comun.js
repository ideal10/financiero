/**
 * Lo que comparten Crear, Buscar y Ver de Presupuesto > Actos
 * administrativos: las llamadas al controlador
 * (app/Http/Controllers/Presupuesto/Procesos/ActoAdministrativo/ActoAdministrativoController.php),
 * los formatos de números y el formulario del acto, que usan Crear y Ver
 * (ver docs/es/presupuesto/acto-administrativo.md).
 */

export const urlBase = base_url + "/presupuesto/procesos/acto-administrativo/";

/** Dos decimales y comas de miles. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Un número escrito con comas de miles. */
export const parseNumber = (texto) => {
    const valor = Number(String(texto ?? "").replace(/,/g, "").trim());
    return Number.isFinite(valor) ? valor : 0;
};

/** Y-m-d de una fecha local. */
export const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** d/m/Y de una fecha Y-m-d. */
export const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

export const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

export const TIPOS_ACTO = { 1: "Por acuerdo", 2: "Por resolución", 3: "Por decreto" };

/** Los tipos de acuerdo y lo que registra cada uno (en ese orden se muestran: Modificación primero, que es el que se abre). */
export const TIPOS_ACUERDO = {
    M: { nombre: "Modificación", descripcion: "Adiciones, reducciones y traslados al presupuesto" },
    I: { nombre: "Inicial", descripcion: "Aprueba el presupuesto inicial de la vigencia" },
};

export const ESTADOS = {
    S: { nombre: "Activo", clase: "badge-success" },
    F: { nombre: "Finalizado", clase: "badge-warning" },
    N: { nombre: "Anulado", clase: "badge-danger" },
};

/** La descripción más larga que se guarda (NuevoActoAdministrativo::DESCRIPTION_LENGTH). */
export const LARGO_DESCRIPCION = 200;

/** Las extensiones que acepta el servidor (ActoAdministrativoRecorder::EXTENSIONS). */
export const EXTENSIONES = ["pdf", "doc", "docx", "xls", "xlsx", "odt", "ods"];

/**
 * Envía los campos a uno de los endpoints JSON del controlador; un File se
 * envía como archivo.
 *
 * @returns {Promise<{status: boolean, msg?: string}>}
 */
export async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => {
        if (valor instanceof File) {
            formData.append(clave, valor);
        } else {
            formData.append(clave, valor ?? "");
        }
    });
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/** Un acto vacío, como lo abre Crear: la fecha de hoy, tipo de acuerdo Modificación y los valores en cero. */
export const actoVacio = () => ({
    date: ymd(new Date()), act_type: "", agreement_type: "M", number: "", description: "",
    initial: "0.00", addition: "0.00", reduction: "0.00", transfer: "0.00",
});

/** Lo que edita la pantalla, a partir del acto guardado. */
export const actoDesde = (acto) => ({
    date: acto.date, act_type: String(acto.actType), agreement_type: acto.agreementType, number: String(acto.number), description: acto.description,
    initial: formatNumber(acto.initial), addition: formatNumber(acto.addition), reduction: formatNumber(acto.reduction), transfer: formatNumber(acto.transfer),
});

/** Los campos como los lee NuevoActoAdministrativo::fromInput(), sin comas de miles. */
export const actoParaServidor = (acto) => ({
    ...acto,
    initial: String(parseNumber(acto.initial)), addition: String(parseNumber(acto.addition)),
    reduction: String(parseNumber(acto.reduction)), transfer: String(parseNumber(acto.transfer)),
});

/**
 * El formulario del acto (Vistas/Presupuesto/Procesos/ActoAdministrativo/_formulario.php):
 * los campos en objActo, el acto guardado en objGuardado (solo en Ver), el
 * documento elegido en objArchivo y los mensajes de cada campo en objErrores.
 */
export const formularioMixin = {
    data() {
        return {
            objActo: actoVacio(),
            objGuardado: null,
            objArchivo: null,
            objErrores: {},
            tiposActo: TIPOS_ACTO,
            tiposAcuerdo: TIPOS_ACUERDO,
            largoDescripcion: LARGO_DESCRIPCION,
            extensiones: EXTENSIONES.map((e) => "." + e).join(","),
        };
    },
    computed: {
        /** Si los campos se muestran deshabilitados; Ver lo redefine según el acto. */
        soloLectura() {
            return false;
        },
        /** La suma de adición, reducción y traslado de una modificación. */
        totalValores() {
            return ["addition", "reduction", "transfer"].reduce((total, campo) => total + parseNumber(this.objActo[campo]), 0);
        },
        /** El tamaño del documento elegido, en KB o MB. */
        tamanoArchivo() {
            const bytes = this.objArchivo?.size ?? 0;
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + " MB" : Math.max(1, Math.round(bytes / 1024)) + " KB";
        },
    },
    methods: {
        /** Deja solo dígitos, una coma de miles cada tres y hasta dos decimales. */
        escribirValor(campo) {
            const limpio = String(this.objActo[campo] ?? "").replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const decimales = resto.join("").slice(0, 2);
            const conMiles = (entero || "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.objActo[campo] = limpio.includes(".") ? (conMiles || "0") + "." + decimales : conMiles;
        },
        formatearValor(campo) {
            this.objActo[campo] = formatNumber(parseNumber(this.objActo[campo]));
        },
        elegirTipoAcuerdo(codigo) {
            if (this.soloLectura) {
                return;
            }
            this.objActo.agreement_type = codigo;
            delete this.objErrores.agreement_type;
        },
        quitarArchivo() {
            this.objArchivo = null;
            delete this.objErrores.file;
            if (this.$refs.archivo) {
                this.$refs.archivo.value = "";
            }
        },
        elegirArchivo(evento) {
            const archivo = evento.target.files[0] ?? null;
            delete this.objErrores.file;
            if (archivo && !EXTENSIONES.includes(archivo.name.split(".").pop().toLowerCase())) {
                alerta("El documento debe ser un archivo " + EXTENSIONES.join(", ").toUpperCase() + ".");
                evento.target.value = "";
                this.objArchivo = null;
                return;
            }
            this.objArchivo = archivo;
        },
        /** Los errores que se ven antes de enviar, con los mismos textos del servidor. */
        validar() {
            const errores = {};
            const a = this.objActo;
            if (!a.date) {
                errores.date = ["La fecha es obligatoria."];
            }
            if (!a.act_type) {
                errores.act_type = ["Seleccione el tipo de acto."];
            }
            if (!a.agreement_type) {
                errores.agreement_type = ["Seleccione el tipo de acuerdo."];
            }
            if (String(a.number).trim() === "") {
                errores.number = ["El número es obligatorio."];
            } else if (!/^\d+$/.test(String(a.number).trim()) || Number(a.number) < 1 || Number(a.number) > 32767) {
                errores.number = ["El número debe ser un entero entre 1 y 32767."];
            }
            if (a.description.trim() === "") {
                errores.description = ["La descripción es obligatoria."];
            } else if (a.description.trim().length > LARGO_DESCRIPCION) {
                errores.description = ["La descripción no puede tener más de " + LARGO_DESCRIPCION + " caracteres."];
            }
            this.objErrores = errores;
            return Object.keys(errores).length === 0;
        },
    },
};
