/** Parametrización > MIPG > Asignación de Cargos: see parametro.js and AsignacionCargosController. */
import { montarParametro, normal } from "./parametro.js";

montarParametro({
    ruta: "asignacion-cargos",
    busca: ["code", "position_name", "document", "employee"],
    vacio: () => ({ documento: "", funcionario: "", cargo: "0" }),
    desde: (registro) => ({ documento: registro.document, funcionario: registro.employee, cargo: registro.position }),
    enviar: ({ documento, cargo }) => ({ documento, cargo }),
    consulta: (registro) => [
        ["Funcionario", `${registro.document} ${registro.employee}`.trim()],
        ["Cargo", `${registro.position} - ${registro.position_name}`],
        ["Dependencia", registro.dependency],
    ],
    faltan: (form) => Object.entries({
        "el funcionario": form.documento === "",
        "el cargo": form.cargo === "0",
    }).filter(([, falta]) => falta).map(([campo]) => campo),
    extra: {
        data: () => ({ blnModal: false, strFuncionario: "" }),
        computed: {
            funcionariosFiltrados() {
                const buscado = normal(this.strFuncionario.trim());
                return (this.objOpciones.funcionarios ?? []).filter((funcionario) => normal(`${funcionario.document} ${funcionario.name}`).includes(buscado));
            },
        },
        methods: {
            abrirFuncionarios() {
                this.strFuncionario = "";
                this.blnModal = true;
                this.$nextTick(() => this.$refs.buscarModal.focus());
            },
            elegirFuncionario(funcionario) {
                this.objForm.documento = funcionario.document;
                this.objForm.funcionario = funcionario.name;
                this.blnModal = false;
            },
        },
    },
});
