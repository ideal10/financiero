<?php
	require('vendor/autoload.php');
	require_once('/../conexion.php');
	namespace App\Http\Controllers;

	use Illuminate\Support\Facades\DB;
	use App\Http\Controllers\Controller;

	class UserController extends Controller
	{
		public function index()
		{
			$users = DB::table('users')->get();

			return view('user.index', ['users' => $users]);
		}
	}
?>