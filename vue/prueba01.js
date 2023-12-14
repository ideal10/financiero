var url = 'http://localhost:8000/';
var urlClientes = url + 'clientes';
new Vue({
  el: '#create_factura',
  created: function(){
    this.getClientes();
  },
  data: {
    clientes: [],
    cli: [{nit: ''}],
    cnit: ''
  },
  methods:
  {
    getClientes(){
      axios.get(urlClientes).then(response => {
        this.clientes = response.data
      });
    },
    verCliente(index){
      this.cnit = this.clientes[index].nombre;
      return this.cnit
    }
  }
})