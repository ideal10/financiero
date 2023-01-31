<?php
	/**
	 * Modelo de Tabla cuentas
	 * Almacena datos con información de las cuentas
	 */
	/* require(VENDOR_PATH.'autoload.php');
	use Illuminate\Database\Eloquent\Model; */

	class Cuentas{
		/* protected $table = 'cuentas';
		protected $primaryKey = 'cuenta';
		public $timestamps = false; */

		public static function cuenta($condiciones)
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$cuenta = [];

			$sqlr = "SELECT nombre FROM cuentas WHERE cuenta = '$condiciones[cuenta]' LIMIT 1";
			$res = mysqli_query($linkbd, $sqlr);
			$row = mysqli_fetch_row($res);
			return $row;
		}
	}
