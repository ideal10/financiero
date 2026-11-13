<?php

	/**

	 * Modelo de Tabla cuentasnicsp

	 * Almacena datos con información de las cuentas nicsp

	 */

	/* require(VENDOR_PATH.'autoload.php');

	use Illuminate\Database\Eloquent\Model; */

	class CuentasNicsp{

		/* protected $table = 'cuentasnicsp';

		protected $primaryKey = 'cuenta';

		public $timestamps = false; */

		public static function cuentaNicsp($condiciones)

		{

			$linkbd = conectar_v7();

			$linkbd -> set_charset("utf8");

			$cuenta = [];

			$sqlr = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$condiciones[cuenta]' LIMIT 1";

			$res = mysqli_query($linkbd, $sqlr);

			$row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null;

			

			return $row;

		}

	}