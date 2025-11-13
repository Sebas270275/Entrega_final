<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener lista de entrenadores para el select
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("SELECT id, CONCAT(nombre, ' ', apellidos) AS nombre_completo FROM entrenadores ORDER BY nombre, apellidos");
    $entrenadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error al cargar entrenadores: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $entrenador_id = isset($_POST['entrenador_id']) ? intval($_POST['entrenador_id']) : null;
    $capacidad_max = intval($_POST['capacidad_max']);
    $duracion_min = intval($_POST['duracion_min']);
    $nivel_dificultad = trim($_POST['nivel_dificultad']);
    $estado = trim($_POST['estado']);

    try {
        $stmt = $conn->prepare("INSERT INTO clases (nombre, descripcion, entrenador_id, capacidad_max, duracion_min, nivel_dificultad, estado) VALUES (:nombre, :descripcion, :entrenador_id, :capacidad_max, :duracion_min, :nivel_dificultad, :estado)");
        
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':entrenador_id', $entrenador_id, PDO::PARAM_INT);
        $stmt->bindParam(':capacidad_max', $capacidad_max, PDO::PARAM_INT);
        $stmt->bindParam(':duracion_min', $duracion_min, PDO::PARAM_INT);
        $stmt->bindParam(':nivel_dificultad', $nivel_dificultad);
        $stmt->bindParam(':estado', $estado);
        
        if ($stmt->execute()) {
            $success = 'Clase creada exitosamente.';
            // Redirigir a edición de horarios si se desea
            if (isset($_POST['crear_y_horarios'])) {
                $clase_id = $conn->lastInsertId();
                header("Location: horarios.php?clase_id=$clase_id");
                exit();
            }
            $_POST = array(); // Limpiar el formulario
        } else {
            $error = 'Error al crear la clase.';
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
    <title>Crear Clase | PowerGym</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: var(--dark);
            min-height: 100vh;
            display: flex;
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
            margin: 0;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
        }

        .sidebar-header h3 i {
            margin-right: 10px;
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

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin: 4px 0;
            transition: var(--transition);
            font-size: 0.9rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            text-decoration: none;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(58, 134, 255, 0.2), transparent);
            color: white;
            font-weight: 600;
            border-left: 3px solid var(--primary);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
            margin-right: 15px;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 15px;
        }

        .support-card {
            background: linear-gradient(135deg, var(--primary), var(--accent)) !important;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 15px;
        }

        .support-card h6 {
            font-size: 1rem;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .support-card h6 i {
            margin-right: 10px;
        }

        .support-card p {
            font-size: 0.8rem;
            margin: 10px 0 15px;
        }

        .support-card .btn {
            width: 100%;
            padding: 8px;
            font-size: 0.8rem;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 280px;
            transition: var(--transition);
            min-height: 100vh;
        }

        .main-header {
            background-color: var(--lighter);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            border-bottom: 1px solid var(--light-gray);
        }

        .main-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .main-header h1 i {
            color: var(--primary);
        }

        .content {
            padding: 30px;
        }

        .card {
            background-color: var(--lighter);
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            border: none;
            padding: 30px;
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: var(--primary);
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-gray);
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 0.9rem;
            transition: var(--transition);
            background-color: var(--lighter);
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
            outline: none;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
            min-width: 200px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--accent-dark));
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary-light);
            color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .alert i {
            font-size: 1.2rem;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px 12px;
            padding-right: 40px;
        }

        /* Entrenadores List Styles */
        .entrenadores-list {
            margin-top: 30px;
        }

        .entrenadores-list h3 {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .entrenadores-list h3 i {
            color: var(--primary);
        }

        .entrenadores-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }

        .entrenador-card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
            padding: 20px;
            transition: var(--transition);
            border: 1px solid var(--light-gray);
        }

        .entrenador-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .entrenador-card h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .entrenador-card p {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 10px;
        }

        .entrenador-card .especialidad {
            display: inline-block;
            background: var(--primary-light);
            color: var(--primary-dark);
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Responsive adjustments */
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
            
            .card {
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-row .form-group {
                min-width: 100%;
            }
            
            .entrenadores-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <h3>
                <i class="fas fa-dumbbell"></i>PowerGym
            </h3>
            <button id="sidebarCollapse" class="btn btn-sm btn-outline-light d-md-none">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-content">
            <ul class="nav">
                <li class="nav-item">
                    <a class="nav-link" href="../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link active" href="../usuarios/listar.php">
                        <i class="fas fa-users"></i>
                        <span>Usuarios</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../entrenadores/listar.php">
                        <i class="fas fa-user-tie"></i>
                        <span>Entrenadores</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../clases/listar.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Clases</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../pagos/listar.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Pagos</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../reportes/index.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </li>
                
                
            </ul>
            
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <header class="main-header">
            <h1><i class="fas fa-plus-circle"></i> Crear Nueva Clase</h1>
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
                <div class="card-title">
                    <i class="fas fa-info-circle"></i> Información de la Clase
                </div>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <label class="form-label" for="nombre">Nombre de la Clase *</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" class="form-control" rows="4"><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="entrenador_id">Entrenador</label>
                            <select id="entrenador_id" name="entrenador_id" class="form-control">
                                <option value="">Seleccione un entrenador...</option>
                                <?php foreach ($entrenadores as $entrenador): ?>
                                    <option value="<?php echo $entrenador['id']; ?>" <?php echo (isset($_POST['entrenador_id'])) && $_POST['entrenador_id'] == $entrenador['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($entrenador['nombre_completo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="capacidad_max">Capacidad Máxima *</label>
                            <input type="number" id="capacidad_max" name="capacidad_max" class="form-control" value="<?php echo $_POST['capacidad_max'] ?? 15; ?>" min="1" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="duracion_min">Duración (minutos) *</label>
                            <input type="number" id="duracion_min" name="duracion_min" class="form-control" value="<?php echo $_POST['duracion_min'] ?? 60; ?>" min="15" max="180" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="nivel_dificultad">Nivel de Dificultad *</label>
                            <select id="nivel_dificultad" name="nivel_dificultad" class="form-control" required>
                                <option value="principiante" <?php echo (isset($_POST['nivel_dificultad']) && $_POST['nivel_dificultad'] == 'principiante') ? 'selected' : ''; ?>>Principiante</option>
                                <option value="intermedio" <?php echo (isset($_POST['nivel_dificultad']) && $_POST['nivel_dificultad'] == 'intermedio') ? 'selected' : ''; ?>>Intermedio</option>
                                <option value="avanzado" <?php echo (isset($_POST['nivel_dificultad']) && $_POST['nivel_dificultad'] == 'avanzado') ? 'selected' : ''; ?>>Avanzado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="estado">Estado *</label>
                        <select id="estado" name="estado" class="form-control" required>
                            <option value="activo" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'activo') ? 'selected' : 'selected'; ?>>Activo</option>
                            <option value="inactivo" <?php echo (isset($_POST['estado']) && $_POST['estado'] == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-top: 30px;">
                        <button type="submit" name="crear" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Clase
                        </button>
                        <button type="submit" name="crear_y_horarios" class="btn btn-outline">
                            <i class="fas fa-calendar-plus"></i> Guardar y Agregar Horarios
                        </button>
                    </div>
                </form>
            </div>

            <!-- Sección de Entrenadores -->
            <div class="entrenadores-list">
                <h3><i class="fas fa-user-tie"></i> Lista de Entrenadores Disponibles</h3>
                <div class="entrenadores-grid">
                    <?php 
                    // Obtener información completa de los entrenadores
                    $stmt = $conn->query("SELECT * FROM entrenadores ORDER BY nombre, apellidos");
                    $all_entrenadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($all_entrenadores as $ent): ?>
                        <div class="entrenador-card">
                            <h4><?php echo htmlspecialchars($ent['nombre'] . ' ' . $ent['apellidos']); ?></h4>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($ent['email']); ?></p>
                            <?php if ($ent['especialidad']): ?>
                                <span class="especialidad"><i class="fas fa-star"></i> <?php echo htmlspecialchars($ent['especialidad']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle sidebar en móviles
        document.getElementById('sidebarCollapse').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Cerrar sidebar al hacer clic en un enlace (en móviles)
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 992) {
                    document.getElementById('sidebar').classList.remove('active');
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