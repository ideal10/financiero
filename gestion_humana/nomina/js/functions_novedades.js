const URL ='gestion_humana/nomina/controllers/NovedadesController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContrato:false,
            intPageVal: "",
            txtConsecutivo:0,
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            txtSearchContrato:"",
            txtResultadosContrato:0,
            arrConsecutivos:[],
            arrContratos:[],
            arrContratosCopy:[],
            arrMeses:[],
            txtEstado:"",
            objContrato:{codigo:"",nombre:""},
            txtAnio: new Date().getFullYear(),
            txtFecha:new Date().toISOString().split("T")[0],
            txtDescripcion: "",
            searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFinal:new Date().toISOString().split("T")[0],
            arrVariablesPago:[
                {
                    detalle:[],
                    is_checked_salud_empleado:1,
                    is_checked_salud_empresa:1,
                    is_checked_pension_empleado:1,
                    is_checked_pension_empresa:1,
                    is_checked_arl:1,
                    is_checked_ccf:1,
                    is_checked_icbf:1,
                    is_checked_sena:1,
                    is_checked_inst_tecnico:1,
                    is_checked_esap:1
                },
                {
                    detalle:[],
                    is_checked_salud_empleado:1,
                    is_checked_salud_empresa:1,
                    is_checked_pension_empleado:1,
                    is_checked_pension_empresa:1,
                    is_checked_arl:1,
                    is_checked_ccf:1,
                    is_checked_icbf:1,
                    is_checked_sena:1,
                    is_checked_inst_tecnico:1,
                    is_checked_esap:1
                },{
                    detalle:[],
                    is_checked_salud_empleado:1,
                    is_checked_salud_empresa:1,
                    is_checked_pension_empleado:1,
                    is_checked_pension_empresa:1,
                    is_checked_arl:1,
                    is_checked_ccf:1,
                    is_checked_icbf:1,
                    is_checked_sena:1,
                    is_checked_inst_tecnico:1,
                    is_checked_esap:1
                },
            ],
            arrSelectVariablesPago:[],
            searchDocumento:"",
            searchContrato:"",
            searchDescripcion:"",
            selectMes:1,
            selectTipoPago:"",
            tipoPago:"01",
            tipoParam:"",
            txtHoraMensual:0,
            isCheckAll:false,
            arrEmpleadosExtras:[],
            txtTotalExtra:0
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
    methods: {
        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrVariablesPago = objData.variables;
            this.arrSelectVariablesPago = objData.variables.filter(function(e){return e.codigo != "01" && e.codigo != "02"});
            this.selectTipoPago = this.arrSelectVariablesPago[0].codigo;
            this.arrContratos = objData.contratos;
            this.arrContratosCopy = objData.contratos;
            this.txtResultadosContrato = objData.contratos.length;
            this.arrMeses = objData.meses;
            this.txtHoraMensual = objData.hora;
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_contrato")search = this.txtSearchTercero.toLowerCase();
            if(type=="modal_contrato"){
                this.arrContratosCopy = [...this.arrContratos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosContrato = this.arrContratosCopy.length;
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
                this.arrCuotas = [];
                this.arrVariablesPago = objData.variables_pago;
                this.arrVariablesRet = objData.variables_ret;
                this.arrVariablesSsf = objData.variables_ssf;
                this.arrContratos = objData.contratos;
                this.arrContratosCopy = objData.contratos;
                this.txtResultadosContrato = this.arrContratosCopy.length;
                this.txtFecha = objData.data.fecha;
                this.txtCuotas = objData.data.ncuotas;
                this.txtEstado = objData.data.estado;
                this.txtValor = objData.data.deuda;
                this.txtConsecutivo = objData.data.id;
                this.txtDescripcion = objData.data.descripcion;
                this.selectModoPago = objData.data.modo_pago;
                this.arrConsecutivos = objData.consecutivos;
                this.objContrato = [...this.arrContratos.filter(function(e){return e.codigo == objData.data.idfuncionario })][0];
                if(this.selectModoPago == "CSF"){
                    this.selectRetencion = objData.data.id_retencion;
                }else{
                    this.selectSsf = objData.data.id_retencion;
                }
                const detalle = objData.data.detalle;
                for (let i = 0; i < this.txtCuotas; i++) {
                    this.arrCuotas.push(
                        {
                            cuota:detalle[i].cuota,
                            valor:detalle[i].valor,
                            valor_formateado:this.formatMoney(detalle[i].valor),
                            mes:detalle[i].mes,
                            tipo_pago:detalle[i].tipo_pago,
                            estado:detalle[i].estado,
                            id_descuento:detalle[i].id_descuento,
                            id_nomina:detalle[i].id_nomina,
                            id_egreso:detalle[i].id_egreso,
                            cuenta_ptto:detalle[i].cuenta_ptto,
                        }
                    );
                }
            }else{
                window.location.href='hum-nomina-descuentos-editar?id='+objData.consecutivo;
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
        changeStatusItem:function(codigo,type="contratos"){
            if(type=="contratos"){
                const index = this.arrContratos.findIndex(e=>e.codigo == codigo);
                this.arrContratos[index].is_checked = !this.arrContratos[index].is_checked;
                const flag = this.arrContratos.every((e)=>e.is_checked == true);
                this.isCheckAll = flag;
            }else{
                const indexPago = this.arrVariablesPago.findIndex(function(e){return e.codigo == app.tipoPago});
                const arrCabPago = this.arrVariablesPago[indexPago];
                const arrDetPago =  arrCabPago.detalle;
                const index = arrDetPago.findIndex(e=>e.codigo == codigo);
                arrDetPago[index].is_checked_salud_empleado= app.tipoParam == "SF" ? !arrDetPago[index].is_checked_salud_empleado : arrDetPago[index].is_checked_salud_empleado;
                arrDetPago[index].is_checked_salud_empresa=app.tipoParam == "SE" ? !arrDetPago[index].is_checked_salud_empresa : arrDetPago[index].is_checked_salud_empresa;
                arrDetPago[index].is_checked_pension_empleado=app.tipoParam == "PF" ? !arrDetPago[index].is_checked_pension_empleado : arrDetPago[index].is_checked_pension_empleado;
                arrDetPago[index].is_checked_pension_empresa=app.tipoParam == "PE" ? !arrDetPago[index].is_checked_pension_empresa : arrDetPago[index].is_checked_pension_empresa;
                arrDetPago[index].is_checked_arl=app.tipoParam == "ARL" ? !arrDetPago[index].is_checked_arl : arrDetPago[index].is_checked_arl;
                arrDetPago[index].is_checked_ccf=app.tipoParam == "CCF" ? !arrDetPago[index].is_checked_ccf : arrDetPago[index].is_checked_ccf;
                arrDetPago[index].is_checked_icbf=app.tipoParam == "ICBF" ? !arrDetPago[index].is_checked_icbf : arrDetPago[index].is_checked_icbf;
                arrDetPago[index].is_checked_sena=app.tipoParam == "SENA" ? !arrDetPago[index].is_checked_sena : arrDetPago[index].is_checked_sena;
                arrDetPago[index].is_checked_inst_tecnico=app.tipoParam == "INS" ? !arrDetPago[index].is_checked_inst_tecnico : arrDetPago[index].is_checked_inst_tecnico;
                arrDetPago[index].is_checked_esap=app.tipoParam == "ESAP" ? !arrDetPago[index].is_checked_esap : arrDetPago[index].is_checked_esap;
                /*
                if(this.tipoParam == "SF"){
                    arrDetPago[index].is_checked_salud_empleado= !arrDetPago[index].is_checked_salud_empleado;
                }else if(this.tipoParam=="SE"){
                    arrDetPago[index].is_checked_salud_empresa= !arrDetPago[index].is_checked_salud_empresa;
                }else if(this.tipoParam == "PF"){
                    arrDetPago[index].is_checked_pension_empleado= !arrDetPago[index].is_checked_pension_empleado;
                }else if(this.tipoParam =="PE"){
                    arrDetPago[index].is_checked_pension_empresa= !arrDetPago[index].is_checked_pension_empresa;
                }else if(this.tipoParam =="ARL"){
                    arrDetPago[index].is_checked_arl=!arrDetPago[index].is_checked_arl;
                }else if(this.tipoParam=="CCF"){
                    arrDetPago[index].is_checked_ccf=!arrDetPago[index].is_checked_ccf;
                }else if(this.tipoParam=="ICBF"){
                    arrDetPago[index].is_checked_icbf=!arrDetPago[index].is_checked_icbf;
                }else if(this.tipoParam=="SENA"){
                    arrDetPago[index].is_checked_sena=!arrDetPago[index].is_checked_sena;
                }else if(this.tipoParam =="INS"){
                    arrDetPago[index].is_checked_inst_tecnico= !arrDetPago[index].is_checked_inst_tecnico;
                }else if(this.tipoParam == "ESAP"){
                    arrDetPago[index].is_checked_esap= !arrDetPago[index].is_checked_esap;
                }*/

                arrCabPago.is_checked_salud_empleado = arrDetPago.every((e)=>e.is_checked_salud_empleado == true);
                arrCabPago.is_checked_salud_empresa = arrDetPago.every((e)=>e.is_checked_salud_empresa == true);
                arrCabPago.is_checked_pension_empleado = arrDetPago.every((e)=>e.is_checked_pension_empleado == true);
                arrCabPago.is_checked_pension_empresa = arrDetPago.every((e)=>e.is_checked_pension_empresa == true);
                arrCabPago.is_checked_arl = arrDetPago.every((e)=>e.is_checked_arl == true);
                arrCabPago.is_checked_ccf = arrDetPago.every((e)=>e.is_checked_ccf == true);
                arrCabPago.is_checked_icbf = arrDetPago.every((e)=>e.is_checked_icbf == true);
                arrCabPago.is_checked_sena = arrDetPago.every((e)=>e.is_checked_sena == true);
                arrCabPago.is_checked_inst_tecnico = arrDetPago.every((e)=>e.is_checked_inst_tecnico == true);
                arrCabPago.is_checked_esap = arrDetPago.every((e)=>e.is_checked_esap == true);
                arrCabPago.detalle = arrDetPago;

                this.arrVariablesPago[indexPago] = arrCabPago;
            }
        },
        changeAll:function(type="contratos"){
            if(type=="contratos"){
                this.arrContratos.forEach(e => {
                    e.is_checked = this.isCheckAll;
                });
            }else{
                const indexPago = this.arrVariablesPago.findIndex(function(e){return e.codigo == app.tipoPago});
                const arrCabPago = this.arrVariablesPago[indexPago];
                const arrDetPago =  arrCabPago.detalle;
                arrDetPago.forEach(e => {
                    e.is_checked_salud_empleado=  arrCabPago.is_checked_salud_empleado;
                    e.is_checked_salud_empresa= arrCabPago.is_checked_salud_empresa ;
                    e.is_checked_pension_empleado=arrCabPago.is_checked_pension_empleado;
                    e.is_checked_pension_empresa=arrCabPago.is_checked_pension_empresa;
                    e.is_checked_arl= arrCabPago.is_checked_arl;
                    e.is_checked_ccf= arrCabPago.is_checked_ccf;
                    e.is_checked_icbf= arrCabPago.is_checked_icbf;
                    e.is_checked_sena=arrCabPago.is_checked_sena;
                    e.is_checked_inst_tecnico=arrCabPago.is_checked_inst_tecnico;
                    e.is_checked_esap=app.tipoParam =arrCabPago.is_checked_esap;
                });
                arrCabPago.detalle = arrDetPago;

                this.arrVariablesPago[indexPago].detalle = arrDetPago;
            }
        },
        save:async function(){
            if(this.objContrato.codigo=="" || this.txtValor <=0 || this.txtCuotas <= 0 || this.txtValor =="" || this.txtCuotas == ""){
                Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                return false;
            }
            if(app.arrCuotas.length == 0){
                Swal.fire("Error","Debe generar las cuotas del acuerdo","error");
                return false;
            }
            if(app.arrCuotas[app.arrCuotas.length-1] <=0){
                Swal.fire("Error","Las cuotas no pueden ser menores o iguales a cero","error");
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
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("valor",app.txtValor);
                    formData.append("cuotas",app.txtCuotas);
                    formData.append("fecha",app.txtFecha);
                    formData.append("descripcion",app.txtDescripcion);
                    formData.append("tercero",app.objContrato.tercero);
                    formData.append("data",JSON.stringify(app.arrCuotas));
                    formData.append("modo_pago",app.selectModoPago);
                    formData.append("variable_retencion",app.selectModoPago =="CSF" ? app.selectRetencion : app.selectSsf);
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
                    formData.append("contrato",item.idfuncionario);
                    formData.append("retencion",item.id_retencion);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Estado actualizado","","success");
                        app.getSearch();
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
        setValueElement:function(valor){
            const numericValue = valor.replace(/[^0-9,]/g, "");
            const parts = numericValue.split(",");
            if (parts.length > 2) {
                valor = parts[0] + "," + parts[1];
            } else {
                valor = numericValue;
            }
            return valor;
        },
        updateValores:function(){
            this.txtTotalExtra = 0;
            if(this.tipoPago != ""){
                const indexPago = this.arrVariablesPago.findIndex(function(e){return e.codigo == app.tipoPago});
                const arrDetPago =  this.arrVariablesPago[indexPago].detalle;
                for (let i = 0; i < arrDetPago.length; i++) {
                    const e = arrDetPago[i];

                    let valor_ordinaria_diurna= app.setValueElement(e.valor_formateado_ordinaria_diurna);
                    let valor_ordinaria_nocturna= app.setValueElement(e.valor_formateado_ordinaria_nocturna);
                    let valor_dominical_diurna= app.setValueElement(e.valor_formateado_dominical_diurna);
                    let valor_dominical_nocturna= app.setValueElement(e.valor_formateado_dominical_nocturna);
                    let valor_recargo_nocturno= app.setValueElement(e.valor_formateado_recargo_nocturno);
                    let valor_recargo_dominical_diurno= app.setValueElement(e.valor_formateado_recargo_dominical_diurno);
                    let valor_recargo_dominical_nocturno = app.setValueElement(e.valor_formateado_recargo_dominical_nocturno);
                    let salario = app.setValueElement(e.salario_formateado);
                    let valorHora = Math.round(salario/app.txtHoraMensual);
                    let valorDias = Math.round(salario/e.dias);

                    valor_ordinaria_diurna = parseInt((valorHora*1.25) * parseInt(e.ordinaria_diurna));
                    valor_ordinaria_nocturna = parseInt((valorHora*1.75) * parseInt(e.ordinaria_nocturna));
                    valor_dominical_diurna = parseInt((valorHora*2) * parseInt(e.dominical_diurna));
                    valor_dominical_nocturna = parseInt((valorHora*2.5) * parseInt(e.dominical_nocturna));
                    valor_recargo_nocturno = parseInt((valorHora*1.35) * parseInt(e.recargo_nocturno));
                    valor_recargo_dominical_diurno = parseInt((valorHora*1.75) * parseInt(e.recargo_dominical_diurno));
                    valor_recargo_dominical_nocturno = parseInt((valorHora*2.1) * parseInt(e.recargo_dominical_nocturno));

                    let totalExtra = valor_ordinaria_diurna+valor_ordinaria_nocturna+valor_dominical_diurna+valor_dominical_nocturna;
                    let totalRecargo = valor_recargo_nocturno+valor_recargo_dominical_diurno+valor_recargo_dominical_nocturno;
                    let total = totalExtra+totalRecargo;

                    e.salario = salario;
                    e.valor_hora = valorHora;
                    e.valor_dias = valorDias;
                    e.total_extra = totalExtra;
                    e.total_recargo = totalRecargo;
                    e.total = total;

                    e.valor_formateado_ordinaria_diurna= this.formatMoney(valor_ordinaria_diurna)
                    e.valor_formateado_ordinaria_nocturna= this.formatMoney(valor_ordinaria_nocturna)
                    e.valor_formateado_dominical_diurna= this.formatMoney(valor_dominical_diurna)
                    e.valor_formateado_dominical_nocturna= this.formatMoney(valor_dominical_nocturna)
                    e.valor_formateado_recargo_nocturno= this.formatMoney(valor_recargo_nocturno)
                    e.valor_formateado_recargo_dominical_diurno= this.formatMoney(valor_recargo_dominical_diurno)
                    e.valor_formateado_recargo_dominical_nocturno= this.formatMoney(valor_recargo_dominical_nocturno)

                    e.valor_formateado_dias= this.formatMoney(valorDias)
                    e.salario_formateado = this.formatMoney(salario);
                    e.valor_hora_formateado = this.formatMoney(valorHora);
                    e.total_extra_formateado= this.formatMoney(totalExtra)
                    e.total_recargo_formateado= this.formatMoney(totalRecargo)
                    e.total_formateado= this.formatMoney(total)
                    arrDetPago[i] = e;
                    app.txtTotalExtra+= total;
                }
                this.arrVariablesPago[indexPago].detalle = arrDetPago;
            }
        },
        generarEmpleados(){
            if(this.tipoPago != ""){
                const indexPago = this.arrVariablesPago.findIndex(function(e){return e.codigo == app.tipoPago});
                const arrDetPago =  this.arrVariablesPago[indexPago].detalle;
                if(arrDetPago.length > 0){
                    const arrFilter = this.arrContratos.filter(function(e){return e.is_checked});
                    for (let i = 0; i < arrFilter.length; i++) {
                        const e = arrFilter[i];
                        let arrInArray = arrDetPago.filter(function(f){return f.codigo == e.codigo});
                        if(arrInArray.length == 0){
                            arrDetPago.push({
                                dias:e.dias,
                                valor_dias:Math.round(e.salario/e.dias),
                                valor_formateado_dias:this.formatMoney(Math.round(e.salario/e.dias)),
                                codigo:e.codigo,
                                nombre:e.nombre,
                                documento:e.tercero,
                                salario:e.salario,
                                salario_formateado:this.formatMoney(e.salario),
                                valor_hora_formateado:this.formatMoney(Math.round(e.salario/app.txtHoraMensual)),
                                valor_hora:Math.round(e.salario/app.txtHoraMensual),
                                ordinaria_diurna:0,
                                ordinaria_nocturna:0,
                                dominical_diurna:0,
                                dominical_nocturna:0,
                                recargo_nocturno:0,
                                recargo_dominical_diurno:0,
                                recargo_dominical_nocturno:0,
                                valor_ordinaria_diurna:0,
                                valor_ordinaria_nocturna:0,
                                valor_dominical_diurna:0,
                                valor_dominical_diurna:0,
                                valor_recargo_nocturno:0,
                                valor_recargo_dominical_diurno:0,
                                valor_recargo_dominical_nocturno:0,
                                valor_formateado_ordinaria_diurna:this.formatMoney(0),
                                valor_formateado_ordinaria_nocturna:this.formatMoney(0),
                                valor_formateado_dominical_diurna:this.formatMoney(0),
                                valor_formateado_dominical_nocturna:this.formatMoney(0),
                                valor_formateado_recargo_nocturno:this.formatMoney(0),
                                valor_formateado_recargo_dominical_diurno:this.formatMoney(0),
                                valor_formateado_recargo_dominical_nocturno:this.formatMoney(0),
                                total_extra:0,
                                total_recargo:0,
                                total:0,
                                total_extra_formateado:0,
                                total_recargo_formateado:0,
                                total_formateado:0,
                                is_checked_salud_empleado:1,
                                is_checked_salud_empresa:1,
                                is_checked_pension_empleado:1,
                                is_checked_pension_empresa:1,
                                is_checked_arl:1,
                                is_checked_ccf:1,
                                is_checked_icbf:1,
                                is_checked_sena:1,
                                is_checked_inst_tecnico:1,
                                is_checked_esap:1,
                            });
                        }
                    }
                }else{
                    const arrFilter = this.arrContratos.filter(function(e){return e.is_checked});
                    arrFilter.forEach(e => {
                        if(e.is_checked){
                            arrDetPago.push({
                                dias:e.dias,
                                valor_dias:Math.round(e.salario/e.dias),
                                valor_formateado_dias:this.formatMoney(Math.round(e.salario/e.dias)),
                                codigo:e.codigo,
                                nombre:e.nombre,
                                documento:e.tercero,
                                salario:e.salario,
                                salario_formateado:this.formatMoney(e.salario),
                                valor_hora_formateado:this.formatMoney(Math.round(e.salario/app.txtHoraMensual)),
                                valor_hora:Math.round(e.salario/app.txtHoraMensual),
                                ordinaria_diurna:0,
                                ordinaria_nocturna:0,
                                dominical_diurna:0,
                                dominical_nocturna:0,
                                recargo_nocturno:0,
                                recargo_dominical_diurno:0,
                                recargo_dominical_nocturno:0,
                                valor_ordinaria_diurna:0,
                                valor_ordinaria_nocturna:0,
                                valor_dominical_diurna:0,
                                valor_dominical_diurna:0,
                                valor_recargo_nocturno:0,
                                valor_recargo_dominical_diurno:0,
                                valor_recargo_dominical_nocturno:0,
                                valor_formateado_ordinaria_diurna:this.formatMoney(0),
                                valor_formateado_ordinaria_nocturna:this.formatMoney(0),
                                valor_formateado_dominical_diurna:this.formatMoney(0),
                                valor_formateado_dominical_nocturna:this.formatMoney(0),
                                valor_formateado_recargo_nocturno:this.formatMoney(0),
                                valor_formateado_recargo_dominical_diurno:this.formatMoney(0),
                                valor_formateado_recargo_dominical_nocturno:this.formatMoney(0),
                                total_extra:0,
                                total_recargo:0,
                                total:0,
                                total_extra_formateado:0,
                                total_recargo_formateado:0,
                                total_formateado:0,
                                total_extra_formateado:0,
                                total_recargo_formateado:0,
                                total_formateado:0,
                                is_checked_salud_empleado:1,
                                is_checked_salud_empresa:1,
                                is_checked_pension_empleado:1,
                                is_checked_pension_empresa:1,
                                is_checked_arl:1,
                                is_checked_ccf:1,
                                is_checked_icbf:1,
                                is_checked_sena:1,
                                is_checked_inst_tecnico:1,
                                is_checked_esap:1,
                            });
                        }
                    });

                }
                this.arrVariablesPago[indexPago].detalle = arrDetPago;
            }
            this.isModalContrato = false;
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        delItem:function(index,type="horas"){
            if(type=="horas"){
                /*const codigo = this.arrEmpleadosExtras[index].codigo;
                this.arrContratos.filter(function(e){return e.codigo == codigo})[0].is_checked = false;
                this.arrEmpleadosExtras.splice(index,1);*/
            }
        },
        selectItem:function ({...data}){
            this.objContrato = data;
            this.isModalContrato = false;
        },
        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },
    },
})
