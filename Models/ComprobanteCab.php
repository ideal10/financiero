<?php
	/**
	 * Modelo de Tabla comprobante_cab
	 * Almacena datos de la relacion con la cabecera de los comprobantes
	 */
	/* require(VENDOR_PATH.'autoload.php');
	use Illuminate\Database\Eloquent\Model; */

	class ComprobanteCab{
		/* protected $table = 'comprobante_cab';
		protected $primaryKey = 'id_comp';
		public $timestamps = false; */

		public static function saveComprobanteCab($data){

			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");

			$sqlr = "INSERT INTO comprobante_cab ('numerotipo', 'tipo_comp', 'fecha', 'concepto', 'total', total_debito, total_credito, diferencia, estado) VALUES ($data[numerotipo], '$data[tipo_comp]', '$data[fecha]', '$data[concepto]', '$data[total]', '$data[total_debito]', '$data[total_credito]', , '$data[diferencia]'. , '$data[estado]')";

			try{
				mysqli_query($linkbd, $sqlr);
				return 1;
			}catch(Exception $e){
				return 0;
			}

		}
	}
