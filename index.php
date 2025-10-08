<?php
/**
 * Página principal de autenticación con Google OAuth 2.0
 * 
 * Funcionalidad:
 * - Si el usuario NO está autenticado: muestra el botón de login con Google
 * - Si el usuario YA está autenticado: muestra su perfil (foto, nombre, email)
 * 
 * Flujo:
 * 1. Inicializa el cliente de Google con las credenciales de config.php
 * 2. Genera la URL de autenticación que redirige a Google
 * 3. Verifica si existe $_SESSION['user'] para determinar el estado de autenticación
 */

// Iniciar sesión PHP para mantener el estado del usuario
session_start();

// Cargar autoloader de Composer (incluye Google API Client)
require_once __DIR__ . '/vendor/autoload.php';

// Cargar configuración (client_id, client_secret, redirect_uri, scopes)
$config = require __DIR__ . '/config.php';

// Inicializar el cliente de Google OAuth 2.0
$client = new Google_Client();
$client->setClientId($config['client_id']);           // ID de cliente de Google Cloud Console
$client->setClientSecret($config['client_secret']);   // Secreto de cliente
$client->setRedirectUri($config['redirect_uri']);     // URL de callback (redirect.php)
$client->addScope($config['scopes']);                 // Permisos solicitados (email, profile)

// Generar URL de autenticación que redirige a Google
// Esta URL incluye todos los parámetros necesarios para el flujo OAuth
$authUrl = $client->createAuthUrl();

// Generar URL de autenticación para GitHub
$githubAuthUrl = 'https://github.com/login/oauth/authorize?' . http_build_query([
    'client_id' => $config['github_client_id'],
    'redirect_uri' => $config['github_redirect_uri'],
    'scope' => $config['github_scopes'],
    'state' => bin2hex(random_bytes(16)) // Token de seguridad para prevenir CSRF
]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - OAuth</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 450px;
            width: 100%;
            text-align: center;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .google-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: white;
            color: #444;
            border: 2px solid #ddd;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            gap: 12px;
        }
        
        .google-btn:hover {
            background: #f8f9fa;
            border-color: #4285f4;
            box-shadow: 0 4px 12px rgba(66, 133, 244, 0.2);
            transform: translateY(-2px);
        }
        
        .google-icon {
            width: 20px;
            height: 20px;
        }
        
        .github-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #24292e;
            color: white;
            border: 2px solid #24292e;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            gap: 12px;
            margin-top: 12px;
        }
        
        .github-btn:hover {
            background: #2f363d;
            border-color: #2f363d;
            box-shadow: 0 4px 12px rgba(36, 41, 46, 0.3);
            transform: translateY(-2px);
        }
        
        .github-icon {
            width: 20px;
            height: 20px;
        }
        
        .auth-buttons {
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: stretch;
        }
        
        .user-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 24px;
            margin-top: 20px;
        }
        
        .user-info img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 16px;
            border: 3px solid #667eea;
        }
        
        .user-info h2 {
            color: #333;
            margin-bottom: 8px;
            font-size: 22px;
        }
        
        .user-info p {
            color: #666;
            margin-bottom: 8px;
        }
        
        .logout-btn {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 16px;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Autenticación OAuth</h1>
        
        <?php if (isset($_SESSION['user'])): ?>
            <!-- USUARIO AUTENTICADO: Mostrar perfil -->
            <p>¡Bienvenido de nuevo!</p>
            <div class="user-info">
                <!-- Foto de perfil de Google -->
                <?php if (isset($_SESSION['user']['picture'])): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['user']['picture']); ?>" alt="Foto de perfil">
                <?php endif; ?>
                
                <!-- Nombre completo del usuario -->
                <h2><?php echo htmlspecialchars($_SESSION['user']['name']); ?></h2>
                
                <!-- Email verificado de Google -->
                <p><strong>Email:</strong><br>
                <?php echo htmlspecialchars($_SESSION['user']['email']); ?></p>
                
                <!-- ID único del proveedor (útil para vincular con tu base de datos) -->
                <?php if (isset($_SESSION['user']['id'])): ?>
                    <p><strong><?php echo isset($_SESSION['provider']) && $_SESSION['provider'] === 'github' ? 'GitHub' : 'Google'; ?> ID:</strong><br>
                    <?php echo htmlspecialchars($_SESSION['user']['id']); ?></p>
                <?php endif; ?>
                
                <!-- Username de GitHub (si aplica) -->
                <?php if (isset($_SESSION['user']['username'])): ?>
                    <p><strong>Username:</strong><br>
                    <?php echo htmlspecialchars($_SESSION['user']['username']); ?></p>
                <?php endif; ?>
                
                <!-- Botón para cerrar sesión -->
                <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
            </div>
        <?php else: ?>
            <!-- USUARIO NO AUTENTICADO: Mostrar botones de login -->
            <p>Inicia sesión con tu cuenta de Google o GitHub para acceder a la aplicación. Es rápido, seguro y no necesitas crear una nueva cuenta.</p>
            
            <div class="auth-buttons">
                <!-- Botón que redirige a Google OAuth -->
                <a href="<?php echo htmlspecialchars($authUrl); ?>" class="google-btn">
                    <!-- Logo oficial de Google en SVG -->
                    <svg class="google-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                    </svg>
                    Iniciar sesión con Google
                </a>
                
                <!-- Botón que redirige a GitHub OAuth -->
                <a href="<?php echo htmlspecialchars($githubAuthUrl); ?>" class="github-btn">
                    <!-- Logo oficial de GitHub en SVG -->
                    <svg class="github-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="currentColor">
                        <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                    </svg>
                    Iniciar sesión con GitHub
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
