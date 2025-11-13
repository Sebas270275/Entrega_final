<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = trim($_POST['email']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $telefono = trim($_POST['telefono']);
    $especialidad = trim($_POST['especialidad']);
    $certificaciones = trim($_POST['certificaciones']);
    $experiencia = trim($_POST['experiencia']);
    $biografia = trim($_POST['biografia']);

    try {
        $db = new Database();
        $conn = $db->getConnection();

        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM entrenadores WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $error = 'El correo electrónico ya está registrado.';
        } else {
            // Insertar nuevo entrenador
            $stmt = $conn->prepare("INSERT INTO entrenadores (nombre, apellidos, email, password, telefono, especialidad, certificaciones, experiencia, biografia, estado) VALUES (:nombre, :apellidos, :email, :password, :telefono, :especialidad, :certificaciones, :experiencia, :biografia, 'activo')");
            
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':apellidos', $apellidos);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $password);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':especialidad', $especialidad);
            $stmt->bindParam(':certificaciones', $certificaciones);
            $stmt->bindParam(':experiencia', $experiencia);
            $stmt->bindParam(':biografia', $biografia);

            if ($stmt->execute()) {
                $success = 'Entrenador registrado exitosamente.';
                // Limpiar campos después de éxito
                $_POST = array();
            } else {
                $error = 'Error al registrar el entrenador.';
            }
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
    <title>Crear Entrenador | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #ebf0ff;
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
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 12px;
            --border-radius-sm: 8px;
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
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            background: linear-gradient(180deg, var(--darker), var(--dark));
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            overflow-y: auto;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background-color: rgba(0, 0, 0, 0.2);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .sidebar-brand i {
            margin-right: 0.75rem;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-brand span {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-content {
            padding: 1rem 0;
            height: calc(100vh - 70px);
            display: flex;
            flex-direction: column;
        }

        .nav {
            list-style: none;
            padding: 0 1rem;
        }

        .nav-item {
            margin-bottom: 0.25rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: var(--border-radius-sm);
            transition: var(--transition);
            font-size: 0.9rem;
            font-weight: 500;
            position: relative;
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

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 0.75rem;
            font-size: 1rem;
        }

        .badge {
            margin-left: auto;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            background-color: var(--primary);
            color: white;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 1.5rem;
        }

        .support-card {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: var(--border-radius-sm);
            padding: 1rem;
            color: white;
        }

        .support-card h6 {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .support-card h6 i {
            margin-right: 0.5rem;
        }

        .support-card p {
            font-size: 0.8rem;
            opacity: 0.9;
            margin-bottom: 1rem;
        }

        .support-card .btn {
            width: 100%;
            font-size: 0.8rem;
            padding: 0.5rem;
            background-color: white;
            color: var(--primary);
            border: none;
            font-weight: 500;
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
            padding: 1.5rem 2rem;
            background-color: var(--lighter);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
        }

        .main-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .main-header h1 i {
            margin-right: 0.75rem;
            color: var(--primary);
        }

        .content {
            padding: 2rem;
        }

        /* Card Styles */
        .card {
            background-color: var(--lighter);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card-header {
            margin-bottom: 1.5rem;
        }

        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
        }

        /* Form Styles */
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -0.75rem;
        }

        .form-group {
            flex: 1;
            min-width: 250px;
            padding: 0 0.75rem;
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius-sm);
            font-size: 0.9rem;
            transition: var(--transition);
            background-color: var(--lighter);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius-sm);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
        }

        .btn i {
            margin-right: 0.5rem;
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

        /* Alert Styles */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius-sm);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .alert i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .alert-error {
            background-color: rgba(247, 37, 133, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }

        .alert-success {
            background-color: rgba(76, 201, 240, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                margin-left: -280px;
            }

            .sidebar.active {
                margin-left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .sidebar-collapse {
                display: block;
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1100;
                background-color: var(--primary);
                color: white;
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: var(--shadow-md);
                cursor: pointer;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            animation: fadeIn 0.3s ease-out forwards;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <a href="#" class="sidebar-brand">
                    <i class="fas fa-dumbbell"></i>
                    <span>PowerGym Pro</span>
                </a>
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
                        <a class="nav-link" href="../usuarios/listar.php">
                            <i class="fas fa-users"></i>
                            <span>Usuarios</span>
                            <span class="badge">3</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link active" href="../entrenadores/listar.php">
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
                    
                    <li class="nav-item">
                        <a class="nav-link" href="../usuario/perfil.php">
                            <i class="fas fa-user"></i>
                            <span>Mi Perfil</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-user-plus"></i> Registrar Nuevo Entrenador</h1>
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
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="nombre">Nombre</label>
                                <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="apellidos">Apellidos</label>
                                <input type="text" id="apellidos" name="apellidos" class="form-control" value="<?php echo htmlspecialchars($_POST['apellidos'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="email">Correo Electrónico</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="password">Contraseña</label>
                                <input type="password" id="password" name="password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="telefono">Teléfono</label>
                                <input type="tel" id="telefono" name="telefono" class="form-control" value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="especialidad">Especialidad</label>
                                <input type="text" id="especialidad" name="especialidad" class="form-control" value="<?php echo htmlspecialchars($_POST['especialidad'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="certificaciones">Certificaciones</label>
                            <textarea id="certificaciones" name="certificaciones" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['certificaciones'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="experiencia">Experiencia (años)</label>
                                <input type="number" id="experiencia" name="experiencia" class="form-control" value="<?php echo htmlspecialchars($_POST['experiencia'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="foto_perfil">Foto de Perfil</label>
                                <input type="file" id="foto_perfil" name="foto_perfil" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="biografia">Biografía</label>
                            <textarea id="biografia" name="biografia" class="form-control" rows="5"><?php echo htmlspecialchars($_POST['biografia'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group" style="margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Entrenador
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle sidebar on mobile
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.querySelector('.sidebar');
            const sidebarCollapse = document.createElement('div');
            sidebarCollapse.className = 'sidebar-collapse';
            sidebarCollapse.innerHTML = '<i class="fas fa-bars"></i>';
            document.body.appendChild(sidebarCollapse);
            
            sidebarCollapse.addEventListener('click', function() {
                sidebar.classList.toggle('active');
            });
            
            // Close sidebar when clicking on a link (mobile)
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 992) {
                        sidebar.classList.remove('active');
                    }
                });
            });
            
            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const password = document.getElementById('password');
                if (password.value.length < 8) {
                    e.preventDefault();
                    alert('La contraseña debe tener al menos 8 caracteres');
                    password.focus();
                }
            });
        });
    </script>
</body>
</html>