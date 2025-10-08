<?php
/**
 * Callback de GitHub OAuth 2.0 - Procesa la respuesta de GitHub
 * 
 * Este archivo maneja el proceso de autenticación OAuth con GitHub.
 * GitHub redirige aquí después de que el usuario autoriza la aplicación.
 * 
 * Flujo:
 * 1. Recibe el código de autorización de GitHub ($_GET['code'])
 * 2. Intercambia el código por un token de acceso
 * 3. Usa el token para obtener información del usuario
 * 4. Guarda los datos en la sesión
 * 5. Redirige al usuario a index.php
 */

// Iniciar sesión para almacenar datos del usuario
session_start();

// Cargar configuración OAuth
$config = require __DIR__ . '/config.php';

// PASO 1: Verificar si GitHub envió un código de autorización
if (!isset($_GET['code'])) {
    // Caso 1: El usuario canceló o hubo un error en GitHub
    if (isset($_GET['error'])) {
        die('Error de autenticación: ' . htmlspecialchars($_GET['error_description'] ?? $_GET['error']));
    }
    
    // Caso 2: Acceso directo sin código (no debería pasar)
    header('Location: index.php');
    exit;
}

try {
    // PASO 2: Intercambiar el código de autorización por un token de acceso
    $tokenUrl = 'https://github.com/login/oauth/access_token';
    
    $postData = [
        'client_id' => $config['github_client_id'],
        'client_secret' => $config['github_client_secret'],
        'code' => $_GET['code'],
        'redirect_uri' => $config['github_redirect_uri']
    ];
    
    // Realizar petición POST a GitHub para obtener el token
    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'User-Agent: PHP-OAuth-App'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception('Error al obtener el token de GitHub. Código HTTP: ' . $httpCode);
    }
    
    $tokenData = json_decode($response, true);
    
    if (isset($tokenData['error'])) {
        throw new Exception('Error de GitHub: ' . $tokenData['error_description'] ?? $tokenData['error']);
    }
    
    if (!isset($tokenData['access_token'])) {
        throw new Exception('No se recibió el token de acceso de GitHub');
    }
    
    $accessToken = $tokenData['access_token'];
    
    // PASO 3: Obtener información del perfil del usuario desde GitHub
    $userUrl = 'https://api.github.com/user';
    
    $ch = curl_init($userUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
        'User-Agent: PHP-OAuth-App'
    ]);
    
    $userResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception('Error al obtener datos del usuario de GitHub. Código HTTP: ' . $httpCode);
    }
    
    $userInfo = json_decode($userResponse, true);
    
    // PASO 4: Obtener el email del usuario (puede ser privado)
    $emailUrl = 'https://api.github.com/user/emails';
    
    $ch = curl_init($emailUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
        'User-Agent: PHP-OAuth-App'
    ]);
    
    $emailResponse = curl_exec($ch);
    curl_close($ch);
    
    $emails = json_decode($emailResponse, true);
    
    // Buscar el email principal y verificado
    $primaryEmail = null;
    if (is_array($emails)) {
        foreach ($emails as $email) {
            if ($email['primary'] && $email['verified']) {
                $primaryEmail = $email['email'];
                break;
            }
        }
        // Si no hay email principal, usar el primero verificado
        if (!$primaryEmail) {
            foreach ($emails as $email) {
                if ($email['verified']) {
                    $primaryEmail = $email['email'];
                    break;
                }
            }
        }
    }
    
    // Si no se pudo obtener email de la API, usar el del perfil (puede ser null si es privado)
    if (!$primaryEmail) {
        $primaryEmail = $userInfo['email'] ?? 'No disponible';
    }
    
    // PASO 5: Extraer y estructurar los datos del usuario
    $userData = [
        'id' => $userInfo['id'],                           // ID único de GitHub
        'email' => $primaryEmail,                          // Email verificado
        'name' => $userInfo['name'] ?? $userInfo['login'], // Nombre completo o username
        'username' => $userInfo['login'],                  // Username de GitHub
        'picture' => $userInfo['avatar_url'],              // URL de la foto de perfil
        'profile_url' => $userInfo['html_url'],            // URL del perfil de GitHub
        'provider' => 'github'                             // Identificador del proveedor OAuth
    ];
    
    // PASO 6: Guardar información del usuario en la sesión PHP
    $_SESSION['user'] = $userData;              // Datos del usuario para mostrar en la UI
    $_SESSION['access_token'] = $accessToken;   // Token para futuras peticiones a GitHub API
    $_SESSION['provider'] = 'github';           // Identificar que el login fue con GitHub
    
    // PASO 7: Redirigir al usuario a la página principal (ya autenticado)
    header('Location: index.php');
    exit;
    
} catch (Exception $e) {
    // Manejo de errores: Mostrar página de error amigable
    echo '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error de Autenticación</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                background: #f5f5f5;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }
            .error-container {
                background: white;
                border-radius: 12px;
                padding: 40px;
                max-width: 500px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                text-align: center;
            }
            h1 {
                color: #dc3545;
                margin-bottom: 20px;
            }
            p {
                color: #666;
                line-height: 1.6;
                margin-bottom: 24px;
            }
            a {
                display: inline-block;
                background: #667eea;
                color: white;
                padding: 12px 24px;
                border-radius: 8px;
                text-decoration: none;
                transition: background 0.3s;
            }
            a:hover {
                background: #5568d3;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1>❌ Error de Autenticación con GitHub</h1>
            <p>' . htmlspecialchars($e->getMessage()) . '</p>
            <a href="index.php">Volver al inicio</a>
        </div>
    </body>
    </html>';
    exit;
}
