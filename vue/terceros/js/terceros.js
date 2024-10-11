const URL = "vue/terceros/model/terceros.php";
const URLEXCEL = "tercerosExcel.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            infoTercero: true,
            infoBancario: false,
            modalBanco: false,
            txtSearchBanco: '',
            bancos: [],
            bancos_copy: [],
            tipoCuenta: '',
            banco: [],
            numeroCuenta: '',
            listaBancos: [],
            persona: [],
            personas: [],
            regimenes: [],
            regimen: [],
            documentos: [],
            tipoDocumento: [],
            documento: '',
            digitoVerificacion: '',
            datos: {
                    "primerNombre": '',
                    "segundoNombre": '',
                    "primerApellido": '',
                    "segundoApellido": '',
                    "razonsocial": '',
                    "dirección": '',
                    "telefono": '',
                    "celular": '',
                    "email": '',
                    "paginaWeb": '',
                    "contribuyente": false,
                    "proveedor": false,
                    "empleado": false,
                },
            departamentos: [],
            departamento: [],
            municipios: [],
            municipio: [],

            terceros: [],
            terceros_copy: [],
            txtSearchTercero: '',
            txtResultados: 0,
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.getDataCreate();
        } else if (this.intPageVal == 2) {
            this.getDataSearch();
        } else if (this.intPageVal == 3) {
            this.getDataEdit();
        }
    },
    methods: {
        getDataCreate: async function(){
            const formData = new FormData();
            formData.append("action","getDataCreate");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();

            this.personas = objData.personas;
            this.regimenes = objData.regimenes;
            this.documentos = objData.tipoDocumentos;
            this.departamentos = objData.departamentos;
            this.municipios = objData.municipios;
            this.bancos_copy = objData.bancos;
            this.bancos = objData.bancos;
        },

        validateDocument: async function(document) {
            if (document != "") {
                if (this.tipoDocumento != "") {
                    const formData = new FormData();
                    formData.append("action","validateDocument");
                    formData.append("documento",document);
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
    
                    if (objData.status) {
                        if (this.tipoDocumento.documentoId == 31) {
                            this.digitoVerificacion = this.calculaDigitoVerificacion(document);
                        }
                    }
                    else {
                        Swal.fire("Atención!",objData.msg,"warning");
                        this.documento = "";
                    }
                }
                else {
                    Swal.fire("Atención!","Primer debes seleccionar el tipo de documento","warning");
                    this.documento = "";
                }
            }
        },

        calculaDigitoVerificacion: function(nit) {
            // Los factores para la multiplicación según el algoritmo
            const factores = [71, 67, 59, 53, 47, 43, 41, 37, 29, 23, 19, 17, 13, 7, 3];
            
            // Convertir el NIT a un string para poder procesar cada dígito
            let nitStr = nit.toString();

            // Iniciar la suma total
            let total = 0;

            // Recorrer cada dígito del NIT de derecha a izquierda (invirtiendo el orden)
            for (let i = 0; i < nitStr.length; i++) {
            // Multiplicar el dígito correspondiente por el factor correspondiente
            let digito = parseInt(nitStr.charAt(nitStr.length - 1 - i), 10);
            total += digito * factores[i];
            }

            // Obtener el residuo de la suma al dividir por 11
            let residuo = total % 11;

            // Devolver el dígito de verificación según el residuo
            if (residuo === 0 || residuo === 1) {
                return residuo;
            } else {
                return 11 - residuo;
            }
        },

        searchDataBancos: function() {
            let search = "";
            search = this.txtSearchBanco.toLowerCase();
            
            this.bancos_copy = [...this.bancos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
        },

        selectBanco: function(banco) {
            this.banco = banco;
            this.bancos_copy = this.bancos;
            this.txtSearchBanco = '';
            this.modalBanco = false;
        },

        agregarBanco: function() {

            if (this.tipoCuenta != "" && this.banco.codigo != "" && this.numeroCuenta != "") {
               
                let datosBancos = {
                    tipoCuenta: this.tipoCuenta,
                    codigoBanco: this.banco.codigo,
                    nombreBanco: this.banco.nombre,
                    numeroCuenta: this.numeroCuenta
                }
                this.listaBancos.push(datosBancos);
                
                datosBancos = [];
                this.banco = [];
                this.tipoCuenta = "";
                this.numeroCuenta = "";
            }
            else {
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
            }
        },

        deleteBanco: function(index) {
            this.listaBancos.splice(index, 1);
        },

        saveCreate: async function() {
            if (this.persona.personaId != "" &&
                this.regimen.regimenId != "" &&
                this.tipoDocumento.documentoId != "" &&
                this.documento != "" &&
                ((this.datos.primerNombre != "" && this.datos.primerApellido != "") || (this.datos.razonsocial != "" && this.digitoVerificacion != "")) &&
                this.datos.direccion != "" && 
                this.departamento.departamentoId != "" &&
                this.municipio.municipioId != "" &&
                ((this.datos.contribuyente == true) || (this.datos.proveedor == true) || (this.datos.empleado == true))
            ) {
                Swal.fire({
                    title:"¿Estás segur@ de guardar?",
                    text:"",
                    icon: 'warning',
                    showCancelButton:true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText:"Sí, guardar",
                    cancelButtonText:"No, cancelar"
                }).then(async function(result){
                    if(result.isConfirmed){
                        const formData = new FormData();
                        formData.append("action","saveCreate");
                        formData.append("persona", app.persona.personaId);
                        formData.append("regimen",app.regimen.regimenId);
                        formData.append("tipoDocumento",app.tipoDocumento.documentoId);
                        formData.append("documento",app.documento);
                        formData.append("digitoVerificacion",app.digitoVerificacion);
                        formData.append("departamento",app.departamento.departamentoId);
                        formData.append("municipio",app.municipio.municipioId);
                        formData.append("datos", JSON.stringify(app.datos));
                        formData.append("bancos", JSON.stringify(app.listaBancos));
    
                        app.isLoading = true;
                        const response = await fetch(URL,{method:"POST",body:formData});
                        const objData = await response.json();
                        app.isLoading = false;
    
                        if(objData.status){
                            Swal.fire("Guardado",objData.msg,"success");
                            setTimeout(function(){
                                location.reload();
                            },1000);
                        }else{
                            Swal.fire("Error",objData.msg,"error");
                        }
                    }
                });
            } else {
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
            }
        },

        getDataSearch: async function() {
            const formData = new FormData();
            formData.append("action","getDataSearch");
            
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            this.terceros = objData.terceros;
            this.terceros_copy = objData.terceros;
            this.txtResultados = this.terceros_copy.length;
        },

        searchData: async function() {
            let search = "";
            search = this.txtSearchTercero.toLowerCase();
        
            this.terceros_copy = [...this.terceros.filter(e=>e.cedulanit.toLowerCase().includes(search) || e.razonsocial.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
            this.txtResultados = this.terceros_copy.length;
        },

        downloadFormat: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLEXCEL;
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
         
            addField("datos", JSON.stringify(this.terceros_copy));
        
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        getDataEdit: async function () {
            let id = new URLSearchParams(window.location.search).get('id');
            
            const formData = new FormData();
            formData.append("action", "getDataEdit");
            formData.append("id", id);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            this.datos = objData.datos;
            this.regimenes = objData.regimenes;
            this.departamentos = objData.departamentos;
            this.municipios = objData.municipios;
            this.departamento = objData.departamento;
            this.municipio = objData.municipio;
            this.persona = objData.persona;
            this.regimen = objData.regimen;
            this.tipoDocumento = objData.tipoDocumento;
            this.bancos = objData.bancos;
            this.bancos_copy = objData.bancos;
            this.listaBancos = objData.listaBancos;
        },

        saveEdit: async function() {
            let id = new URLSearchParams(window.location.search).get('id');
            
            if (
                ((this.datos.primerNombre != "" && this.datos.primerApellido != "") || (this.datos.razonsocial != "")) &&
                this.datos.direccion != "" &&
                this.departamento.departamentoId != "" &&
                this.municipio.municipioId != "" &&
                ((this.datos.contribuyente == true) || (this.datos.proveedor == true) || (this.datos.empleado == true))
            ) {
                Swal.fire({
                    title:"¿Estás segur@ de guardar?",
                    text:"",
                    icon: 'warning',
                    showCancelButton:true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText:"Sí, guardar",
                    cancelButtonText:"No, cancelar"
                }).then(async function(result){
                    if(result.isConfirmed){
                        const formData = new FormData();
                        formData.append("action","saveEdit");
                        formData.append("id",id);
                        formData.append("regimen",app.regimen.regimenId);
                        formData.append("departamento",app.departamento.departamentoId);
                        formData.append("municipio",app.municipio.municipioId);
                        formData.append("datos", JSON.stringify(app.datos));
                        formData.append("bancos", JSON.stringify(app.listaBancos));
    
                        app.isLoading = true;
                        const response = await fetch(URL,{method:"POST",body:formData});
                        const objData = await response.json();
                        app.isLoading = false;
    
                        if(objData.status){
                            Swal.fire("Guardado",objData.msg,"success");
                            setTimeout(function(){
                                app.getDataEdit();
                            },1500);
                        }else{
                            Swal.fire("Error",objData.msg,"error");
                        }
                    }
                });
            }
            else {
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
            }
        },
    },
    computed:{

    }
})
