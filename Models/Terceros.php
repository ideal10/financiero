<?php
	require('vendor/autoload.php');
	use Illuminate\Database\Eloquent\Model;
	
	class Terceros extends Model
	{
		protected $table = 'terceros';
		protected $primaryKey = 'id_tercero';
		public $timestamps = false;
	}