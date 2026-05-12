const URL = 'servicios_publicos/recaudoArchivoPlano/serv-pagoArchivoPlano.php';
import { filtroEnArrayDeObjetos } from './../../funciones.js';

function mostrarConfirmacion(titulo, accion) {
    return Swal.fire({
        title: `¿Estás segur@ de ${titulo}?`,
        text: "",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: `Sí, ${accion}`,
        cancelButtonText: "No, cancelar"
    });
}

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        detalle: [],
        content: [],
        fechaRecaudo: '',
        fechaArchivo: '',
        numeroBanco: '',
        codigoBarras: '',
        codBarrasBase: '',
        pagos: [],
        cantPagos: 0,
        valorTotalPagos: 0,
        datos: [],
        vigencia: '',
    },

    mounted: function(){

        this.datosIniciales();
    },

    methods: 
    {
        //Desglosar array
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        datosIniciales: async function() {
            
            await axios.post(URL+'?action=datosIniciales')
            .then((response) => {
                this.numeroBanco = response.data.data_banco.cuenta;
                this.codBarrasBase = response.data.data_banco.codigo;
            });
        },

        readFile: async function() {
            this.file = this.$refs.doc.files[0];

            const reader = new FileReader();

            if (this.file.name.includes(".rec")) {
                reader.onload = (res) => {
                    this.content = res.target.result;
                };
                reader.onerror = (err) => console.log(err);
                reader.readAsText(this.file);
            } 
            else {
                this.content = "check the console for file output";
                reader.onload = (res) => {
                    console.log(res.target.result);
                };

                reader.onerror = (err) => console.log(err);
                reader.readAsText(this.file);
            }
        },

        async mostrar() {
            this.loading = true;
            this.datos = [];
            this.pagos = [];
            
            const archivo = this.content.split(/\r\n|\r|\n/);
            
            for (let i = 0; i < archivo.length; i++) {
                let arrayRecaudo = archivo[i].split(",");
                let fechaRecaudo = arrayRecaudo[0]?.trim();

                if (fechaRecaudo) {
                    // Validar que tengamos suficientes campos
                    if (arrayRecaudo.length < 7) {
                        console.warn(`Fila ${i}: faltan campos requeridos`);
                        continue;
                    }

                    try {
                        let dia = fechaRecaudo.substring(0, 2);
                        let mes = fechaRecaudo.substring(2, 4);
                        let anio = fechaRecaudo.substring(4, 8);
                        let fechaFormateada = `${anio}-${mes}-${dia}`;
                        
                        let numeroFactura = String(Number(arrayRecaudo[4]));
                        let valorFactura = arrayRecaudo[6];

                        this.datos.push({
                            fecha_recaudo: fechaFormateada,
                            numero_factura: numeroFactura,
                            valor_factura: valorFactura,
                            codigo_usuario: '',
                            cliente_id: '',
                            documento: '',
                            nombre: '',
                            estado_pago: '',
                        });
                    } catch (error) {
                        console.error(`Error procesando fila ${i}:`, error);
                    }
                }
            }

            const response = await axios.post(URL + '?action=buscaDatos', {
                listado_recaudos: this.datos
            });
            const objData = await response.data;
            this.datos = objData.datos;
            this.loading = false;
        },

        async guardar() {

            if (this.datos.length > 0) {
                const result = await mostrarConfirmacion("guardar", "guardar");

                if (result) {
                    this.loading = true;
                    const response = await axios.post(URL + '?action=guardar', {
                        listado_recaudos: this.datos,
                        cuenta_bancaria: this.numeroBanco.replace(/-/g, "")
                    });
                    const objData = await response.data;

                    if (objData.data.status) {
                        Swal.fire("Guardado", objData.data.msg, "success");
                    } else {
                        Swal.fire("Error", "Error al guardar archivo plano", "error");
                    }

                    this.loading = false;
                }
            }
            else {
               Swal.fire("Error", "Ingrese un archivo plano", "error");
            }
        }
    }
});