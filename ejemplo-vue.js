
const URL = './ejemplo-vue-back.php';



const app = Vue.createApp({
    
    data() {
        return {
            ordenPresu: 1,
            loading: false,
            rubrosInicial: [],
            rubrosAd: [],
            rubrosJoin: [],
            rubrosTrasladosCred: [],
            accounts: []
        }
    },

    mounted() {
        this.cargarParametros();
		this.loading = false;
	},

    computed: {
      
    },

    methods: {
        
        getParametros(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        async cargarParametros() {

            this.loading = true;
            
            await axios.post(URL)
            .then((response) => {
                /* if(response.data.rubrosInicial != null) */
                this.rubrosInicial = response.data.rubrosInicial;
                this.rubrosAd = response.data.rubrosAd;
                this.rubrosTrasladosCred = response.data.rubrosTrasladosCred;
                this.accounts = response.data.accounts;

            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                this.orderAccounts();
            });


        },

        orderAccounts(){

            //concatenar y filtrar los rubros que se utilizaron en el presupuesto inicial, adicion y traslados cred.
            const rubros = this.rubrosInicial.concat(this.rubrosAd, this.rubrosTrasladosCred);
            const dataArr = new Set(rubros);
            this.rubrosJoin = [...dataArr];

            const filterAccounts = this.accounts.map((element) => {
                let largeAccount = element[0].length;
                let a = (this.rubrosJoin.find((e) => e[0].substring(0, largeAccount) == element[0]));
                return a != undefined ? element : ''
            });

            const shortenAccount = filterAccounts.filter((element) => element != '');

            const completeAccounts = this.rubrosJoin.concat(shortenAccount);

            console.log(completeAccounts.sort());

        },

        //metodos par aeste archivo


        guardarOrdenPresu(){

            Swal.fire({
                title: 'Esta seguro de guardar?',
                text: "Guardar orden presupuestal en la base de datos, confirmar campos!",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Si, guardar!'
            }).then((result) => {
                if (result.isConfirmed) {
                    var formData = new FormData();

                    formData.append("orden", this.ordenPresu);
                
                    axios.post(URL + '?action=guardarOrdenPresu', formData)
                    .then((response) => {
                        
                        if(response.data.insertaBien){
                            Swal.fire({
                                position: 'top-end',
                                icon: 'success',
                                title: 'El orden presupuestal se guard&oacute; con Exito',
                                showConfirmButton: false,
                                timer: 1500
                            }).then((response) => {
                                    this.redireccionar();
                                });
                        }else{
                        
                            Swal.fire(
                                'Error!',
                                'No se pudo guardar.',
                                'error'
                            );
                        }
                        
                    });
                    
                }
            });
            
        },

        redireccionar(){
            location.href ="ccp-ordenpresupuestal.php";
        },

        toFormData(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    }
})

app.mount('#myapp')