const URL ='gestion_humana/contratos/controllers/ContratoNovedadController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContrato:false,
            intPageVal: "",
            txtConsecutivo:0,
            txtSearch:"",
            txtSearchContrato:"",
            txtResultadosContratos:0,
            txtResultados:0,
            arrConsecutivos:[],
            arrSearch:[],
            arrSearchCopy:[],
            arrMotivos:[],
            arrContratos:[],
            arrContratosCopy:[],
            selectRetiro:0,
            selectNovedad:0,
            objContrato:{id:""},
            pdfRetiro:"",
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 1){
            this.getData();
        }else if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }
    },
    methods: {
        getData:async function(){
            let formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrMotivos = objData.motivos;
            this.arrContratos = objData.contratos;
            this.arrContratosCopy = objData.contratos;
            this.txtResultadosContratos = objData.contratos.length;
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
                this.txtMotivo = objData.data.motivo;
                this.arrConsecutivos = objData.consecutivos
            }else{
                window.location.href='hum-contrato-editar?id='+objData.consecutivo;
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
            if(this.selectNovedad == 0){
                Swal.fire("Atención!","Debe seleccionar el tipo de novedad.","warning");
                return false;
            }
            if(this.objContrato.id == ""){
                Swal.fire("Atención!","Debe seleccionar el contrato.","warning");
                return false;
            }
            if(this.selectNovedad == 2){
                if(this.selectRetiro==0){
                    Swal.fire("Atención!","Debe seleccionar el motivo de retiro.","warning");
                    return false;
                }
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
                    formData.append("motivo",app.selectRetiro);
                    formData.append("novedad",app.selectNovedad);
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("soporte",app.pdfRetiro);
                    formData.append("contrato",JSON.stringify(app.objContrato));
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        /*if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='hum-contrato-motivos-editar?id='+objData.id;
                            },1500);
                        }else{
                            app.getEdit();
                        }*/
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        selectItem:function ({...data},type=""){
            if(type =="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else if(type =="cargo"){
                this.objCargo = data;
                this.isModalCargo = false;
            }else if(type =="contrato"){
                this.objContrato = data;
                this.isModalContrato = false;
            }
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_tercero")search = this.txtSearchTercero.toLowerCase();
            if(type == "modal_cargo")search = this.txtSearchCargo.toLowerCase();
            if(type == "modal_contrato")search = this.txtSearchContrato.toLowerCase();
            if(type=="cod_tercero")search = this.objTercero.codigo;
            if(type=="cod_contrato")search = this.objContrato.id;
            if(type=="search")search = this.txtSearch;

            if(type=="modal_tercero"){
                this.arrTercerosCopy = [...this.arrTerceros.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosTerceros = this.arrTercerosCopy.length;
            }else if(type=="modal_cargo"){
                this.arrCargosCopy = [...this.arrCargos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosCargos = this.arrCargosCopy.length;
            }else if(type=="modal_contrato"){
                this.arrContratosCopy = [...this.arrContratos.filter(e=>e.id.toLowerCase().includes(search) || e.nombre_tercero.toLowerCase().includes(search))];
                this.txtResultadosContratos = this.arrContratosCopy.length;
            }else if(type=="cod_tercero"){
                const data = [...this.arrTerceros.filter(e=>e.codigo == search)];
                this.objTercero = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
            }else if(type=="cod_contrato"){
                const data = [...this.arrContratos.filter(e=>e.id == search)];
                this.objContrato = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {id:""};
            }else if(type=="search"){
                this.arrSearchCopy = [...this.arrSearch.filter(e=>e.id.toLowerCase().includes(search) || e.nombre_tercero.toLowerCase().includes(search)
                || e.nombre_cargo.toLowerCase().includes(search) || e.tipo.toLowerCase().includes(search) || e.nombre_periodo.toLowerCase().includes(search)
                || e.tercero.toLowerCase().includes(search))];
                this.txtResultados = this.arrSearchCopy.length;
            }
        },
        uploadFile:function(element,type){
            if(type=="retiro"){
                this.pdfRetiro = element.event.target.files[0];
            }
        },
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href='hum-contrato-motivos-editar?id='+id;
        },
    },
})
