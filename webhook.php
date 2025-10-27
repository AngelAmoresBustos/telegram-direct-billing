<?php

require_once 'config.php';

/**
 * Función genérica para interactuar con la API de Telegram.
 * Soporta envío de mensajes, archivos, fotos, documentos, etc.
 * Registra logs detallados de cada solicitud y respuesta.
 * @param string $metodo (sendMessage, sendPhoto, sendDocument, etc.)
 * @param array $parametros $chat_id y $mensaje de texto u otros parámetros según el método
 * @return bool Para especificar si contine o no un archivo adjunto
 */
function llamarAPItelegram($metodo, $parametros = [], $esArchivo = false) {
    $url = API_URL . $metodo;
    $inicio = microtime(true);

    $ch = curl_init();

    $opciones = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 20,
    ];

    if ($esArchivo) {
        // Envío multipart/form-data (por ejemplo, PDF o imagen)
        $opciones[CURLOPT_POSTFIELDS] = $parametros;
    } else {
        // Envío JSON estándar
        $opciones[CURLOPT_HTTPHEADER] = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        $opciones[CURLOPT_POSTFIELDS] = json_encode($parametros, JSON_UNESCAPED_UNICODE);
    }

    curl_setopt_array($ch, $opciones);

    $respuesta = curl_exec($ch);
    $codigo_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error_curl = curl_error($ch);

    $duracion = round((microtime(true) - $inicio) * 1000, 2); // milisegundos

    // Log base
    $log = [
        'timestamp' => date('Y-m-d H:i:s'),
        'metodo' => $metodo,
        'url' => $url,
        'http_code' => $codigo_http,
        'duracion_ms' => $duracion,
        'parametros' => $parametros,
    ];

    if ($error_curl) {
        $log['error'] = $error_curl;
        guardarLog($log, false);
        curl_close($ch);
        return null;
    }

    curl_close($ch);

    // Intentamos decodificar la respuesta
    $json = json_decode($respuesta, true);

    // Si no fue posible decodificar JSON
    if (json_last_error() !== JSON_ERROR_NONE) {
        $log['error'] = 'Respuesta no válida JSON: ' . substr($respuesta, 0, 200);
        guardarLog($log, false);
        return null;
    }

    // Si la respuesta fue exitosa o no
    if ($codigo_http === 200 && isset($json['ok']) && $json['ok']) {
        $log['respuesta'] = $json;
        return $json;
    } else {
        $log['error'] = 'HTTP ' . $codigo_http . ' - ' . ($json['description'] ?? 'Error desconocido');
        $log['respuesta'] = $json;
        guardarLog($log, false);
        return null;
    }
}


/**
 * Función auxiliar para registrar logs en archivo local
 * @param array $data Información del evento
 * @param bool $exito Indica si fue exitoso o fallido
 */
function guardarLog($data, $exito = true) {
    $estado = $exito ? '[OK]' : '[ERROR]';
    $linea = $estado . ' ' . $data['timestamp'] . ' - ' . $data['metodo'] . PHP_EOL;
    $linea .= 'URL: ' . $data['url'] . PHP_EOL;
    $linea .= 'Duración: ' . $data['duracion_ms'] . " ms" . PHP_EOL;
    $linea .= 'Parámetros: ' . json_encode($data['parametros'], JSON_UNESCAPED_UNICODE) . PHP_EOL;

    if (isset($data['error'])) {
        $linea .= 'Error: ' . $data['error'] . PHP_EOL;
    }

    if (isset($data['respuesta'])) {
        $linea .= 'Respuesta: ' . substr(json_encode($data['respuesta'], JSON_UNESCAPED_UNICODE), 0, 500) . PHP_EOL;
    }

    $linea .= str_repeat('-', 80) . PHP_EOL;

    file_put_contents(LOG_FILE, $linea, FILE_APPEND);
}


/**
 * Función para consumir la API en formato JSON
 * 
 * @param string $url URL del endpoint de la API
 * @param array $datos Datos del producto a enviar
 * @return array Respuesta de la API decodificada
 */
function consumirApiJson($url, $datos = []) {
    // Validar que la URL no esté vacía
    if (empty($url)) {
        return [
            'status' => 0, 
            'result' => 'URL de la API es requerida'
        ];
    }
    
    // Inicializar cURL
    $curl = curl_init();
    if (!$curl) {
        return [
            'status' => 0, 
            'result' => 'Error al inicializar cURL'
        ];
    }

    // Configurar opciones de cURL
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($datos),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json','Accept: application/json'],
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_RETURNTRANSFER => true,
    ]);

    // Ejecutar petición
    $respuesta = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    // Verificar errores de cURL
    if ($error) {
        return [
            'status' => 0,
            'result' => 'Error de conexión: ' . $error
        ];
    }

    // Verificar código HTTP
    if ($httpCode !== 200) {
        return [
            'status' => 0,
            'result' => 'Error HTTP: ' . $httpCode
        ];
    }
    
    // Decodificar respuesta JSON
    $respuestaDecodificada = json_decode($respuesta, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'status' => 0,
            'result' => 'Error al decodificar respuesta JSON: ' . json_last_error_msg(),
            'respuesta_cruda' => $respuesta
        ];
    }

    return $respuestaDecodificada;
}


// ===================================
//  INICIO DE PROGRAMA PRINCIPAL
// ===================================

// Lee el cuerpo de la solicitud (Telegram envía JSON)
$input = file_get_contents('php://input');
$update = json_decode($input, true);

// file_put_contents(DEBUG_FILE, $input . PHP_EOL, FILE_APPEND);

// Verifica que exista un mensaje
if (isset($update['message'])) {
    $mensaje = $update['message'];
    $chat_id = $mensaje['chat']['id'];
    $usuario = isset($mensaje['from']['username']) ? $mensaje['from']['username'] : 'Anónimo';
    $texto = trim($mensaje['text']);
    
    // Llamar a la función genérica para enviar el mensaje
    llamarAPItelegram("sendMessage", ["chat_id" => $chat_id, "text" => "Hola👋 — estamos procesando su solicitud, por favor espere 🙏"], false);

    // llamar a la API externa con el texto recibido
    $resultadoJson = consumirApiJson(API_HOME_DIR, ["prompt" => $texto]);

    // Verificamos si tiene exito o no la solicitud de hacer factura
    if ($resultadoJson['status']) {
        $rutaPDF = "../" . $resultadoJson['response'];
        if(!file_exists($rutaPDF)){
            llamarAPItelegram("sendMessage", ["chat_id" => $chat_id, "text" => "Lo siento, no se pudo encontrar el archivo PDF generado."], false);
            exit;
        }
        llamarAPItelegram("sendDocument", ["chat_id" => $chat_id, "document" => new CURLFile(realpath($rutaPDF)), "caption" => "Aquí tiene su factura en PDF 📄"], true);
    } else {
        llamarAPItelegram("sendMessage", ["chat_id" => $chat_id, "text" => "Lo siento, hubo un error al procesar su solicitud: " . $resultadoJson['response']], false);
    }
} else {
    // No es un mensaje válido
    file_put_contents(DEBUG_FILE, "No se recibió un mensaje válido." . PHP_EOL, FILE_APPEND);
    echo json_encode(['status' => false, 'message' => 'no_message']);
}
?>
