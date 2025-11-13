<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole('usuario');

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener datos de progreso del usuario
    $stmt = $conn->prepare("SELECT * FROM progreso_usuarios WHERE usuario_id = :usuario_id ORDER BY fecha DESC");
    $stmt->bindParam(':usuario_id', $_SESSION['user_id']);
    $stmt->execute();
    
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener el primer y último registro para comparación
    $primer_registro = null;
    $ultimo_registro = null;
    
    if (!empty($registros)) {
        $primer_registro = end($registros); // El más antiguo
        $ultimo_registro = $registros[0];   // El más reciente
    }
    
    // Obtener membresía actual del usuario
    $stmt_membresia = $conn->prepare("SELECT m.nombre, um.fecha_inicio, um.fecha_fin 
                                     FROM usuario_membresias um
                                     JOIN membresias m ON um.membresia_id = m.id
                                     WHERE um.usuario_id = :usuario_id AND um.estado = 'activa'
                                     ORDER BY um.fecha_fin DESC
                                     LIMIT 1");
    
    $stmt_membresia->bindParam(':usuario_id', $_SESSION['user_id']);
    $stmt_membresia->execute();
    
    $membresia = $stmt_membresia->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}

// Datos simulados para el sidebar (igual que en calendario)
$userStats = [
    'sessions' => 12,
    'attendance' => 85,
    'upcoming_classes' => 3,
    'achievements' => 5
];

// Función para calcular la diferencia entre dos valores
function calcularDiferencia($actual, $anterior) {
    if ($anterior === null || $actual === null) return 'N/A';
    $diferencia = $actual - $anterior;
    return sprintf("%+.1f", $diferencia);
}

// Función para calcular el porcentaje de progreso
function calcularProgreso($actual, $meta) {
    if ($actual === null || $meta === null || $meta == 0) return 0;
    return ($actual / $meta) * 100;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Progreso | PowerGym</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            --shadow-inset: inset 0 2px 4px rgba(0,0,0,0.05);
            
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
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background-color: #f5f7fa;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
        }

        a:hover {
            color: var(--primary-dark);
        }

        img {
            max-width: 100%;
            height: auto;
        }

        button, input, select, textarea {
            font-family: inherit;
            font-size: inherit;
        }

        /* Layout principal */
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }
        
        /* Sidebar mejorado */
        .sidebar {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: var(--white);
            padding: 1.5rem 0;
            position: relative;
            z-index: 10;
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

        .profile-info {
            width: 100%;
        }

        .profile-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--white);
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
        }

        .progress-bar {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--radius-full);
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
            padding: 1.5rem;
            background-color: #f5f7fa;
            overflow-x: hidden;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-light);
        }

        .header-title h1 {
            font-size: 1.75rem;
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
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn-notification {
            position: relative;
            width: 40px;
            height: 40px;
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
            background: var(--light);
            color: var(--dark);
        }

        .badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: var(--danger);
            color: var(--white);
            border-radius: var(--radius-full);
            width: 18px;
            height: 18px;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Botones */
        .btn-primary {
            background: var(--primary);
            color: var(--white);
            border: none;
            padding: 0.75rem 1.25rem;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .btn-primary i {
            font-size: 0.9rem;
        }

        .btn-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: transparent;
            border: none;
            color: var(--gray);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-icon:hover {
            background: var(--gray-light);
            color: var(--dark);
        }

        .btn-danger {
            color: var(--danger);
        }

        .btn-danger:hover {
            background: rgba(220,53,69,0.1);
        }

        .btn-link {
            color: var(--primary);
            font-weight: 500;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .btn-link:hover {
            text-decoration: underline;
        }

        .btn-text {
            background: none;
            border: none;
            color: var(--primary);
            font-weight: 500;
            cursor: pointer;
            padding: 0;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.9rem;
        }

        .btn-text:hover {
            text-decoration: underline;
        }

        /* Tarjetas */
        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-header h2 i {
            color: var(--primary);
        }

        .card-actions {
            display: flex;
            gap: 0.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .stat-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 0 5px 0;
            color: var(--dark);
        }

        .stat-info p {
            margin: 0;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .stat-info small {
            font-size: 0.8rem;
            color: var(--gray);
            font-weight: 500;
        }

        /* Membership Card */
        .membership-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
        }

        .membership-card h3 {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .membership-dates {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .membership-dates div {
            background-color: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .membership-dates span {
            display: block;
            font-size: 0.8rem;
            margin-bottom: 5px;
            opacity: 0.8;
        }

        .membership-dates strong {
            font-size: 1.1rem;
            font-weight: 600;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background-color: var(--light-gray);
            color: var(--dark-gray);
            font-weight: 600;
            padding: 12px 15px;
            text-align: left;
            font-size: 0.9rem;
        }

        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--light-gray);
            font-size: 0.9rem;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background-color: rgba(58, 134, 255, 0.05);
        }

        /* Alert Styles */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }

        .alert-error {
            background-color: #fdecea;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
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
                transition: transform 0.3s ease;
                z-index: 1000;
            }
            
            .sidebar.active {
                transform: translateX(280px);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dashboard-layout">
    <div class="dashboard-container">
        <!-- Sidebar mejorado (igual que en calendario.php) -->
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
                        <a href="calendario.php">
                            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li>
                        <a href="reservas.php">
                            <i class="fas fa-calendar-check" aria-hidden="true"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="progreso.php" aria-current="page">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>Mi Progreso</span>
                        </a>
                    </li>
                    <li>
                        <a href="perfil.php">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            <span>Mi Perfil</span>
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
        
        <!-- Main Content -->
        <main class="main-content" role="main">
            <header class="main-header">
                <div class="header-title">
                    <h1><i class="fas fa-chart-line" aria-hidden="true"></i> Mi Progreso</h1>
                    <p class="welcome-message">Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="header-actions">
                    
                    </button>
                    <div class="quick-access">
                        <button class="btn-primary" onclick="window.location.href='calendario.php'">
                            <i class="fas fa-plus" aria-hidden="true"></i> Nueva Reserva
                        </button>
                    </div>
                </div>
            </header>
            
            <div class="content">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($membresia): ?>
                    <div class="membership-card">
                        <h3>Tu Membresía: <?php echo htmlspecialchars($membresia['nombre']); ?></h3>
                        <div class="membership-dates">
                            <div>
                                <span>Fecha de Inicio</span>
                                <strong><?php echo date('d/m/Y', strtotime($membresia['fecha_inicio'])); ?></strong>
                            </div>
                            <div>
                                <span>Fecha de Fin</span>
                                <strong><?php echo date('d/m/Y', strtotime($membresia['fecha_fin'])); ?></strong>
                            </div>
                            <div>
                                <span>Días Restantes</span>
                                <strong><?php echo max(0, (strtotime($membresia['fecha_fin']) - strtotime(date('Y-m-d'))) / (60 * 60 * 24)); ?></strong>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($registros)): ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: rgba(229, 62, 62, 0.1); color: #e53e3e;">
                                <i class="fas fa-weight"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $ultimo_registro['peso'] ?? 'N/A'; ?> kg</h3>
                                <p>Peso Actual</p>
                                <small><?php echo calcularDiferencia($ultimo_registro['peso'] ?? null, $primer_registro['peso'] ?? null); ?> kg</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: rgba(72, 187, 120, 0.1); color: #28a745;">
                                <i class="fas fa-ruler-combined"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $ultimo_registro['altura'] ?? 'N/A'; ?> cm</h3>
                                <p>Altura</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: rgba(245, 101, 101, 0.1); color: #f56565;">
                                <i class="fas fa-percentage"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $ultimo_registro['grasa_corporal'] ?? 'N/A'; ?>%</h3>
                                <p>Grasa Corporal</p>
                                <small><?php echo calcularDiferencia($ultimo_registro['grasa_corporal'] ?? null, $primer_registro['grasa_corporal'] ?? null); ?>%</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: rgba(66, 153, 225, 0.1); color: #4299e1;">
                                <i class="fas fa-dumbbell"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $ultimo_registro['musculo'] ?? 'N/A'; ?>%</h3>
                                <p>Músculo</p>
                                <small><?php echo calcularDiferencia($ultimo_registro['musculo'] ?? null, $primer_registro['musculo'] ?? null); ?>%</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-weight"></i> Evolución de Peso</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="pesoChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-percentage"></i> Grasa Corporal vs Músculo</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="grasaMusculoChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-history"></i> Historial de Mediciones</h2>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Peso (kg)</th>
                                            <th>Grasa (%)</th>
                                            <th>Músculo (%)</th>
                                            <th>Notas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($registros as $registro): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></td>
                                                <td><?php echo $registro['peso'] ?? 'N/A'; ?></td>
                                                <td><?php echo $registro['grasa_corporal'] ?? 'N/A'; ?></td>
                                                <td><?php echo $registro['musculo'] ?? 'N/A'; ?></td>
                                                <td><?php echo htmlspecialchars(substr($registro['notas'] ?? '', 0, 50)); ?><?php echo strlen($registro['notas'] ?? '') > 50 ? '...' : ''; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <script>
                        // Gráfico de evolución de peso
                        var pesoCtx = document.getElementById('pesoChart').getContext('2d');
                        var pesoChart = new Chart(pesoCtx, {
                            type: 'line',
                            data: {
                                labels: [
                                    <?php foreach ($registros as $registro): ?>
                                        '<?php echo date("d/m", strtotime($registro["fecha"])); ?>',
                                    <?php endforeach; ?>
                                ],
                                datasets: [{
                                    label: 'Peso (kg)',
                                    data: [
                                        <?php foreach ($registros as $registro): ?>
                                            <?php echo $registro['peso'] ?? 'null'; ?>,
                                        <?php endforeach; ?>
                                    ],
                                    borderColor: '#e53e3e',
                                    backgroundColor: 'rgba(229, 62, 62, 0.1)',
                                    tension: 0.3,
                                    fill: true
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        position: 'top',
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: false
                                    }
                                }
                            }
                        });
                        
                        // Gráfico de grasa vs músculo
                        var grasaMusculoCtx = document.getElementById('grasaMusculoChart').getContext('2d');
                        var grasaMusculoChart = new Chart(grasaMusculoCtx, {
                            type: 'bar',
                            data: {
                                labels: [
                                    <?php foreach ($registros as $registro): ?>
                                        '<?php echo date("d/m", strtotime($registro["fecha"])); ?>',
                                    <?php endforeach; ?>
                                ],
                                datasets: [{
                                    label: 'Grasa Corporal (%)',
                                    data: [
                                        <?php foreach ($registros as $registro): ?>
                                            <?php echo $registro['grasa_corporal'] ?? 'null'; ?>,
                                        <?php endforeach; ?>
                                    ],
                                    backgroundColor: 'rgba(245, 101, 101, 0.7)'
                                }, {
                                    label: 'Músculo (%)',
                                    data: [
                                        <?php foreach ($registros as $registro): ?>
                                            <?php echo $registro['musculo'] ?? 'null'; ?>,
                                        <?php endforeach; ?>
                                    ],
                                    backgroundColor: 'rgba(66, 153, 225, 0.7)'
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        position: 'top',
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        max: 100
                                    }
                                }
                            }
                        });
                    </script>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <p>Aún no tienes registros de progreso. Consulta con tu entrenador para realizar tu primera medición.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
   
</body>
</html>