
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

// Procesar búsqueda y filtros
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Consulta base
$sql = "SELECT p.*, u.nombre as usuario_nombre, u.apellidos as usuario_apellidos, 
               m.nombre as membresia_nombre 
        FROM pagos p
        LEFT JOIN usuarios u ON p.usuario_id = u.id
        LEFT JOIN membresias m ON p.membresia_id = m.id
        WHERE 1=1";

$params = [];

// Aplicar filtros
if (!empty($search)) {
    $sql .= " AND (u.nombre LIKE ? OR u.apellidos LIKE ? OR u.email LIKE ? OR p.referencia LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status) && in_array($status, ['pendiente', 'completado', 'fallido', 'reembolsado'])) {
    $sql .= " AND p.estado = ?";
    $params[] = $status;
}

if (!empty($start_date)) {
    $sql .= " AND DATE(p.fecha_pago) >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $sql .= " AND DATE(p.fecha_pago) <= ?";
    $params[] = $end_date;
}

// Ordenación
$sql .= " ORDER BY p.fecha_pago DESC";

// Preparar y ejecutar consulta
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales
$total_pendiente = 0;
$total_completado = 0;
$total_reembolsado = 0;

foreach ($pagos as $pago) {
    if ($pago['estado'] == 'pendiente') {
        $total_pendiente += $pago['monto'];
    } elseif ($pago['estado'] == 'completado') {
        $total_completado += $pago['monto'];
    } elseif ($pago['estado'] == 'reembolsado') {
        $total_reembolsado += $pago['monto'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pagos - PowerGym Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ============ DESIGN SYSTEM ============ */
        :root {
            /* Colores principales */
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: rgba(67, 97, 238, 0.1);
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --success-dark: #3ab5d9;
            --warning: #f8961e;
            --warning-dark: #e08515;
            --error: #f72585;
            --error-dark: #e5177a;
            --info: #4895ef;
            --info-dark: #3a7bc8;
            
            /* Escala de grises */
            --dark: #212529;
            --dark-80: rgba(33, 37, 41, 0.8);
            --dark-60: rgba(33, 37, 41, 0.6);
            --light: #f8f9fa;
            --light-90: rgba(248, 249, 250, 0.9);
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --gray-lighter: #f1f3f5;
            
            /* Espaciado */
            --space-xs: 0.5rem;
            --space-sm: 1rem;
            --space-md: 1.5rem;
            --space-lg: 2rem;
            --space-xl: 3rem;
            
            /* Bordes */
            --border-radius-sm: 0.375rem;
            --border-radius-md: 0.5rem;
            --border-radius-lg: 0.75rem;
            --border-radius-xl: 1rem;
            
            /* Sombras */
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px rgba(0, 0, 0, 0.1);
            
            /* Transiciones */
            --transition-fast: all 0.15s ease;
            --transition-normal: all 0.3s ease;
            --transition-slow: all 0.5s ease;
            
            /* Layout */
            --sidebar-width: 280px;
            --header-height: 80px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8fafc;
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* ============ LAYOUT ============ */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* ============ SIDEBAR ============ */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--dark), #16213e);
            color: white;
            position: fixed;
            height: 100vh;
            box-shadow: var(--shadow-xl);
            z-index: 1000;
            transition: var(--transition-normal);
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
            transition: var(--transition-normal);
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

        /* ============ MAIN CONTENT ============ */
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            min-height: 100vh;
            transition: var(--transition-normal);
        }

        /* ============ HEADER ============ */
        .main-header {
            background-color: white;
            height: var(--header-height);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 var(--space-lg);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .main-header h1 {
            font-size: 1.375rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            color: var(--dark);
        }

        .main-header h1 i {
            margin-right: var(--space-sm);
            color: var(--primary);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }

        /* ============ USER PROFILE ============ */
        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
            position: relative;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: var(--space-sm);
            object-fit: cover;
            border: 2px solid var(--gray-light);
            transition: var(--transition-fast);
        }

        .user-profile:hover .user-avatar {
            border-color: var(--primary);
        }

        .user-info h4 {
            font-size: 0.9375rem;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-info p {
            font-size: 0.8125rem;
            color: var(--gray);
        }

        /* ============ CONTENT AREA ============ */
        .content {
            padding: var(--space-lg);
        }

        /* ============ STATS CARDS ============ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }

        .stat-card {
            background-color: white;
            border-radius: var(--border-radius-md);
            padding: var(--space-md);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-light);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-light);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: var(--space-md);
            font-size: 1.5rem;
        }

        .stat-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: var(--space-xs);
            color: var(--dark);
            line-height: 1.2;
        }

        .stat-info p {
            font-size: 0.9375rem;
            color: var(--gray);
            margin-bottom: 0;
        }

        /* ============ CARDS ============ */
        .card {
            background-color: white;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            margin-bottom: var(--space-lg);
            overflow: hidden;
            border: 1px solid var(--gray-light);
            transition: var(--transition-normal);
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: var(--space-md) var(--space-lg);
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: var(--light);
        }

        .card-header h2 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            color: var(--dark);
        }

        .card-header h2 i {
            margin-right: var(--space-sm);
            color: var(--primary);
        }

        .card-body {
            padding: var(--space-lg);
        }

        /* ============ FILTERS ============ */
        .filter-form {
            margin-bottom: 0;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-md);
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-label {
            display: block;
            margin-bottom: var(--space-xs);
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--dark-80);
        }

        .form-control {
            width: 100%;
            padding: 0.625rem var(--space-md);
            border: 1px solid var(--gray-light);
            border-radius: var(--border-radius-sm);
            font-size: 0.9375rem;
            transition: var(--transition-fast);
            height: 42px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
            outline: none;
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: var(--space-md);
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-size: 1rem;
        }

        .input-with-icon input {
            padding-left: calc(var(--space-md) + 20px);
        }

        /* ============ TABLES ============ */
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--border-radius-md);
            border: 1px solid var(--gray-light);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .table th {
            background-color: var(--light);
            padding: var(--space-sm) var(--space-md);
            text-align: left;
            font-weight: 600;
            font-size: 0.8125rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray);
            white-space: nowrap;
        }

        .table td {
            padding: var(--space-md);
            border-bottom: 1px solid var(--gray-light);
            vertical-align: middle;
            font-size: 0.9375rem;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background-color: var(--primary-light);
        }

        /* ============ BADGES ============ */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35em 0.75em;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1;
        }

        .badge i {
            margin-right: 0.35em;
            font-size: 0.8em;
        }

        .badge-success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            border: 1px solid rgba(76, 201, 240, 0.3);
        }

        .badge-warning {
            background-color: rgba(248, 150, 30, 0.1);
            color: var(--warning);
            border: 1px solid rgba(248, 150, 30, 0.3);
        }

        .badge-danger {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--error);
            border: 1px solid rgba(247, 37, 133, 0.3);
        }

        .badge-info {
            background-color: rgba(72, 149, 239, 0.1);
            color: var(--info);
            border: 1px solid rgba(72, 149, 239, 0.3);
        }

        /* ============ BUTTONS ============ */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.625rem var(--space-md);
            border-radius: var(--border-radius-sm);
            font-size: 0.9375rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition-normal);
            border: 1px solid transparent;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn i {
            margin-right: var(--space-xs);
            font-size: 0.9375rem;
        }

        .btn-sm {
            padding: 0.5rem var(--space-sm);
            font-size: 0.875rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
        }

        .btn-success {
            background-color: var(--success);
            color: white;
            border-color: var(--success);
        }

        .btn-success:hover {
            background-color: var(--success-dark);
            transform: translateY(-2px);
        }

        .btn-warning {
            background-color: var(--warning);
            color: white;
            border-color: var(--warning);
        }

        .btn-warning:hover {
            background-color: var(--warning-dark);
            transform: translateY(-2px);
        }

        .btn-danger {
            background-color: var(--error);
            color: white;
            border-color: var(--error);
        }

        .btn-danger:hover {
            background-color: var(--error-dark);
            transform: translateY(-2px);
        }

        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: var(--border-radius-sm);
            background-color: transparent;
            color: var(--gray);
            transition: var(--transition-fast);
            text-decoration: none;
            border: 1px solid transparent;
        }

        .btn-icon:hover {
            background-color: var(--gray-lighter);
            transform: translateY(-2px);
        }

        .btn-icon-primary {
            color: var(--primary);
            border-color: var(--primary-light);
        }

        .btn-icon-primary:hover {
            background-color: var(--primary-light);
            color: var(--primary-dark);
        }

        .btn-icon-success {
            color: var(--success);
            border-color: rgba(76, 201, 240, 0.3);
        }

        .btn-icon-success:hover {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-dark);
        }

        .btn-icon-warning {
            color: var(--warning);
            border-color: rgba(248, 150, 30, 0.3);
        }

        .btn-icon-warning:hover {
            background-color: rgba(248, 150, 30, 0.1);
            color: var(--warning-dark);
        }

        .btn-icon-danger {
            color: var(--error);
            border-color: rgba(247, 37, 133, 0.3);
        }

        .btn-icon-danger:hover {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--error-dark);
        }

        /* ============ ACTION BUTTONS ============ */
        .action-buttons {
            display: flex;
            gap: var(--space-xs);
        }

        /* ============ PAGINATION ============ */
        .pagination {
            display: flex;
            gap: var(--space-xs);
            margin-top: var(--space-lg);
            justify-content: center;
        }

        .pagination .btn {
            min-width: 40px;
            padding: 0.5rem;
        }

        /* ============ UTILITY CLASSES ============ */
        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--gray);
        }

        .text-success {
            color: var(--success);
        }

        .text-warning {
            color: var(--warning);
        }

        .text-danger {
            color: var(--error);
        }

        .text-primary {
            color: var(--primary);
        }

        .font-bold {
            font-weight: 700;
        }

        .mb-0 {
            margin-bottom: 0 !important;
        }

        .mt-3 {
            margin-top: var(--space-md);
        }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                overflow: hidden;
            }
            
            .sidebar-header, .profile h3, .profile p, .sidebar-nav span {
                display: none;
            }
            
            .profile-img {
                width: 40px;
                height: 40px;
                margin-bottom: 0;
            }
            
            .sidebar-nav a {
                justify-content: center;
                padding: 15px 0;
            }
            
            .sidebar-nav i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
                gap: var(--space-sm);
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .card-body {
                padding: var(--space-md);
            }
        }

        @media (max-width: 576px) {
            .main-header {
                flex-direction: column;
                height: auto;
                padding: var(--space-sm);
                gap: var(--space-sm);
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .content {
                padding: var(--space-sm);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar mejorado -->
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
                        <a href="listar.php" class="active">
                            <i class="fas fa-credit-card"></i>
                            <span>Pagos</span>
                        </a>
                    </li>
                    <li>
                        <a href="../reportes/index.php">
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
                <h1><i class="fas fa-credit-card"></i> Gestión de Pagos</h1>
                <div class="header-actions">
                    <a href="crear.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nuevo Pago
                    </a>
                    <div class="user-profile">
                        <div class="user-info">
                            <h4><?= htmlspecialchars($_SESSION['user_name']) ?></h4>
                            <p>Administrador</p>
                        </div>
                    </div>
                </div>
            </header>
            
            <div class="content">
                <!-- Resumen de pagos -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(76, 201, 240, 0.1); color: var(--success);">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?= number_format($total_completado, 2) ?></h3>
                            <p>Total Completado</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(248, 150, 30, 0.1); color: var(--warning);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?= number_format($total_pendiente, 2) ?></h3>
                            <p>Total Pendiente</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(247, 37, 133, 0.1); color: var(--error);">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?= number_format($total_reembolsado, 2) ?></h3>
                            <p>Total Reembolsado</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-filter"></i> Filtros</h2>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="filter-form">
                            <div class="form-row">
                                <div class="form-group" style="flex: 2;">
                                    <div class="input-with-icon">
                                        <i class="fas fa-search"></i>
                                        <input type="text" name="search" placeholder="Buscar por usuario, email o referencia..." 
                                               class="form-control" value="<?= htmlspecialchars($search) ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Estado</label>
                                    <select name="status" class="form-control">
                                        <option value="">Todos los estados</option>
                                        <option value="pendiente" <?= $status == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                        <option value="completado" <?= $status == 'completado' ? 'selected' : '' ?>>Completado</option>
                                        <option value="fallido" <?= $status == 'fallido' ? 'selected' : '' ?>>Fallido</option>
                                        <option value="reembolsado" <?= $status == 'reembolsado' ? 'selected' : '' ?>>Reembolsado</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Fecha desde</label>
                                    <input type="date" name="start_date" class="form-control" 
                                           value="<?= htmlspecialchars($start_date) ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Fecha hasta</label>
                                    <input type="date" name="end_date" class="form-control" 
                                           value="<?= htmlspecialchars($end_date) ?>">
                                </div>
                                
                                <div class="form-group d-flex align-items-end gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filtrar
                                    </button>
                                    <a href="listar.php" class="btn btn-outline">
                                        <i class="fas fa-sync-alt"></i> Limpiar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de pagos -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Lista de Pagos</h2>
                        <div class="header-actions">
                            <span class="badge badge-info">
                                <i class="fas fa-file-invoice-dollar"></i> <?= count($pagos) ?> pagos encontrados
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuario</th>
                                        <th>Membresía</th>
                                        <th>Monto</th>
                                        <th>Método</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pagos)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                <i class="fas fa-info-circle"></i> No se encontraron pagos
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pagos as $pago): ?>
                                            <tr>
                                                <td class="font-bold">#<?= $pago['id'] ?></td>
                                                <td>
                                                    <?= $pago['usuario_nombre'] ? 
                                                        htmlspecialchars($pago['usuario_nombre'] . ' ' . $pago['usuario_apellidos']) : 
                                                        '<span class="text-muted">Usuario eliminado</span>' ?>
                                                </td>
                                                <td><?= $pago['membresia_nombre'] ? htmlspecialchars($pago['membresia_nombre']) : '-' ?></td>
                                                <td class="font-bold">$<?= number_format($pago['monto'], 2) ?></td>
                                                <td><?= ucfirst(htmlspecialchars($pago['metodo_pago'])) ?></td>
                                                <td>
                                                    <span class="badge badge-<?= 
                                                        $pago['estado'] == 'completado' ? 'success' : 
                                                        ($pago['estado'] == 'pendiente' ? 'warning' : 
                                                        ($pago['estado'] == 'reembolsado' ? 'info' : 'danger'))
                                                    ?>">
                                                        <i class="fas <?= 
                                                            $pago['estado'] == 'completado' ? 'fa-check-circle' : 
                                                            ($pago['estado'] == 'pendiente' ? 'fa-clock' : 
                                                            ($pago['estado'] == 'reembolsado' ? 'fa-exchange-alt' : 'fa-times-circle'))
                                                        ?>"></i>
                                                        <?= ucfirst(htmlspecialchars($pago['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="<?= 
                                                        $pago['estado'] == 'completado' ? 'text-success' : 
                                                        ($pago['estado'] == 'pendiente' ? 'text-warning' : 
                                                        ($pago['estado'] == 'reembolsado' ? 'text-primary' : 'text-danger'))
                                                    ?>">
                                                        <?= $pago['fecha_pago'] ? date('d/m/Y H:i', strtotime($pago['fecha_pago'])) : '-' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="detalles.php?id=<?= $pago['id'] ?>" class="btn-icon btn-icon-primary" title="Ver detalles">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if ($pago['estado'] == 'pendiente'): ?>
                                                            <a href="../../actions/confirm_payment.php?id=<?= $pago['id'] ?>" class="btn-icon btn-icon-success" title="Confirmar pago">
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                            <a href="../../actions/cancel_payment.php?id=<?= $pago['id'] ?>" class="btn-icon btn-icon-danger" title="Cancelar pago">
                                                                <i class="fas fa-times"></i>
                                                            </a>
                                                        <?php elseif ($pago['estado'] == 'completado'): ?>
                                                            <a href="../../actions/refund_payment.php?id=<?= $pago['id'] ?>" class="btn-icon btn-icon-info" title="Reembolsar">
                                                                <i class="fas fa-exchange-alt"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <div class="pagination">
                            <button class="btn btn-outline"><i class="fas fa-chevron-left"></i></button>
                            <button class="btn btn-primary">1</button>
                            <button class="btn btn-outline">2</button>
                            <button class="btn btn-outline">3</button>
                            <button class="btn btn-outline"><i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        // Toggle sidebar on mobile
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.createElement('button');
            sidebarToggle.className = 'menu-toggle btn btn-icon';
            sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
            sidebarToggle.style.position = 'fixed';
            sidebarToggle.style.bottom = '20px';
            sidebarToggle.style.right = '20px';
            sidebarToggle.style.zIndex = '1000';
            sidebarToggle.style.display = 'none';
            
            document.body.appendChild(sidebarToggle);
            
            function checkScreenSize() {
                if (window.innerWidth < 992) {
                    sidebarToggle.style.display = 'flex';
                } else {
                    sidebarToggle.style.display = 'none';
                    document.querySelector('.sidebar').classList.remove('active');
                }
            }
            
            // Check on load
            checkScreenSize();
            
            // Check on resize
            window.addEventListener('resize', checkScreenSize);
            
            // Toggle sidebar
            sidebarToggle.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
            
            // Highlight table row on hover
            const tableRows = document.querySelectorAll('.table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = 'rgba(67, 97, 238, 0.05)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });
            
            // Confirm actions
            const actionButtons = document.querySelectorAll('[href*="confirm_payment"], [href*="cancel_payment"], [href*="refund_payment"]');
            actionButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const action = this.getAttribute('title').toLowerCase();
                    if (!confirm(`¿Está seguro que desea ${action} este pago?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>
