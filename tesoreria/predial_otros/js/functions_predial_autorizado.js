const URL ='tesoreria/predial_otros/controllers/PredialAutorizadoController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            txtSearch:"",
            txtCodigo:"",
            txtCodigoFactura:"",
            txtResultados:0,
            objEstado:{codigo:""},
            arrEstados:[],
            arrEstadosCopy:[],

        }
    },
    mounted() {

    },
    methods: {
        save:async function(){
            if(app.txtCodigo == ""){
                Swal.fire("Atención!","Debe digitar el número del estado de cuenta.","warning");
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
                    formData.append("codigo",app.txtCodigo);
                    //app.isLoading = true;
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    //app.isLoading = false;
                    if(objData.status){
                        app.txtCodigoFactura = "Factura No. "+objData.id +" generado para el estado de cuenta No."+app.txtCodigo;
                        app.txtCodigo = "";
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
