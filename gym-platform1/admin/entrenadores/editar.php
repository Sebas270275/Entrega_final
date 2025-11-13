<?php
require_once '../../../includes/auth.php';
require_once '../../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener ID del entrenador a editar
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: listar.php');
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener datos del entrenador
    $stmt = $conn->prepare("SELECT * FROM entrenadores WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $entrenador = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entrenador) {
        header('Location: listar.php');
        exit();
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre']);
        $apellidos = trim($_POST['apellidos']);
        $email = trim($_POST['email']);
        $telefono = trim($_POST['telefono']);
        $especialidad = trim($_POST['especialidad']);
        $certificaciones = trim($_POST['certificaciones']);
        $experiencia = trim($_POST['experiencia']);
        $biografia = trim($_POST['biografia']);
        $estado = trim($_POST['estado']);
        
        // Verificar si el email ya existe (excluyendo el actual)
        $stmt = $conn->prepare("SELECT id FROM entrenadores WHERE email = :email AND id != :id");
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = 'El correo electrónico ya está registrado por otro entrenador.';
        } else {
            // Actualizar entrenador
            $sql = "UPDATE entrenadores SET 
                    nombre = :nombre,
                    apellidos = :apellidos,
                    email = :email,
                    telefono = :telefono,
                    especialidad = :especialidad,
                    certificaciones = :certificaciones,
                    experiencia = :experiencia,
                    biografia = :biografia,
                    estado = :estado
                    WHERE id = :id";
            
            $stmt = $conn->prepare($sql);
            
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':apellidos', $apellidos);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':especialidad', $especialidad);
            $stmt->bindParam(':certificaciones', $certificaciones);
            $stmt->bindParam(':experiencia', $experiencia);
            $stmt->bindParam(':biografia', $biografia);
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $success = 'Entrenador actualizado exitosamente.';
                // Actualizar datos mostrados
                $entrenador = array_merge($entrenador, $_POST);
            } else {
                $error = 'Error al actualizar el entrenador.';
            }
        }
    }
} catch (PDOException $e) {
    $error = 'Error de conexión: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Entrenador | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include_once '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-user-edit"></i> Editar Entrenador</h1>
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
                    <form action="" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="nombre">Nombre</label>
                                <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($entrenador['nombre']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="apellidos">Apellidos</label>
                                <input type="text" id="apellidos" name="apellidos" class="form-control" value="<?php echo htmlspecialchars($entrenador['apellidos']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="email">Correo Electrónico</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($entrenador['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="telefono">Teléfono</label>
                                <input type="tel" id="telefono" name="telefono" class="form-control" value="<?php echo htmlspecialchars($entrenador['telefono']); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="especialidad">Especialidad</label>
                            <input type="text" id="especialidad" name="especialidad" class="form-control" value="<?php echo htmlspecialchars($entrenador['especialidad']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="certificaciones">Certificaciones</label>
                            <textarea id="certificaciones" name="certificaciones" class="form-control" rows="3"><?php echo htmlspecialchars($entrenador['certificaciones']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="experiencia">Experiencia (años)</label>
                            <input type="number" id="experiencia" name="experiencia" class="form-control" value="<?php echo htmlspecialchars($entrenador['experiencia']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="biografia">Biografía</label>
                            <textarea id="biografia" name="biografia" class="form-control" rows="5"><?php echo htmlspecialchars($entrenador['biografia']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-control" required>
                                <option value="activo" <?php echo $entrenador['estado'] == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactivo" <?php echo $entrenador['estado'] == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../../assets/js/script.js"></script>
</body>
</html>