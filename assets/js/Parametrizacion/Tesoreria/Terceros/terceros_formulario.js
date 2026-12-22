/**
 * Parametrización > Tesorería > Terceros > Crear and Editar: the third
 * party's information and bank accounts. The data comes from
 * app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php
 * (see docs/es/tesoreria/terceros.md). Replaces teso-terceros.php and
 * teso-editaterceros.php.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/parametrizacion/tesoreria/terceros/";

/** `personas.id_persona` of a legal person. */
const JURIDICA = 1;

const formVacio = () => ({
    personType: 0,
    regime: 0,
    documentType: 0,
    document: "",
    checkDigit: "",
    firstName: "",
    middleName: "",
    surname: "",
    secondSurname: "",
    companyName: "",
    address: "",
    phone: "",
    mobile: "",
    email: "",
    website: "",
    department: "",
    municipality: "",
    isTaxpayer: false,
    isSupplier: false,
    isEmployee: false,
    accounts: [],
});

const cuentaVacia = () => ({ type: "", bank_code: "", number: "" });

const nombreEn = (lista, valor, campo = "id") => lista.find((item) => item[campo] === valor)?.name ?? "";

async function post(ruta, datos = {}) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

const alerta = (texto, icono = "error") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            strError: "",
            intId: 0,
            strTipoPersona: "",
            strTipoDocumento: "",
            strEstado: "",
            strTercero: "",
            objVecinos: { previous: 0, next: 0 },
            objTipos: { isTaxpayer: "Contribuyente", isSupplier: "Proveedor", isEmployee: "Empleado" },
            strErrorDocumento: "",
            strErrorCuenta: "",
            blnPuedeGuardar: true,
            arrTiposPersona: [],
            arrRegimenes: [],
            arrTiposDocumento: [],
            arrDepartamentos: [],
            arrMunicipios: [],
            arrBancos: [],
            objForm: formVacio(),
            strGuardado: "",
            objCuenta: cuentaVacia(),
        };
    },
    computed: {
        blnBloqueado() {
            return this.intId > 0 && !this.blnPuedeGuardar;
        },
        esJuridica() {
            return this.objForm.personType === JURIDICA;
        },
        hayCambios() {
            return !this.blnBloqueado && huella(this.objForm) !== this.strGuardado;
        },
        /** The document types the person type takes. */
        tiposDocumento() {
            return this.arrTiposDocumento.filter((tipo) => tipo.personType === this.objForm.personType);
        },
        municipios() {
            return this.arrMunicipios.filter((municipio) => municipio.department === this.objForm.department);
        },
        nombrePersona() {
            return this.strTipoPersona || nombreEn(this.arrTiposPersona, this.objForm.personType);
        },
        nombreDocumento() {
            return this.strTipoDocumento || nombreEn(this.arrTiposDocumento, this.objForm.documentType);
        },
        nombreRegimen() {
            return nombreEn(this.arrRegimenes, this.objForm.regime);
        },
        nombreTercero() {
            const form = this.objForm;
            const partes = this.esJuridica ? [form.companyName] : [form.firstName, form.middleName, form.surname, form.secondSurname];
            return partes.map((parte) => parte.trim()).filter(Boolean).join(" ").toUpperCase();
        },
        nombreLugar() {
            const departamento = nombreEn(this.arrDepartamentos, this.objForm.department, "code");
            return [nombreEn(this.municipios, this.objForm.municipality, "code"), departamento].filter(Boolean).join(", ");
        },
        nombreTipos() {
            return Object.keys(this.objTipos).filter((campo) => this.objForm[campo]).map((campo) => this.objTipos[campo]).join(", ");
        },
        /** What saving needs; TerceroForm and TerceroRecorder check it again. */
        requisitos() {
            const form = this.objForm;
            const lleno = (texto) => String(texto).trim() !== "";
            const lista = [
                { nombre: "Tipo de persona y de documento", listo: form.personType > 0 && form.documentType > 0 },
                { nombre: "Régimen", listo: this.nombreRegimen !== "" },
                { nombre: "Documento, solo números y sin repetir", listo: this.intId > 0 || (/^\d{1,15}$/.test(form.document) && this.strErrorDocumento === "") },
                this.esJuridica
                    ? { nombre: "Razón social", listo: lleno(form.companyName) }
                    : { nombre: "Primer nombre y primer apellido", listo: lleno(form.firstName) && lleno(form.surname) },
                { nombre: "Dirección", listo: lleno(form.address) },
                { nombre: "Departamento y municipio", listo: this.municipios.some((municipio) => municipio.code === form.municipality) },
                { nombre: "E-mail", listo: lleno(form.email) },
                { nombre: "Tipo de tercero", listo: this.nombreTipos !== "" },
            ];
            if (form.accounts.length > 0) {
                lista.push({ nombre: "Cuentas bancarias con banco activo y número de solo dígitos", listo: form.accounts.every(this.esCuentaValida) });
            }
            return lista;
        },
    },
    watch: {
        objCuenta: {
            deep: true,
            handler() {
                this.strErrorCuenta = "";
            },
        },
    },
    async mounted() {
        this.intId = Number(this.$refs.intId.value) || 0;
        protegerSalida(() => this.hayCambios);
        await this.getDatosIniciales();
        if (this.intId) {
            await this.getDatos();
        } else {
            this.strGuardado = huella(this.objForm);
            this.isCargado = true;
        }
    },
    methods: {
        async getDatosIniciales() {
            const objData = await post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.arrTiposPersona = objData.tipos_persona;
            this.arrRegimenes = objData.regimenes;
            this.arrTiposDocumento = objData.tipos_documento;
            this.arrDepartamentos = objData.departamentos;
            this.arrMunicipios = objData.municipios;
            this.arrBancos = objData.bancos;
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await post("datos", { id: this.intId });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const t = objData.tercero;
            this.objVecinos = objData.vecinos;
            this.strTipoPersona = t.personTypeName;
            this.strTipoDocumento = t.documentTypeName;
            this.strEstado = t.status;
            this.blnPuedeGuardar = Boolean(objData.puede_guardar);
            this.objForm = {
                personType: t.personType,
                regime: t.regime,
                documentType: t.documentType,
                document: t.document,
                checkDigit: t.checkDigit,
                firstName: t.firstName,
                middleName: t.middleName,
                surname: t.surname,
                secondSurname: t.secondSurname,
                companyName: t.companyName,
                address: t.address,
                phone: t.phone,
                mobile: t.mobile,
                email: t.email,
                website: t.website,
                department: t.department,
                municipality: t.municipality,
                isTaxpayer: t.isTaxpayer,
                isSupplier: t.isSupplier,
                isEmployee: t.isEmployee,
                accounts: t.accounts,
            };
            this.strTercero = `${t.document} ${this.nombreTercero}`;
            this.strGuardado = huella(this.objForm);
            this.objCuenta = cuentaVacia();
            this.strErrorCuenta = "";
            this.isCargado = true;
        },

        /** A new person type needs its document type picked again. */
        cambiarPersona() {
            this.objForm.documentType = 0;
            this.objForm.checkDigit = "";
        },

        escribirDocumento() {
            this.strErrorDocumento = "";
            this.objForm.checkDigit = "";
        },

        /** Checks that the document is free and works out a NIT's check digit. */
        async validarDocumento() {
            const form = this.objForm;
            const { document, documentType } = form;
            this.escribirDocumento();
            if (this.intId || document === "") {
                return;
            }
            if (!/^\d{1,15}$/.test(document)) {
                this.strErrorDocumento = "Solo números, sin puntos ni dígito de verificación.";
                return;
            }
            const objData = await post("documento", { document, document_type: documentType });
            // The user went on typing: that answer is no longer about this document.
            if (form.document !== document || form.documentType !== documentType) {
                return;
            }
            if (!objData.status) {
                this.strErrorDocumento = objData.msg;
                return;
            }
            form.checkDigit = objData.digito;
        },

        esCuentaValida(cuenta) {
            return /^\d{1,20}$/.test(cuenta.number) && this.arrBancos.some((banco) => banco.code === cuenta.bank_code);
        },

        agregarCuenta() {
            const cuenta = this.objCuenta;
            this.strErrorCuenta = "";
            if (cuenta.type === "" || cuenta.bank_code === "" || cuenta.number === "") {
                this.strErrorCuenta = "Elija el tipo de cuenta y el banco, y escriba el número.";
                return;
            }
            if (!/^\d{1,20}$/.test(cuenta.number)) {
                this.strErrorCuenta = "El número de cuenta solo puede tener números, sin puntos ni guiones.";
                return;
            }
            if (this.objForm.accounts.some((otra) => ["type", "bank_code", "number"].every((campo) => otra[campo] === cuenta[campo]))) {
                this.strErrorCuenta = "Esa cuenta ya está en la lista.";
                return;
            }
            this.objForm.accounts.push({ ...cuenta, bank_name: nombreEn(this.arrBancos, cuenta.bank_code, "code") });
            this.objCuenta = cuentaVacia();
        },

        async save() {
            if (this.blnBloqueado || this.isLoading) {
                return;
            }
            const form = this.objForm;
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return;
            }
            // Una cuenta escrita y sin agregar se perdería al guardar.
            if (Object.values(this.objCuenta).some((valor) => valor !== "")) {
                alerta("Hay una cuenta bancaria sin agregar. Agréguela o borre sus datos antes de guardar.", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Está seguro de guardar?",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post(this.intId ? "actualizar" : "guardar", {
                id: this.intId,
                person_type: form.personType,
                regime: form.regime,
                document_type: form.documentType,
                document: form.document,
                first_name: form.firstName,
                middle_name: form.middleName,
                surname: form.surname,
                second_surname: form.secondSurname,
                company_name: form.companyName,
                address: form.address,
                phone: form.phone,
                mobile: form.mobile,
                email: form.email,
                website: form.website,
                department: form.department,
                municipality: form.municipality,
                is_taxpayer: form.isTaxpayer ? "1" : "0",
                is_supplier: form.isSupplier ? "1" : "0",
                is_employee: form.isEmployee ? "1" : "0",
                accounts: JSON.stringify(form.accounts.map((cuenta) => ({ type: cuenta.type, bank_code: cuenta.bank_code, number: cuenta.number }))),
            });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            if (!this.intId) {
                permitirSalida();
                window.location.href = urlBase + "editar/" + objData.id;
                return;
            }
            this.getDatos();
        },

        irA(id) {
            window.location.href = urlBase + "editar/" + id;
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
