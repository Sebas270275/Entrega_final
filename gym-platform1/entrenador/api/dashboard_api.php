<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/auth.php';
require_once '../config/database.php';

// Verificar autenticación
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'entrenador') {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$entrenador_id = $_SESSION['user_id'];

$method = $_SERVER['REQUEST_METHOD'];
$endpoint = isset($_GET['endpoint']) ? $_GET['endpoint'] : '';

// Router de la API
switch($endpoint) {
    case 'estadisticas':
        getEstadisticas($db, $entrenador_id);
        break;
    case 'sesiones':
        getSesiones($db, $entrenador_id);
        break;
    case 'progreso-clientes':
        getProgresoClientes($db, $entrenador_id);
        break;
    case 'notificaciones':
        if ($method === 'GET') {
            getNotificaciones($db, $entrenador_id);
        } elseif ($method === 'POST') {
            marcarNotificacionLeida($db);
        }
        break;
    case 'actualizar-sesion':
        if ($method === 'POST') {
            actualizarSesion($db);
        }
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint no encontrado']);
        break;
}

// Funciones de la API

function getEstadisticas($db, $entrenador_id) {
    try {
        $hoy = date('Y-m-d');
        
        // Total clientes activos
        $query = "SELECT COUNT(*) as total FROM entrenador_clientes WHERE entrenador_id = :entrenador_id AND estado = 'activo'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->execute();
        $total_clientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Sesiones hoy
        $query = "SELECT COUNT(*) as total FROM sesiones_entrenamiento 
                 WHERE entrenador_id = :entrenador_id AND fecha = :hoy 
                 AND estado IN ('programada', 'confirmada')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->execute();
        $sesiones_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Rutinas creadas
        $query = "SELECT COUNT(*) as total FROM contenido_entrenamiento 
                 WHERE entrenador_id = :entrenador_id AND tipo = 'rutina' AND estado = 'activo'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->execute();
        $total_rutinas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Valoración (simulada)
        $query = "SELECT 
            COUNT(*) as total_sesiones,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas
            FROM sesiones_entrenamiento WHERE entrenador_id = :entrenador_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $valoracion = $data['total_sesiones'] > 0 ? 
            number_format(3 + ($data['completadas'] / $data['total_sesiones'] * 2), 1) : "4.5";

        echo json_encode([
            'success' => true,
            'data' => [
                'total_clientes' => (int)$total_clientes,
                'sesiones_hoy' => (int)$sesiones_hoy,
                'total_rutinas' => (int)$total_rutinas,
                'valoracion_promedio' => $valoracion,
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al obtener estadísticas: ' . $e->getMessage()]);
    }
}

function getSesiones($db, $entrenador_id) {
    try {
        $hoy = date('Y-m-d');
        $fecha_fin = date('Y-m-d', strtotime('+7 days'));
        
        $query = "SELECT 
            se.*,
            u.nombre as cliente_nombre,
            u.apellidos as cliente_apellidos,
            u.foto_perfil
        FROM sesiones_entrenamiento se
        INNER JOIN usuarios u ON se.usuario_id = u.id
        WHERE se.entrenador_id = :entrenador_id 
        AND se.fecha BETWEEN :hoy AND :fecha_fin
        AND se.estado IN ('programada', 'confirmada')
        ORDER BY se.fecha ASC, se.hora_inicio ASC
        LIMIT 10";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->bindParam(':fecha_fin', $fecha_fin);
        $stmt->execute();
        $sesiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Formatear datos para la respuesta
        foreach ($sesiones as &$sesion) {
            $sesion['fecha_formateada'] = date('d/m/Y', strtotime($sesion['fecha']));
            $sesion['hora_inicio_formateada'] = date('H:i', strtotime($sesion['hora_inicio']));
            $sesion['es_hoy'] = $sesion['fecha'] == $hoy;
        }

        echo json_encode([
            'success' => true,
            'data' => $sesiones,
            'total' => count($sesiones)
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al obtener sesiones: ' . $e->getMessage()]);
    }
}

function getProgresoClientes($db, $entrenador_id) {
    try {
        $query = "SELECT 
            u.id,
            u.nombre,
            u.apellidos,
            u.foto_perfil,
            pu.peso,
            pu.altura,
            pu.fecha,
            pu.grasa_corporal,
            pu.musculo,
            pu.notas
        FROM entrenador_clientes ec
        INNER JOIN usuarios u ON ec.usuario_id = u.id
        LEFT JOIN progreso_usuarios pu ON u.id = pu.usuario_id
        WHERE ec.entrenador_id = :entrenador_id
        AND ec.estado = 'activo'
        AND (pu.fecha = (SELECT MAX(fecha) FROM progreso_usuarios WHERE usuario_id = u.id) OR pu.id IS NOT NULL)
        ORDER BY pu.fecha DESC
        LIMIT 3";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':entrenador_id', $entrenador_id);
        $stmt->execute();
        $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calcular progreso para cada cliente
        foreach ($clientes as &$cliente) {
            $cliente['progreso'] = $cliente['peso'] ? 
                min(100, max(10, (100 - ($cliente['peso'] - 70) * 2))) : 50;
            $cliente['fecha_formateada'] = $cliente['fecha'] ? 
                date('d/m/Y', strtotime($cliente['fecha'])) : 'Sin datos';
        }

        echo json_encode([
            'success' => true,
            'data' => $clientes,
            'total' => count($clientes)
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al obtener progreso de clientes: ' . $e->getMessage()]);
    }
}

function getNotificaciones($db, $entrenador_id) {
    try {
        // Notificaciones simuladas - en un sistema real vendrían de la base de datos
        $notificaciones = [
            [
                'id' => 1,
                'titulo' => 'Nueva sesión programada',
                'mensaje' => 'Tienes una nueva sesión con Daniel Henao mañana a las 10:00 AM',
                'tipo' => 'sesion',
                'leida' => false,
                'fecha' => date('Y-m-d H:i:s', strtotime('-1 hour'))
            ],
            [
                'id' => 2,
                'titulo' => 'Progreso actualizado',
                'mensaje' => 'Daniel Henao ha actualizado su progreso de peso',
                'tipo' => 'progreso',
                'leida' => true,
                'fecha' => date('Y-m-d H:i:s', strtotime('-3 hours'))
            ]
        ];

        echo json_encode([
            'success' => true,
            'data' => $notificaciones,
            'total_no_leidas' => count(array_filter($notificaciones, fn($n) => !$n['leida']))
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al obtener notificaciones: ' . $e->getMessage()]);
    }
}

function marcarNotificacionLeida($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    $notificacion_id = $input['notificacion_id'] ?? null;

    if (!$notificacion_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de notificación requerido']);
        return;
    }

    // En un sistema real, actualizarías la base de datos
    echo json_encode([
        'success' => true,
        'message' => 'Notificación marcada como leída'
    ]);
}

function actualizarSesion($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    $sesion_id = $input['sesion_id'] ?? null;
    $estado = $input['estado'] ?? null;
    $notas = $input['notas'] ?? null;

    if (!$sesion_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de sesión requerido']);
        return;
    }

    try {
        // Actualizar sesión en la base de datos
        $query = "UPDATE sesiones_entrenamiento SET updated_at = NOW()";
        $params = [];

        if ($estado) {
            $query .= ", estado = :estado";
            $params[':estado'] = $estado;
        }

        if ($notas) {
            $query .= ", notas = :notas";
            $params[':notas'] = $notas;
        }

        $query .= " WHERE id = :sesion_id";
        $params[':sesion_id'] = $sesion_id;

        $stmt = $db->prepare($query);
        $stmt->execute($params);

        echo json_encode([
            'success' => true,
            'message' => 'Sesión actualizada correctamente'
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al actualizar sesión: ' . $e->getMessage()]);
    }
}
?>