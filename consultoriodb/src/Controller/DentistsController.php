<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Dentist.php';

use Src\Model\Dentist;

class DentistsController extends BaseController
{
	protected function ensureLogged() {
		if (empty($_SESSION['user_id'])) {
			header('Location: /consultoriodb/?r=login'); exit;
		}
	}

	public function index()
	{
		$this->ensureLogged();
		$dentists = Dentist::all();
		$this->render('dentists/index', ['dentists' => $dentists]);
	}

	public function create()
	{
		$this->ensureLogged();
		$errors = [];
		$dentist = ['id' => '', 'name' => '', 'specialty' => '', 'email' => '', 'phone' => ''];
		$this->render('dentists/create', ['errors' => $errors, 'dentist' => $dentist]);
	}

	public function store()
	{
		$this->ensureLogged();
		$errors = [];
		$name = trim($_POST['name'] ?? '');
		$specialty = trim($_POST['specialty'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$phone = trim($_POST['phone'] ?? '');

		if ($name === '') $errors[] = 'El nombre es obligatorio.';
		if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';

		if (empty($errors)) {
			$id = Dentist::create(['name' => $name, 'specialty' => $specialty, 'email' => $email, 'phone' => $phone]);
			header('Location: /consultoriodb/?r=dentists');
			exit;
		}

		$dentist = ['id' => '', 'name' => $name, 'specialty' => $specialty, 'email' => $email, 'phone' => $phone];
		$this->render('dentists/create', ['errors' => $errors, 'dentist' => $dentist]);
	}

	public function edit()
	{
		$this->ensureLogged();
		$id = intval($_GET['id'] ?? 0);
		$dentist = Dentist::find($id);
		if (!$dentist) {
			header('Location: /consultoriodb/?r=dentists');
			exit;
		}
		$errors = [];
		$this->render('dentists/edit', ['errors' => $errors, 'dentist' => $dentist]);
	}

	public function update()
	{
		$this->ensureLogged();
		$id = intval($_GET['id'] ?? ($_POST['id'] ?? 0));
		$errors = [];
		$name = trim($_POST['name'] ?? '');
		$specialty = trim($_POST['specialty'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$phone = trim($_POST['phone'] ?? '');

		if ($name === '') $errors[] = 'El nombre es obligatorio.';
		if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';

		if (empty($errors)) {
			Dentist::update($id, ['name' => $name, 'specialty' => $specialty, 'email' => $email, 'phone' => $phone]);
			header('Location: /consultoriodb/?r=dentists');
			exit;
		}

		$dentist = ['id' => $id, 'name' => $name, 'specialty' => $specialty, 'email' => $email, 'phone' => $phone];
		$this->render('dentists/edit', ['errors' => $errors, 'dentist' => $dentist]);
	}

	public function delete()
	{
		$this->ensureLogged();
		$id = intval($_GET['id'] ?? 0);
		if ($id > 0) {
			Dentist::delete($id);
		}
		header('Location: /consultoriodb/?r=dentists');
		exit;
	}

	public function show()
	{
		$this->ensureLogged();
		$id = intval($_GET['id'] ?? 0);
		$dentist = Dentist::find($id);
		if (!$dentist) {
			header('Location: /consultoriodb/?r=dentists');
			exit;
		}
		$this->render('dentists/show', ['dentist' => $dentist]);
	}
}
