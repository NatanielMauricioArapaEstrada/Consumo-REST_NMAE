<?php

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

function login(string $email, string $password): array
{
    return apiRequest('POST', 'http://localhost:8000/api/login', [
        'email' => $email,
        'password' => $password,
    ]);
}

function getLibros(string $token): array
{
    return apiRequest('GET', 'http://localhost:8000/api/libros', null, $token);
}

function getLibro(string $token, $id): array
{
    return apiRequest('GET', "http://localhost:8000/api/libros/{$id}", null, $token);
}

function createLibro(string $token, array $libro): array
{
    return apiRequest('POST', 'http://localhost:8000/api/libros', $libro, $token);
}

function updateLibro(string $token, $id, array $libro): array
{
    return apiRequest('PUT', "http://localhost:8000/api/libros/{$id}", $libro, $token);
}

function deleteLibro(string $token, $id): array
{
    return apiRequest('DELETE', "http://localhost:8000/api/libros/{$id}", null, $token);
}

// Ejemplo de uso:
// $loginData = login('test@example.com', 'password123');
// $token = $loginData['token'];
// $libros = getLibros($token);
// print_r($libros);
