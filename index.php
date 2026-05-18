<?php
/**
 * index.php
 * Controlador principal: maneja autenticación JWT, CRUD de libros y renderiza la UI.
 */

session_start();
require_once __DIR__ . '/php-api-client.php';

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Extrae y valida datos de libro desde $_POST.
 * @param bool $requireId Si true, también exige el campo 'id' (para update/delete).
 * @return array Datos validados.
 * @throws InvalidArgumentException Si falta algún campo obligatorio.
 */
function getLibroData(bool $requireId = false): array
{
    $suffix = $requireId ? '_update' : '';

    $fields = ['titulo', 'autor', 'editorial', 'isbn', 'fecha_publicacion', 'numero_paginas'];
    $data   = [];

    foreach ($fields as $field) {
        $value = trim($_POST[$field . $suffix] ?? '');
        if ($value === '') {
            throw new InvalidArgumentException("El campo '{$field}' es obligatorio.");
        }
        $data[$field] = $value;
    }

    if ($requireId) {
        $id = intval($_POST['libro_id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID de libro inválido.');
        }
        $data['id'] = $id;
    }

    return $data;
}

/**
 * Recarga la lista de libros desde la API y la guarda en sesión.
 * @param string $token Token JWT.
 * @return array Lista de libros.
 */
function reloadLibros(string $token): array
{
    $response = getLibros($token);
    // El backend puede devolver directamente el array o envolverlo en 'data'
    $libros = $response['data'] ?? $response;
    $_SESSION['libros'] = $libros;
    return $libros;
}

// ---------------------------------------------------------------------------
// Procesar acciones
// ---------------------------------------------------------------------------

$error   = '';
$success = '';
$token   = $_SESSION['api_token'] ?? null;
$libros  = $_SESSION['libros'] ?? [];

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action !== '') {
    try {
        switch ($action) {

            // ── LOGIN ──────────────────────────────────────────────────────
            case 'login':
                $email    = trim($_POST['email']    ?? '');
                $password = trim($_POST['password'] ?? '');

                if ($email === '' || $password === '') {
                    throw new InvalidArgumentException('Introduce tu email y contraseña.');
                }

                $result = login($email, $password);
                if (empty($result['token'])) {
                    throw new RuntimeException('La API no devolvió un token válido.');
                }

                $_SESSION['api_token']   = $result['token'];
                $_SESSION['user_email']  = $email;
                $token  = $result['token'];
                $libros = reloadLibros($token);
                $success = '✓ Sesión iniciada correctamente.';
                break;

            // ── LOGOUT ────────────────────────────────────────────────────
            case 'logout':
                session_destroy();
                header('Location: index.php');
                exit;

            // ── CARGAR LIBROS ─────────────────────────────────────────────
            case 'load_libros':
                if (!$token) { throw new RuntimeException('No hay sesión activa.'); }
                $libros  = reloadLibros($token);
                $success = '✓ Lista de libros actualizada.';
                break;

            // ── CREAR LIBRO ───────────────────────────────────────────────
            case 'create_libro':
                if (!$token) { throw new RuntimeException('No hay sesión activa.'); }
                $data   = getLibroData(false);
                createLibro($token, $data);
                $libros  = reloadLibros($token);
                $success = '✓ Libro creado correctamente.';
                break;

            // ── ACTUALIZAR LIBRO ──────────────────────────────────────────
            case 'update_libro':
                if (!$token) { throw new RuntimeException('No hay sesión activa.'); }
                $data = getLibroData(true);
                $id   = $data['id'];
                unset($data['id']);
                updateLibro($token, $id, $data);
                $libros  = reloadLibros($token);
                $success = '✓ Libro actualizado correctamente.';
                break;

            // ── ELIMINAR LIBRO ────────────────────────────────────────────
            case 'delete_libro':
                if (!$token) { throw new RuntimeException('No hay sesión activa.'); }
                $id = intval($_POST['libro_id'] ?? 0);
                if ($id <= 0) { throw new InvalidArgumentException('ID inválido.'); }
                deleteLibro($token, $id);
                $libros  = reloadLibros($token);
                $success = '✓ Libro eliminado correctamente.';
                break;
        }
    } catch (InvalidArgumentException | RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// Si tenemos token pero aún no tenemos libros, cargarlos automáticamente
if ($token && empty($libros)) {
    try {
        $libros = reloadLibros($token);
    } catch (RuntimeException $e) {
        $error = 'Error al cargar libros: ' . $e->getMessage();
    }
}

$userEmail = $_SESSION['user_email'] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>📚 Biblioteca JWT</title>
    <link rel="stylesheet" href="style.css" />
</head>
<body>

<div class="main-container">

    <!-- ───────────────────── HEADER ───────────────────── -->
    <header class="site-header">
        <div class="logo-icon">📚</div>
        <h1>Biblioteca <span>JWT</span></h1>
    </header>

    <!-- ───────────────────── ALERTS ───────────────────── -->
    <?php if ($error): ?>
        <div class="alert alert-error">
            <span class="alert-icon">⚠️</span>
            <div><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <span class="alert-icon">✅</span>
            <div><?= htmlspecialchars($success, ENT_QUOTES) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!$token): ?>
    <!-- ════════════════════════════════════════════════════
         FORMULARIO DE LOGIN
    ════════════════════════════════════════════════════ -->
    <div class="login-wrapper">
        <div class="login-container">
            <h2 class="login-heading">Iniciar sesión</h2>
            <p class="login-subheading">Accede con tus credenciales para gestionar el catálogo.</p>

            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="login" />

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="usuario@ejemplo.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="••••••••"
                        required
                    />
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">
                    🔑 Iniciar sesión
                </button>
            </form>
        </div>
    </div>

    <?php else: ?>
    <!-- ════════════════════════════════════════════════════
         PANEL AUTENTICADO
    ════════════════════════════════════════════════════ -->

    <!-- Barra de sesión -->
    <div class="session-info">
        <div class="session-user">
            <div class="session-avatar">👤</div>
            <div>
                <div class="session-label">Sesión activa</div>
                <div class="session-status"><?= htmlspecialchars($userEmail, ENT_QUOTES) ?></div>
            </div>
        </div>

        <div class="session-actions">
            <!-- Recargar -->
            <form method="POST" action="index.php" style="margin:0;">
                <input type="hidden" name="action" value="load_libros" />
                <button type="submit" class="btn btn-secondary">🔄 Recargar</button>
            </form>

            <!-- Abrir modal Crear -->
            <button type="button" class="btn btn-primary" onclick="openModal('createModal')">
                ➕ Nuevo libro
            </button>

            <!-- Cerrar sesión -->
            <form method="POST" action="index.php" style="margin:0;">
                <input type="hidden" name="action" value="logout" />
                <button type="submit" class="btn btn-danger">🚪 Cerrar sesión</button>
            </form>
        </div>
    </div>

    <!-- ─── Tabla de libros ─── -->
    <div class="table-panel" id="tablePanel">
        <div class="table-panel-header">
            <div>
                <h2>Catálogo de libros
                    <span class="table-count" id="totalCount"><?= count($libros) ?></span>
                </h2>
            </div>
        </div>

        <div class="table-scroll">
            <table id="librosTable">
                <thead>
                    <tr>
                        <th class="col-id">#</th>
                        <th>Título</th>
                        <th>Autor</th>
                        <th class="col-editorial">Editorial</th>
                        <th class="col-isbn">ISBN</th>
                        <th class="col-date">Publicación</th>
                        <th class="col-pages">Páginas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="librosTableBody">
                    <?php if (empty($libros)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="table-empty">
                                    <span class="empty-icon">📭</span>
                                    <p>No hay libros registrados. Crea el primero.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($libros as $libro): ?>
                        <tr
                            class="libro-row"
                            data-libro='<?= htmlspecialchars(json_encode($libro), ENT_QUOTES) ?>'
                        >
                            <td class="td-id"><?= intval($libro['id']) ?></td>
                            <td class="td-title"><?= htmlspecialchars($libro['titulo'] ?? '', ENT_QUOTES) ?></td>
                            <td><?= htmlspecialchars($libro['autor'] ?? '', ENT_QUOTES) ?></td>
                            <td class="col-editorial"><?= htmlspecialchars($libro['editorial'] ?? '', ENT_QUOTES) ?></td>
                            <td class="td-isbn col-isbn"><?= htmlspecialchars($libro['isbn'] ?? '', ENT_QUOTES) ?></td>
                            <td class="col-date"><?= htmlspecialchars($libro['fecha_publicacion'] ?? '', ENT_QUOTES) ?></td>
                            <td class="col-pages"><?= intval($libro['numero_paginas'] ?? 0) ?></td>
                            <td class="td-actions">
                                <button
                                    type="button"
                                    class="btn btn-warning btn-icon"
                                    onclick='fillUpdateForm(<?= htmlspecialchars(json_encode($libro), ENT_QUOTES) ?>)'
                                    title="Editar"
                                >✏️</button>
                                <button
                                    type="button"
                                    class="btn btn-danger btn-icon"
                                    onclick="openDeleteModal(<?= intval($libro['id']) ?>, '<?= htmlspecialchars(addslashes($libro['titulo'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($libro['autor'] ?? ''), ENT_QUOTES) ?>')"
                                    title="Eliminar"
                                >🗑️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="pagination-bar" id="paginationBar">
            <div class="pagination-info" id="paginationInfo">Mostrando todos los libros</div>

            <div class="pagination-controls">
                <button class="btn btn-secondary" id="prevBtn" onclick="previousPage()" disabled>← Anterior</button>
                <span class="page-indicator" id="pageIndicator">1 / 1</span>
                <button class="btn btn-secondary" id="nextBtn" onclick="nextPage()" disabled>Siguiente →</button>
            </div>

            <label class="items-per-page-label">
                Mostrar
                <select id="itemsPerPageSelect" onchange="changeItemsPerPage(this.value)">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                por página
            </label>
        </div>
    </div><!-- /.table-panel -->


    <!-- ══════════════════════════════════════════════════
         MODAL: CREAR LIBRO
    ══════════════════════════════════════════════════ -->
    <div id="createModal" class="modal-overlay" onclick="closeModalOnOverlay(event, 'createModal')">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <span class="modal-header-icon create">📗</span>
                    Nuevo libro
                </h3>
                <button class="modal-close" onclick="closeModal('createModal')" aria-label="Cerrar">✕</button>
            </div>

            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="create_libro" />

                <div class="modal-body">
                    <?php $isSuffix = ''; $libro = []; include __DIR__ . '/libro-form-fields.php'; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancelar</button>
                    <button type="submit" class="btn btn-success">💾 Crear libro</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ══════════════════════════════════════════════════
         MODAL: ACTUALIZAR LIBRO
    ══════════════════════════════════════════════════ -->
    <div id="updateModal" class="modal-overlay" onclick="closeModalOnOverlay(event, 'updateModal')">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <span class="modal-header-icon update">✏️</span>
                    Editar libro
                </h3>
                <button class="modal-close" onclick="closeModal('updateModal')" aria-label="Cerrar">✕</button>
            </div>

            <form method="POST" action="index.php">
                <input type="hidden" name="action"   value="update_libro" />
                <input type="hidden" name="libro_id" id="update_libro_id" value="" />

                <div class="modal-body">
                    <?php $isSuffix = '_update'; $libro = []; include __DIR__ . '/libro-form-fields.php'; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('updateModal')">Cancelar</button>
                    <button type="submit" class="btn btn-warning">💾 Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ══════════════════════════════════════════════════
         MODAL: ELIMINAR LIBRO
    ══════════════════════════════════════════════════ -->
    <div id="deleteModal" class="modal-overlay" onclick="closeModalOnOverlay(event, 'deleteModal')">
        <div class="modal" style="max-width:440px;">
            <div class="modal-header">
                <h3>
                    <span class="modal-header-icon delete">🗑️</span>
                    Eliminar libro
                </h3>
                <button class="modal-close" onclick="closeModal('deleteModal')" aria-label="Cerrar">✕</button>
            </div>

            <form method="POST" action="index.php">
                <input type="hidden" name="action"   value="delete_libro" />
                <input type="hidden" name="libro_id" id="delete_libro_id" value="" />

                <div class="modal-body">
                    <p class="delete-confirm-text">
                        ¿Estás seguro de que deseas eliminar este libro? Esta acción no se puede deshacer.
                    </p>
                    <div class="delete-confirm-book">
                        <span class="book-icon">📕</span>
                        <div>
                            <div class="book-title"  id="delete_libro_titulo">—</div>
                            <div class="book-author" id="delete_libro_autor">—</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancelar</button>
                    <button type="submit" class="btn btn-danger">🗑️ Eliminar</button>
                </div>
            </form>
        </div>
    </div>

    <?php endif; // fin $token ?>

</div><!-- /.main-container -->

<!-- ─────────────────────────────────────────────────────
     JAVASCRIPT
───────────────────────────────────────────────────── -->
<script>
// ── Modal helpers ──────────────────────────────────────
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.remove('is-open');
    document.body.style.overflow = '';
}

function closeModalOnOverlay(event, id) {
    if (event.target === event.currentTarget) closeModal(id);
}

// Cerrar con Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        ['createModal', 'updateModal', 'deleteModal'].forEach(closeModal);
    }
});

// ── Formulario actualizar ──────────────────────────────
function fillUpdateForm(libro) {
    document.getElementById('update_libro_id').value         = libro.id                   ?? '';
    document.getElementById('titulo_update').value           = libro.titulo               ?? '';
    document.getElementById('autor_update').value            = libro.autor                ?? '';
    document.getElementById('editorial_update').value        = libro.editorial            ?? '';
    document.getElementById('isbn_update').value             = libro.isbn                 ?? '';
    document.getElementById('fecha_publicacion_update').value = libro.fecha_publicacion   ?? '';
    document.getElementById('numero_paginas_update').value   = libro.numero_paginas       ?? '';
    openModal('updateModal');
}

// ── Modal eliminar ─────────────────────────────────────
function openDeleteModal(id, titulo, autor) {
    document.getElementById('delete_libro_id').value    = id;
    document.getElementById('delete_libro_titulo').textContent = titulo || '(sin título)';
    document.getElementById('delete_libro_autor').textContent  = autor  || '(sin autor)';
    openModal('deleteModal');
}

// ── Paginación cliente-side ────────────────────────────
(function () {
    var allRows      = [];
    var currentPage  = 1;
    var itemsPerPage = 10;

    function initPagination() {
        var tbody = document.getElementById('librosTableBody');
        if (!tbody) return;
        allRows = Array.from(tbody.querySelectorAll('tr.libro-row'));
        if (allRows.length === 0) return; // tabla vacía, nada que paginar

        renderPage();
    }

    function totalPages() {
        return Math.max(1, Math.ceil(allRows.length / itemsPerPage));
    }

    function renderPage() {
        var start = (currentPage - 1) * itemsPerPage;
        var end   = start + itemsPerPage;

        allRows.forEach(function (row, i) {
            row.style.display = (i >= start && i < end) ? '' : 'none';
        });

        // Actualizar indicadores
        var tp  = totalPages();
        var showing = Math.min(end, allRows.length) - start;
        document.getElementById('pageIndicator').textContent   = currentPage + ' / ' + tp;
        document.getElementById('paginationInfo').textContent  =
            'Mostrando ' + (start + 1) + '–' + Math.min(end, allRows.length) +
            ' de ' + allRows.length + ' libros';
        document.getElementById('prevBtn').disabled = currentPage <= 1;
        document.getElementById('nextBtn').disabled = currentPage >= tp;
        document.getElementById('totalCount').textContent = allRows.length;
    }

    window.previousPage = function () {
        if (currentPage > 1) { currentPage--; renderPage(); scrollToTable(); }
    };

    window.nextPage = function () {
        if (currentPage < totalPages()) { currentPage++; renderPage(); scrollToTable(); }
    };

    window.changeItemsPerPage = function (value) {
        itemsPerPage = parseInt(value, 10);
        currentPage  = 1;
        renderPage();
    };

    function scrollToTable() {
        var panel = document.getElementById('tablePanel');
        if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Inicializar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPagination);
    } else {
        initPagination();
    }
})();
</script>

</body>
</html>
