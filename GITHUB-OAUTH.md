# 🔐 Configuración de GitHub OAuth

Esta guía te explica cómo configurar GitHub OAuth para permitir que los usuarios inicien sesión con su cuenta de GitHub.

## 📋 Requisitos Previos

- Una cuenta de GitHub
- Acceso al proyecto donde quieres implementar OAuth
- Servidor web con PHP 7.4 o superior
- Extensión cURL habilitada en PHP

## 🚀 Paso 1: Crear una OAuth App en GitHub

1. **Accede a GitHub Developer Settings**
   - Ve a: https://github.com/settings/developers
   - O navega: GitHub → Settings → Developer settings → OAuth Apps

2. **Crear nueva OAuth App**
   - Haz clic en **"New OAuth App"**
   - Completa el formulario:

   ```
   Application name: Mi Aplicación PHP
   Homepage URL: http://localhost:8000
   Application description: (Opcional) Descripción de tu aplicación
   Authorization callback URL: http://localhost:8000/github-redirect.php
   ```

   ⚠️ **IMPORTANTE**: La URL de callback debe coincidir EXACTAMENTE con la configurada en tu `config.php`

3. **Obtener credenciales**
   - Después de crear la app, verás tu **Client ID**
   - Haz clic en **"Generate a new client secret"** para obtener tu **Client Secret**
   - ⚠️ **Guarda el Client Secret inmediatamente**, no podrás verlo de nuevo

## ⚙️ Paso 2: Configurar las Credenciales

1. **Copia el archivo de configuración de ejemplo**
   ```bash
   cp config.example.php config.php
   ```

2. **Edita `config.php` con tus credenciales de GitHub**
   ```php
   return [
       // ... configuración de Google ...
       
       // ============ GITHUB OAUTH ============
       'github_client_id' => 'Iv1.a1b2c3d4e5f6g7h8',  // Tu Client ID
       'github_client_secret' => 'tu_client_secret_aqui',
       'github_redirect_uri' => 'http://localhost:8000/github-redirect.php',
       'github_scopes' => 'user:email'
   ];
   ```

3. **Verifica que el archivo esté protegido**
   ```bash
   # config.php debe estar en .gitignore
   echo "config.php" >> .gitignore
   ```

## 🔄 Paso 3: Flujo de Autenticación

El flujo OAuth de GitHub funciona así:

```
1. Usuario hace clic en "Iniciar sesión con GitHub"
   ↓
2. Redirige a GitHub (github.com/login/oauth/authorize)
   ↓
3. Usuario autoriza la aplicación en GitHub
   ↓
4. GitHub redirige a github-redirect.php con un código
   ↓
5. github-redirect.php intercambia el código por un token
   ↓
6. Usa el token para obtener datos del usuario
   ↓
7. Guarda los datos en $_SESSION['user']
   ↓
8. Redirige a index.php (usuario autenticado)
```

## 📊 Datos del Usuario Disponibles

Después de la autenticación exitosa, tendrás acceso a:

```php
$_SESSION['user'] = [
    'id' => 12345678,                    // ID único de GitHub
    'email' => 'usuario@example.com',    // Email verificado
    'name' => 'Juan Pérez',              // Nombre completo
    'username' => 'juanperez',           // Username de GitHub
    'picture' => 'https://...',          // Avatar de GitHub
    'profile_url' => 'https://github.com/juanperez',
    'provider' => 'github'               // Identificador del proveedor
];

$_SESSION['access_token'] = 'gho_...';  // Token para API de GitHub
$_SESSION['provider'] = 'github';        // Proveedor de autenticación
```

## 🔒 Scopes (Permisos)

Los scopes definen qué información puede acceder tu aplicación:

| Scope | Descripción |
|-------|-------------|
| `user` | Acceso completo al perfil del usuario |
| `user:email` | Acceso solo al email (recomendado) |
| `read:user` | Acceso de solo lectura al perfil |
| `repo` | Acceso a repositorios (solo si lo necesitas) |

**Configuración actual**: `user:email` (email y perfil básico)

Para cambiar los scopes, edita `config.php`:
```php
'github_scopes' => 'user:email read:user'  // Múltiples scopes separados por espacio
```

## 🌐 Configuración para Producción

Cuando despliegues en producción:

1. **Actualiza las URLs en GitHub**
   - Ve a tu OAuth App en GitHub
   - Cambia la Homepage URL: `https://tudominio.com`
   - Cambia la Authorization callback URL: `https://tudominio.com/github-redirect.php`

2. **Actualiza config.php**
   ```php
   'github_redirect_uri' => 'https://tudominio.com/github-redirect.php',
   ```

3. **Usa HTTPS obligatoriamente**
   - GitHub requiere HTTPS en producción
   - Obtén un certificado SSL (Let's Encrypt es gratuito)

## 🐛 Solución de Problemas

### Error: "The redirect_uri MUST match the registered callback URL"
- Verifica que la URL en `config.php` coincida EXACTAMENTE con la de GitHub
- Incluye el protocolo (http:// o https://)
- Incluye el puerto si usas uno no estándar (ej: :8000)

### Error: "Bad credentials"
- Verifica que el Client ID y Client Secret sean correctos
- Asegúrate de no tener espacios extra al copiar las credenciales

### No se obtiene el email del usuario
- Algunos usuarios tienen su email privado en GitHub
- La aplicación intentará obtenerlo de la API de emails
- Si aún así no está disponible, mostrará "No disponible"

### Error de cURL
- Verifica que la extensión cURL esté habilitada:
  ```bash
  php -m | grep curl
  ```
- Si no está instalada:
  ```bash
  # Ubuntu/Debian
  sudo apt-get install php-curl
  
  # CentOS/RHEL
  sudo yum install php-curl
  ```

## 🔐 Seguridad

### Mejores Prácticas

1. **Nunca compartas tu Client Secret**
   - No lo subas a GitHub
   - No lo incluyas en el código frontend
   - Usa variables de entorno en producción

2. **Valida el parámetro state**
   - El código actual genera un token aleatorio
   - En producción, guárdalo en sesión y valídalo en el callback

3. **Usa HTTPS en producción**
   - Obligatorio para proteger el token de acceso
   - GitHub lo requiere para apps en producción

4. **Limita los scopes**
   - Solo solicita los permisos que realmente necesitas
   - Los usuarios confían más en apps con menos permisos

## 📚 Recursos Adicionales

- [Documentación oficial de GitHub OAuth](https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/authorizing-oauth-apps)
- [GitHub REST API](https://docs.github.com/en/rest)
- [Scopes de GitHub](https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/scopes-for-oauth-apps)

## 🆘 Soporte

Si tienes problemas:
1. Revisa los logs de PHP (`error_log`)
2. Verifica la configuración en GitHub Developer Settings
3. Asegúrate de que cURL esté funcionando correctamente
4. Consulta la documentación oficial de GitHub

---

**¡Listo!** Ahora tu aplicación soporta autenticación con GitHub OAuth 🎉
