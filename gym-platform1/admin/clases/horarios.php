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

$clase_id = $_GET['id'] ?? 0;

// Validar que la clase existe
$stmt = $pdo->prepare("SELECT id, nombre FROM clases WHERE id = ?");
$stmt->execute([$clase_id]);
$clase = $stmt->fetch();

if (!$clase) {
    header('Location: listar.php?error=clase_no_encontrada');
    exit();
}

// Obtener horarios actuales
$stmt = $pdo->prepare("SELECT * FROM horarios_clases WHERE clase_id = ? ORDER BY dia_semana, hora_inicio");
$stmt->execute([$clase_id]);
$horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Procesar formulario para agregar horario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_horario'])) {
    $dia_semana = $_POST['dia_semana'];
    $hora_inicio = $_POST['hora_inicio'];
    $hora_fin = $_POST['hora_fin'];
    $sala = $_POST['sala'];
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO horarios_clases 
            (clase_id, dia_semana, hora_inicio, hora_fin, sala, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$clase_id, $dia_semana, $hora_inicio, $hora_fin, $sala]);
        
        header("Location: horarios.php?id=$clase_id&success=horario_agregado");
        exit();
    } catch (PDOException $e) {
        $error = "Error al agregar horario: " . $e->getMessage();
    }
}

// Procesar eliminación de horario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_horario'])) {
    $horario_id = $_POST['horario_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM horarios_clases WHERE id = ?");
        $stmt->execute([$horario_id]);
        
        header("Location: horarios.php?id=$clase_id&success=horario_eliminado");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar horario: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios de Clase - PowerGym</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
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

        /* Sidebar Styles */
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
            background: linear-gradient(180deg, var(--darker), var(--dark));
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-header {
            background-color: rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sidebar-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: white;
            margin: 0;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-header i {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-content {
            height: calc(100vh - 70px);
            display: flex;
            flex-direction: column;
            padding: 10px;
        }

        .nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin: 4px 0;
            transition: var(--transition);
            font-size: 0.9rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
            margin-right: 12px;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 15px;
        }

        .support-card {
            background: linear-gradient(135deg, var(--primary), var(--accent)) !important;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        .support-card .card-body {
            padding: 15px;
        }

        .support-card h6 {
            font-size: 1rem;
            margin-bottom: 5px;
        }

        .support-card p {
            font-size: 0.8rem;
            opacity: 0.9;
            margin-bottom: 15px;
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
            justify-content: space-between;
            border-bottom: 1px solid var(--light-gray);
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
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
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

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: flex;
            margin: 0 -10px;
            flex-wrap: wrap;
        }

        .form-row .form-group {
            flex: 1;
            padding: 0 10px;
            min-width: 200px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: var(--transition);
            background-color: white;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.2);
            outline: none;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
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
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            color: var(--primary-dark);
        }

        .btn-icon {
            background: none;
            border: none;
            color: var(--gray);
            padding: 8px;
            border-radius: 50%;
            transition: var(--transition);
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-icon:hover {
            background-color: var(--light-gray);
            color: var(--danger);
        }

        /* Alert Styles */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }

        .alert i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }

        .alert-info {
            background-color: rgba(23, 162, 184, 0.1);
            border-left: 4px solid var(--info);
            color: var(--info);
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .table th {
            background-color: var(--light);
            color: var(--dark-gray);
            font-weight: 600;
            padding: 12px 15px;
            text-align: left;
            border-bottom: 2px solid var(--light-gray);
        }

        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--light-gray);
            vertical-align: middle;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background-color: var(--light);
        }

        /* Responsive */
        @media (max-width: 992px) {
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
        }

        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
                margin: 0;
            }
            
            .form-row .form-group {
                padding: 0;
                margin-bottom: 15px;
                min-width: 100%;
            }
            
            .form-row .form-group:last-child {
                margin-bottom: 0;
            }
            
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-dumbbell"></i> PowerGym</h3>
            </div>
            <div class="sidebar-content">
                <ul class="nav">
                    <li class="nav-item">
                        <a href="../dashboard.php" class="nav-link">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../clases/listar.php" class="nav-link active">
                            <i class="fas fa-calendar-alt"></i> Clases
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../pagos/listar.php" class="nav-link">
                            <i class="fas fa-credit-card"></i> Pagos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../reportes/index.php" class="nav-link">
                            <i class="fas fa-chart-bar"></i> Reportes
                        </a>
                    </li>
                </ul>
                
            </div>
        </aside>
        
        <div class="main-content">
            <header class="main-header">
                <h1>
                    <i class="fas fa-clock"></i> Horarios: <?= htmlspecialchars($clase['nombre']) ?>
                </h1>
                <div class="header-actions">
                    <a href="listar.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver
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
                                case 'horario_agregado': echo 'Horario agregado correctamente'; break;
                                case 'horario_eliminado': echo 'Horario eliminado correctamente'; break;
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
                
                <!-- Formulario para agregar horario -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-plus"></i> Agregar Nuevo Horario</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="dia_semana">Día de la semana</label>
                                    <select id="dia_semana" name="dia_semana" class="form-control" required>
                                        <?php foreach ($dias_semana as $valor => $nombre): ?>
                                            <option value="<?= $valor ?>"><?= $nombre ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="hora_inicio">Hora de inicio</label>
                                    <input type="time" id="hora_inicio" name="hora_inicio" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="hora_fin">Hora de fin</label>
                                    <input type="time" id="hora_fin" name="hora_fin" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="sala">Sala</label>
                                    <input type="text" id="sala" name="sala" class="form-control" placeholder="Ej: Sala Principal">
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-top: 20px;">
                                <button type="submit" name="agregar_horario" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Horario
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de horarios existentes -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Horarios Programados</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($horarios)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                No hay horarios programados para esta clase.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Día</th>
                                            <th>Horario</th>
                                            <th>Sala</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($horarios as $horario): ?>
                                            <tr>
                                                <td><?= $dias_semana[$horario['dia_semana']] ?></td>
                                                <td>
                                                    <?= date('H:i', strtotime($horario['hora_inicio'])) ?> - 
                                                    <?= date('H:i', strtotime($horario['hora_fin'])) ?>
                                                </td>
                                                <td><?= $horario['sala'] ? htmlspecialchars($horario['sala']) : '-' ?></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="horario_id" value="<?= $horario['id'] ?>">
                                                        <button type="submit" name="eliminar_horario" class="btn-icon" 
                                                                onclick="return confirm('¿Estás seguro de eliminar este horario?')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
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

    <script src="../../assets/js/main.js"></script>
</body>
</html>