# Frontend Login con JWT para Laravel

Este es un frontend simple para autenticación con un backend Laravel usando JWT.

## Requisitos

- Servidor Laravel corriendo localmente en `http://localhost:8000`
- Endpoint de login en `/api/login` que acepte POST con `{email, password}` y retorne `{token: "jwt_token"}`

## Archivos

- `index.php`: Página PHP que actúa como cliente web de la API
- `php-api-client.php`: cliente PHP que hace las llamadas `cURL` a los endpoints reales
- `style.css`: Estilos básicos

## Uso

1. Abre `index.php` en tu navegador (desde un servidor PHP local)
2. Inicia sesión
3. Usa los formularios para cargar, crear, actualizar o eliminar personas
4. El token se guarda en la sesión PHP y se utiliza en las llamadas a la API

## Ejemplo de request autenticado

```javascript
authenticatedFetch('http://localhost:8000/api/user')
    .then(response => response.json())
    .then(data => console.log(data));
```

## Notas

- Asegúrate de que el servidor Laravel tenga CORS configurado para permitir requests desde `http://localhost` o el puerto donde corra el frontend.
- El token se guarda en localStorage, pero en producción considera usar httpOnly cookies por seguridad.

## Ejemplos adicionales

- `php-api-client.php`: cliente PHP con funciones `login`, `getLibros`, `createLibro`, `updateLibro` y `deleteLibro`.
- `index.php`: página PHP que actúa como cliente web y llama a los endpoints reales usando `php-api-client.php`.
