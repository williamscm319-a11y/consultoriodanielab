<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Patient.php';
require_once __DIR__ . '/../Model/Appointment.php';

class HomeController extends BaseController {
    public function index() {
        // Proteger ruta: requiere login
        if (empty($_SESSION['user_id'])) {
            header('Location: /consultoriodb/?r=login');
            exit;
        }
        $patients = [];
        try {
            $patients = Patient::all();
        } catch (Exception $e) {
            $patients = [];
        }

        // métricas reales
        $totalPatients = count($patients);
        $pendingAppointments = 0;
        $incomeMonth = 0.00;
        try {
            $pendingAppointments = Appointment::countPending();
            $incomeMonth = Appointment::incomeThisMonth();
        } catch (Exception $e) {
            // dejar valores por defecto si hay error
        }

        $metrics = [
            'total_patients' => $totalPatients,
            'pending_appointments' => $pendingAppointments,
            'income_month' => $incomeMonth,
        ];

        // datos para widgets
        $upcoming = [];
        $alerts = [];
        try {
            $upcoming = Appointment::upcoming(6);
            $alerts = Appointment::followUpAlerts(6, 6);
        } catch (Exception $e) {
            $upcoming = [];
            $alerts = [];
        }

        $user_role = $_SESSION['user_role'] ?? 'recepcionista';
        $this->render('home', [
            'patients' => $patients,
            'metrics' => $metrics,
            'role' => $user_role,
            'upcoming_appointments' => $upcoming,
            'follow_up_alerts' => $alerts
        ]);
    }
}
