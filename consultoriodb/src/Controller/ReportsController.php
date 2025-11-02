<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Report.php';

class ReportsController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    // Página principal de reportes: selector de tipo, filtros y vista previa
    public function index() {
        // No permitir que recepcionistas accedan al módulo de reportes
        $this->ensureRole(['admin','developer','odontologo']);
        // tipos de reportes soportados
        $types = Report::availableReportTypes();
        // filtros por defecto
        $filters = [
            'type' => $_GET['type'] ?? 'appointments',
            'from' => $_GET['from'] ?? null,
            'to' => $_GET['to'] ?? null,
            'q' => $_GET['q'] ?? null,
            'method' => $_GET['method'] ?? null,
            'format' => $_GET['format'] ?? null,
        ];

        // Asegurar rango por defecto: mes actual si no se provee
        if (empty($filters['from'])) { $filters['from'] = date('Y-m-01'); }
        if (empty($filters['to'])) { $filters['to'] = date('Y-m-d'); }

        // Si se solicita exportar, generamos ahora (sin límite)
        if (!empty($filters['format'])) {
            // Permitir export solo para admin/developer
            if (in_array($filters['format'], ['csv','print','html']) && !$this->hasRole(['admin','developer'])) {
                // acceso no permitido
                header('Location: /consultoriodb/?r=reports'); exit;
            }

            $data = Report::run($filters['type'], $filters);
            // CSV export
            if ($filters['format'] === 'csv') {
                Report::exportCsv($data, $filters['type'] . '-report');
                exit;
            }
            // Imprimible/HTML (plantilla uniforme tipo factura/plantilla)
            if (in_array($filters['format'], ['print','html'])) {
                // Si el usuario pidió descarga como archivo HTML
                if (!empty($_GET['download'])) {
                    header('Content-Type: text/html; charset=utf-8');
                    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_\-\.]/i','_', $filters['type'] . '-report') . '.html"');
                }
                // incluir plantilla completa (doctype)
                $rows = $data;
                $meta = ['type' => $filters['type'], 'filters' => $filters];
                require __DIR__ . '/../View/reports/print_template.php';
                exit;
            }
        }

        // Si se pide la vista de detalle (detail=1) mostramos la página específica
        $isDetail = !empty($_GET['detail']);
        if ($isDetail) {
            $rows = Report::run($filters['type'], $filters, ['limit' => 10000]);
            // calcular totales simples (por ejemplo para pagos)
            $totals = [];
            if ($filters['type'] === 'payments') {
                $sum = 0.0;
                foreach ($rows as $r) { $sum += floatval($r['monto'] ?? 0); }
                $totals['payments_total'] = $sum;
            }
            // pasar a una vista específica por tipo si existe
            $viewFile = 'reports/' . $filters['type'];
            $this->render($viewFile, ['types' => $types, 'filters' => $filters, 'rows' => $rows, 'totals' => $totals]);
            return;
        }

        // obtener datos paginados/simple preview
        $preview = Report::run($filters['type'], $filters, ['limit' => 200]);

        // resumen / métricas para el dashboard
        $from = $filters['from'];
        $to = $filters['to'];
        $summary = Report::summaryMetrics($from, $to);
        $paymentsBreakdown = Report::paymentsBreakdown($from, $to);

        $this->render('reports/index', ['types' => $types, 'filters' => $filters, 'preview' => $preview, 'summary' => $summary, 'paymentsBreakdown' => $paymentsBreakdown]);
    }

    // Acción para mostrar el reporte de ingresos mensuales (pagos)
    public function actionPaymentsReport() {
        $this->ensureLogged();
        $year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: (int)date('Y');
        $currentYear = (int)date('Y');
        if ($year < 2000 || $year > ($currentYear + 1)) {
            $year = $currentYear;
        }

        $summaryData = Report::getMonthlyPaymentsSummary($year);

        // Si se solicita CSV, exportamos directamente
        $fmt = $_GET['format'] ?? null;
        if (!empty($fmt) && $fmt === 'csv') {
            // reusar helper de export CSV en Report
            Report::exportCsv($summaryData, 'payments-' . $year);
            exit;
        }

        // Renderizamos la vista específica de pagos en reports/payments
        $this->render('reports/payments', [
            'summaryData' => $summaryData,
            'selectedYear' => $year,
            'currentYear' => $currentYear
        ]);
    }
}

?>
