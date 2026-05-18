# 📚 Cliente Web de Libros con JWT

Una interfaz web sencilla y profesional para gestionar tu catálogo de libros, con inicio de sesión seguro mediante token JWT.

---

## ¿Qué necesitas antes de empezar?

Para que el cliente funcione, tu backend debe exponer estos endpoints:

| Acción            | Método | URL                  |
|-------------------|--------|----------------------|
| Iniciar sesión    | POST   | `/api/login`         |
| Ver todos los libros | GET | `/api/libros`        |
| Ver un libro      | GET    | `/api/libros/{id}`   |
| Crear un libro    | POST   | `/api/libros`        |
| Actualizar libro  | PUT    | `/api/libros/{id}`   |
| Eliminar libro    | DELETE | `/api/libros/{id}`   |

El servidor backend debe estar corriendo en `http://localhost:8000`.

---

## ¿Cómo funciona?

1. **Abre el cliente** en tu navegador (a través de un servidor PHP local, por ejemplo XAMPP o `php -S localhost:8080`).
2. **Inicia sesión** con tu email y contraseña en el formulario de acceso.
3. Una vez dentro, verás la **tabla de libros** con todo el catálogo cargado automáticamente.
4. Usa los botones de la barra superior para:
   - 🔄 **Recargar** — actualiza la lista desde el servidor.
   - ➕ **Nuevo libro** — abre el formulario para agregar un libro.
   - 🚪 **Cerrar sesión** — cierra tu sesión de forma segura.
5. En cada fila de la tabla encontrarás botones para ✏️ **editar** o 🗑️ **eliminar** ese libro.
6. Puedes navegar entre páginas con los controles de paginación y elegir cuántos libros ver (10, 25 o 50).

---

## Notas importantes

- **CORS**: el servidor backend debe tener CORS configurado para aceptar peticiones desde el origen donde corres este cliente.
- **Seguridad del token**: el token JWT se guarda únicamente en la sesión de PHP en el servidor, nunca viaja expuesto al navegador.
- **Sesión expirada**: si el backend rechaza tu token (porque expiró), simplemente vuelve a la página de inicio de sesión y entra de nuevo.
- **Servidor PHP necesario**: este cliente está escrito en PHP, así que necesitas un servidor web con PHP (versión 7.4 o superior) para ejecutarlo. No funciona abriéndolo directamente como un archivo HTML.
