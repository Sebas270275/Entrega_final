<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('usuario');

// Conexión a la base de datos
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener clases activas
$stmt = $pdo->prepare("
    SELECT c.id, c.nombre, c.descripcion, c.nivel_dificultad,
           e.nombre as entrenador_nombre, e.apellidos as entrenador_apellidos
    FROM clases c
    LEFT JOIN entrenadores e ON c.entrenador_id = e.id
    WHERE c.estado = 'activo'
    ORDER BY c.nombre
");
$stmt->execute();
$clases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clases Disponibles - PowerGym</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            font-family: 'Poppins', sans-serif;
        }

        /* Sidebar Styles - Mejorado */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: var(--transition);
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            background: linear-gradient(180deg, var(--dark), var(--darker));
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
        }

        .sidebar-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header i {
            color: var(--primary);
        }

        .sidebar-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 15px 10px;
        }

        .nav {
            list-style: none;
            padding: 0;
            margin: 0;
            flex: 1;
        }

        .nav-item {
            margin-bottom: 5px;
            position: relative;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin: 4px 0;
            transition: var(--transition);
            font-size: 0.95rem;
            font-weight: 500;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(58, 134, 255, 0.2), transparent);
            color: white;
            border-left: 3px solid var(--primary);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: var(--primary);
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            font-size: 1.1rem;
            margin-right: 12px;
            color: rgba(255, 255, 255, 0.7);
        }

        .nav-link.active i {
            color: var(--primary);
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 15px 10px;
        }

        .support-card {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }

        .support-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .support-card .card-body {
            padding: 15px;
            color: white;
        }

        .support-card h6 {
            font-size: 1rem;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .support-card p {
            font-size: 0.85rem;
            opacity: 0.9;
            margin-bottom: 15px;
        }

        .btn-support {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            transition: var(--transition);
        }

        .btn-support:hover {
            background: rgba(255, 255, 255, 0.3);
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
            background-color: #f5f7fa;
        }

        .main-header {
            background-color: white;
            padding: 20px 30px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            border-bottom: 1px solid var(--light-gray);
        }

        .main-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .main-header h1 i {
            color: var(--primary);
        }

        .content {
            padding: 30px;
        }

        /* Clases Styles - Mejorado */
        .reservas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .reserva-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid var(--light-gray);
        }

        .reserva-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .reserva-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, rgba(58, 134, 255, 0.05), rgba(131, 56, 236, 0.05));
        }

        .reserva-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-primary {
            background-color: var(--primary-light);
            color: var(--primary-dark);
        }

        .reserva-body {
            padding: 20px;
        }

        .reserva-info p {
            margin-bottom: 15px;
            color: var(--dark-gray);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .reserva-info i {
            color: var(--primary);
            margin-right: 8px;
            width: 16px;
            text-align: center;
        }

        .reserva-actions {
            margin-top: 20px;
            text-align: right;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            text-decoration: none;
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            box-shadow: 0 4px 6px rgba(58, 134, 255, 0.2);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(58, 134, 255, 0.3);
        }

        /* Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            background-color: white;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid;
        }

        .alert i {
            margin-right: 15px;
            font-size: 1.5rem;
        }

        .alert-info {
            border-left-color: var(--info);
            color: var(--info);
            background-color: rgba(23, 162, 184, 0.05);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
            }
            
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }
            
            .reservas-grid {
                grid-template-columns: 1fr;
            }
            
            .main-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Mejorado -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-fire"></i> PowerGym</h3>
            </div>
            <div class="sidebar-content">
                <ul class="nav">
                    <li class="nav-item">
                        <a href="../dashboard.php" class="nav-link">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="clases.php" class="nav-link active">
                            <i class="fas fa-dumbbell"></i> Clases
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../reservas/reservas.php" class="nav-link">
                            <i class="fas fa-calendar-check"></i> Mis Reservas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../perfil/perfil.php" class="nav-link">
                            <i class="fas fa-user"></i> Mi Perfil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../pagos/pagos.php" class="nav-link">
                            <i class="fas fa-credit-card"></i> Pagos
                        </a>
                    </li>
                </ul>
                
                <div class="sidebar-footer">
                    <div class="support-card">
                        <div class="card-body">
                            <h6>¿Necesitas ayuda?</h6>
                            <p>Contacta con nuestro equipo de soporte.</p>
                            <button class="btn-support">
                                <i class="fas fa-headset"></i> Soporte
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-dumbbell"></i> Clases Disponibles</h1>
            </header>

            <div class="content">
                <?php if (empty($clases)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No hay clases disponibles en este momento.
                    </div>
                <?php else: ?>
                    <div class="reservas-grid">
                        <?php foreach ($clases as $clase): ?>
                            <div class="reserva-card">
                                <div class="reserva-header">
                                    <h3><?= htmlspecialchars($clase['nombre']) ?></h3>
                                    <span class="badge badge-primary">
                                        <?= ucfirst(htmlspecialchars($clase['nivel_dificultad'])) ?>
                                    </span>
                                </div>
                                <div class="reserva-body">
                                    <div class="reserva-info">
                                        <p><?= htmlspecialchars($clase['descripcion']) ?></p>
                                        <?php if ($clase['entrenador_nombre']): ?>
                                            <p><i class="fas fa-user-shield"></i>
                                                <?= htmlspecialchars($clase['entrenador_nombre'] . ' ' . $clase['entrenador_apellidos']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="reserva-actions">
                                        <a href="reservar.php?clase_id=<?= $clase['id'] ?>" class="btn btn-primary">
                                            <i class="fas fa-calendar-plus"></i> Reservar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>