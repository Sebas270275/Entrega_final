<?php
require_once '../includes/auth.php';
requireRole('entrenador');

// Conexión a la base de datos
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Obtener ID del entrenador logueado
$entrenador_id = $_SESSION['user_id'];

// Consultas para obtener datos reales
try {
    // Total de clientes activos asignados
    $query_clientes = "SELECT COUNT(*) as total FROM entrenador_clientes WHERE entrenador_id = :entrenador_id AND estado = 'activo'";
    $stmt_clientes = $db->prepare($query_clientes);
    $stmt_clientes->bindParam(':entrenador_id', $entrenador_id);
    $stmt_clientes->execute();
    $total_clientes = $stmt_clientes->fetch(PDO::FETCH_ASSOC)['total'];

    // Sesiones programadas para hoy
    $hoy = date('Y-m-d');
    $query_sesiones_hoy = "SELECT COUNT(*) as total FROM sesiones_entrenamiento 
                          WHERE entrenador_id = :entrenador_id AND fecha = :hoy 
                          AND estado IN ('programada', 'confirmada')";
    $stmt_sesiones = $db->prepare($query_sesiones_hoy);
    $stmt_sesiones->bindParam(':entrenador_id', $entrenador_id);
    $stmt_sesiones->bindParam(':hoy', $hoy);
    $stmt_sesiones->execute();
    $total_sesiones_hoy = $stmt_sesiones->fetch(PDO::FETCH_ASSOC)['total'];

    // Rutinas creadas por el entrenador
    $query_rutinas = "SELECT COUNT(*) as total FROM contenido_entrenamiento 
                     WHERE entrenador_id = :entrenador_id AND tipo = 'rutina' AND estado = 'activo'";
    $stmt_rutinas = $db->prepare($query_rutinas);
    $stmt_rutinas->bindParam(':entrenador_id', $entrenador_id);
    $stmt_rutinas->execute();
    $total_rutinas = $stmt_rutinas->fetch(PDO::FETCH_ASSOC)['total'];

    // Valoración promedio (usando datos de sesiones completadas como proxy)
    $query_valoracion = "SELECT 
        COUNT(*) as total_sesiones,
        SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as sesiones_completadas
    FROM sesiones_entrenamiento 
    WHERE entrenador_id = :entrenador_id";
    $stmt_valoracion = $db->prepare($query_valoracion);
    $stmt_valoracion->bindParam(':entrenador_id', $entrenador_id);
    $stmt_valoracion->execute();
    $valoracion_data = $stmt_valoracion->fetch(PDO::FETCH_ASSOC);
    
    if ($valoracion_data['total_sesiones'] > 0) {
        $tasa_completadas = ($valoracion_data['sesiones_completadas'] / $valoracion_data['total_sesiones']) * 100;
        $valoracion_promedio = number_format(3 + ($tasa_completadas / 100 * 2), 1); // Escala 3-5
    } else {
        $valoracion_promedio = "4.5";
    }

    // Próximas sesiones (próximos 7 días)
    $fecha_fin = date('Y-m-d', strtotime('+7 days'));
    $query_proximas_sesiones = "SELECT 
        se.*,
        u.nombre as cliente_nombre,
        u.apellidos as cliente_apellidos,
        u.foto_perfil
    FROM sesiones_entrenamiento se
    INNER JOIN usuarios u ON se.usuario_id = u.id
    WHERE se.entrenador_id = :entrenador_id 
    AND se.fecha BETWEEN :hoy AND :fecha_fin
    AND se.estado IN ('programada', 'confirmada')
    ORDER BY se.fecha ASC, se.hora_inicio ASC
    LIMIT 10";
    
    $stmt_sesiones_proximas = $db->prepare($query_proximas_sesiones);
    $stmt_sesiones_proximas->bindParam(':entrenador_id', $entrenador_id);
    $stmt_sesiones_proximas->bindParam(':hoy', $hoy);
    $stmt_sesiones_proximas->bindParam(':fecha_fin', $fecha_fin);
    $stmt_sesiones_proximas->execute();
    $proximas_sesiones = $stmt_sesiones_proximas->fetchAll(PDO::FETCH_ASSOC);

    // Progreso de clientes (últimas mediciones) - CONSULTA CORREGIDA
    $query_progreso_clientes = "SELECT 
        u.id,
        u.nombre,
        u.apellidos,
        u.foto_perfil,
        pu.peso,
        pu.altura,
        pu.fecha,
        pu.grasa_corporal,
        pu.musculo,
        pu.notas
    FROM entrenador_clientes ec
    INNER JOIN usuarios u ON ec.usuario_id = u.id
    LEFT JOIN progreso_usuarios pu ON u.id = pu.usuario_id
    WHERE ec.entrenador_id = :entrenador_id
    AND ec.estado = 'activo'
    AND (pu.fecha = (SELECT MAX(fecha) FROM progreso_usuarios WHERE usuario_id = u.id) OR pu.id IS NOT NULL)
    ORDER BY pu.fecha DESC
    LIMIT 3";
    
    $stmt_progreso = $db->prepare($query_progreso_clientes);
    $stmt_progreso->bindParam(':entrenador_id', $entrenador_id);
    $stmt_progreso->execute();
    $progreso_clientes = $stmt_progreso->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // En caso de error, usar valores por defecto
    error_log("Error en dashboard: " . $e->getMessage());
    $total_clientes = 0;
    $total_sesiones_hoy = 0;
    $total_rutinas = 0;
    $valoracion_promedio = "0.0";
    $proximas_sesiones = [];
    $progreso_clientes = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Entrenador | PowerGym</title>
    
    <!-- Preload critical resources -->
    <link rel="preload" href="../assets/css/style.css" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Primary Meta Tags -->
    <meta name="theme-color" content="#1a237e">
    <meta name="description" content="Panel profesional de entrenadores PowerGym">
    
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
        
        /* ========== Stats Grid mejorado ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            display: flex;
            align-items: center;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1.5rem;
            flex-shrink: 0;
            background-color: rgba(26, 35, 126, 0.1);
            color: var(--primary);
        }
        
        .stat-info h3 {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0 0 0.25rem;
            color: var(--primary);
        }
        
        .stat-info p {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin: 0;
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
        
        /* ========== Progress Grid mejorado ========== */
        .progress-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .progress-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-top: 3px solid var(--primary);
        }
        
        .progress-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .progress-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .progress-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 1rem;
            border: 2px solid rgba(0, 0, 0, 0.05);
        }
        
        .progress-header h4 {
            font-weight: 600;
            margin: 0 0 0.25rem;
        }
        
        .progress-header p {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin: 0;
        }
        
        .progress-bar-container {
            margin-top: 1rem;
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            margin-bottom: 0.5rem;
            position: relative;
            overflow: hidden;
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .progress-bar-fill {
            height: 100%;
            border-radius: 4px;
            width: 0;
            transition: width 1.5s cubic-bezier(0.65, 0, 0.35, 1);
        }
        
        .progress-percentage {
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-align: right;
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
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .progress-grid {
                grid-template-columns: 1fr;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .content {
                padding: 1rem;
            }
        }
        
        /* ========== Progress metrics ========== */
        .progress-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .metric {
            text-align: center;
            padding: 0.5rem;
            background: rgba(0, 0, 0, 0.02);
            border-radius: var(--border-radius);
        }
        
        .metric-value {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--primary);
        }
        
        .metric-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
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
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <li>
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
                <h1><i class="fas fa-tachometer-alt"></i> Resumen del Entrenador</h1>
                <div class="header-actions">
                    <span class="current-date"><?php echo date('l, j F Y'); ?></span>
                </div>
            </header>
            
            <div class="content">
                <!-- Estadísticas rápidas -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_clientes; ?></h3>
                            <p>Clientes Activos</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(0, 200, 83, 0.1); color: var(--success);">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_sesiones_hoy; ?></h3>
                            <p>Sesiones Hoy</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(255, 145, 0, 0.1); color: var(--warning);">
                            <i class="fas fa-dumbbell"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_rutinas; ?></h3>
                            <p>Rutinas Creadas</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(255, 171, 0, 0.1); color: var(--secondary-dark);">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $valoracion_promedio; ?></h3>
                            <p>Valoración Promedio</p>
                        </div>
                    </div>
                </div>
                
                <!-- Próximas sesiones -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-day"></i> Próximas Sesiones</h2>
                        <a href="sesiones.php" class="btn-link">Ver Todas <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (count($proximas_sesiones) > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>Fecha/Hora</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proximas_sesiones as $sesion): 
                                        $fecha_sesion = date('d/m/Y', strtotime($sesion['fecha']));
                                        $hora_inicio = date('H:i', strtotime($sesion['hora_inicio']));
                                        $es_hoy = $sesion['fecha'] == $hoy;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <?php if ($sesion['foto_perfil']): ?>
                                                    <img src="../assets/img/users/<?php echo htmlspecialchars($sesion['foto_perfil']); ?>" alt="Foto cliente" class="user-avatar">
                                                <?php else: ?>
                                                    <div class="avatar-placeholder">
                                                        <?php echo substr(explode(' ', $sesion['cliente_nombre'])[0], 0, 1); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($sesion['cliente_nombre'] . ' ' . $sesion['cliente_apellidos']); ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($es_hoy): ?>
                                                <strong>Hoy, <?php echo $hora_inicio; ?></strong>
                                            <?php else: ?>
                                                <?php echo $fecha_sesion . ', ' . $hora_inicio; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $badge_class = '';
                                            switch($sesion['estado']) {
                                                case 'confirmada':
                                                    $badge_class = 'badge-success';
                                                    break;
                                                case 'programada':
                                                    $badge_class = 'badge-primary';
                                                    break;
                                                case 'cancelada':
                                                    $badge_class = 'badge-error';
                                                    break;
                                                default:
                                                    $badge_class = 'badge-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($sesion['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn-icon" title="Ver detalles"><i class="fas fa-eye"></i></button>
                                            <button class="btn-icon" title="Editar sesión"><i class="fas fa-edit"></i></button>
                                            <button class="btn-icon" title="Enviar recordatorio"><i class="fas fa-bell"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No hay sesiones programadas</h3>
                            <p>No tienes sesiones programadas para los próximos días.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Progreso reciente de clientes -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-line"></i> Progreso Reciente de Clientes</h2>
                        <a href="progreso_clientes.php" class="btn-link">Ver Todos <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (count($progreso_clientes) > 0): ?>
                        <div class="progress-grid">
                            <?php 
                            $colors = ['var(--primary)', 'var(--success)', 'var(--warning)'];
                            $color_index = 0;
                            foreach ($progreso_clientes as $cliente): 
                                // Calcular progreso basado en datos reales
                                $progreso = 50; // Valor por defecto
                                if ($cliente['peso']) {
                                    // Lógica simple para calcular progreso (puedes ajustarla)
                                    $progreso = min(100, max(10, (100 - ($cliente['peso'] - 70) * 2)));
                                }
                                $color = $colors[$color_index % count($colors)];
                                $color_index++;
                            ?>
                            <div class="progress-card">
                                <div class="progress-header">
                                    <img src="<?php echo $cliente['foto_perfil'] ? '../assets/img/users/' . htmlspecialchars($cliente['foto_perfil']) : '../assets/img/default-profile.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($cliente['nombre']); ?>" 
                                         class="progress-avatar">
                                    <div>
                                        <h4><?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellidos']); ?></h4>
                                        <p>Último registro: <?php echo $cliente['fecha'] ? date('d/m/Y', strtotime($cliente['fecha'])) : 'Sin datos'; ?></p>
                                    </div>
                                </div>
                                
                                <div class="progress-metrics">
                                    <?php if ($cliente['peso']): ?>
                                    <div class="metric">
                                        <div class="metric-value"><?php echo $cliente['peso']; ?> kg</div>
                                        <div class="metric-label">Peso</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($cliente['altura']): ?>
                                    <div class="metric">
                                        <div class="metric-value"><?php echo $cliente['altura']; ?> cm</div>
                                        <div class="metric-label">Altura</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($cliente['grasa_corporal']): ?>
                                    <div class="metric">
                                        <div class="metric-value"><?php echo $cliente['grasa_corporal']; ?>%</div>
                                        <div class="metric-label">Grasa</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($cliente['musculo']): ?>
                                    <div class="metric">
                                        <div class="metric-value"><?php echo $cliente['musculo']; ?>%</div>
                                        <div class="metric-label">Músculo</div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="progress-bar-container">
                                    <div class="progress-bar">
                                        <div class="progress-bar-fill" style="width: <?php echo $progreso; ?>%; background-color: <?php echo $color; ?>;"></div>
                                    </div>
                                    <div class="progress-percentage">Progreso general: <?php echo $progreso; ?>%</div>
                                </div>
                                
                                <?php if ($cliente['notas']): ?>
                                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(0,0,0,0.05);">
                                    <small style="color: var(--text-secondary);"><strong>Notas:</strong> <?php echo htmlspecialchars($cliente['notas']); ?></small>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-slash"></i>
                            <h3>No hay clientes asignados</h3>
                            <p>No tienes clientes asignados o no han registrado progreso aún.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    
    <script>
        // Animación de las barras de progreso
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-bar-fill');
            
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                
                setTimeout(() => {
                    bar.style.width = width;
                    bar.style.transition = 'width 1.5s cubic-bezier(0.65, 0, 0.35, 1)';
                }, 100);
            });
            
            // Mostrar fecha actual
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.querySelector('.current-date').textContent = new Date().toLocaleDateString('es-ES', options);
        });
    </script>
</body>
</html>