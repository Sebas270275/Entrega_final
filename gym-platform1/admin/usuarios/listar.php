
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

// Configuración de paginación
$perPage = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

// Procesar búsqueda y filtros
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$role = $_GET['role'] ?? '';

// Consulta base para obtener usuarios
$sql = "SELECT SQL_CALC_FOUND_ROWS u.*, r.nombre as rol_nombre FROM usuarios u 
        JOIN roles r ON u.rol_id = r.id 
        WHERE 1=1";

$params = [];
$types = '';

// Aplicar filtros
if (!empty($search)) {
    $sql .= " AND (u.nombre LIKE ? OR u.apellidos LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

if (!empty($status) && in_array($status, ['activo', 'inactivo', 'suspendido'])) {
    $sql .= " AND u.estado = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($role)) {
    $sql .= " AND r.nombre = ?";
    $params[] = $role;
    $types .= 's';
}

// Ordenación y paginación
$sql .= " ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$types .= 'ii';

// Preparar y ejecutar consulta
$stmt = $pdo->prepare($sql);

// Vincular parámetros con sus tipos
foreach ($params as $key => $value) {
    $paramType = PDO::PARAM_STR;
    if ($types[$key] === 'i') {
        $paramType = PDO::PARAM_INT;
    }
    $stmt->bindValue($key + 1, $value, $paramType);
}

$stmt->execute();
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener el total de registros para paginación
$totalUsuarios = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = ceil($totalUsuarios / $perPage);

// Obtener roles para filtro
$roles = $pdo->query("SELECT nombre FROM roles")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - PowerGym</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #3A5FCD;
            --primary-dark: #2A4DA8;
            --primary-light: #E8F0FE;
            --secondary: #FF6B6B;
            --accent: #4ECDC4;
            --dark: #1A1A2E;
            --light: #F8F9FA;
            --light-gray: #E9ECEF;
            --gray: #6C757D;
            --dark-gray: #495057;
            --success: #28A745;
            --warning: #FFC107;
            --danger: #DC3545;
            --info: #17A2B8;
            --white: #FFFFFF;
            --sidebar-bg: #1A1A2E;
            --sidebar-active: #3A5FCD;
            --sidebar-hover: #2A4DA8;
            --sidebar-text: #B8C2CC;
            --sidebar-text-active: #FFFFFF;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 14px;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F5F7FA;
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        /* Layout */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar mejorado - igual al dashboard */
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
            background: rgba(58, 95, 205, 0.2);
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
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            background-color: #F5F7FA;
            min-height: 100vh;
        }
        
        /* Header */
        .admin-header {
            background: var(--white);
            padding: 1rem 2rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .header-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .header-title h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            position: relative;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-light);
        }
        
        .user-name {
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-md);
            padding: 0.5rem 0;
            min-width: 200px;
            display: none;
            z-index: 100;
        }
        
        .user-profile:hover .user-dropdown {
            display: block;
        }
        
        .user-dropdown-item {
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            color: var(--dark);
            text-decoration: none;
            display: block;
            transition: var(--transition);
        }
        
        .user-dropdown-item:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .user-dropdown-divider {
            border-top: 1px solid var(--light-gray);
            margin: 0.5rem 0;
        }
        
        /* Main Content */
        .content-wrapper {
            padding: 2rem;
        }
        
        /* Cards */
        .card {
            background: var(--white);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card:hover {
            box-shadow: var(--shadow-md);
        }
        
        .card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .card-header .icon {
            color: var(--primary);
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.625rem 1.25rem;
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            border: none;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(58, 95, 205, 0.25);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary-light);
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
        }
        
        /* Forms */
        .filter-form {
            width: 100%;
        }
        
        .form-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--dark);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 95, 205, 0.2);
        }
        
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }
        
        /* Table */
        .table-responsive {
            overflow-x: auto;
            border-radius: var(--radius-sm);
            border: 1px solid var(--light-gray);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        .table th {
            background-color: var(--light);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray);
            border-bottom: 1px solid var(--light-gray);
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid var(--light-gray);
            font-size: 0.875rem;
            vertical-align: middle;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover {
            background-color: rgba(58, 95, 205, 0.03);
        }
        
        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .avatar-placeholder {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-email {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .badge-warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }
        
        .badge-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }
        
        .badge-primary {
            background-color: rgba(58, 95, 205, 0.1);
            color: var(--primary);
        }
        
        .badge-accent {
            background-color: rgba(78, 205, 196, 0.1);
            color: var(--accent);
        }
        
        /* Actions */
        .actions-container {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            color: var(--gray);
            transition: var(--transition);
            text-decoration: none;
            background: transparent;
            border: none;
            cursor: pointer;
        }
        
        .btn-icon:hover {
            background-color: var(--primary-light);
            color: var(--primary);
            transform: scale(1.1);
        }
        
        .btn-icon i {
            font-size: 0.875rem;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        .page-info {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            background: var(--white);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }
        
        .stat-card.primary::before {
            background: var(--primary);
        }
        
        .stat-card.success::before {
            background: var(--success);
        }
        
        .stat-card.warning::before {
            background: var(--warning);
        }
        
        .stat-card.danger::before {
            background: var(--danger);
        }
        
        .stat-card .icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }
        
        .stat-card.primary .icon {
            background: rgba(58, 95, 205, 0.1);
            color: var(--primary);
        }
        
        .stat-card.success .icon {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .stat-card.warning .icon {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }
        
        .stat-card.danger .icon {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }
        
        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stat-card .stat-label {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .stat-card .stat-change {
            font-size: 0.75rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .stat-card .stat-change.positive {
            color: var(--success);
        }
        
        .stat-card .stat-change.negative {
            color: var(--danger);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--light-gray);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: var(--gray);
            margin-bottom: 1.5rem;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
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
        
        @media (max-width: 992px) {
            .content-wrapper {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                padding: 1rem;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .table td, .table th {
                padding: 0.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .content-wrapper {
                padding: 1rem;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            
            .pagination {
                gap: 0.25rem;
            }
            
            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.8125rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar actualizado para que sea igual al dashboard -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../../assets/img/logo.png" alt="Admin" class="profile-img">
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
                    <li class="active">
                        <a href="listar.php">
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
            <header class="admin-header">
                <div class="header-title">
                    <h1><i class="fas fa-users"></i> Gestión de Usuarios</h1>
                </div>
                <div class="header-actions">
                    <div class="user-profile">
                        <img src="../../assets/img/logo.png" alt="Admin" class="user-avatar">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <div class="user-dropdown">
                            <div class="user-dropdown-divider"></div>
                            <a href="../../auth/logout.php" class="user-dropdown-item">
                                <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </header>
            
            <div class="content-wrapper">
                <!-- Page Header -->
                <div class="page-header" style="margin-bottom: 2rem;">
                    <h2 style="font-size: 1.75rem; font-weight: 700; color: var(--dark); margin-bottom: 0.5rem;">
                        Panel de Usuarios
                    </h2>
                    <p style="color: var(--gray);">Administra los usuarios registrados en PowerGym</p>
                </div>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-value"><?= $totalUsuarios ?></div>
                        <div class="stat-label">Usuarios Totales</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 12% desde el mes pasado
                        </div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-value">
                            <?= count(array_filter($usuarios, fn($u) => $u['estado'] === 'activo')) ?>
                        </div>
                        <div class="stat-label">Usuarios Activos</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 8% desde el mes pasado
                        </div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-value">
                            <?= count(array_filter($usuarios, fn($u) => $u['estado'] === 'inactivo')) ?>
                        </div>
                        <div class="stat-label">Usuarios Inactivos</div>
                        <div class="stat-change negative">
                            <i class="fas fa-arrow-down"></i> 3% desde el mes pasado
                        </div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-value">
                            <?= count(array_filter($usuarios, fn($u) => $u['estado'] === 'suspendido')) ?>
                        </div>
                        <div class="stat-label">Usuarios Suspendidos</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-down"></i> 5% desde el mes pasado
                        </div>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-filter"></i> Filtros Avanzados</h2>
                        <a href="listar.php" class="btn btn-sm btn-outline">
                            <i class="fas fa-sync-alt"></i> Restablecer
                        </a>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="filter-form">
                            <input type="hidden" name="page" value="1">
                            <div class="form-row">
                                <div class="form-group" style="flex: 2;">
                                    <input type="text" name="search" placeholder="Buscar por nombre, apellidos o email..." 
                                           class="form-control" value="<?= htmlspecialchars($search) ?>">
                                </div>
                                
                                <div class="form-group">
                                    <select name="status" class="form-control">
                                        <option value="">Todos los estados</option>
                                        <option value="activo" <?= $status == 'activo' ? 'selected' : '' ?>>Activo</option>
                                        <option value="inactivo" <?= $status == 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                        <option value="suspendido" <?= $status == 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <select name="role" class="form-control">
                                        <option value="">Todos los roles</option>
                                        <?php foreach ($roles as $rol): ?>
                                            <option value="<?= htmlspecialchars($rol) ?>" <?= $role == $rol ? 'selected' : '' ?>>
                                                <?= ucfirst(htmlspecialchars($rol)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group" style="display: flex; align-items: flex-end;">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de usuarios -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list-ul"></i> Listado de Usuarios</h2>
                        <div class="header-actions">
                            <a href="crear.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Nuevo Usuario
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($usuarios)): ?>
                            <div class="empty-state">
                                <i class="fas fa-user-slash"></i>
                                <h3>No se encontraron usuarios</h3>
                                <p>No hay usuarios que coincidan con tus criterios de búsqueda</p>
                                <a href="listar.php" class="btn btn-primary">
                                    <i class="fas fa-sync-alt"></i> Restablecer filtros
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Usuario</th>
                                            <th>Contacto</th>
                                            <th>Rol</th>
                                            <th>Estado</th>
                                            <th>Último Acceso</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($usuarios as $usuario): ?>
                                            <tr>
                                                <td>
                                                    <div class="user-info">
                                                        <?php if (!empty($usuario['foto_perfil'])): ?>
                                                            <img src="../../assets/img/users/<?= htmlspecialchars($usuario['foto_perfil']) ?>" 
                                                                 alt="Foto de perfil" class="user-avatar-sm">
                                                        <?php else: ?>
                                                            <div class="avatar-placeholder">
                                                                <?= strtoupper(substr($usuario['nombre'], 0, 1)) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="user-details">
                                                            <span class="user-name"><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidos']) ?></span>
                                                            <span class="user-email">ID: <?= htmlspecialchars($usuario['id']) ?></span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="user-details">
                                                        <span><?= htmlspecialchars($usuario['email']) ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-primary">
                                                        <?= ucfirst(htmlspecialchars($usuario['rol_nombre'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= 
                                                        $usuario['estado'] == 'activo' ? 'success' : 
                                                        ($usuario['estado'] == 'inactivo' ? 'warning' : 'danger')
                                                    ?>">
                                                        <?= ucfirst(htmlspecialchars($usuario['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?= $usuario['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) : 'Nunca' ?>
                                                </td>
                                                <td>
                                                    <div class="actions-container">
                                                        <a href="editar.php?id=<?= $usuario['id'] ?>" class="btn-icon" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="eliminar.php?id=<?= $usuario['id'] ?>" class="btn-icon" title="Eliminar" 
                                                           onclick="return confirm('¿Estás seguro de eliminar este usuario?')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Paginación -->
                            <div class="pagination-container" style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem;">
                                <div class="page-info">
                                    Mostrando <?= min(($page - 1) * $perPage + 1, $totalUsuarios) ?> - 
                                    <?= min($page * $perPage, $totalUsuarios) ?> de <?= $totalUsuarios ?> usuarios
                                </div>
                                
                                <div class="pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-angle-double-left"></i>
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-angle-left"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $start = max(1, $page - 2);
                                    $end = min($totalPages, $page + 2);
                                    
                                    if ($start > 1): ?>
                                        <span class="btn btn-sm btn-outline disabled">...</span>
                                    <?php endif;
                                    
                                    for ($i = $start; $i <= $end; $i++): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                           class="btn btn-sm <?= $i == $page ? 'btn-primary' : 'btn-outline' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor;
                                    
                                    if ($end < $totalPages): ?>
                                        <span class="btn btn-sm btn-outline disabled">...</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-angle-right"></i>
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-angle-double-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../../assets/js/main.js"></script>
    <script>
        // Mostrar overlay de carga al hacer clic en enlaces de acción
        document.querySelectorAll('a[href*="suspend_user"], a[href*="activate_user"], a[href*="eliminar"]').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.getAttribute('onclick') && !confirm(this.getAttribute('onclick').replace('return ', ''))) {
                    e.preventDefault();
                    return false;
                }
                
                document.getElementById('loadingOverlay').classList.add('active');
            });
        });

        // Efecto hover para las filas de la tabla
        document.querySelectorAll('.table tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(5px)';
                this.style.boxShadow = 'var(--shadow-sm)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
                this.style.boxShadow = 'none';
            });
        });

        // Actualizar los parámetros de paginación cuando se aplican filtros
        document.querySelector('.filter-form').addEventListener('submit', function() {
            document.getElementById('loadingOverlay').classList.add('active');
        });
    </script>
</body>
</html>
