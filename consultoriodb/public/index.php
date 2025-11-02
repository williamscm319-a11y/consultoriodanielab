<?php
session_start();

// Front controller (public)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Controller/BaseController.php';
require_once __DIR__ . '/../src/Controller/HomeController.php';
require_once __DIR__ . '/../src/Controller/AuthController.php';
require_once __DIR__ . '/../src/Controller/ProfileController.php';
require_once __DIR__ . '/../src/Controller/PatientsController.php';
require_once __DIR__ . '/../src/Controller/UsersController.php';
require_once __DIR__ . '/../src/Controller/AppointmentsController.php';
require_once __DIR__ . '/../src/Controller/TreatmentsController.php';
require_once __DIR__ . '/../src/Controller/BudgetsController.php';
require_once __DIR__ . '/../src/Controller/FinancesController.php';
require_once __DIR__ . '/../src/Controller/ReportsController.php';
require_once __DIR__ . '/../src/Model/Database.php';
require_once __DIR__ . '/../src/Controller/DentistsController.php';
require_once __DIR__ . '/../src/Controller/ConveniosController.php';

$route = $_GET['r'] ?? 'home';
switch ($route) {
	case 'login':
		$c = new AuthController();
		$c->showLogin();
		break;
	case 'forgot':
		// vista de solicitud de recuperación (maneja GET/POST internamente)
		require_once __DIR__ . '/../src/View/forgot.php';
		break;
	case 'reset':
		// página para restablecer contraseña vía token
		require_once __DIR__ . '/../src/View/reset.php';
		break;
	case 'privacy-policy':
		require_once __DIR__ . '/../src/View/privacy-policy.php';
		break;
	case 'auth':
		$c = new AuthController();
		$c->login();
		break;
	case 'profile':
		$pc = new ProfileController();
		$pc->show();
		break;
	case 'logout':
		$c = new AuthController();
		$c->logout();
		break;
	case 'seed_admin':
		// script para crear admin inicial
		require_once __DIR__ . '/../scripts/seed_admin.php';
		break;
	case 'home':
	default:
		$controller = new HomeController();
		$controller->index();
		break;

	case 'users':
		$uc = new UsersController();
		$uc->index();
		break;

	case 'users_create':
		$uc = new UsersController();
		$uc->create();
		break;

	case 'users_store':
		$uc = new UsersController();
		$uc->store();
		break;

	case 'users_edit':
		$uc = new UsersController();
		$uc->edit();
		break;

	case 'users_update':
		$uc = new UsersController();
		$uc->update();
		break;

	case 'users_delete':
		$uc = new UsersController();
		$uc->delete();
		break;

	case 'users_show':
		$uc = new UsersController();
		$uc->show();
		break;
	case 'patients':
		$pc = new PatientsController();
		$pc->index();
		break;
	case 'patients_create':
		$pc = new PatientsController();
		$pc->create();
		break;
	case 'patients_show':
		$pc = new PatientsController();
		$pc->show();
		break;
	case 'patients_store':
		$pc = new PatientsController();
		$pc->store();
		break;
	case 'patients_edit':
		$pc = new PatientsController();
		$pc->edit();
		break;
	case 'patients_update':
		$pc = new PatientsController();
		$pc->update();
		break;
	case 'patients_delete':
		$pc = new PatientsController();
		$pc->delete();
		break;
	case 'appointments':
		$ac = new AppointmentsController();
		$ac->index();
		break;

	case 'appointments/calendarEvents':
		$ac = new AppointmentsController();
		$ac->calendarEvents();
		break;
	case 'appointments_create':
		$ac = new AppointmentsController();
		$ac->create();
		break;
	case 'appointments_store':
		$ac = new AppointmentsController();
		$ac->store();
		break;
	case 'appointments_edit':
		$ac = new AppointmentsController();
		$ac->edit();
		break;
	case 'appointments_update':
		$ac = new AppointmentsController();
		$ac->update();
		break;
	case 'appointments_delete':
		$ac = new AppointmentsController();
		$ac->delete();
		break;
	case 'appointments_show':
		$ac = new AppointmentsController();
		$ac->show();
		break;

	case 'treatments':
		$tc = new TreatmentsController();
		$tc->index();
		break;

	case 'budgets':
		$bc = new BudgetsController();
		$bc->index();
		break;

	case 'budgets_create':
		$bc = new BudgetsController();
		$bc->create();
		break;

	case 'budgets_store':
		$bc = new BudgetsController();
		$bc->store();
		break;

	case 'budgets_edit':
		$bc = new BudgetsController();
		$bc->edit();
		break;

	case 'budgets_update':
		$bc = new BudgetsController();
		$bc->update();
		break;

	case 'budgets_delete':
		$bc = new BudgetsController();
		$bc->delete();
		break;

	case 'budgets_show':
		$bc = new BudgetsController();
		$bc->show();
		break;

	case 'budgets_to_appointment':
		$bc = new BudgetsController();
		$bc->toAppointment();
		break;

	case 'budgets_to_payment':
		$bc = new BudgetsController();
		$bc->toPayment();
		break;

	case 'budgets_print':
		$bc = new BudgetsController();
		$bc->print();
		break;

	case 'treatments_create':
		$tc = new TreatmentsController();
		$tc->create();
		break;

	case 'treatments_store':
		$tc = new TreatmentsController();
		$tc->store();
		break;

	case 'treatments_edit':
		$tc = new TreatmentsController();
		$tc->edit();
		break;

	case 'treatments_update':
		$tc = new TreatmentsController();
		$tc->update();
		break;

	case 'treatments_delete':
		$tc = new TreatmentsController();
		$tc->delete();
		break;

	case 'treatments_show':
		$tc = new TreatmentsController();
		$tc->show();
		break;

	case 'finances':
		$fc = new FinancesController();
		$fc->index();
		break;

	case 'finances_cita_total':
		$fc = new FinancesController();
		$fc->citaTotal();
		break;

	case 'finances_patient_data':
		$fc = new FinancesController();
		$fc->patientData();
		break;

	case 'finances_create':
		$fc = new FinancesController();
		$fc->create();
		break;

	case 'finances_store':
		$fc = new FinancesController();
		$fc->store();
		break;

	case 'finances_edit':
		$fc = new FinancesController();
		$fc->edit();
		break;

	case 'finances_update':
		$fc = new FinancesController();
		$fc->update();
		break;

	case 'finances_delete':
		$fc = new FinancesController();
		$fc->delete();
		break;

	case 'finances_show':
		$fc = new FinancesController();
		$fc->show();
		break;

	case 'convenios':
		$cc = new ConveniosController();
		$cc->index();
		break;

	case 'convenios_create':
		$cc = new ConveniosController();
		$cc->create();
		break;

	case 'convenios_store':
		$cc = new ConveniosController();
		$cc->store();
		break;

	case 'reports':
		$rc = new ReportsController();
		$rc->index();
		break;

	case 'reports_payments':
		$rc = new ReportsController();
		$rc->actionPaymentsReport();
		break;
		break;
	case 'dentists':
		$dc = new DentistsController();
		$dc->index();
		break;
	case 'dentists_create':
		$dc = new DentistsController();
		$dc->create();
		break;
	case 'dentists_store':
		$dc = new DentistsController();
		$dc->store();
		break;
	case 'dentists_edit':
		$dc = new DentistsController();
		$dc->edit();
		break;
	case 'dentists_update':
		$dc = new DentistsController();
		$dc->update();
		break;
	case 'dentists_delete':
		$dc = new DentistsController();
		$dc->delete();
		break;
	case 'dentists_show':
		$dc = new DentistsController();
		$dc->show();
		break;
}
