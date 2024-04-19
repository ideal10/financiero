const URL ='tesoreria/notas_bancarias/editar/teso-notasEditar.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isModalFuente:false,
            arrConceptos:[],
            arrModalCuentas:[],
            arrModalFuentes:[],
            objCuenta:{"codigo":"","nombre":""},
            objFuente:{"codigo":"","nombre":""},
            selectNota:"I",
            selectConcepto:"",
            selectEstado:"S",
            txtNombre:"",
            txtSearch:"",
            txtSearchFuente:"",
            txtResults: 0,
            txtResultsTerceros:0,
            txtConsecutivo:0,
            txtResultsModalCuentas:0,
            txtResultsModalFuentes:0,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {

        getData: async function(){
            let codigo = new URLSearchParams(window.location.search).get('id');
            const formData = new FormData();
            formData.append("action","get");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST", body:formData});
            const objData = await response.json();
            console.log(objData);
            if(objData.status){
                let data = objData.data;
                let nota = data.nota;
                this.arrConceptos = data.conceptos;
                this.arrModalCuentas = data.modal_cuentas.data;
                this.arrModalFuentes = data.modal_fuentes.data;
                this.txtResultsModalCuentas = data.modal_cuentas.results;
                this.txtResultsModalFuentes = data.modal_fuentes.results;
                this.txtConsecutivo = data.consecutivo;
                this.txtNombre = nota.nombre;
                this.selectEstado = nota.estado;
                this.selectNota = nota.tipo;
                this.selectConcepto = nota.detalle.concepto;
                if(nota.tipo == "I"){
                    if(nota.detalle.fuente != null)this.objFuente = nota.detalle.fuente;
                    if(nota.detalle.cuenta != null)this.objCuenta = nota.detalle.cuenta;
                }
            }else{
                window.location.href="teso-notasBancariasBuscar.php";
            }

        },
        search: async function(option=""){
            let search ="";
            if(option=="modal_cuenta")search = this.txtSearch;
            if(option=="modal_fuente")search = this.txtSearchFuente;
            if(option=="codigo_cuenta")search= this.objCuenta.codigo;
            if(option=="codigo_fuente")search= this.objFuente.codigo;

            const formData = new FormData();
            formData.append("action","search");
            formData.append("option",option);
            formData.append("search",search);
            this.isLoading=true;

            const response = await fetch(URL,{method:"POST", body:formData});
            const objData = await response.json();
            if(option =="modal_cuenta"){
                this.arrModalCuentas = objData.modal_cuentas.data;
                this.txtResultsModalCuentas = objData.modal_cuentas.results;
            }else if(option =="modal_fuente"){
                this.arrModalFuentes = objData.modal_fuentes.data;
                this.txtResultsModalFuentes = objData.modal_fuentes.results;
            }else if(option == "codigo_cuenta"){
                this.objCuenta = objData.modal_cuentas.data[0];
            }else if(option == "codigo_fuente"){
                this.objFuente = objData.modal_fuentes.data[0];
            }
            this.isLoading=false;
        },
        save:async function(){
            if(this.selectNota == 'I'){
                if(this.txtNombre == "" || this.objCuenta.codigo =="" || this.objFuente.codigo =="" || this.selectConcepto ==""){
                    Swal.fire("Error","Todos los campos con (*) Son obligatorios","error");
                    return false;
                }
            }else{
                if(this.txtNombre == "" || this.selectConcepto ==""){
                    Swal.fire("Error","Todos los campos con (*) Son obligatorios","error");
                    return false;
                }
            }
            let data = {
                cabecera:{
                    codigo:this.txtConsecutivo,
                    nombre:this.txtNombre,
                    tipo:this.selectNota,
                    estado:this.selectEstado
                },
                detalle:{
                    cuenta:this.objCuenta.codigo,
                    fuente:this.objFuente.codigo,
                    concepto:this.selectConcepto
                }
            }
            let formData = new FormData();
            formData.append("action","save");
            formData.append("data",JSON.stringify(data));
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                Swal.fire("Guardado",objData.msg,"success");
                setTimeout(function(){
                    window.location.reload();
                },3000);
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
        },
        selectItemModal: async function(item,type){
            if(type == "cuenta"){
                this.objCuenta = item;
                this.isModal = false;
            }else if(type =="fuente"){
                this.objFuente = item;
                this.isModalFuente = false;
            }
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        validInteger:function(valor){
            valor = new String(valor);
            if(valor.includes(".") || valor.includes(",")){
                Swal.fire("Error","La cantidad debe ser un número entero.","error");
            }
        },
    },
    computed:{

    }
})
