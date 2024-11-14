const URL ='contabilidad_vue/reportes/controllers/BalanceController.php';
const URLEXPORT = 'contabilidad_vue/reportes/controllers/BalanceExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            txtSearch:"",
            txtResultados:0,
            txtFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            txtFechaFinal:new Date().toISOString().split("T")[0],
            objCuentaInicial:{codigo:"",nombre:""},
            objCuentaFinal:{codigo:"",nombre:""},
            arrCuentas:[],
            arrCentros:[],
            arrCentrosExterno:[],
            arrNiveles:[],
            arrCuentasCopy:[],
            arrData:{
                saldo:0,
                debito:0,
                credito:0,
                saldo_final:0
            },
            selectNivel:1,
            selectCentro:-1,
            typeCuenta:1,
            checkAgregado:false,
            checkCierre:false,
            checkExterno:false,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            console.log(objData);
            this.arrCuentas = objData.cuentas;
            this.arrCuentasCopy = objData.cuentas;
            this.arrNiveles = objData.niveles;
            this.arrCentros = objData.centros;
            this.arrCentrosExterno = objData.centros_externo;
            this.txtResultados = objData.cuentas.length;
            this.selectNivel = this.arrNiveles[0].id_nivel;
            //this.selectCentro = this.arrCentros[0].codigo;
        },
        search: function(type=""){
            let search = "";
            if(type == "modal")search = this.txtSearch.toLowerCase();
            if(type == "cod_cuenta") search = this.typeCuenta == 1 ? this.objCuentaInicial.codigo : this.objCuentaFinal.codigo;

            if(type=="modal"){
                this.arrCuentasCopy = [...this.arrCuentas.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultados = this.arrCuentasCopy.length;
            }else if(type == "cod_cuenta"){
                const data = [...this.arrCuentas.filter(e=>e.codigo == search)];
                const cuenta = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
                if(this.typeCuenta == 1){
                    this.objCuentaInicial = cuenta;
                }else{
                    this.objCuentaFinal = cuenta;
                }
            }
        },
        save:async function(){
            if(this.objCuenta.codigo == ""){
                Swal.fire("Atención!","debe seleccionar la cuenta a conciliar.","warning");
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
                    formData.append("fecha_inicial",app.txtFechaInicial);
                    formData.append("fecha_final",app.txtFechaFinal);
                    formData.append("extracto_calculado",app.txtSaldoExtractoCalculo);
                    formData.append("extracto_banco",app.txtSaldoExtracto);
                    formData.append("diferencia",app.txtDiferencia);
                    formData.append("cuenta",app.objCuenta.codigo);
                    formData.append("data",JSON.stringify(app.arrData));
                    app.isLoading = true;
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        let arrFecha = app.txtFechaFinal.split("-");
                        const arrData = [...app.arrData];
                        arrData.forEach(function(e){
                            if(e.is_checked){
                                e.periodo_format = arrFecha[2]+"/"+arrFecha[1]+"/"+arrFecha[0];
                            }else{
                                e.periodo_format = "";
                            }
                        });
                        app.arrData = arrData;
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        exportData:function(type=1){
            if(this.objCuenta.codigo == ""){
                Swal.fire("Atención!","debe seleccionar la cuenta a conciliar.","warning");
                return false;
            }
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=URLEXPORT;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action",type == 1 ? "pdf" : "excel");
            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("data",JSON.stringify(this.arrData));
            addField("extracto_calculado",this.txtSaldoExtractoCalculo);
            addField("extracto_banco",this.txtSaldoExtracto);
            addField("diferencia",this.txtDiferencia);
            addField("cuenta",this.objCuenta.codigo);
            addField("nombre",this.objCuenta.nombre);
            addField("saldo_inicial",this.txtSaldoInicial);
            addField("saldo_final",this.txtSaldoFinal);
            addField("credito_conciliado",this.txtCreditoConciliado);
            addField("credito_noconciliado",this.txtCreditoNoConciliado);
            addField("debito_conciliado",this.txtDebitoConciliado);
            addField("debito_noconciliado",this.txtDebitoNoConciliado);
            addField("type",app.isExport);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        generate:async function(){
            const dataCentros = document.querySelector("#selectMultiple1").getAttribute("data-values") != null ? document.querySelector("#selectMultiple1").getAttribute("data-values") :"";
            const formData = new FormData();
            formData.append("action","gen");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("cuenta_inicial",this.objCuentaInicial.codigo);
            formData.append("cuenta_final",this.objCuentaInicial.codigo);
            formData.append("is_agregado",this.checkAgregado? 1 : 0);
            formData.append("is_cierre",this.checkCierre ? 1 : 0);
            formData.append("is_externo",this.checkExterno ? 1 : 0);
            formData.append("nivel",JSON.stringify(this.arrNiveles.filter(function(e){return e.posiciones == app.selectNivel})[0]));
            formData.append("centro",this.selectCentro);
            formData.append("data_centros",this.checkExterno  || this.checkAgregado  ? "" : dataCentros);
            //this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            //this.isLoading = false;
        },
        selectItem:function({...item}){
            if(this.typeCuenta == 1){
                this.objCuentaInicial = item;
            }else{
                this.objCuentaFinal = item;
            }
            this.isModal = false;
        },
        changeChecks:function(type){
            if(type==1){
                if(this.checkAgregado){
                    this.checkExterno = false;
                }
            }else if(type==2){
                if(this.checkExterno){
                    this.checkAgregado = false;
                }
            }
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
