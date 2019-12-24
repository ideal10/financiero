function buscarTerceroActivo(...args) {
	var argument = args[0];
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'ACTIACTIVOSFISICOS_BUSCARACTIVO';
	arrayData['numero'] = argument['id'];
	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/acti-funciones.php',
		success: function (response) {
			try {
				callback(response);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
			}
		}
	});
}

function buscarHistorialActivo(...args) {
	var argument = args[0];
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'ACTIACTIVOSFISICOS_HISTORIALTRASLADO';
	arrayData['activo'] = argument['id'];
	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/acti-funciones.php',
		success: function (response) {
			try {
				callback(response);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
			}
		}
	});

}

function guardarTraslado(...args) {
	if ($('#fc_1198971545').val() == "" || $('#fc_1198971545').val() == null)
		swal("IDEAL 10", "Falta seleccionar fecha.", "error");
	else if (($('#num_act').val() == "" || $('#num_act').val() == null) ||
		($('#tercero').val() == "" || $('#tercero').val() == null) ||
		($('#estado_act').val() == "" || $('#estado_act').val() == null) ||
		($('#motivo_act').val() == "" || $('#motivo_act').val() == null))
		swal("IDEAL 10", "Falta información del traslado.", "error");
	else {
		var arrayData = {};
		arrayData['proceso'] = 'ACTIACTIVOSFISICOS_GUARDARTRASLADO';
		arrayData['fecha'] = $('#fc_1198971545').val();
		arrayData['activo'] = $('#num_act').val();
		arrayData['elaborado'] = $('#codusu').val();
		arrayData['origen'] = $('#resp_act').val();
		arrayData['destino'] = $('#tercero').val();
		arrayData['estado'] = $('#estado_act').val();
		arrayData['motivo'] = $('#motivo_act').val();

		swal({ title: "¿Estas Seguro de Guardar?",
    		text: "Se trasladara el activo!",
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
					url: 'FunctionsAux/acti-funciones.php',
					success: function (response) {
						if(response == 0)
							swal({
								title: "IDEAL10",
								text: "Transacción exitosa, importación de cuentas completada.",
								type: "success"
							}, function (isConfirm) {
									location.reload();
							});
						else {
							console.log(response);
							swal("IDEAL10","No se pudo realizar la importación, comuníquese a soporte.", "error","ffff");
						}
					}
				});
			}
		);
	}
}
