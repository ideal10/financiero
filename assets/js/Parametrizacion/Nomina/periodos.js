/**
 * Parametrización > Nómina > Periodos. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/PeriodosController.php. Reglas:
 * docs/es/gestion-humana/periodos.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { montarParametro } from "../parametro_comun.js";

montarParametro({
    modulo: "nomina",
    ruta: "periodos",
    nombre: "el periodo",
    filtros: { estado: "" },
    vacio: () => ({ nombre: "", dias: "" }),
    requisitos: (form) => [
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Días", listo: Number(form.dias) > 0 },
    ],
    enviar: (form) => ({ nombre: form.nombre, dias: form.dias }),
    componentes: { "norma-consulta": NormaConsulta },
    extra: {
        methods: {
            escribirDias(evento) {
                evento.target.value = evento.target.value.replace(/\D/g, "");
                this.objForm.dias = evento.target.value;
                this.limpiarError("dias");
            },
        },
    },
});
