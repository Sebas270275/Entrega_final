<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener ID de la clase a editar
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener datos de la clase
    $stmt = $conn->prepare("SELECT * FROM clases WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $clase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$clase) {
        header('Location: index.php');
        exit();
    }
    
    // Obtener lista de entrenadores
    $stmt = $conn->query("SELECT id, CONCAT(nombre, ' ', apellidos) AS nombre_completo FROM entrenadores WHERE estado = 'activo' ORDER BY nombre, apellidos");
    $entrenadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $entrenador_id = isset($_POST['entrenador_id']) ? intval($_POST['entrenador_id']) : null;
        $capacidad_max = intval($_POST['capacidad_max']);
        $duracion_min = intval($_POST['duracion_min']);
        $nivel_dificultad = trim($_POST['nivel_dificultad']);
        $estado = trim($_POST['estado']);
        
        $sql = "UPDATE clases SET 
                nombre = :nombre,
                descripcion = :descripcion,
                entrenador_id = :entrenador_id,
                capacidad_max = :capacidad_max,
                duracion_min = :duracion_min,
                nivel_dificultad = :nivel_dificultad,
                estado = :estado
                WHERE id = :id";
        
        $stmt = $conn->prepare($sql);
        
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':entrenador_id', $entrenador_id, PDO::PARAM_INT);
        $stmt->bindParam(':capacidad_max', $capacidad_max, PDO::PARAM_INT);
        $stmt->bindParam(':duracion_min', $duracion_min, PDO::PARAM_INT);
        $stmt->bindParam(':nivel_dificultad', $nivel_dificultad);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success = 'Clase actualizada exitosamente.';
            // Actualizar datos mostrados
            $clase = array_merge($clase, $_POST);
        } else {
            $error = 'Error al actualizar la clase.';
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
    <title>Editar Clase | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include_once '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-edit"></i> Editar Clase: <?php echo htmlspecialchars($clase['nombre']); ?></h1>
                <div>
                    <a href="horarios.php?clase_id=<?php echo $id; ?>" class="btn btn-outline">
                        <i class="fas fa-calendar-alt"></i> Horarios
                    </a>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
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
                        <div class="form-group">
                            <label class="form-label" for="nombre">Nombre de la Clase</label>
                            <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($clase['nombre']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" class="form-control" rows="4"><?php echo htmlspecialchars($clase['descripcion']); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="entrenador_id">Entrenador</label>
                                <select id="entrenador_id" name="entrenador_id" class="form-control">
                                    <option value="">Seleccione un entrenador...</option>
                                    <?php foreach ($entrenadores as $entrenador): ?>
                                        <option value="<?php echo $entrenador['id']; ?>" <?php echo ($clase['entrenador_id'] == $entrenador['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($entrenador['nombre_completo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="capacidad_max">Capacidad Máxima</label>
                                <input type="number" id="capacidad_max" name="capacidad_max" class="form-control" value="<?php echo htmlspecialchars($clase['capacidad_max']); ?>" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="duracion_min">Duración (minutos)</label>
                                <input type="number" id="duracion_min" name="duracion_min" class="form-control" value="<?php echo htmlspecialchars($clase['duracion_min']); ?>" min="15" max="180" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="nivel_dificultad">Nivel de Dificultad</label>
                                <select id="nivel_dificultad" name="nivel_dificultad" class="form-control" required>
                                    <option value="principiante" <?php echo ($clase['nivel_dificultad'] == 'principiante') ? 'selected' : ''; ?>>Principiante</option>
                                    <option value="intermedio" <?php echo ($clase['nivel_dificultad'] == 'intermedio') ? 'selected' : ''; ?>>Intermedio</option>
                                    <option value="avanzado" <?php echo ($clase['nivel_dificultad'] == 'avanzado') ? 'selected' : ''; ?>>Avanzado</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-control" required>
                                <option value="activo" <?php echo ($clase['estado'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactivo" <?php echo ($clase['estado'] == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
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