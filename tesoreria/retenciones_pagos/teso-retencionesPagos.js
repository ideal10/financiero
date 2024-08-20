const URL ='tesoreria/retenciones_pagos/ControllerRetenciones.php';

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
            arrData:[],
            arrDataCopy:[],
            objCuentasClasificadores:{},
            intPageVal: 0,
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getData();
        }else if(this.intPageVal == 2){
            this.getSearchData();
        }else if(this.intPageVal == 3){
            this.getEdit();
        }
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
        getEdit:async function(){

        },
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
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
        },
        getSearchData: async function(){
            const formData = new FormData();
            formData.append("action","all");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            this.arrDataCopy = objData;
            this.txtResults = this.arrData.length;
            this.isLoading = false;
        },
        searchData:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrDataCopy = [...this.arrData.filter(e=>e.nombre.toLowerCase().includes(search)
            || e.codigo.toLowerCase().includes(search))];
            this.txtResults = this.arrDataCopy.length;
        },
        editItem:function(id){
            window.location.href='teso-retencionesPagoEditar.php?id='+id;
        },
        changeStatus:function(item){
            const vueThis = this;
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
                    formData.append("id",item.codigo);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        let index = vueThis.arrData.findIndex(e => e.codigo == item.codigo);
                        vueThis.arrData[index].estado = item.estado =='S' ? 'N' : 'S';
                        vueThis.arrData[index].is_status = vueThis.arrData[index].estado =='S' ? 1 : 0;
                        vueThis.searchData();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueThis.searchData();
                }
            });

        },
    },
})
