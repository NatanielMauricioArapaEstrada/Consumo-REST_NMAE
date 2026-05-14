# Cliente PHP para la API de Libros

Este documento explica cómo conectar un cliente PHP con una API REST y realizar llamadas como un cliente.

## Archivos clave

- `php-api-client.php`: define funciones PHP que usan cURL para llamar a la API.
- `index.php`: ejemplo de interfaz PHP que utiliza `php-api-client.php` para autenticar y hacer CRUD de libros.

## Concepto

El cliente PHP actúa como un consumidor de la API. Cada operación corresponde a una petición HTTP al endpoint del backend:

- `POST /api/login` -> login
- `GET /api/libros` -> listar libros
- `POST /api/libros` -> crear libro
- `PUT /api/libros/{id}` -> actualizar libro
- `DELETE /api/libros/{id}` -> eliminar libro

## Cómo funciona la conexión

1. El cliente envía la petición HTTP con cURL.
2. Se agregan cabeceras necesarias, por ejemplo `Accept: application/json` y `Content-Type: application/json`.
3. Si la API requiere autenticación, se envía un token JWT en `Authorization: Bearer {token}`.
4. La API responde en JSON.
5. El cliente decodifica el JSON y devuelve los datos a la aplicación.

## ¿Qué es cURL?

`cURL` es una extensión de PHP que permite realizar peticiones HTTP y HTTPS desde el servidor. En este proyecto, `cURL` se utiliza para crear un cliente que se conecta a la API, envía datos al servidor y recibe la respuesta en formato JSON.

## ¿Qué hace `apiRequest()`?

La función `apiRequest()` es una capa genérica que:

- inicializa la petición cURL,
- construye las cabeceras necesarias,
- envía los datos JSON cuando corresponde,
- ejecuta la petición al endpoint de la API,
- recibe la respuesta y la convierte de JSON a array PHP,
- y lanza una excepción si ocurre un error.

## Ejemplo de llamada cliente en PHP

```php
function apiRequest(string $method, string $url, array $data = null, string $token = null): array
{
    $curl = curl_init();
    $headers = [
        'Accept: application/json',
    ];

    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    if ($data !== null) {
        $headers[] = 'Content-Type: application/json';
        $payload = json_encode($data);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
    }

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
    ]);

    $response = curl_exec($curl);
    $error = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($error) {
        throw new RuntimeException('cURL error: ' . $error);
    }

    $result = json_decode($response, true);
    if ($status >= 400) {
        $message = $result['message'] ?? 'Error HTTP ' . $status;
        throw new RuntimeException($message);
    }

    return $result ?: [];
}
```

## Ejemplo de login

```php
function login(string $email, string $password): array
{
    return apiRequest('POST', 'http://localhost:8000/api/login', [
        'email' => $email,
        'password' => $password,
    ]);
}
```

El método `login()` devuelve los datos de respuesta de la API, por ejemplo el token:

```php
$loginData = login('usuario@example.com', 'password123');
$token = $loginData['token'];
```

## Ejemplo de llamada autenticada

```php
function getLibros(string $token): array
{
    return apiRequest('GET', 'http://localhost:8000/api/libros', null, $token);
}
```

## Estructura de datos de libro

Al crear o actualizar un libro, se envía un JSON con estos campos:

- `titulo` (string)
- `autor` (string)
- `editorial` (string)
- `isbn` (string)
- `fecha_publicacion` (date)
- `numero_paginas` (int)

Ejemplo:

```php
createLibro($token, [
    'titulo' => 'Ejemplo',
    'autor' => 'Autor',
    'editorial' => 'Editorial X',
    'isbn' => '123-4567890123',
    'fecha_publicacion' => '2026-05-14',
    'numero_paginas' => 320,
]);
```

## Recomposición del flujo

1. El usuario ingresa correo y contraseña.
2. Se llama a `login()` para obtener el token.
3. El token se guarda en sesión PHP (`$_SESSION['api_token']`).
4. Para cada operación CRUD se llama a `apiRequest()` con el token.
5. Se procesa la respuesta JSON y se muestra en pantalla.

## Uso rápido

- Para llamar a la API desde PHP, usa `curl` en `php-api-client.php`.
- Usa `index.php` como ejemplo de cliente web.
- Ajusta `http://localhost:8000/api/...` si tu API corre en otra dirección o puerto.

## Nota

Este README explica la conexión cliente-API, no la lógica de la interfaz visual. Para la interfaz completa, revisa `index.php`.
