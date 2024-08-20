const URL ='tesoreria/retenciones_pagos/editar/teso-retencionesPagos.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isModalClasificador:false,
            isClasificador:false,
            txtCuentaClasificadora:"",
            txtResultadosClasificador:"",
            txtNombre:"",
            txtRetencion:0,
            txtCompRetencion:0,
            txtResultados:"",
            txtSearch:"",
            txtSearchClasificador:"",
            txtTituloModal:"",
            selectTipo:"S",
            selectDestino:"",
            selectParticipacion:"N",
            checkTerceros:true,
            checkIva:true,
            checkNomina:true,
            selectConceptoCausa:"",
            selectConceptoIngreso:"",
            selectConceptoSgr:"",
            selectCompDestino:"",
            objCuenta:{"nombre":"","codigo":""},
            objClasificador:{"nombre":"","codigo":""},
            arrConceptosCausa:[],
            arrConceptosIngreso:[],
            arrConceptosSgr:[],
            arrCuentas:[],
            arrCuentasCopy:[],
            arrDetalles:[],
            arrClasificadores:[],
            arrMostrarClasificadoras:[],
            arrMostrarClasificadorasCopy:[],
            objCuentasClasificadores:{},
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        save:async function(){
            if(this.selectTipo == "S"){
                if(this.txtNombre == "" || this.txtRetencion < 0 || this.objCuenta.codigo == ""){
                    Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                    return false;
                }
                let nombreDestino = "Otros";
                if(this.selectCompDestino == "M"){
                    nombreDestino = "Municipal";
                }else if(this.selectCompDestino == "N"){
                    nombreDestino = "Nacional";
                }else if(this.selectCompDestino =="D"){
                    nombreDestino = "Departamental";
                }
                this.arrDetalles[0]={
                    causacion:app.selectConceptoCausa != "" ? app.arrConceptosCausa.filter(function(e){return e.codigo == app.selectConceptoCausa})[0]:{codigo:"",nombre:"",tipo:""},
                    ingreso:app.selectConceptoIngreso != "" ? app.arrConceptosIngreso.filter(function(e){return e.codigo == app.selectConceptoIngreso})[0]:{codigo:"",nombre:"",tipo:""},
                    sgr:app.selectConceptoSgr != "" ? app.arrConceptosSgr.filter(function(e){return e.codigo == app.selectConceptoSgr})[0]:{codigo:"",nombre:"",tipo:""},
                    cuenta:app.objCuenta,
                    cuenta_clasificadora:app.objClasificador,
                    destino:{
                        tipo:app.selectCompDestino,
                        nombre: nombreDestino
                    },
                    porcentaje:app.txtCompRetencion
                };

            }
            if(this.selectTipo == "C"){
                if(this.txtNombre == ""){
                    Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                    return false;
                }
                if(app.arrDetalles.length == 0){
                    Swal.fire("Atención!","Debe agregar al menos un detalle.","warning");
                    return false;
                }
            }
            if(app.isClasificador){
                if(app.objClasificador.codigo == ""){
                    Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                    return false;
                }
            }
            const obj = {
                nombre:this.txtNombre,
                retencion:this.txtRetencion,
                tipo:this.selectTipo,
                destino:this.selectDestino,
                participacion: this.selectParticipacion,
                is_terceros: this.checkTerceros ? 1 : 0,
                is_iva: this.checkIva ? 1 : 0,
                is_nomina: this.checkNomina ? 1 : 0,
                detalles:this.arrDetalles,
            }
            const formData = new FormData();
            formData.append("action","save");
            formData.append("data",JSON.stringify(obj));
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                Swal.fire("Guardado",objData.msg,"success");
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
        },
        getData:async function(){
            let codigo = new URLSearchParams(window.location.search).get('id');
            const formData = new FormData();
            formData.append("action","get");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.arrCuentas = objData.cuentas;
                this.arrCuentasCopy = objData.cuentas;
                this.arrConceptosCausa = objData.conceptos.filter(function(e){return e.tipo == "RE"});
                this.arrConceptosIngreso = objData.conceptos.filter(function(e){return e.tipo == "RI"});
                this.arrConceptosSgr = objData.conceptos.filter(function(e){return e.tipo == "SR"});
                this.arrClasificadores = objData.clasificadores;
                this.objCuentasClasificadores = {
                    1:{nombre:"CUIN",cuentas:objData.cuin},
                    2:{nombre:"Bienes transportables",cuentas:objData.bienes},
                    3:{nombre:"Servicios",cuentas:objData.servicios}
                };
            }else{
                let id = objData.consecutivo;
                window.location.href='teso-retencionesPagoEditar.php?id='+id;
            }
        },
        search:function(type=""){
            let search = "";
            if(type == "modal")search = this.txtSearch.toLowerCase();
            if(type == "modal_clasificador")search = this.txtSearchClasificador.toLowerCase();
            if(type == "cod_cuenta") search = this.objCuenta.codigo;
            if(type == "cod_clasificador") search = this.objClasificador.codigo;

            if(type=="modal"){
                this.arrCuentasCopy = [...this.arrCuentas.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultados = this.arrCuentasCopy.length;
            }else if(type=="modal_clasificador"){
                this.arrMostrarClasificadorasCopy = [...this.arrMostrarClasificadoras.filter(
                    e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search)
                )];
                this.txtResultadosClasificador = this.arrMostrarClasificadorasCopy.length;
            }else if(type == "cod_cuenta"){
                this.objCuenta = {};
                this.objCuenta = JSON.parse(JSON.stringify(this.arrCuentasCopy.filter(e=>e.codigo==search)[0]));
                const arrClasificador = this.arrClasificadores.filter(function(e){return e.cuenta == app.objCuenta.codigo});
                this.selectClasificadores(arrClasificador);
            }else if(type=="cod_clasificador"){
                this.objClasificador = {};
                this.objClasificador = JSON.parse(JSON.stringify(this.arrMostrarClasificadorasCopy.filter(e=>e.codigo==search)[0]));
            }
        },
        add:function(){
            if(app.objCuenta.codigo == "" || app.txtCompRetencion < 0){
                Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                return false;
            }
            if(app.isClasificador){
                if(app.objClasificador.codigo == ""){
                    Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                    return false;
                }
            }
            let nombreDestino = "Otros";
            if(this.selectCompDestino == "M"){
                nombreDestino = "Municipal";
            }else if(this.selectCompDestino == "N"){
                nombreDestino = "Nacional";
            }else if(this.selectCompDestino =="D"){
                nombreDestino = "Departamental";
            }
            if(app.arrDetalles.length>0){
                let flag = true;
                for (let i = 0; i < app.arrDetalles.length; i++) {
                    const element = app.arrDetalles[i];
                    if(app.isClasificador){
                        if(element.causacion.codigo == app.selectConceptoCausa
                            && element.ingreso.codigo == app.selectConceptoIngreso
                            && element.sgr.codigo == app.selectConceptoSgr && element.cuenta.codigo == app.objCuenta.codigo
                            && element.destino.tipo == app.selectCompDestino && element.cuenta_clasificadora.codigo == app.objClasificador.codigo){
                                flag = false;
                                break;
                            }
                    }else{
                        if(element.causacion.codigo == app.selectConceptoCausa && element.ingreso.codigo == app.selectConceptoIngreso
                            && element.sgr.codigo == app.selectConceptoSgr && element.cuenta.codigo == app.objCuenta.codigo
                            && element.destino.tipo == app.selectCompDestino || element.causacion.codigo == app.selectConceptoCausa
                            && element.ingreso.codigo == app.selectConceptoIngreso
                            && element.sgr.codigo == app.selectConceptoSgr && element.cuenta.codigo == app.objCuenta.codigo
                            && element.destino.tipo == app.selectCompDestino && app.isClasificador
                            && element.cuenta_clasificadora.codigo == app.objClasificador.codigo
                        ){
                            flag = false;
                            break;
                        }
                    }
                }
                if(flag){
                    this.arrDetalles.push(
                        {
                            causacion:app.selectConceptoCausa != "" ? app.arrConceptosCausa.filter(function(e){return e.codigo == app.selectConceptoCausa})[0]:{codigo:"",nombre:"",tipo:""},
                            ingreso:app.selectConceptoIngreso != "" ? app.arrConceptosIngreso.filter(function(e){return e.codigo == app.selectConceptoIngreso})[0]:{codigo:"",nombre:"",tipo:""},
                            sgr:app.selectConceptoSgr != "" ? app.arrConceptosSgr.filter(function(e){return e.codigo == app.selectConceptoSgr})[0]:{codigo:"",nombre:"",tipo:""},
                            cuenta:app.objCuenta,
                            cuenta_clasificadora:app.objClasificador,
                            destino:{
                                tipo:app.selectCompDestino,
                                nombre: nombreDestino
                            },
                            porcentaje:app.txtCompRetencion
                        }
                    );
                }else{
                    Swal.fire("Atención!","Este detalle ya fue agregado, debe tener al menos un dato distinto.","warning");
                    return false;
                }
            }else{
                this.arrDetalles.push(
                    {
                        causacion:app.selectConceptoCausa != "" ? app.arrConceptosCausa.filter(function(e){return e.codigo == app.selectConceptoCausa})[0]:{codigo:"",nombre:"",tipo:""},
                        ingreso:app.selectConceptoIngreso != "" ? app.arrConceptosIngreso.filter(function(e){return e.codigo == app.selectConceptoIngreso})[0]:{codigo:"",nombre:"",tipo:""},
                        sgr:app.selectConceptoSgr != "" ? app.arrConceptosSgr.filter(function(e){return e.codigo == app.selectConceptoSgr})[0]:{codigo:"",nombre:"",tipo:""},
                        cuenta:app.objCuenta,
                        cuenta_clasificadora:app.objClasificador,
                        destino:{
                            tipo:app.selectCompDestino,
                            nombre: nombreDestino
                        },
                        porcentaje:app.txtCompRetencion
                    }
                );
            }
        },
        del:function(index){
            this.arrDetalles.splice(index,1);
        },
        selectItem:function({...item},type=""){
            if(type ==""){
                this.objCuenta = item;
                this.isModal = false;
                const arrClasificador = this.arrClasificadores.filter(function(e){return e.cuenta == app.objCuenta.codigo});
                this.selectClasificadores(arrClasificador);
            }else if(type=="clasificador"){
                this.objClasificador = item;
                this.isModalClasificador = false;
            }
        },
        selectClasificadores:function(arrClasificador){
            this.isClasificador = false;
            if(arrClasificador.length > 0){
                const clasificador = arrClasificador[0].clasificadores;
                this.isClasificador = true;
                const objCuentaClasificador = this.objCuentasClasificadores[clasificador];
                this.txtCuentaClasificadora = objCuentaClasificador.nombre;
                this.txtTituloModal = objCuentaClasificador.nombre;
                this.arrMostrarClasificadoras = objCuentaClasificador.cuentas;
                this.arrMostrarClasificadorasCopy = objCuentaClasificador.cuentas;
                this.txtResultadosClasificador = this.arrMostrarClasificadorasCopy.length;
                this.objClasificador={"nombre":"","codigo":""};
            }
        },
        changeTipo:function(){
            this.arrDetalles = [];
        }
    },
})
