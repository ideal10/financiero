const URL ='gestion_humana/nomina/controllers/NominaDescuentosController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intPageVal: "",
            txtConsecutivo:0,
            txtNombre:"",
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            arrConsecutivos:[],
            arrVariablesPago:[],
            arrVariablesRet:[],
            arrVariablesSsf:[],
            selectTipoPago:"",
            selectModoPago:"CSF",
            selectRetencion:"",
            selectSsf:"",
            txtEstado:"",
            txtValor:"",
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
            console.log(this.txtValor);
            const [integerPart, decimalPart] = this.txtValor.split(".");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");

            return this.txtValor
            ? "$ "+this.txtValor.replace(/\B(?=(\d{3})+(?!\d))/g, ".")
            : "";
        }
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
            this.selectTipoPago = this.arrVariablesPago[0].codigo;
            this.selectRetencion = this.arrVariablesRet[0].codigo;
            this.selectSsf = this.arrVariablesSsf[0].codigo;
        },
        getEdit:async function(){
            const codigo = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.txtConsecutivo = objData.data.id;
                this.txtNombre = objData.data.nombre;
                this.arrConsecutivos = objData.consecutivos;
                this.selectOrden = objData.data.orden;
                this.txtEstado = objData.data.estado;
            }else{
                window.location.href='mipg-caracterizacion-funciones-editar?id='+objData.consecutivo;
            }
        },
        getSearch:async function(){
            const formData = new FormData();
            formData.append("action","search");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrSearch = objData;
            this.arrSearchCopy = objData;
            this.txtResultados = this.arrSearchCopy.length;
        },
        save:async function(){
            if(this.txtNombre==""){
                Swal.fire("Atención!","El campo no puede estar vacio.","warning");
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
                    formData.append("nombre",app.txtNombre);
                    formData.append("orden",app.selectOrden);
                    formData.append("consecutivo",app.txtConsecutivo);
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='mipg-caracterizacion-funciones-editar?id='+objData.id;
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
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrSearchCopy = [...this.arrSearch.filter(e=>e.id.toLowerCase().includes(search) || e.motivo.toLowerCase().includes(search))];
            this.txtResultados = this.arrSearchCopy.length;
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
                        let index = app.arrSearch.findIndex(e => e.id == item.id);
                        app.arrSearch[index].estado = item.estado =='S' ? 'N' : 'S';
                        app.arrSearch[index].is_status = app.arrSearch[index].estado =='S' ? 1 : 0;
                        app.search();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.search();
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
           window.location.href='mipg-caracterizacion-funciones-editar?id='+id;
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        setValue:function(event){
            const input = event.target.value;
            const numericValue = input.replace(/[^0-9]/g, "");
            this.txtValor = numericValue;
        },
    },
})
