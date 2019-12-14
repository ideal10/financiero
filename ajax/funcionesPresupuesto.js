/**
 * Función para guardar los datos desde archivo excel y cargados en la tabla.
 * Se realiza validación si existe la fecha.
 * Se realiza validación si existe información en el parámetro cuentas.
 * Se utiliza librería SweetAlert de confirmación.
 * Se envía información a través de Ajax método post a la función PHP y este a su vez al controlador.
 */
function guardarImportaCuentas() {
    if ($('#fc_1198971545').val() == "" || $('#fc_1198971545').val() == undefined)
        swal("IDEAL 10", "Falta seleccionar fecha", "error", "ffff");
    else if (!validateValues($('input[name="cuenta[]"]')))
        swal("IDEAL 10", "Falta cargar información", "error", "ffff");
    else {
		var arrayData = {};
		arrayData['proceso'] = 'PPTOCUENTAS_GUARDAR';
        arrayData['entidad'] = ($('#entidades').val() == 1)? 'interna':($('#entidades').val() == 2)?'externa': '';
        arrayData['fecha'] = $('#fc_1198971545').val();
        arrayData['cuenta'] = inputsValues($('input[name="cuenta[]"]'));
        arrayData['nombre'] = inputsValues($('input[name="nombre[]"]'));
		arrayData['tipo'] = inputsValues($('input[name="tipo[]"]'));
		arrayData['regalias'] = inputsValues($('input[name="regalias[]"]'));
        arrayData['clasificacion'] = inputsValues($('input[name="clasificacion[]"]'));
        arrayData['causacion'] = inputsValues($('input[name="causacion[]"]'));
        arrayData['fuente'] = inputsValues($('input[name="fuente[]"]'));
		arrayData['posicion'] = inputsValues($('input[name="posicion[]"]'));

		swal({ title: "¿Estas Seguro de Guardar?",
    		text: "Se importara un nuevo plan de cuentas!",
    		type: "warning",
    		showCancelButton: true,
			confirmButtonText: 'Si, Estoy Seguro!',
			cancelButtonText: "No, Cancelar!",
			closeOnCancel: true },
			function(isConfirm){
				if (isConfirm)
				$.ajax({
					data: arrayData,
					type: 'POST',
					url: 'FunctionsAux/presu-funciones10.php',
					success: function (response) {
						if (response == 0)
							swal({
								title: "IDEAL10",
								text: "Transacción exitosa, importación de cuentas completada.",
								type: "success"
							}, function (isConfirm) {
									location.reload();
							});
						else if (response == 1)
							swal({
								title: "IDEAL10",
								text: "Transacción exitosa, se encontraron cuentas ya importadas.",
								type: "warning"
							}, function (isConfirm) {
									location.reload();
							});
						else{
							console.log(response);
							swal("IDEAL10","No se pudo realizar la importación, comuníquese a soporte.", "error","ffff");
						}
					}
				});
			}
		);
	}
}

/**
 * Función para obtener la propiedad value de un elemento Input HTML.
 * Retorna un array con los valores
 * @param {HTMLInputElement} elements
 * @return {Array}
 */
function inputsValues(elements) {
    var data = [];
    for (let i = 0; i < elements.length; i++)
        data[i] = elements[i].value;
    return data;
}

/**
 * Función para validar la existencia de valores en los elementos Input HTML.
 * Retorna un boolean falso si existe un valor no valido.
 * @param {HTMLInputElement} elements
 * @return {boolean}
 */

function validateValues(elements) {
	if(elements.length == 0 || elements ==  null || elements == undefined) return false;
    var filtered = elements.filter(function(i) {
		var reg = /\s/;
		return !reg.test(elements[i].value) && elements[i].value != null &&
		elements[i].value != undefined && elements[i].value != "" ? elements[i] : null;
	});
    return elements.length == filtered.length ? true : false;
}

function buscarAcuerdos(numeroAcuerdo, tipoActo){
	if (numeroAcuerdo != '' && numeroAcuerdo != null) {
		var arrayData = {};
		arrayData['proceso'] = 'PPTOACUERDOS_BUSCAR';
		arrayData['numero'] = numeroAcuerdo;
		arrayData['tipo_acto_adm'] = tipoActo;
		arrayData['vigencia'] = new Date().getFullYear();
		$.ajax({
			data: arrayData,
			type: 'POST',
			url: 'FunctionsAux/presu-funciones10.php',
			success: function (response) {
				arrayResult = JSON.parse(response);
				if (arrayResult.length > 0)
					swal("IDEAL10","Acto administrativo ya existente.","warning","Excelente");
			}
		});
	}
}

function guardarAcuerdos() {
	if ($('#fc_1198971545').val() == "" || $('#fc_1198971545').val() == null)
		swal("IDEAL 10", "Falta seleccionar fecha.", "error", "ffff");
	else if ($('#numero').val() == "" || $('#numero').val() == null || $('#acuerdo').val() == "" || $('#acuerdo').val() == null)
		swal("IDEAL 10", "Falta información del acuerdo.", "error", "ffff");
	else {
		var arrayData = {};
		arrayData['proceso'] = 'PPTOACUERDOS_GUARDAR';
		arrayData['tipo_acto_adm'] = $('#tipo_acto_adm').val();
		arrayData['consecutivo'] = $('#numero').val();
		arrayData['acuerdo'] = $('#acuerdo').val();
		arrayData['fecha'] = $('#fc_1198971545').val();
		arrayData['estado'] = 'S';
		arrayData['tipo'] = $('#tipo_acuerdo').val();

		if ($('#tipo_acuerdo').val() == 'I') {
			arrayData['valor_inicial'] = $('#valor_inicial').val();
			arrayData['valor_adicion'] = 0;
			arrayData['valor_reduccion'] = 0;
			arrayData['valor_traslado'] = 0;
		} else {
			arrayData['valor_inicial'] = 0;
			arrayData['valor_adicion'] = $('#valor_adicion').val();
			arrayData['valor_reduccion'] = $('#valor_reduccion').val();
			arrayData['valor_traslado'] = $('#valor_traslado').val();
		}

		swal({ title: "¿Estas Seguro de Guardar?",
    		text: "Se importara un nuevo plan de cuentas!",
    		type: "warning",
    		showCancelButton: true,
			confirmButtonText: 'Si, Estoy Seguro!',
			cancelButtonText: "No, Cancelar!",
			closeOnCancel: true },
			function (isConfirm) {
				if (isConfirm)
				$.ajax({
					data: arrayData,
					type: 'POST',
					url: 'FunctionsAux/presu-funciones10.php',
					success: function (response) {
						if(response == 0)
						swal({
							title: "IDEAL10",
							text: "Transacción exitosa, importación de cuentas completada.",
							type: "success"
						}, function (isConfirm) {
								location.reload();
						});
						else
							swal("IDEAL10","No se pudo realizar la importación, comuníquese a soporte.", "error","ffff");
					}
				});
			}
		);
	}
}
