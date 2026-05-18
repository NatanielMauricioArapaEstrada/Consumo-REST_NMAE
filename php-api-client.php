<?php
/**
 * php-api-client.php
 * Capa de comunicación con la API REST del backend Laravel.
 * Todas las peticiones HTTP pasan por este archivo.
 */

const API_BASE_URL = 'http://localhost:8000/api';

/**
 * Función genérica para realizar peticiones HTTP a la API.
 *
 * @param string      $method  Método HTTP: GET, POST, PUT, DELETE
 * @param string      $url     URL completa del endpoint
 * @param array|null  $data    Datos a enviar en el cuerpo (para POST/PUT)
 * @param string|null $token   Token JWT de autorización
 *
 * @return array Respuesta decodificada del servidor
 * @throws RuntimeException Si ocurre un error de red o HTTP
 */
function apiRequest(string $method, string $url, ?array $data = null, ?string $token = null): array
{
    $ch = curl_init();

    // --- Headers ---
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
    ];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    // --- Opciones cURL ---
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    // Útil en entornos locales de desarrollo; en producción usar certificados válidos
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    // --- Método y cuerpo ---
    switch (strtoupper($method)) {
        case 'POST':
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            break;
        case 'PUT':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            break;
        case 'DELETE':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
            break;
        case 'GET':
        default:
            // GET es el método por defecto de cURL
            break;
    }

    // --- Ejecutar petición ---
    $response     = curl_exec($ch);
    $httpStatus   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError    = curl_error($ch);
    curl_close($ch);

    // Error de red/cURL
    if ($response === false) {
        throw new RuntimeException(
            'Error de conexión cURL: ' . $curlError
        );
    }

    // Decodificar JSON
    $decoded = json_decode($response, true);
    if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException(
            'Respuesta inválida del servidor (no es JSON válido). HTTP ' . $httpStatus
        );
    }

    // Errores HTTP 4xx / 5xx
    if ($httpStatus >= 400) {
        $message = $decoded['message'] ?? ('Error HTTP ' . $httpStatus);
        throw new RuntimeException($message, $httpStatus);
    }

    return $decoded ?? [];
}

// ---------------------------------------------------------------------------
// Funciones específicas de la API
// ---------------------------------------------------------------------------

/**
 * Autentica un usuario y obtiene el token JWT.
 *
 * @param string $email
 * @param string $password
 * @return array  Contiene 'token' y datos del usuario
 * @throws RuntimeException
 */
function login(string $email, string $password): array
{
    return apiRequest('POST', API_BASE_URL . '/login', [
        'email'    => $email,
        'password' => $password,
    ]);
}

/**
 * Obtiene la lista completa de libros.
 *
 * @param string $token Token JWT
 * @return array  Array de libros
 * @throws RuntimeException
 */
function getLibros(string $token): array
{
    return apiRequest('GET', API_BASE_URL . '/libros', null, $token);
}

/**
 * Obtiene los datos de un libro específico.
 *
 * @param string $token Token JWT
 * @param int    $id    ID del libro
 * @return array  Datos del libro
 * @throws RuntimeException
 */
function getLibro(string $token, int $id): array
{
    return apiRequest('GET', API_BASE_URL . '/libros/' . $id, null, $token);
}

/**
 * Crea un nuevo libro.
 *
 * @param string $token     Token JWT
 * @param array  $libroData Datos del libro:
 *                          titulo, autor, editorial, isbn, fecha_publicacion, numero_paginas
 * @return array  Libro creado con su ID asignado
 * @throws RuntimeException
 */
function createLibro(string $token, array $libroData): array
{
    return apiRequest('POST', API_BASE_URL . '/libros', $libroData, $token);
}

/**
 * Actualiza un libro existente.
 *
 * @param string $token     Token JWT
 * @param int    $id        ID del libro a actualizar
 * @param array  $libroData Datos actualizados del libro
 * @return array  Libro actualizado
 * @throws RuntimeException
 */
function updateLibro(string $token, int $id, array $libroData): array
{
    return apiRequest('PUT', API_BASE_URL . '/libros/' . $id, $libroData, $token);
}

/**
 * Elimina un libro.
 *
 * @param string $token Token JWT
 * @param int    $id    ID del libro a eliminar
 * @return array  Respuesta del backend
 * @throws RuntimeException
 */
function deleteLibro(string $token, int $id): array
{
    return apiRequest('DELETE', API_BASE_URL . '/libros/' . $id, null, $token);
}
