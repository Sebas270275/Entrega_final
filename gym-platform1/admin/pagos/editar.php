<?php
require_once '../../../includes/auth.php';
require_once '../../../config/database.php';
requireRole('admin');

$error = '';
$success = '';

// Obtener ID del pago a editar
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener datos del pago
    $stmt = $conn->prepare("SELECT * FROM pagos WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pago) {
        header('Location: index.php');
        exit();
    }
    
    // Obtener lista de usuarios y membresías
    $stmt_usuarios = $conn->query("SELECT id, CONCAT(nombre, ' ', apellidos) AS nombre_completo FROM usuarios ORDER BY nombre, apellidos");
    $usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt_membresias = $conn->query("SELECT id, nombre FROM membresias WHERE estado = 'activo' ORDER BY nombre");
    $membresias = $stmt_membresias->fetchAll(PDO::FETCH_ASSOC);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $usuario_id = intval($_POST['usuario_id']);
        $membresia_id = isset($_POST['membresia_id']) ? intval($_POST['membresia_id']) : null;
        $monto = floatval($_POST['monto']);
        $metodo_pago = trim($_POST['metodo_pago']);
        $referencia = trim($_POST['referencia']);
        $estado = trim($_POST['estado']);
        $fecha_pago = trim($_POST['fecha_pago']);
        
        // Guardar estado anterior para comparación
        $estado_anterior = $pago['estado'];
        $membresia_id_anterior = $pago['membresia_id'];
        
        $sql = "UPDATE pagos SET 
                usuario_id = :usuario_id,
                membresia_id = :membresia_id,
                monto = :monto,
                metodo_pago = :metodo_pago,
                referencia = :referencia,
                estado = :estado,
                fecha_pago = :fecha_pago
                WHERE id = :id";
        
        $stmt = $conn->prepare($sql);
        
        $stmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $stmt->bindParam(':membresia_id', $membresia_id, PDO::PARAM_INT);
        $stmt->bindParam(':monto', $monto);
        $stmt->bindParam(':metodo_pago', $metodo_pago);
        $stmt->bindParam(':referencia', $referencia);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':fecha_pago', $fecha_pago);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            // Si el estado cambió a completado o la membresía cambió, actualizar membresía del usuario
            if (($estado === 'completado' && $estado_anterior !== 'completado') || 
                ($membresia_id != $membresia_id_anterior && $membresia_id)) {
                
                // Calcular fechas de inicio y fin
                $fecha_inicio = date('Y-m-d');
                $stmt_membresia = $conn->prepare("SELECT duracion_dias FROM membresias WHERE id = :id");
                $stmt_membresia->bindParam(':id', $membresia_id);
                $stmt_membresia->execute();
                $membresia = $stmt_membresia->fetch(PDO::FETCH_ASSOC);
                
                if ($membresia) {
                    $fecha_fin = date('Y-m-d', strtotime("+{$membresia['duracion_dias']} days"));
                    
                    // Insertar o actualizar membresía del usuario
                    $stmt_um = $conn->prepare("INSERT INTO usuario_membresias (usuario_id, membresia_id, fecha_inicio, fecha_fin, estado) 
                                              VALUES (:usuario_id, :membresia_id, :fecha_inicio, :fecha_fin, 'activa')
                                              ON DUPLICATE KEY UPDATE 
                                              membresia_id = VALUES(membresia_id),
                                              fecha_inicio = VALUES(fecha_inicio),
                                              fecha_fin = VALUES(fecha_fin),
                                              estado = VALUES(estado)");
                    
                    $stmt_um->bindParam(':usuario_id', $usuario_id);
                    $stmt_um->bindParam(':membresia_id', $membresia_id);
                    $stmt_um->bindParam(':fecha_inicio', $fecha_inicio);
                    $stmt_um->bindParam(':fecha_fin', $fecha_fin);
                    $stmt_um->execute();
                }
            }
            
            $success = 'Pago actualizado exitosamente.';
            // Actualizar datos mostrados
            $pago = array_merge($pago, $_POST);
        } else {
            $error = 'Error al actualizar el pago.';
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
    <title>Editar Pago | Gym Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include_once '../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-edit"></i> Editar Pago #<?php echo $pago['id']; ?></h1>
                <a href="index.php" class="btn btn-outline">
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
                        <div class="form-group">
                            <label class="form-label" for="usuario_id">Usuario</label>
                            <select id="usuario_id" name="usuario_id" class="form-control" required>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <option value="<?php echo $usuario['id']; ?>" <?php echo ($pago['usuario_id'] == $usuario['id']) ? 'selected' : ''; ?>>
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
                                    <option value="<?php echo $membresia['id']; ?>" <?php echo ($pago['membresia_id'] == $membresia['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($membresia['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="monto">Monto</label>
                                <input type="number" id="monto" name="monto" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($pago['monto']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="metodo_pago">Método de Pago</label>
                                <select id="metodo_pago" name="metodo_pago" class="form-control" required>
                                    <option value="efectivo" <?php echo ($pago['metodo_pago'] == 'efectivo') ? 'selected' : ''; ?>>Efectivo</option>
                                    <option value="tarjeta" <?php echo ($pago['metodo_pago'] == 'tarjeta') ? 'selected' : ''; ?>>Tarjeta</option>
                                    <option value="transferencia" <?php echo ($pago['metodo_pago'] == 'transferencia') ? 'selected' : ''; ?>>Transferencia</option>
                                    <option value="otro" <?php echo ($pago['metodo_pago'] == 'otro') ? 'selected' : ''; ?>>Otro</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="referencia">Referencia/Número de Operación</label>
                            <input type="text" id="referencia" name="referencia" class="form-control" value="<?php echo htmlspecialchars($pago['referencia']); ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="estado">Estado</label>
                                <select id="estado" name="estado" class="form-control" required>
                                    <option value="pendiente" <?php echo ($pago['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="completado" <?php echo ($pago['estado'] == 'completado') ? 'selected' : ''; ?>>Completado</option>
                                    <option value="fallido" <?php echo ($pago['estado'] == 'fallido') ? 'selected' : ''; ?>>Fallido</option>
                                    <option value="reembolsado" <?php echo ($pago['estado'] == 'reembolsado') ? 'selected' : ''; ?>>Reembolsado</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="fecha_pago">Fecha de Pago</label>
                                <input type="datetime-local" id="fecha_pago" name="fecha_pago" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($pago['fecha_pago'])); ?>">
                            </div>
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