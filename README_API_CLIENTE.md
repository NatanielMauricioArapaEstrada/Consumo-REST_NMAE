# README Técnico — Cliente PHP para la API de Libros

Guía detallada para desarrolladores que quieran entender, mantener o extender este cliente web.

---

## 1. Archivos del proyecto y sus responsabilidades

| Archivo                  | Rol                                                              |
|--------------------------|------------------------------------------------------------------|
| `index.php`              | Controlador principal. Procesa acciones POST/GET y renderiza la vista HTML completa. |
| `php-api-client.php`     | Capa de comunicación HTTP. Contiene todas las funciones que hablan con el backend. |
| `libro-form-fields.php`  | Componente de plantilla reutilizable. Genera los campos del formulario de un libro. |
| `style.css`              | Hoja de estilos completa. Diseño responsivo con tema editorial indigo/ámbar. |
| `README.md`              | Guía para usuarios finales (sin detalles técnicos). |
| `README_API_CLIENTE.md`  | Este archivo. Documentación técnica para desarrolladores. |

---

## 2. Concepto: cliente PHP como consumidor de API REST

Este cliente actúa como intermediario entre el navegador y el backend Laravel. A diferencia de una SPA (Single Page Application) que haría las peticiones desde JavaScript directamente, aquí **PHP hace las peticiones HTTP desde el servidor**. El navegador solo ve HTML, nunca el token JWT ni las URLs internas de la API.

Mapa de operaciones:

| Función PHP       | Método HTTP | Endpoint             | Uso                     |
|-------------------|-------------|----------------------|-------------------------|
| `login()`         | POST        | `/api/login`         | Autenticar usuario      |
| `getLibros()`     | GET         | `/api/libros`        | Listar todos los libros |
| `getLibro()`      | GET         | `/api/libros/{id}`   | Ver un libro            |
| `createLibro()`   | POST        | `/api/libros`        | Crear nuevo libro       |
| `updateLibro()`   | PUT         | `/api/libros/{id}`   | Actualizar libro        |
| `deleteLibro()`   | DELETE      | `/api/libros/{id}`   | Eliminar libro          |

---

## 3. ¿Cómo funciona la conexión HTTP?

Cada operación sigue este flujo:

1. El usuario envía un formulario o hace clic en un botón del navegador.
2. PHP recibe la petición y decide qué función de `php-api-client.php` llamar.
3. La función construye la petición HTTP correcta (método, URL, headers, cuerpo JSON).
4. cURL ejecuta la petición hacia `http://localhost:8000/api/...`.
5. El backend Laravel procesa la petición y devuelve JSON.
6. PHP decodifica el JSON y usa los datos para renderizar la respuesta HTML.
7. El navegador muestra el resultado actualizado.

Todos los headers de autenticación (`Authorization: Bearer <token>`) y de formato (`Content-Type: application/json`) se agregan automáticamente en la función `apiRequest()`.

---

## 4. ¿Qué es cURL?

cURL (Client URL) es una librería disponible en PHP que permite realizar peticiones de red desde código, soportando HTTP, HTTPS, FTP y otros protocolos. En este proyecto la usamos porque:

- Está disponible en prácticamente todos los servidores PHP.
- Soporta todos los métodos HTTP (GET, POST, PUT, DELETE).
- Permite configurar headers personalizados (necesarios para JWT y JSON).
- Tiene manejo de errores y timeouts incorporados.
- No requiere dependencias externas.

Alternativas comunes serían `file_get_contents` con `stream_context_create` (más limitado) o librerías como Guzzle (más potente, pero requiere Composer).

---

## 5. La función `apiRequest()`

Esta es la función genérica central de `php-api-client.php`. Sus responsabilidades son:

- **Configurar la sesión cURL**: URL, método HTTP, timeout, SSL.
- **Agregar headers**: `Accept: application/json`, `Content-Type: application/json`, y el token JWT si se proporciona.
- **Serializar el cuerpo**: convierte el array PHP a JSON para POST/PUT.
- **Ejecutar la petición** y capturar el resultado y el código HTTP.
- **Detectar errores de red**: si cURL falla (sin conexión, timeout), lanza `RuntimeException`.
- **Detectar errores HTTP**: códigos 4xx o 5xx generan excepciones con el mensaje de error del backend.
- **Decodificar la respuesta**: convierte el JSON de respuesta a array PHP.

Todas las funciones específicas (`login`, `getLibros`, etc.) son envoltorios delgados que llaman a `apiRequest()` con los parámetros adecuados.

---

## 6. Ejemplos conceptuales de llamadas a la API

### Autenticación
Se envía el email y la contraseña al endpoint de login. Si las credenciales son correctas, el backend devuelve un token JWT que se guarda en la sesión PHP.

### Obtener libros
Con el token guardado, se hace una petición GET al endpoint de libros incluyendo el token en el header de autorización. El backend valida el token y devuelve el listado.

### Crear un libro
Se envía un POST con los datos del formulario (título, autor, editorial, ISBN, fecha de publicación, número de páginas) y el token en el header. El backend guarda el registro y devuelve el libro creado con su ID asignado.

### Actualizar un libro
Se hace un PUT al endpoint del libro específico (incluyendo su ID en la URL) con los datos modificados. El backend valida el token y actualiza el registro.

### Eliminar un libro
Se hace un DELETE al endpoint del libro específico. El backend elimina el registro si el token es válido y el libro existe.

---

## 7. Estructura de datos de un libro

Todos los campos son obligatorios al crear o actualizar:

| Campo              | Tipo    | Descripción                          | Ejemplo                  |
|--------------------|---------|--------------------------------------|--------------------------|
| `titulo`           | string  | Título del libro                     | "Cien años de soledad"   |
| `autor`            | string  | Nombre del autor                     | "Gabriel García Márquez" |
| `editorial`        | string  | Nombre de la editorial               | "Editorial Sudamericana" |
| `isbn`             | string  | Código ISBN (10 o 13 dígitos)        | "978-84-376-0494-7"      |
| `fecha_publicacion`| string  | Fecha en formato YYYY-MM-DD          | "1967-05-30"             |
| `numero_paginas`   | integer | Cantidad de páginas (entero positivo)| 432                      |

El backend también devuelve `id` (entero autoincremental) en las respuestas.

---

## 8. Flujo completo — diagrama ASCII

```
NAVEGADOR                    index.php (PHP)              php-api-client.php         BACKEND LARAVEL
    │                             │                               │                        │
    │  POST action=login          │                               │                        │
    │────────────────────────────►│                               │                        │
    │                             │  login($email, $pass)         │                        │
    │                             │──────────────────────────────►│                        │
    │                             │                               │  POST /api/login       │
    │                             │                               │───────────────────────►│
    │                             │                               │  { token: "eyJ..." }   │
    │                             │                               │◄───────────────────────│
    │                             │  Guarda token en $_SESSION    │                        │
    │                             │◄──────────────────────────────│                        │
    │  HTML (tabla de libros)     │                               │                        │
    │◄────────────────────────────│                               │                        │
    │                             │                               │                        │
    │  POST action=create_libro   │                               │                        │
    │────────────────────────────►│                               │                        │
    │                             │  createLibro($token, $data)   │                        │
    │                             │──────────────────────────────►│                        │
    │                             │                               │  POST /api/libros      │
    │                             │                               │  Authorization: Bearer │
    │                             │                               │───────────────────────►│
    │                             │                               │  { id:42, titulo:... } │
    │                             │                               │◄───────────────────────│
    │                             │  reloadLibros() → GET /libros │                        │
    │                             │──────────────────────────────►│───────────────────────►│
    │                             │◄──────────────────────────────│◄───────────────────────│
    │  HTML (tabla actualizada)   │                               │                        │
    │◄────────────────────────────│                               │                        │
```

---

## 9. Almacenamiento del token JWT

El token **nunca se envía al navegador** como cookie accesible por JavaScript ni como variable de formulario visible. Se guarda en `$_SESSION['api_token']`, que reside únicamente en el servidor.

Ventajas de este enfoque:
- **Protección XSS**: un script malicioso en el navegador no puede robar el token porque nunca llega al cliente.
- **Sin localStorage**: no se almacena en el navegador, que es un vector de ataque común en SPAs.
- **Control de sesión centralizado**: al llamar a `session_destroy()` en el logout, el token desaparece completamente del servidor.
- **Transparencia para el usuario**: el usuario interactúa con formularios HTML normales, sin complejidad JavaScript adicional.

La sesión PHP usa el ID de sesión en una cookie segura (httpOnly) que el navegador gestiona automáticamente.

---

## 10. Configuración

### Cambiar la URL del backend

Si el backend Laravel corre en un puerto diferente o en un servidor remoto, edita la constante al inicio de `php-api-client.php`:

```php
// Antes
const API_BASE_URL = 'http://localhost:8000/api';

// Ejemplos alternativos
const API_BASE_URL = 'http://localhost:9000/api';
const API_BASE_URL = 'https://mi-backend.ejemplo.com/api';
```

### Cambiar el timeout de las peticiones

En la función `apiRequest()` de `php-api-client.php`:

```php
curl_setopt($ch, CURLOPT_TIMEOUT,        30);  // Tiempo máximo de respuesta (segundos)
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  // Tiempo máximo de conexión (segundos)
```

### SSL en producción

En producción, elimina o cambia a `true` esta línea en `apiRequest()`:

```php
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // ← Solo para desarrollo local
// En producción:
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
```

---

## 11. Extensión del proyecto

### Agregar un nuevo campo al libro

1. **Backend**: agregar la columna en la migración Laravel y el campo en el modelo.
2. **`libro-form-fields.php`**: agregar un nuevo bloque `<div class="form-group">` con el input correspondiente.
3. **`index.php` → `getLibroData()`**: agregar el nuevo campo al array `$fields`.
4. **`index.php` → tabla**: agregar una columna `<th>` en el encabezado y `<td>` en cada fila.
5. **`index.php` → `fillUpdateForm()`**: agregar la línea JavaScript que rellena el nuevo campo en el modal de edición.

### Agregar búsqueda o filtros

La paginación actual es cliente-side (JavaScript filtra las filas ya cargadas en el HTML). Para búsqueda real, habría que:
- Agregar un input de búsqueda en la barra de sesión.
- Enviar el término de búsqueda como parámetro GET al endpoint `getLibros()`.
- Adaptar `getLibros()` en `php-api-client.php` para aceptar y pasar el parámetro de búsqueda.

---

## 12. Requisitos del sistema

| Requisito          | Versión mínima | Notas                                      |
|--------------------|----------------|--------------------------------------------|
| PHP                | 7.4            | Para tipos de argumentos y `const` en clases |
| Extensión cURL     | Cualquiera     | Habilitada por defecto en PHP moderno       |
| Extensión JSON     | Cualquiera     | Habilitada por defecto en PHP moderno       |
| Servidor web       | Apache / Nginx / `php -S` | Necesario para ejecutar PHP    |
| Backend Laravel    | 8+             | Con autenticación JWT (ej. Sanctum o Passport) |
