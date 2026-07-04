<?php
header('Content-Type: application/json');

// Incluir la configuración de la base de datos específica del club
require_once __DIR__ . '/../core/config.php';
// --- MODIFICACIÓN: Permitir una llamada sin categoría para obtener todos los productos ---
$categoria = $_GET['categoria'] ?? '';
if (!empty($categoria) && !in_array($categoria, ['food', 'cold_drinks', 'hot_drinks'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Categoría no válida.']);
    exit;
}

// Conexión a la base de datos
$conn = new mysqli(DB_HOST_CLUB, DB_USER_CLUB, DB_PASS_CLUB, DB_NAME_CLUB);

// --- MEJORA: Habilitar reportes de errores como excepciones ---
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
    exit;
}

try {
    $conn->set_charset("utf8mb4");

    // --- NUEVO: OBTENER EL ORDEN DE LAS FAMILIAS DESDE LA BASE DE DATOS ---
    $ordered_families = [];
    $family_order_query = "SELECT familia FROM posicion_familia ORDER BY posicion ASC";
    $check_table_query = "SHOW TABLES LIKE 'posicion_familia'";
    $table_exists = $conn->query($check_table_query)->num_rows > 0;

    if ($table_exists) {
        $family_order_result = $conn->query($family_order_query);
        if ($family_order_result) {
            while ($row = $family_order_result->fetch_assoc()) {
                $ordered_families[] = $row['familia'];
            }
        }
    }

    $items = [];
    $promociones = [];

    // --- OBTENER ITEMS ---
    // Si no se especifica categoría, obtenemos de las 3 tablas.
    $categorias_a_consultar = empty($categoria) ? ['food', 'cold_drinks', 'hot_drinks'] : [$categoria];
    
    // --- MODIFICACIÓN: Añadir 'imagen' y 'descripcion' a la consulta ---
    // --- NUEVA MODIFICACIÓN: Añadir la categoría a la que pertenece el item ---
    $select_columns = "`producto` AS `nombre`, `descripcion`, `precio`, `familia`, `imagen`, '%s' AS `categoria`";

    foreach ($categorias_a_consultar as $cat) {
        // Verificar si la tabla existe antes de consultarla
        $check_table_query = "SHOW TABLES LIKE '$cat'";
        $table_exists = $conn->query($check_table_query)->num_rows > 0;

        if ($table_exists) {
            $query = sprintf("SELECT " . $select_columns . " FROM `$cat`", $cat);

            // Verificar si la tabla tiene una columna 'orden'
            $check_column_query = "SHOW COLUMNS FROM `$cat` LIKE 'orden'";
            $has_orden_column = $conn->query($check_column_query)->num_rows > 0;

            if ($has_orden_column) {
                $query .= " ORDER BY `familia`, `orden` ASC";
            } else {
                $query .= " ORDER BY `familia` ASC";
            }

            $stmt = $conn->prepare($query);
            $stmt->execute();
            $result = $stmt->get_result();
            $items = array_merge($items, $result->fetch_all(MYSQLI_ASSOC));
            $stmt->close();
        }
    }

    // --- NUEVO: REORDENAR LOS ITEMS SEGÚN EL ORDEN DE FAMILIA DEFINIDO ---
    if (!empty($ordered_families)) {
        // 1. Agrupar los items por su familia
        $items_by_family = [];
        foreach ($items as $item) {
            $items_by_family[$item['familia']][] = $item;
        }

        // 2. Construir el array final en el orden correcto
        $sorted_items = [];
        foreach ($ordered_families as $family_name) {
            if (isset($items_by_family[$family_name])) {
                $sorted_items = array_merge($sorted_items, $items_by_family[$family_name]);
                unset($items_by_family[$family_name]); // Quitar la familia ya ordenada
            }
        }

        // 3. Añadir al final cualquier familia que no estuviera en la tabla de posiciones
        foreach ($items_by_family as $remaining_items) {
            $sorted_items = array_merge($sorted_items, $remaining_items);
        }
        $items = $sorted_items; // Reemplazar el array original con el ordenado
    }

    // --- OBTENER PROMOCIONES ---
    $promo_query = "SELECT header, body, footer, background_image FROM promociones WHERE activo = 1";
    $params = [];
    $types = "";

    // Si se especifica una categoría, filtramos las promociones
    if (!empty($categoria)) {
        $promo_query .= " AND (categoria = ? OR categoria IS NULL)";
        $params[] = $categoria;
        $types .= "s";
    }

    // Ordenar promociones
    $check_promo_orden_query = "SHOW COLUMNS FROM `promociones` LIKE 'orden'";
    $result_promo_check = $conn->query($check_promo_orden_query);
    if ($result_promo_check && $result_promo_check->num_rows > 0) {
        $promo_query .= " ORDER BY `orden` ASC";
    }

    $promo_stmt = $conn->prepare($promo_query);
    if ($promo_stmt) {
        if (!empty($params)) {
            $promo_stmt->bind_param($types, ...$params);
        }
        $promo_stmt->execute();
        $promo_result = $promo_stmt->get_result();
        if ($promo_result) {
            $promociones = $promo_result->fetch_all(MYSQLI_ASSOC);
        }
        $promo_stmt->close();
    }

    // --- ENVIAR RESPUESTA EXITOSA ---
    echo json_encode([
        'success' => true,
        'data' => [
            'items' => $items,
            'promociones' => $promociones
        ]
    ]);

} catch (mysqli_sql_exception $e) {
    // --- CAPTURAR CUALQUIER ERROR DE SQL Y ENVIAR RESPUESTA CLARA ---
    http_response_code(500);
    // El mensaje de error es útil para depurar, pero podrías querer ocultarlo en producción.
    echo json_encode([
        'success' => false, 
        'message' => 'Error en la consulta a la base de datos.',
        'error_detail' => $e->getMessage() // Esto te dirá exactamente qué columna o tabla falla.
    ]);
} finally {
    // Asegurarse de que la conexión siempre se cierre.
    if (isset($conn)) {
        $conn->close();
    }
}
