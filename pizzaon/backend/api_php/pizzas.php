<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
// Set header only if not already sent (useful if included elsewhere)
if (!headers_sent()) {
    header("Content-Type: application/json; charset=UTF-8");
}

require_once 'db_connect.php'; // Aseg�1�7�1�7rate que la ruta sea correcta

// --- Constantes para directorios ---
// Define IMG_BASE_PATH robustly, handling potential trailing slashes in DOCUMENT_ROOT
define('IMG_BASE_PATH', rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/pizzaon/img/');
define('IMG_BASE_URL', '/pizzaon/img/');
const DEFAULT_TEXTURA_URL = IMG_BASE_URL . 'texturas/default_textura.png';
const DEFAULT_PRECIO_BG_URL = IMG_BASE_URL . 'etiquetas_precios/default.png';
// ------------------------------------

// Funci�1�7�1�7n para manejar la subida de archivos
function handle_file_upload($file_key, $target_dir_name) {
    if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
        $target_dir = IMG_BASE_PATH . rtrim($target_dir_name, '/') . '/'; // Ruta f�1�7�1�7sica completa, ensure trailing slash

        // Crear directorio si no existe
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0775, true)) { // Use 0775 for better security typically
                 error_log("Error: No se pudo crear el directorio de subida: " . $target_dir);
                 http_response_code(500);
                 echo json_encode(['success' => false, 'message' => 'Error interno del servidor al crear directorio.']);
                 exit();
            }
        }

        // Verificar permisos de escritura AHORA que existe
         if (!is_writable($target_dir)) {
            error_log("Error: El directorio no tiene permisos de escritura: " . $target_dir);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error de permisos en el servidor (directorio no escribible).']);
            exit();
        }

        // Validar tama�1�70�1�79o del archivo (ejemplo: 5MB)
        if ($_FILES[$file_key]['size'] > 5 * 1024 * 1024) {
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'El archivo es demasiado grande (m�1�7�1�7ximo 5MB).']);
             exit();
        }

        // Generar nombre de archivo �1�7�1�7nico
        $file_extension = strtolower(pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION));
        // Validar extensiones permitidas (ejemplo)
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_extension, $allowed_extensions)) {
             http_response_code(400);
             echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Solo im�1�7�1�7genes (jpg, jpeg, png, gif, webp).']);
             exit();
        }

        // Considerar sanitizar el nombre original si se usa parte de �1�7�1�7l
        $sanitized_original_name = preg_replace("/[^a-zA-Z0-9.\-_]/", "", basename($_FILES[$file_key]['name']));
        $new_filename = uniqid(pathinfo($sanitized_original_name, PATHINFO_FILENAME) . '-', true) . '.' . $file_extension;
        $target_file_path = $target_dir . $new_filename;

        // Mover el archivo subido
        if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $target_file_path)) {
            // Devolver la URL relativa para la base de datos
            return IMG_BASE_URL . rtrim($target_dir_name, '/') . '/' . $new_filename;
        } else {
             error_log("Error al mover archivo subido: desde " . $_FILES[$file_key]['tmp_name'] . " a " . $target_file_path . " - C�1�7�1�7digo de error: " . ($_FILES[$file_key]['error'] ?? 'N/A'));
             http_response_code(500);
             echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo subido en el servidor.']);
             exit();
        }
    } elseif (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] !== UPLOAD_ERR_NO_FILE) {
        // Hubo un error diferente a "no se subi�1�7�1�7 archivo"
        $upload_errors = [
             UPLOAD_ERR_INI_SIZE => 'El archivo excede la directiva upload_max_filesize en php.ini.',
             UPLOAD_ERR_FORM_SIZE => 'El archivo excede la directiva MAX_FILE_SIZE especificada en el formulario HTML.',
             UPLOAD_ERR_PARTIAL => 'El archivo se subi�1�7�1�7 solo parcialmente.',
             UPLOAD_ERR_NO_TMP_DIR => 'Falta una carpeta temporal en el servidor.',
             UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el disco del servidor.',
             UPLOAD_ERR_EXTENSION => 'Una extensi�1�7�1�7n de PHP detuvo la subida del archivo.',
        ];
        $error_message = $upload_errors[$_FILES[$file_key]['error']] ?? 'Error desconocido durante la subida del archivo.';
        error_log("Error de subida para '$file_key': C�1�7�1�7digo " . $_FILES[$file_key]['error'] . " - " . $error_message);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $error_message]);
        exit();
    }
    return null; // No se subi�1�7�1�7 archivo nuevo para esta clave
}

// Funci�1�7�1�7n para eliminar un archivo (usando URL relativa)
function delete_file($file_url) {
    if (!$file_url || !is_string($file_url) || strpos($file_url, IMG_BASE_URL) !== 0) {
        return false;
    }
     if ($file_url === DEFAULT_TEXTURA_URL || $file_url === DEFAULT_PRECIO_BG_URL) {
         return false; // No borrar archivos default
     }

    $file_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . $file_url; // Construir ruta f�1�7�1�7sica
    if (file_exists($file_path) && is_file($file_path)) {
        if (!unlink($file_path)) {
            error_log("Fallo al intentar borrar el archivo: " . $file_path);
            return false; // Fall�1�7�1�7 la eliminaci�1�7�1�7n
        }
        return true; // �1�70�1�77xito
    }
    return false; // Archivo no existe o no es un archivo
}

// --- L�1�7�1�7gica Principal del API ---
$method = $_SERVER['REQUEST_METHOD'];
global $conn; // Access the connection from db_connect.php

if (!$conn) {
    // Iniciar sesión para verificar roles en las operaciones
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    error_log("Error fatal: No se pudo establecer conexi�1�7�1�7n con la base de datos en pizzas.php.");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor (conexi�1�7�1�7n BD).']);
    exit();
}

// --- GET Method ---
if ($method == 'GET') {
    // MODIFICACI�0�7N: Se a�0�9aden las columnas stock, no_keto y no_personalizable a la consulta.
    $sql = "SELECT id, nombre, descripcion, precio, precio_bg, imagen, textura, etiqueta, orden, stock, no_keto, no_personalizable FROM pizzas ORDER BY orden ASC, id ASC";
    $result = $conn->query($sql);
    $pizzas = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Apply defaults if values are null/empty in DB
            $row['precio_bg'] = !empty($row['precio_bg']) ? $row['precio_bg'] : DEFAULT_PRECIO_BG_URL;
            $row['textura'] = !empty($row['textura']) ? $row['textura'] : DEFAULT_TEXTURA_URL;
            
            // Convert numeric types for JSON consistency
            $row['id'] = (int)$row['id'];
            $row['precio'] = (float)$row['precio'];
            $row['orden'] = ($row['orden'] !== null) ? (int)$row['orden'] : null; // Keep null if DB is null
            
            // MODIFICACI�0�7N: Se convierten los nuevos campos a enteros (0 o 1) para consistencia.
            $row['stock'] = (int)$row['stock']; 
            $row['no_keto'] = (int)$row['no_keto']; 
            $row['no_personalizable'] = (int)$row['no_personalizable']; 

            $pizzas[] = $row;
        }
        $result->free(); // Free result set
        echo json_encode($pizzas);
    } else {
         http_response_code(500);
         error_log("Error en query GET pizzas: " . $conn->error);
         echo json_encode(['success' => false, 'message' => 'Error al obtener las pizzas de la base de datos.']);
    }
}
// --- POST Method (Create / Update) ---
elseif ($method == 'POST') {
    $is_update = isset($_POST['id']) && !empty($_POST['id']) && is_numeric($_POST['id']);

    // Validaciones b�1�7�1�7sicas
    $nombre = trim($_POST['nombre'] ?? '');
    $precio_str = trim($_POST['precio'] ?? '0');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (empty($nombre)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'El nombre es requerido.']); exit(); }
    if (!is_numeric($precio_str) || (float)$precio_str < 0) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'El precio debe ser un n�1�7�1�7mero v�1�7�1�7lido >= 0.']); exit(); }
    $precio = (float)$precio_str;
    
    // --- INICIO: LÓGICA DE PERMISOS DE ROL ---
    // Obtener el rol del usuario desde la sesión de PHP
    $user_role = $_SESSION['userRole'] ?? 'guest';

    // Si el usuario es un 'supervisor' y está intentando actualizar,
    // debemos asegurarnos de que el precio no se modifique.
    if ($is_update && $user_role === 'supervisor') {
        $id_to_check = (int)$_POST['id'];
        $stmt_price = $conn->prepare("SELECT precio FROM pizzas WHERE id = ?");
        $stmt_price->bind_param("i", $id_to_check);
        $stmt_price->execute();
        $precio = $stmt_price->get_result()->fetch_assoc()['precio']; // Sobrescribir el precio enviado con el de la BD
        $stmt_price->close();
    }
    // --- FIN: LÓGICA DE PERMISOS DE ROL ---

    // --- UPDATE Logic ---
    if ($is_update) {
        $id = (int)$_POST['id'];
        $conn->begin_transaction(); // Start transaction for update

        try {
            // 1. Get current data
            $stmt_current = $conn->prepare("SELECT imagen, textura, etiqueta, precio_bg FROM pizzas WHERE id = ?");
            if (!$stmt_current) throw new Exception("Error DB (prepare select): " . $conn->error);
            $stmt_current->bind_param("i", $id);
            if (!$stmt_current->execute()) throw new Exception("Error DB (exec select): " . $stmt_current->error);
            $result_current = $stmt_current->get_result();
            $current_pizza = $result_current->fetch_assoc();
            $stmt_current->close();

            if (!$current_pizza) {
                http_response_code(404); echo json_encode(['success' => false, 'message' => 'Pizza no encontrada para actualizar.']); $conn->rollback(); exit();
            }

            // 2. Process uploads
            $imagen_url_new = handle_file_upload('imagen', 'circular');
            $textura_url_new = handle_file_upload('textura', 'texturas');
            $etiqueta_url_new = handle_file_upload('etiqueta', 'etiquetas');
            $precio_bg_url_new = handle_file_upload('precio_bg', 'etiquetas_precios');

            // 3. Determine final URLs
            $imagen_url_final = $imagen_url_new ?? $current_pizza['imagen'];
            $textura_url_final = $textura_url_new ?? $current_pizza['textura'] ?? DEFAULT_TEXTURA_URL;
            $etiqueta_url_final = $etiqueta_url_new ?? $current_pizza['etiqueta'];
            $precio_bg_url_final = $precio_bg_url_new ?? $current_pizza['precio_bg'] ?? DEFAULT_PRECIO_BG_URL;

            // 4. Delete old files if replaced
            if ($imagen_url_new && $current_pizza['imagen'] && $imagen_url_new !== $current_pizza['imagen']) delete_file($current_pizza['imagen']);
            if ($textura_url_new && $current_pizza['textura'] && $textura_url_new !== $current_pizza['textura']) delete_file($current_pizza['textura']);
            if ($etiqueta_url_new && $current_pizza['etiqueta'] && $etiqueta_url_new !== $current_pizza['etiqueta']) delete_file($current_pizza['etiqueta']);
            if ($precio_bg_url_new && $current_pizza['precio_bg'] && $precio_bg_url_new !== $current_pizza['precio_bg']) delete_file($current_pizza['precio_bg']);

            // 5. Update DB
            $sql = "UPDATE pizzas SET nombre = ?, descripcion = ?, precio = ?, imagen = ?, textura = ?, etiqueta = ?, precio_bg = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Error DB (prepare update): " . $conn->error);

            $stmt->bind_param("ssdssssi", // s s d s s s s i
                $nombre, $descripcion, $precio,
                $imagen_url_final, $textura_url_final, $etiqueta_url_final, $precio_bg_url_final,
                $id
            );

            if (!$stmt->execute()) throw new Exception("Error DB (exec update): " . $stmt->error);

            $stmt->close();
            $conn->commit(); // Commit transaction
            echo json_encode(['success' => true, 'message' => 'Pizza actualizada exitosamente.']);

        } catch (Exception $e) {
            $conn->rollback(); // Rollback on error
            error_log("Error en POST (update) pizza: " . $e->getMessage());
            // Avoid echoing detailed DB errors to client in production
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error interno al actualizar la pizza. Int�1�7�1�7ntalo de nuevo m�1�7�1�7s tarde.']);
        }

    }
    // --- CREATE Logic ---
    else {
         $conn->begin_transaction(); // Start transaction for create
         try {
             // 1. Process uploads
             $imagen_url = handle_file_upload('imagen', 'circular');
             $textura_url = handle_file_upload('textura', 'texturas');
             $etiqueta_url = handle_file_upload('etiqueta', 'etiquetas');
             $precio_bg_url = handle_file_upload('precio_bg', 'etiquetas_precios');

             // 2. Assign final values (including defaults)
             $textura_url_final = $textura_url ?? DEFAULT_TEXTURA_URL;
             $precio_bg_url_final = $precio_bg_url ?? DEFAULT_PRECIO_BG_URL;

             // 3. Get next order value
             $orden_result = $conn->query("SELECT MAX(orden) as max_orden FROM pizzas");
             if (!$orden_result) throw new Exception("Error DB (query max orden): " . $conn->error);
             $max_orden = $orden_result->fetch_assoc()['max_orden'];
             $new_orden = ($max_orden !== null) ? $max_orden + 1 : 1;
             $orden_result->free();

             // 4. Insert DB
             $sql = "INSERT INTO pizzas (nombre, descripcion, precio, imagen, textura, etiqueta, orden, precio_bg) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
             $stmt = $conn->prepare($sql);
             if (!$stmt) throw new Exception("Error DB (prepare insert): " . $conn->error);

             $stmt->bind_param("ssdsssis", // s s d s s s i s
                 $nombre, $descripcion, $precio,
                 $imagen_url, $textura_url_final, $etiqueta_url,
                 $new_orden, $precio_bg_url_final
             );

             if (!$stmt->execute()) throw new Exception("Error DB (exec insert): " . $stmt->error);

             $new_id = $conn->insert_id; // Get the ID of the newly inserted pizza
             $stmt->close();
             $conn->commit(); // Commit transaction

             http_response_code(201);
             echo json_encode(['success' => true, 'message' => 'Pizza creada exitosamente.', 'id' => $new_id]);

         } catch (Exception $e) {
             $conn->rollback(); // Rollback on error
             error_log("Error en POST (create) pizza: " . $e->getMessage());
             http_response_code(500);
             echo json_encode(['success' => false, 'message' => 'Error interno al crear la pizza. Int�1�7�1�7ntalo de nuevo m�1�7�1�7s tarde.']);
         }
    }
}
// --- DELETE Method ---
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->id) || !is_numeric($data->id)) {
        http_response_code(400); echo json_encode(['success' => false, 'message' => 'ID inv�1�7�1�7lido.']); exit();
    }
    $id = (int)$data->id;
    $conn->begin_transaction(); // Start transaction for delete

    try {
        // 1. Get file URLs
        $stmt_select = $conn->prepare("SELECT imagen, textura, etiqueta, precio_bg FROM pizzas WHERE id = ?");
         if (!$stmt_select) throw new Exception("Error DB (prepare select): " . $conn->error);
        $stmt_select->bind_param("i", $id);
        if (!$stmt_select->execute()) throw new Exception("Error DB (exec select): " . $stmt_select->error);
        $result = $stmt_select->get_result();
        $row = $result->fetch_assoc();
        $stmt_select->close();

        if (!$row) {
             // Pizza already deleted or never existed, consider success for idempotency
             $conn->rollback(); // No changes needed
             http_response_code(404); // Or 200/204 depending on preference
             echo json_encode(['success' => true, 'message' => 'Pizza no encontrada (ya eliminada?).']);
             exit();
        }

        // 2. Delete DB record
        $sql_delete = "DELETE FROM pizzas WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        if (!$stmt_delete) throw new Exception("Error DB (prepare delete): " . $conn->error);
        $stmt_delete->bind_param("i", $id);
        if (!$stmt_delete->execute()) throw new Exception("Error DB (exec delete): " . $stmt_delete->error);

        $affected_rows = $stmt_delete->affected_rows;
        $stmt_delete->close();

        if ($affected_rows > 0) {
            // 3. Attempt to delete files AFTER successful DB deletion
            $files_deleted_count = 0;
            $files_to_delete = array_filter([$row['imagen'], $row['textura'], $row['etiqueta'], $row['precio_bg']]);
            foreach ($files_to_delete as $file_url) {
                if (delete_file($file_url)) {
                    $files_deleted_count++;
                } else {
                    error_log("Advertencia: No se pudo eliminar el archivo '$file_url' para la pizza ID $id durante la eliminaci�1�7�1�7n.");
                }
            }
            $conn->commit(); // Commit transaction
            $message = 'Pizza eliminada exitosamente.';
            if (count($files_to_delete) > $files_deleted_count) {
                $message .= ' (Advertencia: algunos archivos asociados no se pudieron eliminar.)';
            }
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
             // Should not happen if select found it, but handle defensively
             throw new Exception("Error DB (delete affected 0 rows inesperadamente).");
        }

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on any error
        error_log("Error en DELETE pizza ID $id: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error interno al eliminar la pizza.']);
    }

}
// --- Other Methods ---
else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'M�1�7�1�7todo no permitido.']);
}

// Close connection if it's still open
if ($conn) {
    $conn->close();
}
?>