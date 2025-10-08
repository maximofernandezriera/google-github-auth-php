<?php
/**
 * Configuración de OAuth - PLANTILLA
 * 
 * 1. Copia este archivo como 'config.php'
 * 2. Reemplaza los valores con tus credenciales reales
 * 3. Obtén las credenciales desde:
 *    - Google: https://console.cloud.google.com/apis/credentials
 *    - GitHub: https://github.com/settings/developers
 */

return [
    // ============ GOOGLE OAUTH ============
    // ID de cliente OAuth 2.0
    // Ejemplo: '123456789-abcdefghijklmnop.apps.googleusercontent.com'
    'client_id' => 'TU_CLIENT_ID.apps.googleusercontent.com',
    
    // Secreto de cliente OAuth 2.0
    // Ejemplo: 'GOCSPX-abcdefghijklmnopqrstuvwx'
    'client_secret' => 'TU_CLIENT_SECRET',
    
    // URL de redirección (debe coincidir EXACTAMENTE con la configurada en Google Cloud Console)
    // Para desarrollo local: 'http://localhost:8000/redirect.php'
    // Para producción: 'https://tudominio.com/redirect.php'
    'redirect_uri' => 'http://localhost:8000/redirect.php',
    
    // Scopes solicitados (permisos que necesita tu aplicación)
    'scopes' => [
        'email',    // Acceso al email del usuario
        'profile'   // Acceso al perfil básico (nombre, foto)
    ],
    
    // ============ GITHUB OAUTH ============
    // Client ID de GitHub OAuth App
    // Ejemplo: 'Iv1.a1b2c3d4e5f6g7h8'
    'github_client_id' => 'TU_GITHUB_CLIENT_ID',
    
    // Client Secret de GitHub OAuth App
    // Ejemplo: 'a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0'
    'github_client_secret' => 'TU_GITHUB_CLIENT_SECRET',
    
    // URL de redirección para GitHub (debe coincidir con la configurada en GitHub)
    // Para desarrollo local: 'http://localhost:8000/github-redirect.php'
    // Para producción: 'https://tudominio.com/github-redirect.php'
    'github_redirect_uri' => 'http://localhost:8000/github-redirect.php',
    
    // Scopes de GitHub (permisos solicitados)
    'github_scopes' => 'user:email'  // Acceso a email y perfil básico
];
