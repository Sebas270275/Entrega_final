<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('entrenador');

// Parámetros de filtrado
$filtro_fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener sesiones del entrenador
    $sql = "SELECT s.id, s.fecha, s.hora_inicio, s.hora_fin, s.estado, s.notas,
    CONCAT(u.nombre, ' ', u.apellidos) AS nombre_cliente,
    u.foto_perfil AS foto_cliente,
    m.nombre AS membresia
    FROM sesiones_entrenamiento s
    JOIN usuarios u ON s.usuario_id = u.id
    LEFT JOIN usuario_membresias um ON u.id = um.usuario_id AND um.estado = 'activa'
    LEFT JOIN membresias m ON um.membresia_id = m.id
    WHERE s.entrenador_id = :entrenador_id";
    
    $params = [':entrenador_id' => $_SESSION['user_id']];
    
    if (!empty($filtro_fecha)) {
        $sql .= " AND DATE(s.fecha) = :fecha";
        $params[':fecha'] = $filtro_fecha;
    }
    
    if (!empty($filtro_estado)) {
        $sql .= " AND s.estado = :estado";
        $params[':estado'] = $filtro_estado;
    }
    
    $sql .= " ORDER BY s.fecha, s.hora_inicio";
    
    $stmt = $conn->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $sesiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener clientes asignados al entrenador
    $stmt_clientes = $conn->prepare("SELECT u.id, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo
                                FROM usuarios u
                                JOIN entrenador_clientes ec ON u.id = ec.usuario_id
                                WHERE ec.entrenador_id = :entrenador_id AND ec.estado = 'activo'
                                ORDER BY nombre_completo");
    
    $stmt_clientes->bindParam(':entrenador_id', $_SESSION['user_id']);
    $stmt_clientes->execute();
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}

// Estados para el select
$estados = [
    'programada' => 'Programada',
    'completada' => 'Completada',
    'cancelada' => 'Cancelada',
    'no_show' => 'No Show'
];

// Procesar acciones (crear, editar, eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create':
                    $stmt = $conn->prepare("INSERT INTO sesiones_entrenamiento (usuario_id, entrenador_id, fecha, hora_inicio, hora_fin, estado, notas) 
                                          VALUES (:usuario_id, :entrenador_id, :fecha, :hora_inicio, :hora_fin, :estado, :notas)");
                    $stmt->execute([
                        ':usuario_id' => $_POST['cliente_id'],
                        ':entrenador_id' => $_SESSION['user_id'],
                        ':fecha' => $_POST['fecha'],
                        ':hora_inicio' => $_POST['hora_inicio'],
                        ':hora_fin' => $_POST['hora_fin'],
                        ':estado' => $_POST['estado'],
                        ':notas' => $_POST['notas'] ?? ''
                    ]);
                    $success = "Sesión creada correctamente";
                    break;
                    
                case 'update':
                    $stmt = $conn->prepare("UPDATE sesiones_entrenamiento 
                                          SET usuario_id = :usuario_id, fecha = :fecha, hora_inicio = :hora_inicio, 
                                          hora_fin = :hora_fin, estado = :estado, notas = :notas 
                                          WHERE id = :id AND entrenador_id = :entrenador_id");
                    $stmt->execute([
                        ':usuario_id' => $_POST['cliente_id'],
                        ':fecha' => $_POST['fecha'],
                        ':hora_inicio' => $_POST['hora_inicio'],
                        ':hora_fin' => $_POST['hora_fin'],
                        ':estado' => $_POST['estado'],
                        ':notas' => $_POST['notas'] ?? '',
                        ':id' => $_POST['id'],
                        ':entrenador_id' => $_SESSION['user_id']
                    ]);
                    $success = "Sesión actualizada correctamente";
                    break;
                    
                case 'delete':
                    $stmt = $conn->prepare("DELETE FROM sesiones_entrenamiento WHERE id = :id AND entrenador_id = :entrenador_id");
                    $stmt->execute([
                        ':id' => $_POST['id'],
                        ':entrenador_id' => $_SESSION['user_id']
                    ]);
                    $success = "Sesión eliminada correctamente";
                    break;
            }
            
            // Redirigir para evitar reenvío del formulario
            header("Location: sesiones.php?success=" . urlencode($success));
            exit;
        }
    } catch (PDOException $e) {
        $error = "Error al procesar la solicitud: " . $e->getMessage();
    }
}

// Obtener datos de una sesión específica para editar
if (isset($_GET['get_session']) && is_numeric($_GET['get_session'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM sesiones_entrenamiento WHERE id = :id AND entrenador_id = :entrenador_id");
        $stmt->execute([
            ':id' => $_GET['get_session'],
            ':entrenador_id' => $_SESSION['user_id']
        ]);
        $sesion_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($sesion_data) {
            header('Content-Type: application/json');
            echo json_encode($sesion_data);
            exit;
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Error al obtener datos de la sesión']);
        exit;
    }
}

// Mostrar mensajes de éxito
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Sesiones | PowerGym</title>
    
    <!-- Preload critical resources -->
    <link rel="preload" href="../assets/css/style.css" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Primary Meta Tags -->
    <meta name="theme-color" content="#1a237e">
    <meta name="description" content="Gestión de sesiones de entrenamiento PowerGym">
    
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #1a237e;
            --primary-light: #534bae;
            --primary-dark: #000051;
            --secondary: #ffab00;
            --secondary-light: #ffdd4b;
            --secondary-dark: #c67c00;
            --success: #00c853;
            --info: #00b8d4;
            --warning: #ff9100;
            --error: #d50000;
            --text-primary: #212121;
            --text-secondary: #757575;
            --bg-light: #f5f5f7;
            --bg-dark: #121212;
            --border-radius: 8px;
            --box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        /* ========== Estilos generales mejorados ========== */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-primary);
            line-height: 1.6;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* ========== Sidebar con color original del dashboard ========== */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: fixed;
            height: 100vh;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1rem;
            border: 3px solid rgba(255, 255, 255, 0.2);
        }
        
        .sidebar-header h3 {
            margin: 0.5rem 0 0.25rem;
            font-weight: 500;
            font-size: 1.1rem;
            color: white;
        }
        
        .sidebar-header p {
            margin: 0;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin: 0.25rem 1rem;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .sidebar-nav li:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-nav li.active {
            background: var(--secondary);
        }
        
        .sidebar-nav li.active a {
            color: var(--primary-dark);
            font-weight: 500;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            color: white;
            text-decoration: none;
            font-size: 0.9375rem;
        }
        
        .sidebar-nav a:hover {
            color: white;
        }
        
        .sidebar-nav i {
            width: 24px;
            text-align: center;
            margin-right: 1rem;
            font-size: 1.1rem;
        }
        
        /* ========== Main Content mejorado ========== */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background-color: var(--bg-light);
            min-height: 100vh;
        }
        
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .main-header h1 {
            font-size: 1.8rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .current-date {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-right: 1.5rem;
        }
        
        /* ========== Cards mejoradas ========== */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
        }
        
        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* ========== Filtros mejorados ========== */
        .filter-form {
            background-color: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
        }
        
        .form-row {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            font-size: 0.9rem;
            background-color: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }
        
        /* ========== Tabla mejorada ========== */
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        
        .table th {
            background-color: var(--primary);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 500;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: rgba(26, 35, 126, 0.03);
        }
        
        /* ========== User info mejorado ========== */
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 1rem;
        }
        
        .avatar-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        /* ========== Badges mejorados ========== */
        .badge {
            display: inline-block;
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-primary {
            background-color: rgba(26, 35, 126, 0.1);
            color: var(--primary);
        }
        
        .badge-success {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success);
        }
        
        .badge-secondary {
            background-color: rgba(117, 117, 117, 0.1);
            color: var(--text-secondary);
        }
        
        .badge-error {
            background-color: rgba(213, 0, 0, 0.1);
            color: var(--error);
        }
        
        .badge-warning {
            background-color: rgba(255, 145, 0, 0.1);
            color: var(--warning);
        }
        
        /* ========== Botones mejorados ========== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.65rem 1.25rem;
            border-radius: var(--border-radius);
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.2);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid rgba(0, 0, 0, 0.1);
            color: var(--text-secondary);
        }
        
        .btn-outline:hover {
            background-color: rgba(0, 0, 0, 0.02);
            border-color: var(--primary-light);
            color: var(--primary);
        }
        
        .btn-icon {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 1rem;
            padding: 0.5rem;
            border-radius: 50%;
            transition: var(--transition);
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: var(--primary);
            transform: scale(1.1);
        }
        
        .btn-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
        }
        
        .btn-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .btn-link i {
            margin-left: 0.5rem;
            font-size: 0.75rem;
        }
        
        /* ========== Modal mejorado ========== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(3px);
        }
        
        .modal-content {
            background-color: white;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 600px;
            padding: 2rem;
            position: relative;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
            transition: var(--transition);
            background: none;
            border: none;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close-modal:hover {
            color: var(--primary);
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        /* ========== Empty state mejorado ========== */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--primary-light);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }
        
        .empty-state p {
            margin-bottom: 1.5rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* ========== Alertas mejoradas ========== */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.9rem;
        }
        
        .alert-error {
            background-color: rgba(213, 0, 0, 0.1);
            color: var(--error);
            border-left: 3px solid var(--error);
        }
        
        .alert-success {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success);
            border-left: 3px solid var(--success);
        }
        
        /* ========== Responsive mejorado ========== */
        @media (max-width: 992px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .form-row {
                flex-direction: column;
                gap: 1rem;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .table th, 
            .table td {
                padding: 0.75rem 0.5rem;
            }
            
            .table-responsive {
                border: 1px solid rgba(0, 0, 0, 0.05);
                border-radius: var(--border-radius);
            }
        }
        
        @media (max-width: 576px) {
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-actions {
                display: flex;
                flex-direction: column;
                gap: 1rem;
                width: 100%;
            }
            
            .current-date {
                margin-right: 0;
                margin-bottom: 0.5rem;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/entrenador.jfif" alt="Foto de perfil" class="profile-img">
                    <h3><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                    <p>Entrenador Certificado</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="active">
                        <a href="sesiones.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>Sesiones</span>
                        </a>
                    </li>
                    <li>
                        <a href="contenidos.php">
                            <i class="fas fa-dumbbell"></i>
                            <span>Contenidos</span>
                        </a>
                    </li>
                    <li>
                        <a href="progreso_clientes.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Progreso Clientes</span>
                        </a>
                    </li>
                    <li>
                        <a href="../auth/logout.php">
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
                <h1><i class="fas fa-calendar-check"></i> Mis Sesiones</h1>
                <div class="header-actions">
                    <span class="current-date"><?php echo date('l, j F Y'); ?></span>
                    <a href="#" class="btn btn-primary" id="nuevaSesionBtn">
                        <i class="fas fa-plus"></i> Nueva Sesión
                    </a>
                </div>
            </header>
            
            <div class="content">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-filter"></i> Filtros</h2>
                    </div>
                    <div class="card-body">
                        <form class="filter-form" method="GET" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="fecha">Fecha</label>
                                    <input type="date" id="fecha" name="fecha" class="form-control" value="<?php echo $filtro_fecha; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="estado">Estado</label>
                                    <select id="estado" name="estado" class="form-control">
                                        <option value="">Todos</option>
                                        <?php foreach ($estados as $valor => $texto): ?>
                                            <option value="<?php echo $valor; ?>" <?php echo $filtro_estado == $valor ? 'selected' : ''; ?>>
                                                <?php echo $texto; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group" style="align-self: flex-end;">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filtrar
                                    </button>
                                    <a href="sesiones.php" class="btn btn-outline">
                                        <i class="fas fa-sync"></i> Limpiar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Sesiones</h2>
                        <span class="current-date"><?php echo date('l, j F Y'); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($sesiones)): ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <h3>No hay sesiones programadas</h3>
                                <p>No se encontraron sesiones para los filtros seleccionados.</p>
                                <button id="nuevaSesionBtn2" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Crear Nueva Sesión
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th>
                                            <th>Fecha/Hora</th>
                                            <th>Membresía</th>
                                            <th>Estado</th>
                                            <th>Notas</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sesiones as $sesion): ?>
                                            <tr>
                                                <td>
                                                    <div class="user-info">
                                                        <?php if ($sesion['foto_cliente']): ?>
                                                            <img src="../assets/img/profiles/<?php echo htmlspecialchars($sesion['foto_cliente']); ?>" alt="Foto cliente" class="user-avatar">
                                                        <?php else: ?>
                                                            <div class="avatar-placeholder">
                                                                <?php echo substr(explode(' ', $sesion['nombre_cliente'])[0], 0, 1); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($sesion['nombre_cliente']); ?></strong>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong><?php echo date('d/m/Y', strtotime($sesion['fecha'])); ?></strong><br>
                                                    <?php echo date('H:i', strtotime($sesion['hora_inicio'])) . ' - ' . date('H:i', strtotime($sesion['hora_fin'])); ?>
                                                </td>
                                                <td><?php echo $sesion['membresia'] ? htmlspecialchars($sesion['membresia']) : 'N/A'; ?></td>
                                                <td>
                                                    <?php 
                                                        $badge_class = [
                                                            'programada' => 'badge-primary',
                                                            'completada' => 'badge-success',
                                                            'cancelada' => 'badge-secondary',
                                                            'no_show' => 'badge-error'
                                                        ];
                                                    ?>
                                                    <span class="badge <?php echo $badge_class[$sesion['estado']] ?? 'badge-secondary'; ?>">
                                                        <?php echo $estados[$sesion['estado']] ?? $sesion['estado']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars(substr($sesion['notas'] ?? '', 0, 30)); ?><?php echo strlen($sesion['notas'] ?? '') > 30 ? '...' : ''; ?></td>
                                                <td>
                                                    <button class="btn-icon" title="Editar" onclick="editarSesion(<?php echo $sesion['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn-icon" title="Eliminar" onclick="confirmarEliminarSesion(<?php echo $sesion['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <button class="btn-icon" title="Ver detalles" onclick="verDetalles(<?php echo $sesion['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para nueva/editar sesión -->
    <div class="modal" id="sesionModal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modalTitle">Nueva Sesión</h2>
            <form id="sesionForm" method="POST">
                <input type="hidden" id="sesionId" name="id" value="">
                <input type="hidden" id="actionType" name="action" value="create">
                
                <div class="form-group">
                    <label class="form-label" for="cliente_id">Cliente</label>
                    <select id="cliente_id" name="cliente_id" class="form-control" required>
                        <option value="">Seleccione un cliente...</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nombre_completo']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="fecha_sesion">Fecha</label>
                        <input type="date" id="fecha_sesion" name="fecha" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="hora_inicio">Hora Inicio</label>
                        <input type="time" id="hora_inicio" name="hora_inicio" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="hora_fin">Hora Fin</label>
                        <input type="time" id="hora_fin" name="hora_fin" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="estado_sesion">Estado</label>
                    <select id="estado_sesion" name="estado" class="form-control" required>
                        <?php foreach ($estados as $valor => $texto): ?>
                            <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="notas">Notas</label>
                    <textarea id="notas" name="notas" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group" style="text-align: right;">
                    <button type="button" class="btn btn-outline close-modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Formulario oculto para eliminar -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId" value="">
    </form>
    
    <script src="../assets/js/main.js"></script>
    <script>
        // Mostrar modal para nueva sesión
        document.getElementById('nuevaSesionBtn').addEventListener('click', function(e) {
            e.preventDefault();
            showSessionModal();
        });
        
        document.getElementById('nuevaSesionBtn2')?.addEventListener('click', function(e) {
            e.preventDefault();
            showSessionModal();
        });
        
        function showSessionModal() {
            document.getElementById('modalTitle').textContent = 'Nueva Sesión';
            document.getElementById('sesionForm').reset();
            document.getElementById('sesionId').value = '';
            document.getElementById('actionType').value = 'create';
            // Establecer fecha actual por defecto
            document.getElementById('fecha_sesion').value = new Date().toISOString().split('T')[0];
            document.getElementById('sesionModal').style.display = 'flex';
        }
        
        // Cerrar modal
        document.querySelectorAll('.close-modal').forEach(function(element) {
            element.addEventListener('click', function() {
                document.getElementById('sesionModal').style.display = 'none';
            });
        });
        
        // Cerrar modal al hacer clic fuera del contenido
        document.getElementById('sesionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
        
        // Editar sesión
        function editarSesion(id) {
            fetch(`sesiones.php?get_session=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        return;
                    }
                    
                    document.getElementById('modalTitle').textContent = 'Editar Sesión';
                    document.getElementById('sesionId').value = data.id;
                    document.getElementById('actionType').value = 'update';
                    document.getElementById('cliente_id').value = data.usuario_id;
                    document.getElementById('fecha_sesion').value = data.fecha;
                    document.getElementById('hora_inicio').value = data.hora_inicio;
                    document.getElementById('hora_fin').value = data.hora_fin;
                    document.getElementById('estado_sesion').value = data.estado;
                    document.getElementById('notas').value = data.notas || '';
                    
                    document.getElementById('sesionModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos de la sesión');
                });
        }
        
        // Ver detalles
        function verDetalles(id) {
            alert('Funcionalidad de detalles en desarrollo para sesión ' + id);
        }
        
        // Confirmar eliminación de sesión
        function confirmarEliminarSesion(id) {
            if (confirm('¿Estás seguro de eliminar esta sesión?')) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
        
        // Mostrar fecha actual
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.querySelector('.current-date').textContent = new Date().toLocaleDateString('es-ES', options);
    </script>
</body>
</html>