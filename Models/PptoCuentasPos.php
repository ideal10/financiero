<?php
	require('vendor/autoload.php');
	use Illuminate\Database\Eloquent\Model;

	class PptoCuentasPos extends Model{
		protected $table = 'pptocuentas_pos';
		public $timestamps = false;
	}