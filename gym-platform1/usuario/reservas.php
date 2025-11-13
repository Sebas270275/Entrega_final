<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('usuario');

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// Función para obtener estadísticas del usuario (copiada de dashboard.php)
function getUserStats($pdo, $user_id) {
    $stats = [];
    
    // Sesiones este mes (usando reservas como sesiones)
    $query = "SELECT COUNT(*) as sessions FROM reservas 
              WHERE usuario_id = :user_id 
              AND MONTH(fecha_reserva) = MONTH(CURRENT_DATE()) 
              AND YEAR(fecha_reserva) = YEAR(CURRENT_DATE())
              AND estado = 'confirmada'";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['sessions'] = $result['sessions'] ?? 0;

    // Asistencia (porcentaje de sesiones asistidas)
    $query = "SELECT 
                COUNT(*) as total_reservas,
                SUM(CASE WHEN asistencia = 1 THEN 1 ELSE 0 END) as asistidas
              FROM reservas 
              WHERE usuario_id = :user_id 
              AND fecha_reserva <= CURDATE()";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total = $result['total_reservas'] ?? 1;
    $asistidas = $result['asistidas'] ?? 0;
    $stats['attendance'] = $total > 0 ? round(($asistidas / $total) * 100) : 0;

    // Próximas clases
    $query = "SELECT COUNT(*) as upcoming FROM reservas 
              WHERE usuario_id = :user_id 
              AND fecha_reserva >= CURDATE() 
              AND estado = 'confirmada'";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['upcoming_classes'] = $result['upcoming'] ?? 0;

    return $stats;
}

// Obtener estadísticas del usuario
$userStats = getUserStats($pdo, $user_id);

// Obtener reservas activas
$stmt = $pdo->prepare("
    SELECT r.id, r.fecha_reserva, r.estado, r.asistencia,
           c.nombre as clase_nombre, c.nivel_dificultad,
           h.dia_semana, h.hora_inicio, h.hora_fin, h.sala,
           e.nombre as entrenador_nombre, e.apellidos as entrenador_apellidos
    FROM reservas r
    JOIN horarios_clases h ON r.horario_clase_id = h.id
    JOIN clases c ON h.clase_id = c.id
    LEFT JOIN entrenadores e ON c.entrenador_id = e.id
    WHERE r.usuario_id = ? AND r.fecha_reserva >= CURDATE()
    ORDER BY r.fecha_reserva, h.hora_inicio
");
$stmt->execute([$user_id]);
$reservas_activas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener historial de reservas
$stmt = $pdo->prepare("
    SELECT r.id, r.fecha_reserva, r.estado, r.asistencia,
           c.nombre as clase_nombre, c.nivel_dificultad,
           h.dia_semana, h.hora_inicio, h.hora_fin, h.sala,
           e.nombre as entrenador_nombre, e.apellidos as entrenador_apellidos
    FROM reservas r
    JOIN horarios_clases h ON r.horario_clase_id = h.id
    JOIN clases c ON h.clase_id = c.id
    LEFT JOIN entrenadores e ON c.entrenador_id = e.id
    WHERE r.usuario_id = ? AND r.fecha_reserva < CURDATE()
    ORDER BY r.fecha_reserva DESC, h.hora_inicio DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$historial_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar cancelación de reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_reserva'])) {
    $reserva_id = $_POST['reserva_id'];
    
    try {
        // Verificar que la reserva pertenece al usuario
        $stmt = $pdo->prepare("SELECT id FROM reservas WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$reserva_id, $user_id]);
        
        if ($stmt->rowCount() === 1) {
            $stmt = $pdo->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ?");
            $stmt->execute([$reserva_id]);
            
            header("Location: reservas.php?success=reserva_cancelada");
            exit();
        } else {
            $error = 'No tienes permiso para cancelar esta reserva.';
        }
    } catch (PDOException $e) {
        $error = 'Error al cancelar la reserva: ' . $e->getMessage();
    }
}

// Días de la semana
$dias_semana = [
    'lunes' => 'Lunes',
    'martes' => 'Martes',
    'miercoles' => 'Miércoles',
    'jueves' => 'Jueves',
    'viernes' => 'Viernes',
    'sabado' => 'Sábado',
    'domingo' => 'Domingo'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservas - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        /* Sidebar Styles - Actualizado para coincidir con dashboard */
        .sidebar {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            padding: 1.5rem 0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 280px;
            z-index: 1000;
            box-shadow: var(--shadow-md);
            overflow-y: auto;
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

        .profile-info {
            width: 100%;
        }

        .profile-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: white;
        }

        .profile-role {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.7);
            margin-bottom: 1rem;
        }

        .profile-progress {
            background: rgba(255,255,255,0.1);
            border-radius: 9999px;
            height: 8px;
            margin-bottom: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .progress-bar {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 9999px;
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
            color: white;
        }

        .sidebar-nav li.active a {
            background: rgba(255,255,255,0.1);
            color: white;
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
            border-radius: 0 4px 4px 0;
        }

        .sidebar-nav li a i {
            width: 24px;
            margin-right: 0.75rem;
            font-size: 1rem;
            text-align: center;
        }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .logout-btn {
            color: rgba(255,255,255,0.6);
        }

        .logout-btn:hover {
            color: var(--danger);
        }

        /* Main Content Styles */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            transition: var(--transition);
        }

        .main-header {
            background-color: white;
            padding: 20px 30px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            margin-right: 15px;
            color: var(--primary);
        }

        .content {
            padding: 30px;
        }

        /* Card Styles */
        .card {
            background-color: white;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 25px;
            border: none;
            overflow: hidden;
        }

        .card-header {
            padding: 18px 25px;
            border-bottom: 1px solid var(--light-gray);
            background-color: white;
        }

        .card-header h2 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .card-header h2 i {
            margin-right: 12px;
            color: var(--primary);
        }

        .card-body {
            padding: 25px;
        }

        /* Reservas Grid */
        .reservas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .reserva-card {
            border: 1px solid var(--light-gray);
            border-radius: 10px;
            overflow: hidden;
            transition: var(--transition);
            background: white;
            box-shadow: var(--shadow-sm);
        }

        .reserva-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .reserva-header {
            padding: 15px;
            background: linear-gradient(135deg, var(--primary-light), white);
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .reserva-header h3 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--dark);
        }

        .reserva-body {
            padding: 15px;
        }

        .reserva-info p {
            margin: 0 0 12px 0;
            font-size: 0.9rem;
            color: var(--dark-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .reserva-info p i {
            width: 20px;
            color: var(--primary);
            text-align: center;
        }

        .reserva-actions {
            margin-top: 15px;
            display: flex;
            justify-content: flex-end;
        }

        /* Badges */
        .badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-success {
            background-color: var(--success);
            color: white;
        }

        .badge-danger {
            background-color: var(--danger);
            color: white;
        }

        .badge-warning {
            background-color: var(--warning);
            color: var(--dark);
        }

        .badge-primary {
            background-color: var(--primary);
            color: white;
        }

        .badge-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        /* Buttons */
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
        }

        /* Alerts */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }

        .alert-info {
            background-color: rgba(23, 162, 184, 0.1);
            border-left: 4px solid var(--info);
            color: var(--info);
        }

        /* Table */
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
            font-weight: 600;
            color: var(--dark);
            background-color: var(--light-gray);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }

        .table tr:hover td {
            background-color: rgba(58, 134, 255, 0.05);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .reservas-grid {
                grid-template-columns: 1fr;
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
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .content {
                padding: 0 15px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar mejorado - igual al dashboard -->
        <aside class="sidebar" aria-label="Menú principal">
            <div class="sidebar-header">
                <div class="profile">
                    <img src="../assets/img/ney.jfif" alt="Foto de perfil de <?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="profile-img" width="80" height="80">
                    <div class="profile-info">
                        <h3 class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name'] . ' ' . $_SESSION['user_lastname']); ?></h3>
                        <p class="profile-role">Miembro desde <?php echo date('M Y'); ?></p>
                        <div class="profile-progress">
                            <div class="progress-bar" style="width: <?php echo $userStats['attendance']; ?>%"></div>
                            <span>Asistencia: <?php echo $userStats['attendance']; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="perfil.php">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <span>Mi Perfil</span>
                        </a>
                    </li>
                    <li>
                        <a href="calendario.php">
                            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="reservas.php" aria-current="page">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li>
                        <a href="progreso.php">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>Mi Progreso</span>
                        </a>
                    </li>
                    <li class="sidebar-footer">
                        <a href="../auth/logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-calendar-check"></i> Mis Reservas</h1>
                <div class="header-actions">
                    <a href="calendario.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nueva Reserva
                    </a>
                </div>
            </header>
            
            <div class="content">
                <!-- Alertas -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php 
                            switch($_GET['success']) {
                                case 'reserva_cancelada': echo 'Reserva cancelada correctamente'; break;
                            }
                        ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <!-- Reservas activas -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-clock"></i> Próximas Reservas</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reservas_activas)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                No tienes reservas programadas.
                            </div>
                            <a href="calendario.php" class="btn btn-primary">
                                <i class="fas fa-search"></i> Buscar Clases
                            </a>
                        <?php else: ?>
                            <div class="reservas-grid">
                                <?php foreach ($reservas_activas as $reserva): ?>
                                    <div class="reserva-card">
                                        <div class="reserva-header">
                                            <h3><?= htmlspecialchars($reserva['clase_nombre']) ?></h3>
                                            <span class="badge badge-<?= 
                                                $reserva['estado'] == 'confirmada' ? 'success' : 
                                                ($reserva['estado'] == 'cancelada' ? 'danger' : 'warning')
                                            ?>">
                                                <?= ucfirst(htmlspecialchars($reserva['estado'])) ?>
                                            </span>
                                        </div>
                                        
                                        <div class="reserva-body">
                                            <div class="reserva-info">
                                                <p><i class="fas fa-calendar-day"></i> 
                                                    <?= date('d/m/Y', strtotime($reserva['fecha_reserva'])) ?> 
                                                    (<?= $dias_semana[$reserva['dia_semana']] ?>)
                                                </p>
                                                <p><i class="fas fa-clock"></i> 
                                                    <?= date('H:i', strtotime($reserva['hora_inicio'])) ?> - 
                                                    <?= date('H:i', strtotime($reserva['hora_fin'])) ?>
                                                </p>
                                                <?php if ($reserva['sala']): ?>
                                                    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($reserva['sala']) ?></p>
                                                <?php endif; ?>
                                                <?php if ($reserva['entrenador_nombre']): ?>
                                                    <p><i class="fas fa-user-shield"></i> 
                                                        <?= htmlspecialchars($reserva['entrenador_nombre'] . ' ' . $reserva['entrenador_apellidos']) ?>
                                                    </p>
                                                <?php endif; ?>
                                                <p><i class="fas fa-bolt"></i> 
                                                    <?= ucfirst(htmlspecialchars($reserva['nivel_dificultad'])) ?>
                                                </p>
                                            </div>
                                            
                                            <div class="reserva-actions">
                                                <?php if ($reserva['estado'] == 'confirmada'): ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="reserva_id" value="<?= $reserva['id'] ?>">
                                                        <button type="submit" name="cancelar_reserva" class="btn btn-outline" 
                                                                onclick="return confirm('¿Estás seguro de cancelar esta reserva?')">
                                                            <i class="fas fa-times"></i> Cancelar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Historial de reservas -->
                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h2><i class="fas fa-history"></i> Historial de Reservas</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($historial_reservas)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                No hay reservas en tu historial.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Clase</th>
                                            <th>Fecha</th>
                                            <th>Horario</th>
                                            <th>Asistencia</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historial_reservas as $reserva): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($reserva['clase_nombre']) ?></td>
                                                <td><?= date('d/m/Y', strtotime($reserva['fecha_reserva'])) ?></td>
                                                <td>
                                                    <?= date('H:i', strtotime($reserva['hora_inicio'])) ?> - 
                                                    <?= date('H:i', strtotime($reserva['hora_fin'])) ?>
                                                </td>
                                                <td>
                                                    <?php if ($reserva['asistencia']): ?>
                                                        <span class="badge badge-success">Asistió</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">No asistió</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= 
                                                        $reserva['estado'] == 'confirmada' ? 'success' : 
                                                        ($reserva['estado'] == 'cancelada' ? 'danger' : 'warning')
                                                    ?>">
                                                        <?= ucfirst(htmlspecialchars($reserva['estado'])) ?>
                                                    </span>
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

    <script>
        // Toggle sidebar en móviles
        document.addEventListener('DOMContentLoaded', function() {
            // Crear botón de toggle para móviles si no existe
            if (window.innerWidth < 768) {
                const sidebar = document.querySelector('.sidebar');
                const mainContent = document.querySelector('.main-content');
                
                // Crear botón de toggle
                const toggleBtn = document.createElement('button');
                toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                toggleBtn.style.position = 'fixed';
                toggleBtn.style.top = '15px';
                toggleBtn.style.left = '15px';
                toggleBtn.style.zIndex = '1001';
                toggleBtn.style.background = 'var(--primary)';
                toggleBtn.style.color = 'white';
                toggleBtn.style.border = 'none';
                toggleBtn.style.borderRadius = '4px';
                toggleBtn.style.padding = '10px';
                toggleBtn.style.cursor = 'pointer';
                
                document.body.appendChild(toggleBtn);
                
                toggleBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
                
                // Cerrar sidebar al hacer clic en un enlace (en móviles)
                document.querySelectorAll('.sidebar-nav a').forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 768) {
                            sidebar.classList.remove('active');
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>