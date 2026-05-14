<?php
session_start();
require_once __DIR__ . '/php-api-client.php';

$message = '';
$libros = [];
$token = $_SESSION['api_token'] ?? null;

$action = $_POST['action'] ?? $_GET['action'] ?? null;

try {
    if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$email || !$password) {
            throw new RuntimeException('Debe completar email y contraseña.');
        }

        $loginData = login($email, $password);
        $_SESSION['api_token'] = $loginData['token'];
        $token = $_SESSION['api_token'];
        $message = 'Login exitoso. Token guardado en sesión.';
        $action = 'load_libros';
    }

    if ($token && $action === 'load_libros') {
        $libros = getLibros($token);
    }

    if ($token && $action === 'create_libro' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $titulo = trim($_POST['titulo'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        $editorial = trim($_POST['editorial'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $fecha_publicacion = trim($_POST['fecha_publicacion'] ?? '');
        $numero_paginas = intval($_POST['numero_paginas'] ?? 0);

        if (!$titulo || !$autor || !$editorial || !$isbn || !$fecha_publicacion || !$numero_paginas) {
            throw new RuntimeException('Debe completar todos los campos del libro.');
        }

        $created = createLibro($token, [
            'titulo' => $titulo,
            'autor' => $autor,
            'editorial' => $editorial,
            'isbn' => $isbn,
            'fecha_publicacion' => $fecha_publicacion,
            'numero_paginas' => $numero_paginas,
        ]);
        $message = 'Libro creado: ' . htmlspecialchars(json_encode($created, JSON_UNESCAPED_UNICODE));
        $libros = getLibros($token);
    }

    if ($token && $action === 'update_libro' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = trim($_POST['id'] ?? '');
        $titulo = trim($_POST['titulo'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        $editorial = trim($_POST['editorial'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $fecha_publicacion = trim($_POST['fecha_publicacion'] ?? '');
        $numero_paginas = intval($_POST['numero_paginas'] ?? 0);

        if (!$id || !$titulo || !$autor || !$editorial || !$isbn || !$fecha_publicacion || !$numero_paginas) {
            throw new RuntimeException('Debe ingresar todos los datos válidos del libro.');
        }

        $updated = updateLibro($token, $id, [
            'titulo' => $titulo,
            'autor' => $autor,
            'editorial' => $editorial,
            'isbn' => $isbn,
            'fecha_publicacion' => $fecha_publicacion,
            'numero_paginas' => $numero_paginas,
        ]);
        $message = 'Libro actualizado: ' . htmlspecialchars(json_encode($updated, JSON_UNESCAPED_UNICODE));
        $libros = getLibros($token);
    }

    if ($token && $action === 'delete_libro' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = trim($_POST['id'] ?? '');

        if (!$id) {
            throw new RuntimeException('Debe ingresar el id del libro.');
        }

        deleteLibro($token, $id);
        $message = 'Libro eliminado correctamente.';
        $libros = getLibros($token);
    }
} catch (Exception $ex) {
    $message = 'Error: ' . $ex->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cliente API PHP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <h2>Cliente API con PHP</h2>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!$token): ?>
            <form method="post">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="email">Correo Electrónico:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">Iniciar Sesión</button>
            </form>
        <?php else: ?>
            <div class="session-info">
                <p>Token activo en sesión.</p>
                <form method="get">
                    <input type="hidden" name="action" value="load_libros">
                    <button type="submit">Cargar Libros</button>
                </form>
            </div>

            <div class="grid">
                <section class="panel">
                    <h3>Crear Libro</h3>
                    <form method="post">
                        <input type="hidden" name="action" value="create_libro">
                        <div class="form-group">
                            <label for="titulo">Título:</label>
                            <input type="text" id="titulo" name="titulo" required>
                        </div>
                        <div class="form-group">
                            <label for="autor">Autor:</label>
                            <input type="text" id="autor" name="autor" required>
                        </div>
                        <div class="form-group">
                            <label for="editorial">Editorial:</label>
                            <input type="text" id="editorial" name="editorial" required>
                        </div>
                        <div class="form-group">
                            <label for="isbn">ISBN:</label>
                            <input type="text" id="isbn" name="isbn" required>
                        </div>
                        <div class="form-group">
                            <label for="fecha_publicacion">Fecha de Publicación:</label>
                            <input type="date" id="fecha_publicacion" name="fecha_publicacion" required>
                        </div>
                        <div class="form-group">
                            <label for="numero_paginas">Número de Páginas:</label>
                            <input type="number" id="numero_paginas" name="numero_paginas" required>
                        </div>
                        <button type="submit">Crear</button>
                    </form>
                </section>

                <section class="panel">
                    <h3>Actualizar Libro</h3>
                    <form method="post" id="updateForm">
                        <input type="hidden" name="action" value="update_libro">
                        <div class="form-group">
                            <label for="id">ID:</label>
                            <input type="text" id="id" name="id" required readonly>
                        </div>
                        <div class="form-group">
                            <label for="titulo_update">Título:</label>
                            <input type="text" id="titulo_update" name="titulo" required>
                        </div>
                        <div class="form-group">
                            <label for="autor_update">Autor:</label>
                            <input type="text" id="autor_update" name="autor" required>
                        </div>
                        <div class="form-group">
                            <label for="editorial_update">Editorial:</label>
                            <input type="text" id="editorial_update" name="editorial" required>
                        </div>
                        <div class="form-group">
                            <label for="isbn_update">ISBN:</label>
                            <input type="text" id="isbn_update" name="isbn" required>
                        </div>
                        <div class="form-group">
                            <label for="fecha_publicacion_update">Fecha de Publicación:</label>
                            <input type="date" id="fecha_publicacion_update" name="fecha_publicacion" required>
                        </div>
                        <div class="form-group">
                            <label for="numero_paginas_update">Número de Páginas:</label>
                            <input type="number" id="numero_paginas_update" name="numero_paginas" required>
                        </div>
                        <button type="submit">Actualizar</button>
                    </form>
                </section>
            </div>

            <?php if (!empty($libros)): ?>
                <section class="table-panel">
                    <h3>Libros cargados</h3>
                    <table class="libros-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Editorial</th>
                                <th>ISBN</th>
                                <th>Fecha</th>
                                <th>Páginas</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($libros as $libro): ?>
                                <tr>
                                    <td><?= htmlspecialchars($libro['id'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['titulo'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['autor'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['editorial'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['isbn'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['fecha_publicacion'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($libro['numero_paginas'] ?? '') ?></td>
                                    <td class="action-buttons">
                                        <button type="button" onclick='fillUpdateForm(<?= json_encode($libro, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>Editar</button>
                                        <form method="post" style="display:inline-block; margin:0;">
                                            <input type="hidden" name="action" value="delete_libro">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($libro['id'] ?? '') ?>">
                                            <button type="submit" class="btn-delete">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php else: ?>
                <section class="table-panel">
                    <p>No hay libros cargados. Presiona "Cargar Libros" para obtener la lista.</p>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        function fillUpdateForm(libro) {
            document.getElementById('id').value = libro.id || '';
            document.getElementById('titulo_update').value = libro.titulo || '';
            document.getElementById('autor_update').value = libro.autor || '';
            document.getElementById('editorial_update').value = libro.editorial || '';
            document.getElementById('isbn_update').value = libro.isbn || '';
            document.getElementById('fecha_publicacion_update').value = libro.fecha_publicacion || '';
            document.getElementById('numero_paginas_update').value = libro.numero_paginas ?? '';
            document.getElementById('titulo_update').focus();
        }
    </script>
</body>
</html>
