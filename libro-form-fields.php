<?php
/**
 * libro-form-fields.php
 * Componente reutilizable que genera los campos del formulario de un libro.
 *
 * Variables esperadas antes de incluir este archivo:
 *   $isSuffix  (string) — '' para modal crear, '_update' para modal actualizar
 *   $libro     (array, opcional) — datos actuales para pre-rellenar el formulario
 */

// Sufijo seguro por defecto
$isSuffix = $isSuffix ?? '';

// Valores pre-rellenados (solo en modal de actualización)
$titulo           = htmlspecialchars($libro['titulo']           ?? '', ENT_QUOTES);
$autor            = htmlspecialchars($libro['autor']            ?? '', ENT_QUOTES);
$editorial        = htmlspecialchars($libro['editorial']        ?? '', ENT_QUOTES);
$isbn             = htmlspecialchars($libro['isbn']             ?? '', ENT_QUOTES);
$fecha_publicacion = htmlspecialchars($libro['fecha_publicacion'] ?? '', ENT_QUOTES);
$numero_paginas   = htmlspecialchars($libro['numero_paginas']   ?? '', ENT_QUOTES);
?>

<div class="form-group">
    <label for="titulo<?= $isSuffix ?>">Título</label>
    <input
        type="text"
        id="titulo<?= $isSuffix ?>"
        name="titulo<?= $isSuffix ?>"
        class="form-control"
        value="<?= $titulo ?>"
        placeholder="Ej: Cien años de soledad"
        required
    />
</div>

<div class="form-group">
    <label for="autor<?= $isSuffix ?>">Autor</label>
    <input
        type="text"
        id="autor<?= $isSuffix ?>"
        name="autor<?= $isSuffix ?>"
        class="form-control"
        value="<?= $autor ?>"
        placeholder="Ej: Gabriel García Márquez"
        required
    />
</div>

<div class="form-group">
    <label for="editorial<?= $isSuffix ?>">Editorial</label>
    <input
        type="text"
        id="editorial<?= $isSuffix ?>"
        name="editorial<?= $isSuffix ?>"
        class="form-control"
        value="<?= $editorial ?>"
        placeholder="Ej: Editorial Sudamericana"
        required
    />
</div>

<div class="form-group">
    <label for="isbn<?= $isSuffix ?>">ISBN</label>
    <input
        type="text"
        id="isbn<?= $isSuffix ?>"
        name="isbn<?= $isSuffix ?>"
        class="form-control"
        value="<?= $isbn ?>"
        placeholder="Ej: 978-84-376-0494-7"
        required
    />
</div>

<div class="form-group">
    <label for="fecha_publicacion<?= $isSuffix ?>">Fecha de Publicación</label>
    <input
        type="date"
        id="fecha_publicacion<?= $isSuffix ?>"
        name="fecha_publicacion<?= $isSuffix ?>"
        class="form-control"
        value="<?= $fecha_publicacion ?>"
        required
    />
</div>

<div class="form-group">
    <label for="numero_paginas<?= $isSuffix ?>">Número de Páginas</label>
    <input
        type="number"
        id="numero_paginas<?= $isSuffix ?>"
        name="numero_paginas<?= $isSuffix ?>"
        class="form-control"
        value="<?= $numero_paginas ?>"
        min="1"
        placeholder="Ej: 432"
        required
    />
</div>
