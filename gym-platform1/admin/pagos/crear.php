<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener lista de usuarios y membresías
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt_usuarios = $conn->query("SELECT id, CONCAT(nombre, ' ', apellidos) AS nombre_completo FROM usuarios ORDER BY nombre, apellidos");
    $usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt_membresias = $conn->query("SELECT id, nombre FROM membresias WHERE estado = 'activo' ORDER BY nombre");
    $membresias = $stmt_membresias->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error al cargar datos: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = intval($_POST['usuario_id']);
    $membresia_id = !empty($_POST['membresia_id']) ? intval($_POST['membresia_id']) : null;
    $monto = floatval($_POST['monto']);
    $metodo_pago = trim($_POST['metodo_pago']);
    $referencia = trim($_POST['referencia']);
    $estado = trim($_POST['estado']);
    $fecha_pago = trim($_POST['fecha_pago']) ?: date('Y-m-d H:i:s');
    
    try {
        // Si no hay membresía, establecemos NULL explícitamente
        $membresia_value = $membresia_id ? $membresia_id : null;
        
        $stmt = $conn->prepare("INSERT INTO pagos (usuario_id, membresia_id, monto, metodo_pago, referencia, estado, fecha_pago) 
                               VALUES (:usuario_id, :membresia_id, :monto, :metodo_pago, :referencia, :estado, :fecha_pago)");
        
        $stmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $stmt->bindParam(':membresia_id', $membresia_value, $membresia_value ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindParam(':monto', $monto);
        $stmt->bindParam(':metodo_pago', $metodo_pago);
        $stmt->bindParam(':referencia', $referencia);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':fecha_pago', $fecha_pago);
        
        if ($stmt->execute()) {
            $pago_id = $conn->lastInsertId();
            
            // Si el pago es completado y tiene membresía, asignar membresía al usuario
            if ($estado === 'completado' && $membresia_id) {
                // Calcular fechas de inicio y fin
                $fecha_inicio = date('Y-m-d');
                $stmt_membresia = $conn->prepare("SELECT duracion_dias FROM membresias WHERE id = :id");
                $stmt_membresia->bindParam(':id', $membresia_id);
                $stmt_membresia->execute();
                $membresia = $stmt_membresia->fetch(PDO::FETCH_ASSOC);
                
                if ($membresia) {
                    $fecha_fin = date('Y-m-d', strtotime("+{$membresia['duracion_dias']} days"));
                    
                    // Insertar en usuario_membresias
                    $stmt_um = $conn->prepare("INSERT INTO usuario_membresias (usuario_id, membresia_id, fecha_inicio, fecha_fin, estado) 
                                             VALUES (:usuario_id, :membresia_id, :fecha_inicio, :fecha_fin, 'activa')");
                    
                    $stmt_um->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
                    $stmt_um->bindParam(':membresia_id', $membresia_id, PDO::PARAM_INT);
                    $stmt_um->bindParam(':fecha_inicio', $fecha_inicio);
                    $stmt_um->bindParam(':fecha_fin', $fecha_fin);
                    $stmt_um->execute();
                }
            }
            
            $success = 'Pago registrado exitosamente.';
            $_POST = array(); // Limpiar el formulario
        } else {
            $error = 'Error al registrar el pago.';
        }
    } catch (PDOException $e) {
        $error = 'Error de conexión: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pago | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@flaticon/flaticon@2.0.0-uicons/css/all/all.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: rgba(67, 97, 238, 0.1);
            --secondary: #3f37c9;
            --accent: #4895ef;
            --accent-dark: #3a7bc8;
            --dark: #1a1a2e;
            --darker: #16213e;
            --light: #f8f9fa;
            --lighter: #ffffff;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --dark-gray: #495057;
            --success: #4cc9f0;
            --warning: #f8961e;
            --danger: #f72585;
            --info: #560bad;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 12px;
            --sidebar-width: 280px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Sidebar Premium */
        .sidebar {
            width: var(--sidebar-width);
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
            display: flex;
            align-items: center;
        }

        .sidebar-header h3 i {
            margin-right: 10px;
            font-size: 1.5rem;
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

        .sidebar-footer {
            margin-top: auto;
            padding: 15px;
        }

        .nav {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin: 4px 0;
            transition: var(--transition);
            font-size: 0.9rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            text-decoration: none;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(67, 97, 238, 0.2), transparent);
            color: white;
            font-weight: 600;
            border-left: 3px solid var(--primary);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: linear-gradient(180deg, var(--primary), var(--accent));
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
            margin-right: 12px;
        }

        .badge {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 20px;
            margin-left: auto;
        }

        /* Main Content */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            transition: var(--transition);
            min-height: 100vh;
            background-color: #f5f7fa;
        }

        .main-content {
            padding: 30px;
        }

        /* Header */
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .main-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
        }

        .main-header h1 i {
            margin-right: 15px;
            color: var(--primary);
            font-size: 1.5rem;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            margin-bottom: 30px;
            border: none;
            overflow: hidden;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            background-color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0;
            color: var(--dark);
        }

        .card-body {
            padding: 25px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: var(--transition);
            background-color: #f9fafc;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            outline: none;
            background-color: white;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .form-row .form-group {
            flex: 1;
            padding: 0 10px;
            min-width: 200px;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px 12px;
            padding-right: 40px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            text-decoration: none;
        }

        .btn i {
            margin-right: 8px;
            font-size: 0.9rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-outline:hover {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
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
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .alert-success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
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

            .main-wrapper {
                margin-left: 0;
            }

            .main-wrapper.active {
                margin-left: 280px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .form-row .form-group {
                flex: 100%;
                margin-bottom: 15px;
            }

            .form-row .form-group:last-child {
                margin-bottom: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <h3>
                <i class="fas fa-dumbbell"></i>
                <span>PowerGym</span>
            </h3>
            <button id="sidebarCollapse" class="btn btn-sm d-md-none" style="color: white; border: 1px solid rgba(255,255,255,0.2);">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-content">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center" href="../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center active" href="../usuarios/listar.php">
                        <i class="fas fa-users"></i>
                        <span>Usuarios</span>
                        <span class="badge" style="background: var(--primary);">3</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center" href="../entrenadores/listar.php">
                        <i class="fas fa-user-tie"></i>
                        <span>Entrenadores</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center" href="../clases/listar.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Clases</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center" href="../pagos/listar.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Pagos</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center" href="../reportes/index.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </li>
                
                
            </ul>
            
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-wrapper" id="main-wrapper">
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-money-bill-wave"></i> Registrar Nuevo Pago</h1>
                <a href="listar.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </header>
            
            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="form-group">
                                <label class="form-label" for="usuario_id">Usuario</label>
                                <select id="usuario_id" name="usuario_id" class="form-control" required>
                                    <option value="">Seleccione un usuario...</option>
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <option value="<?php echo $usuario['id']; ?>" <?php echo (isset($_POST['usuario_id']) && $_POST['usuario_id'] == $usuario['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($usuario['nombre_completo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="membresia_id">Membresía (Opcional)</label>
                                <select id="membresia_id" name="membresia_id" class="form-control">
                                    <option value="">Sin membresía específica...</option>
                                    <?php foreach ($membresias as $membresia): ?>
                                        <option value="<?php echo $membresia['id']; ?>" <?php echo (isset($_POST['membresia_id']) && $_POST['membresia_id'] == $membresia['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($membresia['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="monto">Monto</label>
                                    <input type="number" id="monto" name="monto" class="form-control" step="0.01" min="0" value="<?php echo $_POST['monto'] ?? ''; ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="metodo_pago">Método de Pago</label>
                                    <select id="metodo_pago" name="metodo_pago" class="form-control" required>
                                        <option value="efectivo" <?php echo (isset($_POST['metodo_pago']) && $_POST['metodo_pago'] == 'efectivo') ? 'selected' : ''; ?>>Efectivo</option>
                                        <option value="tarjeta" <?php echo (isset($_POST['metodo_pago']) && $_POST['metodo_pago'] == 'tarjeta') ? 'selected' : ''; ?>>Tarjeta</option>
                                        <option value="transferencia" <?php echo (isset($_POST['metodo_pago']) && $_POST['metodo_pago'] == 'transferencia') ? 'selected' : ''; ?>>Transferencia</option>
                                        <option value="otro" <?php echo (isset($_POST['metodo_pago']) && $_POST['metodo_pago'] == 'otro') ? 'selected' : ''; ?>>Otro</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="referencia">Referencia/Número de Operación</label>
                                <input type="text" id="referencia" name="referencia" class="form-control" value="<?php echo $_POST['referencia'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="estado">Estado</label>
                                    <select id="estado" name="estado" class="form-control" required>
                                        <option value="pendiente" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="completado" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'completado') ? 'selected' : 'selected'; ?>>Completado</option>
                                        <option value="fallido" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'fallido') ? 'selected' : ''; ?>>Fallido</option>
                                        <option value="reembolsado" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'reembolsado') ? 'selected' : ''; ?>>Reembolsado</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="fecha_pago">Fecha de Pago</label>
                                    <input type="datetime-local" id="fecha_pago" name="fecha_pago" class="form-control" value="<?php echo isset($_POST['fecha_pago']) ? $_POST['fecha_pago'] : date('Y-m-d\TH:i'); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-top: 30px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Registrar Pago
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle sidebar en móviles
        document.getElementById('sidebarCollapse').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('main-wrapper').classList.toggle('active');
        });
        
        // Cerrar sidebar al hacer clic en un enlace (en móviles)
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 992) {
                    document.getElementById('sidebar').classList.remove('active');
                    document.getElementById('main-wrapper').classList.remove('active');
                }
            });
        });
        
        // Efecto hover mejorado
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.querySelector('.nav-link').style.transform = 'translateX(5px)';
            });
            
            item.addEventListener('mouseleave', function() {
                if (!this.querySelector('.nav-link').classList.contains('active')) {
                    this.querySelector('.nav-link').style.transform = 'translateX(0)';
                }
            });
        });
    </script>
</body>
</html>