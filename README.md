# 🎓 SynapEdu — Plataforma LMS Multi-Institución y Evaluaciones Seguras

**SynapEdu** es una plataforma educativa (**LMS — Learning Management System**) moderna y multi-institución desarrollada con **Laravel 13**, **Livewire 3**, **Alpine.js**, **Tailwind CSS** y **PostgreSQL 16** sobre **Docker**.

Está diseñada para colegios, academias, institutos de idiomas y centros de formación que necesitan administrar aulas virtuales, aplicar exámenes en línea de alta seguridad (con protección Anti-Copia, Anti-Traducción y Anti-IA), gestionar pagos de evaluaciones, emitir reportes oficiales y otorgar certificados de reconocimiento académico.

---

## ✨ Características Principales

### 🏢 Arquitectura Multi-Institución (SaaS)
- **Aislamiento completo por institución:** cada institución cuenta con sus propios usuarios, cursos, exámenes, pagos, reportes y carpeta independiente de archivos (`storage/app/public/institutions/`).
- **Control de suscripciones y pagos mensuales:** el Super Administrador gestiona altas, vencimientos, suspensión automática de servicio y exportación de respaldo de datos por institución.
- **Personalización del Área Personal:** logo institucional, colores, estilos de banner, galería en modo Banner Principal, Carrusel, Cuadrícula o Collage (imágenes, GIFs animados y videos en bucle sin controles).

### 📚 Aulas Virtuales, Cursos y Recursos
- **Administración de Categorías y Cursos:** imagen, GIF o video de portada configurable (ajuste proporcional/panorámico, alto y ancho) con vista previa en vivo.
- **Control de visibilidad granular:** el administrador puede publicar/ocultar cursos para estudiantes y decidir individualmente si mostrar u ocultar las pestañas **Participantes** y **Calificaciones**.
- **Actividades del aula:** Cuestionarios/Exámenes, Tareas (con soporte de video de apoyo YouTube/Vimeo/MP4) y Foros de discusión.

### 📝 Motor Avanzado de Exámenes (10 Tipos de Preguntas)
- **10 tipos compatibles con Moodle:** Opción Múltiple (una o varias respuestas, con imagen opcional por alternativa), Verdadero/Falso, Respuesta Corta, Numérica, Calculada, Emparejamiento flexible (N preguntas y M opciones), Cloze/Huecos con asistente visual, Emparejamiento Aleatorio, Ensayo y Descripción/Lectura.
- **Modo KET (A2):** conserva la imagen/GIF e instrucciones en el editor Summernote y las opciones de respuesta entre preguntas, cambiando solo la pregunta específica.
- **Estructura por partes secuenciales y navegación 1 a 1:** el estudiante visualiza una pregunta a la vez con numeración continua a través de todas las partes (`Ir a pregunta: 1, 2, 3...`).
- **Videos de orientación en modo estricto:** opción para requerir ver el video completo (1 sola reproducción, sin adelantar/retroceder y se cierra automáticamente al finalizar para habilitar las preguntas).
- **Aleatorización configurable:** permite aleatorizar orden de preguntas, orden de respuestas (global o por pregunta individual) o ambos.
- **Horarios de apertura y cierre + temporizador en vivo.**

### 🛡️ Seguridad Anti-Copia, Anti-IA y Control de Contingencias
- **Blindaje durante el examen:** bloquea copiado, clic derecho, traducción automática del navegador y detecta cambio de pestaña/ventana o salida al Área Personal, bloqueando el intento automáticamente.
- **Control de intentos y auditoría:** el administrador puede **Autorizar Retomar** (llevando conteo acumulado de infracciones y autorizaciones) o **Borrar Intento con Justificación** (falla de internet o energía).
- **Autenticación de 2 Factores (2FA)** y permisos estrictos (solo administradores pueden eliminar cuentas).

### 🏆 Reportes Oficiales y Certificados de Reconocimiento
- Al finalizar el examen no se exponen preguntas ni respuestas al estudiante; en su lugar puede descargar su **Reporte Oficial (PDF / Impresión)**.
- **Reconocimiento por Excelencia (≥ 90%):** muestra un mensaje especial informando que recibirá reconocimiento en público; el administrador habilita la descarga del **Certificado de Reconocimiento** una vez realizada la felicitación.
- **Historial permanente:** el menú **🏆 Reportes y Reconocimientos** conserva reportes y certificados incluso si el curso se oculta o si se elimina un examen o curso.

### 👥 Gestión de Usuarios, Idiomas y Apariencia
- **Estudiantes sin correo obligatorio:** acceso por `username` o email, creación individual o **carga masiva por CSV** con generación automática de contraseñas y descarga inmediata de Excel (`.xls`), envío de credenciales por correo y restablecimiento de contraseña desde administración.
- **Foto de perfil o Avatar personalizable** para estudiantes y administradores.
- **Multi-idioma global:** Español, English (US), Français, Português, Deutsch e Italiano (configurado por el administrador y aplicado a toda la plataforma).
- **Tema Claro / Oscuro / Sistema** y diseño de menú intercambiable (**Barra Superior** o **Sidebar Lateral** estilo AdminLTE).

---

## 📋 Requisitos Previos

Para descargar y probar **SynapEdu** en cualquier PC (Windows, Linux o macOS) necesitas únicamente:

1. **Git** — [https://git-scm.com/downloads](https://git-scm.com/downloads)
2. **Docker Desktop** (con **WSL 2** habilitado en Windows) — [https://www.docker.com/products/docker-desktop/](https://www.docker.com/products/docker-desktop/)
   - En Linux: Docker Engine + Docker Compose v2.
3. Puertos locales libres: **`8080`** (aplicación web) y **`5433`** (PostgreSQL).

---

## 🚀 Instalación y Prueba en Cualquier PC (Paso a Paso)

### 1. Clonar el repositorio
Abre una terminal (**PowerShell** en Windows, o Terminal en Linux/macOS) y ejecuta:

```bash
git clone https://github.com/rfabianco/SynapEdu.git
cd SynapEdu
```

### 2. Crear el archivo de variables de entorno (`.env`)

**En Windows (PowerShell):**
```powershell
Copy-Item .env.example .env
```

**En Linux / macOS:**
```bash
cp .env.example .env
```

Abre el archivo `.env` y verifica que tenga la configuración de Docker y PostgreSQL:

```env
APP_NAME=SynapEdu
APP_ENV=local
APP_DEBUG=false
APP_URL=http://localhost:8080

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=appsacademydb
DB_USERNAME=postgres
DB_PASSWORD=110378
```

### 3. Construir y levantar los contenedores con Docker

```bash
docker compose up -d --build
```

> La primera vez descargará las imágenes de PHP, Nginx y PostgreSQL 16 (puede tardar 2 a 4 minutos según tu conexión).

Verifica que los 3 contenedores (`appsquiz_app`, `appsquiz_nginx`, `appsquiz_postgres`) estén activos:

```bash
docker compose ps
```

### 4. Inicializar la aplicación (dependencias, clave, almacenamiento y base de datos)

Ejecuta el siguiente bloque en tu terminal:

**En Windows (PowerShell):**
```powershell
docker exec appsquiz_app sh -c "composer install --no-interaction --optimize-autoloader && php artisan key:generate --force && php artisan storage:link && php artisan migrate --force && php artisan optimize:clear && php artisan optimize && chown -R www-data:www-data storage bootstrap/cache"
```

**En Linux / macOS:**
```bash
docker exec appsquiz_app sh -c "composer install --no-interaction --optimize-autoloader && php artisan key:generate --force && php artisan storage:link && php artisan migrate --force && php artisan optimize:clear && php artisan optimize && chown -R www-data:www-data storage bootstrap/cache"
```

*(Opcional — solo si modificas CSS/JS y tienes Node.js 20+ instalado localmente):*
```bash
npm install
npm run build
```

### 5. Abrir la aplicación en el navegador

Ingresa a:
- 👉 **[http://localhost:8080](http://localhost:8080)**

---

## 🔐 Acceso Inicial (Super Administrador)

Las migraciones crean automáticamente el usuario **Super Administrador** para empezar a configurar instituciones, cursos y exámenes:

| Campo | Valor |
| :--- | :--- |
| **Nombre** | Roger Fabian Ortega |
| **Correo** | `rogercortega@gmail.com` |
| **Usuario** | `roger.ortega` |
| **Contraseña** | `12345678` |
| **Rol** | Super Administrador |

> ⚠️ **Recomendación de seguridad:** Cambia esta contraseña desde **Perfil** antes de publicar el sistema en un servidor de producción.

---

## 🛠️ Comandos Útiles de Mantenimiento

### Actualizar el proyecto con los últimos cambios desde GitHub
```bash
git pull origin main
docker exec appsquiz_app sh -c "php artisan migrate --force && php artisan optimize:clear && php artisan optimize && chown -R www-data:www-data storage bootstrap/cache"
docker compose restart app
```

### Vaciar la base de datos y empezar desde cero (solo pruebas)
```bash
docker exec -it appsquiz_app php artisan migrate:fresh --force
```
*(Recrea todas las tablas limpias y vuelve a crear automáticamente al Super Administrador).*

### Limpiar archivos subidos de prueba (opcional)
```bash
docker exec -it appsquiz_app sh -c "rm -rf storage/app/public/institutions/*"
```

### Detener los contenedores
```bash
docker compose down
```

### Solución rápida si aparece Error 500 tras clonar en un PC nuevo
```bash
docker exec appsquiz_app sh -c "php artisan key:generate --force && php artisan migrate --force && php artisan optimize:clear && php artisan optimize && chown -R www-data:www-data storage bootstrap/cache"
docker compose restart app
```
