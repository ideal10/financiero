const URL ='gestion_humana/nomina/controllers/NominaDescuentosController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContrato:false,
            intPageVal: "",
            txtConsecutivo:0,
            txtNombre:"",
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            txtSearchContrato:"",
            txtResultadosContrato:0,
            arrConsecutivos:[],
            arrVariablesPago:[],
            arrVariablesRet:[],
            arrVariablesSsf:[],
            arrContratos:[],
            arrContratosCopy:[],
            selectTipoPago:"",
            selectModoPago:"CSF",
            selectRetencion:"",
            selectSsf:"",
            txtEstado:"",
            txtValor:"",
            txtValorCuota:0,
            txtCuotas:1,
            objContrato:{codigo:"",nombre:"",detalle:[]},
            txtFecha:new Date().toISOString().split("T")[0],
            txtDescripcion: "",
            txtNombreRetencion:"",
            searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFinal:new Date().toISOString().split("T")[0],
            searchDocumento:"",
            searchContrato:"",
            searchDescripcion:"",
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
    },
    computed:{
        formatValue:function() {
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = this.txtValor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrVariablesPago = objData.variables_pago;
            this.arrVariablesRet = objData.variables_ret;
            this.arrVariablesSsf = objData.variables_ssf;
            this.arrContratos = objData.contratos;
            this.arrContratosCopy = objData.contratos;
            this.txtResultadosContrato = this.arrContratosCopy.length;
            this.selectTipoPago = this.arrVariablesPago[0].codigo;
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_contrato")search = this.txtSearchTercero.toLowerCase();
            if(type=="cod_contrato")search = this.objContrato.codigo;
            if(type=="search")search = this.txtSearch;

            if(type=="modal_contrato"){
                this.arrContratosCopy = [...this.arrContratos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosContrato = this.arrContratosCopy.length;
            }else if(type=="cod_contrato"){
                const data = [...this.arrContratos.filter(e=>e.codigo == search)];
                this.objContrato = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
            }
        },
        getEdit:async function(){
            const codigo = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.arrVariablesPago = objData.variables_pago;
                this.arrVariablesRet = objData.variables_ret;
                this.arrVariablesSsf = objData.variables_ssf;
                this.arrContratos = objData.contratos;
                this.arrContratosCopy = objData.contratos;
                this.txtResultadosContrato = this.arrContratosCopy.length;
                this.selectTipoPago = this.arrVariablesPago[0].codigo;

                this.txtConsecutivo = objData.data.id;
                this.txtDescripcion = objData.data.descripcion;
                this.selectTipoPago = objData.data.tipopago;
                this.selectModoPago = objData.data.modo_pago;

                if(this.selectModoPago == "CSF"){
                    this.selectRetencion = objData.data.id_retencion;
                }else{
                    this.selectSsf = objData.data.id_retencion;
                }
                this.arrConsecutivos = objData.consecutivos;
                this.objContrato = [...this.arrContratos.filter(function(e){return e.codigo == objData.data.idfuncionario })][0];
                this.objContrato.detalle = objData.data.detalle;
                this.txtEstado = objData.data.estado;
                this.txtValor = objData.data.deuda;
                this.txtCuotas = objData.data.ncuotas;
                this.txtValorCuota = objData.data.valorcuota;
            }else{
                //window.location.href='hum-nomina-descuentos-editar?id='+objData.consecutivo;
            }
        },
        getSearch:async function(){
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.searchFechaInicial);
            formData.append("fecha_final",this.searchFechaFinal);
            formData.append("documento",this.searchDocumento);
            formData.append("contrato",this.searchContrato);
            formData.append("descripcion",this.searchDescripcion);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrSearch = objData;
            this.arrSearchCopy = objData;
            this.txtResultados = this.arrSearchCopy.length;
        },
        save:async function(){
            if(this.objContrato.codigo=="" || this.txtDescripcion =="" || this.txtValor == ""
                || this.txtValor <=0 || this.txtCuotas == 0){
                Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                return false;
            }
            if(this.selectModoPago == "CSF" && this.selectRetencion =="" || this.selectModoPago == "SSF" && this.selectSsf ==""){
                Swal.fire("Atención!","Debe seleccionar la variable de retención.","warning");
                return false;
            }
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
                    formData.append("action","save");
                    formData.append("codigo",app.objContrato.codigo);
                    formData.append("descripcion",app.txtDescripcion);
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("valor",app.txtValor);
                    formData.append("cuotas",app.txtCuotas);
                    formData.append("fecha",app.txtFecha);
                    formData.append("valor_cuota",app.txtValorCuota);
                    formData.append("modo_pago",app.selectModoPago);
                    formData.append("variable_retencion",app.selectRetencion);
                    formData.append("variable_ssf",app.selectSsf);
                    formData.append("variable_pago",app.selectTipoPago);
                    formData.append("tercero",app.objContrato.tercero);
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='hum-nomina-descuentos-editar?id='+objData.id;
                            },1500);
                        }else{
                            app.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        changeStatus:function(item){
            Swal.fire({
                title:"¿Estás segur@ de cambiar el estado?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","change");
                    formData.append("id",item.id);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        app.getSearch();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch();
                }
            });

        },
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href='hum-nomina-descuentos-editar?id='+id;
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        setValue:function(event){
            const input = event.target.value;
            const numericValue = input.replace(/[^0-9,]/g, "");
            this.txtValor = numericValue;
            const parts = numericValue.split(",");
            let valor = 0;
            if (parts.length > 2) {
                this.txtValor = parts[0] + "," + parts[1];
                valor = parts[0]+"."+parts[1];
                valor = valor.toFixed(2);
            } else {
                this.txtValor = numericValue;
                valor = parseFloat(numericValue);
            }
            this.txtValorCuota = valor/this.txtCuotas;
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        getValorCuota:function(){
            let numericValue = this.txtValor.replace(/[^0-9,]/g, "");
            const parts = numericValue.split(",");
            let valor = 0;
            if (parts.length > 2) {
                numericValue = parts[0]+"."+parts[1];
                numericValue = valor.toFixed(2);
            } else {
                numericValue = parseFloat(numericValue);
            }
            this.txtValorCuota = numericValue/this.txtCuotas;
        },
        setDescription:function(){
            let nombreRetencion ="";
            let data = [];
            if(this.selectModoPago == "CSF"){
                data = [...app.arrVariablesRet.filter(function(e){return e.codigo == app.selectRetencion})];
            }else{
                data = [...app.arrVariablesSsf.filter(function(e){return e.codigo == app.selectSsf})];
            }
            if(data.length > 0){
                nombreRetencion = data[0].nombre;
            }
            this.txtDescripcion = nombreRetencion+" - "+this.objContrato.nombre.toUpperCase();
        },
        selectItem:function ({...data}){
            this.objContrato = data;
            this.isModalContrato = false;
            this.setDescription();
        },
    },
})
