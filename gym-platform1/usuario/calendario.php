<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('usuario');

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // PROCESAR NUEVA RESERVA
    $success = '';
    $error = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservar'])) {
        $horario_id = $_POST['horario_id'];
        $fecha_reserva = $_POST['fecha_reserva'];
        $user_id = $_SESSION['user_id'];
        
        // Verificar si ya existe una reserva para este horario y fecha
        $stmt_check = $conn->prepare("
            SELECT id FROM reservas 
            WHERE usuario_id = ? AND horario_clase_id = ? AND fecha_reserva = ? AND estado != 'cancelada'
        ");
        $stmt_check->execute([$user_id, $horario_id, $fecha_reserva]);
        
        if ($stmt_check->rowCount() > 0) {
            $error = 'Ya tienes una reserva para esta clase en la fecha seleccionada.';
        } else {
            // Verificar disponibilidad de cupos
            $stmt_capacity = $conn->prepare("
                SELECT c.capacidad_max, 
                       (SELECT COUNT(*) FROM reservas r 
                        WHERE r.horario_clase_id = h.id 
                        AND r.fecha_reserva = ? 
                        AND r.estado != 'cancelada') as reservas_count
                FROM horarios_clases h
                JOIN clases c ON h.clase_id = c.id
                WHERE h.id = ?
            ");
            $stmt_capacity->execute([$fecha_reserva, $horario_id]);
            $capacidad = $stmt_capacity->fetch(PDO::FETCH_ASSOC);
            
            if ($capacidad && $capacidad['reservas_count'] < $capacidad['capacidad_max']) {
                // Crear la reserva
                $stmt_reserva = $conn->prepare("
                    INSERT INTO reservas (usuario_id, horario_clase_id, fecha_reserva, estado, asistencia)
                    VALUES (?, ?, ?, 'confirmada', 0)
                ");
                if ($stmt_reserva->execute([$user_id, $horario_id, $fecha_reserva])) {
                    $success = '¡Reserva creada exitosamente!';
                    // Recargar la página para mostrar la nueva reserva
                    header("Location: calendario.php?success=reserva_creada");
                    exit();
                } else {
                    $error = 'Error al crear la reserva.';
                }
            } else {
                $error = 'No hay cupos disponibles para esta clase.';
            }
        }
    }
    
    // Obtener reservas del usuario con mejor estructura
    $stmt = $conn->prepare("
        SELECT r.id, r.fecha_reserva, r.estado, r.asistencia, 
               h.dia_semana, h.hora_inicio, h.hora_fin, h.sala,
               c.nombre AS nombre_clase, c.descripcion,
               CONCAT(e.nombre, ' ', e.apellidos) AS nombre_entrenador
        FROM reservas r
        JOIN horarios_clases h ON r.horario_clase_id = h.id
        JOIN clases c ON h.clase_id = c.id
        LEFT JOIN entrenadores e ON c.entrenador_id = e.id
        WHERE r.usuario_id = :usuario_id
        ORDER BY r.fecha_reserva DESC, h.hora_inicio
    ");
    
    $stmt->bindParam(':usuario_id', $_SESSION['user_id']);
    $stmt->execute();
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Estadísticas de reservas
    $stats = [
        'total' => count($reservas),
        'confirmadas' => count(array_filter($reservas, fn($r) => $r['estado'] === 'confirmada')),
        'asistencias' => count(array_filter($reservas, fn($r) => $r['asistencia'] == 1)),
        'canceladas' => count(array_filter($reservas, fn($r) => $r['estado'] === 'cancelada'))
    ];
    
    // Obtener clases disponibles para los próximos 7 días
    $hoy = date('Y-m-d');
    $fecha_limite = date('Y-m-d', strtotime('+7 days'));
    
    $stmt_clases = $conn->prepare("
        SELECT h.id AS horario_id, h.dia_semana, h.hora_inicio, h.hora_fin, h.sala,
               c.id AS clase_id, c.nombre AS nombre_clase, c.descripcion, c.capacidad_max,
               CONCAT(e.nombre, ' ', e.apellidos) AS nombre_entrenador,
               (SELECT COUNT(*) 
                FROM reservas r 
                WHERE r.horario_clase_id = h.id 
                AND r.fecha_reserva = :fecha 
                AND r.estado != 'cancelada') AS reservas_count
        FROM horarios_clases h
        JOIN clases c ON h.clase_id = c.id
        LEFT JOIN entrenadores e ON c.entrenador_id = e.id
        WHERE c.estado = 'activo'
        ORDER BY h.dia_semana, h.hora_inicio
    ");
    
    $stmt_clases->bindParam(':fecha', $hoy);
    $stmt_clases->execute();
    $clases_disponibles = $stmt_clases->fetchAll(PDO::FETCH_ASSOC);
    
    // Datos para el sidebar
    $userStats = [
        'sessions' => $stats['asistencias'],
        'attendance' => $stats['total'] > 0 ? round(($stats['asistencias'] / $stats['total']) * 100) : 0,
        'upcoming_classes' => count(array_filter($reservas, function($r) {
            return $r['estado'] === 'confirmada' && strtotime($r['fecha_reserva']) >= strtotime('today');
        })),
        'achievements' => 5
    ];
    
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}

// Función para limpiar texto
function limpiarTexto($texto) {
    if ($texto === null) return '';
    return trim(preg_replace('/[\[\]xy]/', '', $texto));
}

// Función para obtener el color según el estado
function getColorEstado($estado, $asistencia) {
    if ($estado === 'cancelada') return 'var(--gray)';
    if ($asistencia) return 'var(--success)';
    return 'var(--primary)';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Calendario | PowerGym</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <style>
        :root {
            --primary: #4a6bff;
            --primary-dark: #3a56cc;
            --primary-light: #e6eaff;
            --secondary: #ff6b4a;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --white: #ffffff;
            --black: #212529;
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            
            --radius-sm: 4px;
            --radius-md: 8px;
            --radius-lg: 12px;
            --radius-full: 9999px;
            
            --transition: all 0.2s ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background-color: #f5f7fa;
            -webkit-font-smoothing: antialiased;
        }

        /* Layout principal */
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: var(--white);
            padding: 1.5rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            box-shadow: var(--shadow-md);
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .profile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.2);
            margin-bottom: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .profile-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .profile-role {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.7);
            margin-bottom: 1rem;
        }

        .profile-progress {
            background: rgba(255,255,255,0.1);
            border-radius: var(--radius-full);
            height: 8px;
            margin-bottom: 0.5rem;
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .progress-bar {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--radius-full);
            transition: width 0.3s ease;
        }

        .profile-progress span {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.8);
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .sidebar-nav ul {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 0.25rem;
        }

        .sidebar-nav li a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.8);
            transition: var(--transition);
            text-decoration: none;
        }

        .sidebar-nav li a:hover {
            background: rgba(255,255,255,0.05);
            color: var(--white);
        }

        .sidebar-nav li a i {
            width: 24px;
            margin-right: 0.75rem;
            font-size: 1rem;
            text-align: center;
        }

        .sidebar-nav li.active a {
            background: rgba(255,255,255,0.1);
            color: var(--white);
            position: relative;
        }

        .sidebar-nav li.active a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--primary);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
        }

        .sidebar-footer {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .logout-btn {
            color: rgba(255,255,255,0.6);
        }

        .logout-btn:hover {
            color: var(--danger);
        }

        /* Contenido principal */
        .main-content {
            padding: 2rem;
            background-color: #f5f7fa;
            overflow-x: hidden;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--gray-light);
        }

        .header-title h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .header-title h1 i {
            color: var(--primary);
        }

        .welcome-message {
            color: var(--gray);
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn-notification {
            position: relative;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--white);
            border: none;
            color: var(--gray);
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-notification:hover {
            background: var(--primary-light);
            color: var(--primary);
            transform: scale(1.05);
        }

        .badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: var(--danger);
            color: var(--white);
            border-radius: var(--radius-full);
            width: 20px;
            height: 20px;
            font-size: 0.65rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: var(--white);
            border: none;
            padding: 0.85rem 1.5rem;
            border-radius: var(--radius-md);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .stat-icon.primary {
            background: var(--primary-light);
            color: var(--primary);
        }

        .stat-icon.success {
            background: #d4edda;
            color: var(--success);
        }

        .stat-icon.warning {
            background: #fff3cd;
            color: var(--warning);
        }

        .stat-icon.danger {
            background: #f8d7da;
            color: var(--danger);
        }

        .stat-info h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .stat-info p {
            font-size: 0.85rem;
            color: var(--gray);
            margin: 0;
        }

        /* Card */
        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        }

        .card-header h2 {
            font-size: 1.35rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-header h2 i {
            color: var(--primary);
            font-size: 1.25rem;
        }

        .card-body {
            padding: 2rem;
        }

        /* Calendar Styles */
        .fc {
            font-family: 'Inter', sans-serif;
        }

        .fc .fc-toolbar-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
        }

        .fc .fc-button {
            background-color: var(--white);
            border: 1px solid var(--gray-light);
            color: var(--dark);
            font-weight: 500;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-md);
        }

        .fc .fc-button:hover {
            background-color: var(--primary-light);
            color: var(--primary);
            border-color: var(--primary);
        }

        .fc .fc-button-primary:not(:disabled).fc-button-active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-color: var(--primary);
            color: white;
        }

        .fc-event {
            border-radius: var(--radius-md);
            font-size: 0.85rem;
            padding: 4px 8px;
            transition: var(--transition);
            border: none;
        }

        .fc-event:hover {
            box-shadow: var(--shadow-md);
            transform: scale(1.02);
        }

        .fc .fc-daygrid-day-number {
            color: var(--dark);
            font-weight: 600;
        }

        .fc .fc-col-header-cell-cushion {
            color: var(--gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        /* Classes Grid */
        .classes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .class-card {
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            background: var(--white);
            box-shadow: var(--shadow-sm);
            border-left: 5px solid var(--success);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .class-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(74, 107, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(40%, -40%);
        }

        .class-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
        }

        .class-card.full {
            border-left-color: var(--warning);
        }

        .class-card h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--dark);
            position: relative;
        }

        .class-info {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .class-info-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .class-info-item i {
            width: 20px;
            color: var(--primary);
            font-size: 0.95rem;
        }

        .class-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--gray-light);
        }

        .badge-success {
            background: linear-gradient(135deg, var(--success) 0%, #20c997 100%);
            color: white;
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.8rem;
        }

        .badge-warning {
            background: linear-gradient(135deg, var(--warning) 0%, #ffa500 100%);
            color: var(--dark);
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.8rem;
        }

        .class-card .btn-primary {
            width: 100%;
            justify-content: center;
            margin-top: 1rem;
        }

        /* Alert */
        .alert {
            padding: 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.95rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger);
        }

        .alert i {
            font-size: 1.25rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--gray-light);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: fixed;
                top: 0;
                left: -280px;
                bottom: 0;
                z-index: 1000;
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(280px);
            }
            
            .main-content {
                padding: 1.5rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .header-actions {
                width: 100%;
                justify-content: space-between;
            }

            .header-title h1 {
                font-size: 1.5rem;
            }

            .classes-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 1rem;
            }

            .card-header,
            .card-body {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar" aria-label="Menú principal">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/ney.jfif" alt="Foto de perfil" class="profile-img" width="80" height="80">
                    <div class="profile-info">
                        <h3 class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                        <p class="profile-role">Miembro desde <?php echo date('M Y'); ?></p>
                        <div class="profile-progress">
                            <div class="progress-bar" style="width: <?php echo $userStats['attendance']; ?>%"></div>
                        </div>
                        <span style="font-size: 0.75rem; color: rgba(255,255,255,0.8);">Asistencia: <?php echo $userStats['attendance']; ?>%</span>
                    </div>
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
                        <a href="calendario.php" aria-current="page">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li>
                        <a href="reservas.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li>
                        <a href="progreso.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Mi Progreso</span>
                        </a>
                    </li>
                    <li>
                        <a href="perfil.php">
                            <i class="fas fa-user"></i>
                            <span>Mi Perfil</span>
                        </a>
                    </li>
                    <li class="sidebar-footer">
                        <a href="../auth/logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content" role="main">
            <header class="main-header">
                <div class="header-title">
                    <h1><i class="fas fa-calendar-alt"></i> Mi Calendario</h1>
                    <p class="welcome-message">Gestiona tus reservas y explora clases disponibles</p>
                </div>
                <div class="header-actions">
                    <button class="btn-primary" onclick="window.location.href='reservas.php'">
                        <i class="fas fa-plus"></i> Nueva Reserva
                    </button>
                </div>
            </header>
            
            <?php if (isset($_GET['success']) && $_GET['success'] === 'reserva_creada'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 
                    <span>¡Reserva creada exitosamente!</span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Reservas</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['confirmadas']; ?></h3>
                        <p>Confirmadas</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['asistencias']; ?></h3>
                        <p>Asistencias</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['canceladas']; ?></h3>
                        <p>Canceladas</p>
                    </div>
                </div>
            </div>
            
            <!-- Calendar Card -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-calendar"></i> Calendario de Reservas</h2>
                </div>
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
            
            <!-- Available Classes -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-dumbbell"></i> Clases Disponibles Hoy</h2>
                    <span style="color: var(--gray); font-size: 0.9rem;"><?php echo date('d/m/Y'); ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($clases_disponibles)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No hay clases disponibles</h3>
                            <p>Vuelve más tarde para ver las próximas clases</p>
                        </div>
                    <?php else: ?>
                        <div class="classes-grid">
                            <?php foreach ($clases_disponibles as $clase): ?>
                                <?php
                                    $disponible = $clase['reservas_count'] < $clase['capacidad_max'];
                                    $cupos = $clase['capacidad_max'] - $clase['reservas_count'];
                                    
                                    $hora_inicio = limpiarTexto($clase['hora_inicio']);
                                    $hora_fin = limpiarTexto($clase['hora_fin']);
                                    $entrenador = limpiarTexto($clase['nombre_entrenador'] ?? 'Sin entrenador');
                                    $sala = limpiarTexto($clase['sala'] ?? 'Sala no asignada');
                                    $nombre = limpiarTexto($clase['nombre_clase']);
                                ?>
                                <div class="class-card <?php echo !$disponible ? 'full' : ''; ?>">
                                    <h3><?php echo htmlspecialchars($nombre); ?></h3>
                                    
                                    <div class="class-info">
                                        <div class="class-info-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php echo date('H:i', strtotime($hora_inicio)); ?> - <?php echo date('H:i', strtotime($hora_fin)); ?></span>
                                        </div>
                                        <div class="class-info-item">
                                            <i class="fas fa-user"></i>
                                            <span><?php echo htmlspecialchars($entrenador); ?></span>
                                        </div>
                                        <div class="class-info-item">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?php echo htmlspecialchars($sala); ?></span>
                                        </div>
                                        <div class="class-info-item">
                                            <i class="fas fa-users"></i>
                                            <span><?php echo $clase['reservas_count']; ?> / <?php echo $clase['capacidad_max']; ?> participantes</span>
                                        </div>
                                    </div>
                                    
                                    <div class="class-footer">
                                        <?php if ($disponible): ?>
                                            <span class="badge-success">
                                                <i class="fas fa-check-circle"></i> <?php echo $cupos; ?> cupo<?php echo $cupos != 1 ? 's' : ''; ?> disponible<?php echo $cupos != 1 ? 's' : ''; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-warning">
                                                <i class="fas fa-exclamation-triangle"></i> Clase llena
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($disponible): ?>
                                        <form action="calendario.php" method="POST" onsubmit="return confirm('¿Confirmas que deseas reservar esta clase?')">
                                            <input type="hidden" name="horario_id" value="<?php echo $clase['horario_id']; ?>">
                                            <input type="hidden" name="fecha_reserva" value="<?php echo $hoy; ?>">
                                            <button type="submit" name="reservar" class="btn-primary">
                                                <i class="fas fa-bookmark"></i> Reservar ahora
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-primary" style="opacity: 0.6; cursor: not-allowed;" disabled>
                                            <i class="fas fa-ban"></i> No disponible
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/es.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'es',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                buttonText: {
                    today: 'Hoy',
                    month: 'Mes',
                    week: 'Semana',
                    day: 'Día'
                },
                height: 'auto',
                events: [
                    <?php foreach ($reservas as $reserva): ?>
                    {
                        title: '<?php echo addslashes(limpiarTexto($reserva['nombre_clase'])); ?>',
                        start: '<?php echo $reserva['fecha_reserva']; ?>T<?php echo limpiarTexto($reserva['hora_inicio']); ?>',
                        end: '<?php echo $reserva['fecha_reserva']; ?>T<?php echo limpiarTexto($reserva['hora_fin']); ?>',
                        extendedProps: {
                            sala: '<?php echo addslashes(limpiarTexto($reserva['sala'])); ?>',
                            entrenador: '<?php echo addslashes(limpiarTexto($reserva['nombre_entrenador'])); ?>',
                            estado: '<?php echo $reserva['estado']; ?>',
                            asistencia: <?php echo $reserva['asistencia'] ? 'true' : 'false'; ?>,
                            descripcion: '<?php echo addslashes(limpiarTexto($reserva['descripcion'] ?? '')); ?>'
                        },
                        backgroundColor: '<?php echo getColorEstado($reserva['estado'], $reserva['asistencia']); ?>',
                        borderColor: '<?php echo getColorEstado($reserva['estado'], $reserva['asistencia']); ?>',
                        textColor: 'white'
                    },
                    <?php endforeach; ?>
                ],
                eventClick: function(info) {
                    let estadoBadge = '';
                    
                    if (info.event.extendedProps.estado === 'cancelada') {
                        estadoBadge = '<span class="badge" style="background: var(--gray); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;"><i class="fas fa-times-circle"></i> Cancelada</span>';
                    } else if (info.event.extendedProps.asistencia) {
                        estadoBadge = '<span class="badge" style="background: var(--success); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;"><i class="fas fa-check-circle"></i> Asistió</span>';
                    } else {
                        estadoBadge = '<span class="badge" style="background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;"><i class="fas fa-calendar-check"></i> Reservada</span>';
                    }
                    
                    let horaInicio = info.event.start.toLocaleTimeString('es-ES', {hour: '2-digit', minute:'2-digit'});
                    let horaFin = info.event.end ? info.event.end.toLocaleTimeString('es-ES', {hour: '2-digit', minute:'2-digit'}) : '';
                    
                    Swal.fire({
                        title: '<strong>' + info.event.title + '</strong>',
                        html: '<div style="text-align: left; padding: 1rem;">' +
                              '<p style="margin: 1rem 0; display: flex; align-items: center; gap: 0.75rem; font-size: 1rem; color: #495057;">' +
                              '<i class="fas fa-clock" style="color: var(--primary); width: 24px;"></i> ' +
                              '<span><strong>Horario:</strong> ' + horaInicio + (horaFin ? ' - ' + horaFin : '') + '</span></p>' +
                              '<p style="margin: 1rem 0; display: flex; align-items: center; gap: 0.75rem; font-size: 1rem; color: #495057;">' +
                              '<i class="fas fa-map-marker-alt" style="color: var(--primary); width: 24px;"></i> ' +
                              '<span><strong>Sala:</strong> ' + info.event.extendedProps.sala + '</span></p>' +
                              '<p style="margin: 1rem 0; display: flex; align-items: center; gap: 0.75rem; font-size: 1rem; color: #495057;">' +
                              '<i class="fas fa-user" style="color: var(--primary); width: 24px;"></i> ' +
                              '<span><strong>Entrenador:</strong> ' + info.event.extendedProps.entrenador + '</span></p>' +
                              (info.event.extendedProps.descripcion ? 
                              '<p style="margin: 1rem 0; display: flex; align-items: flex-start; gap: 0.75rem; font-size: 1rem; color: #495057;">' +
                              '<i class="fas fa-info-circle" style="color: var(--primary); width: 24px; margin-top: 0.25rem;"></i> ' +
                              '<span><strong>Descripción:</strong> ' + info.event.extendedProps.descripcion + '</span></p>' : '') +
                              '<div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e9ecef; text-align: center;">' + 
                              estadoBadge + 
                              '</div></div>',
                        confirmButtonText: '<i class="fas fa-check"></i> Cerrar',
                        confirmButtonColor: 'var(--primary)',
                        background: 'white',
                        width: '500px',
                        customClass: {
                            popup: 'rounded-lg shadow-lg',
                            confirmButton: 'btn-primary'
                        }
                    });
                },
                eventMouseEnter: function(info) {
                    info.el.style.cursor = 'pointer';
                    info.el.style.opacity = '0.9';
                },
                eventMouseLeave: function(info) {
                    info.el.style.opacity = '1';
                }
            });
            
            calendar.render();
            
            // Mobile menu toggle (si se implementa)
            const menuToggle = document.querySelector('.menu-toggle');
            const sidebar = document.querySelector('.sidebar');
            
            if (menuToggle && sidebar) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
            }
        });
    </script>
</body>
</html>