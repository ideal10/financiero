/**
 * Parametrización > Planeación > Líneas estratégicas. Reglas:
 * docs/es/planeacion/lineas-estrategicas.md.
 */
import { montarParametro } from "../parametro_comun.js";

montarParametro({
    ruta: "lineas-estrategicas",
    nombre: "la línea estratégica",
    prefijo: "LE-",
    filtros: { plan: "" },
    vacio: () => ({ plan: "", nombre: "", descripcion: "", prioridad: "", color: "#255290", estado: "S" }),
    requisitos: (form) => [
        { nombre: "Plan de desarrollo", listo: form.plan !== "" },
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Descripción", listo: form.descripcion.trim() !== "" },
        { nombre: "Prioridad", listo: form.prioridad !== "" },
    ],
    // Con un solo plan activo no hay nada que elegir.
    alCrear: (form, opciones) => (opciones.planes?.length === 1 ? { ...form, plan: opciones.planes[0].id } : form),
    extra: {
        computed: {
            nombrePlan() {
                return this.objOpciones.planes?.find((plan) => plan.id === this.objForm.plan)?.nombre ?? "";
            },
        },
        methods: {
            nombrePrioridad(prioridad) {
                const nombre = this.objOpciones.prioridades?.[prioridad];
                return nombre ? `${prioridad} - ${nombre}` : prioridad || "—";
            },
        },
    },
});
