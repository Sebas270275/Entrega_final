<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener parámetros de fecha
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Validar fechas
if ($start_date > $end_date) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Consultas (mantenidas igual que en el original)
$sql_ingresos = "SELECT m.nombre, SUM(p.monto) as total, COUNT(p.id) as cantidad FROM pagos p JOIN membresias m ON p.membresia_id = m.id WHERE p.estado = 'completado' AND DATE(p.fecha_pago) BETWEEN ? AND ? GROUP BY m.nombre ORDER BY total DESC";
$stmt_ingresos = $pdo->prepare($sql_ingresos);
$stmt_ingresos->execute([$start_date, $end_date]);
$ingresos_membresias = $stmt_ingresos->fetchAll(PDO::FETCH_ASSOC);

$sql_usuarios = "SELECT DATE(created_at) as fecha, COUNT(id) as cantidad FROM usuarios WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY fecha";
$stmt_usuarios = $pdo->prepare($sql_usuarios);
$stmt_usuarios->execute([$start_date, $end_date]);
$nuevos_usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

$sql_clases = "SELECT c.nombre, COUNT(r.id) as reservas FROM reservas r JOIN horarios_clases h ON r.horario_clase_id = h.id JOIN clases c ON h.clase_id = c.id WHERE DATE(r.fecha_reserva) BETWEEN ? AND ? GROUP BY c.nombre ORDER BY reservas DESC LIMIT 5";
$stmt_clases = $pdo->prepare($sql_clases);
$stmt_clases->execute([$start_date, $end_date]);
$clases_populares = $stmt_clases->fetchAll(PDO::FETCH_ASSOC);

// Preparar datos para gráficos
$labels_usuarios = [];
$data_usuarios = [];
foreach ($nuevos_usuarios as $item) {
    $labels_usuarios[] = date('d M', strtotime($item['fecha']));
    $data_usuarios[] = $item['cantidad'];
}

$labels_membresias = [];
$data_membresias = [];
foreach ($ingresos_membresias as $item) {
    $labels_membresias[] = $item['nombre'];
    $data_membresias[] = $item['total'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - PowerGym</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../../assets/js/chart.min.js"></script>
    <style>
        :root {
            --primary: #3a86ff;
            --primary-dark: #2667cc;
            --primary-light: rgba(58, 134, 255, 0.1);
            --secondary: #ff006e;
            --secondary-dark: #cc0058;
            --accent: #8338ec;
            --accent-dark: #6a2dbf;
            --dark: #1a1a2e;
            --darker: #0f0f1a;
            --light: #f8f9fa;
            --lighter: #ffffff;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --dark-gray: #495057;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            overflow-x: hidden;
        }

        /* Sidebar Styles - Actualizado para coincidir con dashboard.php */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--dark), #16213e);
            color: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 15px;
        }
        
        .profile h3 {
            margin: 5px 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .profile p {
            margin: 0;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin: 5px 0;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.2s;
            position: relative;
        }
        
        .sidebar-nav a:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-nav a.active {
            color: white;
            background: rgba(58, 134, 255, 0.2);
            border-left: 4px solid var(--primary);
        }
        
        .sidebar-nav a.active:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--primary);
        }
        
        .sidebar-nav i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
            font-size: 1rem;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 280px;
            transition: var(--transition);
            min-height: 100vh;
            background-color: #f5f7fa;
        }

        .main-header {
            background-color: white;
            padding: 20px 30px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .main-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
        }

        .main-header h1 i {
            margin-right: 10px;
            color: var(--primary);
        }

        .content {
            padding: 30px;
        }

        /* Card Styles */
        .card {
            background-color: white;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 25px;
            overflow: hidden;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            align-items: center;
        }

        .card-header h2 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .card-header h2 i {
            margin-right: 10px;
            color: var(--primary);
        }

        .card-body {
            padding: 20px;
        }

        /* Form Styles */
        .filter-form {
            width: 100%;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 6px;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.2);
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--dark-gray);
        }

        /* Button Styles */
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn i {
            margin-right: 8px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .stat-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .stat-info p {
            font-size: 0.9rem;
            color: var(--gray);
            margin: 0;
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        .table th {
            background-color: var(--light-gray);
            font-weight: 600;
            color: var(--dark-gray);
        }

        .table tr:hover {
            background-color: rgba(58, 134, 255, 0.05);
        }

        /* Layout Grid */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }

        .col-md-6 {
            flex: 0 0 50%;
            max-width: 50%;
            padding: 0 15px;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .col-md-6 {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                margin-left: -280px;
            }
            
            .sidebar.active {
                margin-left: 0;
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card, .stat-card {
            animation: fadeIn 0.5s ease-out forwards;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-gray);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <!-- Sidebar actualizado para coincidir con dashboard.php -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="profile">
                <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                <p>Administrador</p>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li>
                    <a href="../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="../usuarios/listar.php">
                        <i class="fas fa-users"></i>
                        <span>Usuarios</span>
                    </a>
                </li>
                <li>
                    <a href="../entrenadores/listar.php">
                        <i class="fas fa-user-shield"></i>
                        <span>Entrenadores</span>
                    </a>
                </li>
                <li>
                    <a href="../clases/listar.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Clases</span>
                    </a>
                </li>
                <li>
                    <a href="../pagos/listar.php">
                        <i class="fas fa-credit-card"></i>
                        <span>Pagos</span>
                    </a>
                </li>
                <li>
                    <a href="../reportes/index.php" class="active">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </li>
                <li>
                    <a href="../../auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header class="main-header">
            <h1><i class="fas fa-chart-bar"></i> Reportes y Estadísticas</h1>
        </header>
        
        <div class="content">
            <!-- Filtros de fecha -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-calendar-alt"></i> Rango de Fechas</h2>
                </div>
                <div class="card-body">
                    <form method="GET" class="filter-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_date">Fecha de inicio</label>
                                <input type="date" id="start_date" name="start_date" 
                                       class="form-control" value="<?= $start_date ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="end_date">Fecha de fin</label>
                                <input type="date" id="end_date" name="end_date" 
                                       class="form-control" value="<?= $end_date ?>">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Aplicar Filtros
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Resumen general -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(229, 62, 62, 0.1); color: var(--primary);">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?= number_format(array_sum(array_column($ingresos_membresias, 'total')) ?? 0, 2) ?></h3>
                        <p>Ingresos Totales</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(72, 187, 120, 0.1); color: var(--success);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= array_sum(array_column($nuevos_usuarios, 'cantidad')) ?? 0 ?></h3>
                        <p>Nuevos Usuarios</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(66, 153, 225, 0.1); color: var(--info);">
                        <i class="fas fa-dumbbell"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= array_sum(array_column($clases_populares, 'reservas')) ?? 0 ?></h3>
                        <p>Reservas de Clases</p>
                    </div>
                </div>
            </div>
            
            <!-- Gráficos -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-chart-line"></i> Nuevos Usuarios</h2>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="usuariosChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-chart-pie"></i> Ingresos por Membresía</h2>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="membresiasChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tablas de datos -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-money-bill-wave"></i> Ingresos por Tipo</h2>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Membresía</th>
                                            <th>Cantidad</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($ingresos_membresias)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center">No hay datos disponibles</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($ingresos_membresias as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['nombre']) ?></td>
                                                    <td><?= $item['cantidad'] ?></td>
                                                    <td>$<?= number_format($item['total'], 2) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-fire"></i> Clases Más Populares</h2>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Clase</th>
                                            <th>Reservas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($clases_populares)): ?>
                                            <tr>
                                                <td colspan="2" class="text-center">No hay datos disponibles</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($clases_populares as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['nombre']) ?></td>
                                                    <td><?= $item['reservas'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Exportar reportes -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-file-export"></i> Exportar Reportes</h2>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <select class="form-control">
                                <option>Seleccionar formato</option>
                                <option>PDF</option>
                                <option>Excel</option>
                                <option>CSV</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button class="btn btn-primary">
                                <i class="fas fa-download"></i> Descargar Reporte
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Toggle sidebar en móviles
    document.getElementById('sidebarCollapse').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
    
    // Cerrar sidebar al hacer clic en un enlace (en móviles)
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
    });
    
    // Gráfico de nuevos usuarios
    const usuariosCtx = document.getElementById('usuariosChart').getContext('2d');
    const usuariosChart = new Chart(usuariosCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels_usuarios) ?>,
            datasets: [{
                label: 'Nuevos Usuarios',
                data: <?= json_encode($data_usuarios) ?>,
                backgroundColor: 'rgba(58, 134, 255, 0.1)',
                borderColor: 'rgba(58, 134, 255, 1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: 'white',
                pointBorderColor: 'rgba(58, 134, 255, 1)',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 6,
                    displayColors: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Gráfico de membresías
    const membresiasCtx = document.getElementById('membresiasChart').getContext('2d');
    const membresiasChart = new Chart(membresiasCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labels_membresias) ?>,
            datasets: [{
                data: <?= json_encode($data_membresias) ?>,
                backgroundColor: [
                    'rgba(58, 134, 255, 0.8)',
                    'rgba(255, 0, 110, 0.8)',
                    'rgba(131, 56, 236, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(40, 167, 69, 0.8)'
                ],
                borderColor: 'rgba(255, 255, 255, 0.2)',
                borderWidth: 2,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 6,
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            if (label) {
                                label += ': ';
                            }
                            label += '$' + context.raw.toFixed(2);
                            return label;
                        }
                    }
                }
            }
        }
    });
    </script>
</body>
</html>