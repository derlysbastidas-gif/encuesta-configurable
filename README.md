# Encuesta configurable

Encuesta para personas que quieren abrir un negocio. El administrador gestiona las preguntas; el participante responde y recibe una sugerencia por cada respuesta.

- **Backend:** Laravel 12 (API) en `backend/`
- **Frontend:** React + Vite + TypeScript en `frontend/`
- **Base de datos:** MariaDB 11.4
- **Desarrollo:** Docker Compose levanta la base y la API; el frontend corre en tu equipo.

## Requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) en marcha. No hace falta instalar PHP ni Composer.
- [Node.js](https://nodejs.org/) 20.19, 22.12 o posterior.
- Windows PowerShell para `preparar.ps1`. Los comandos de Docker funcionan en cualquier terminal.

## Cómo levantar el proyecto

```powershell
powershell -ExecutionPolicy Bypass -File .\preparar.ps1
```

El script crea `backend/.env` a partir de `backend/.env.example` si no existe, levanta la base y la API, instala dependencias, aplica las migraciones, carga los datos iniciales y arranca el frontend. Se puede ejecutar varias veces sin perder datos. Pulsa `Ctrl+C` para detener el frontend.

| Qué | Dirección |
|---|---|
| Encuesta | http://localhost:5173/encuesta |
| Administración | http://localhost:5173/admin |
| API (estado) | http://localhost:8000/up |

Para comprobar que la base y la API están bien:

```powershell
docker compose ps
```

`db` y `api` deben aparecer como `healthy`. Para detenerlas: `docker compose down` (los datos se conservan).

## Usuario de demostración

| Correo | Contraseña |
|---|---|
| `admin@example.com` | `demo-encuesta-2026` |

Solo para uso local. Se define en `backend/.env` con `ADMIN_EMAIL`, `ADMIN_PASSWORD` y `ADMIN_NOMBRE`. Hay un único administrador: cada vez que se ejecuta `preparar.ps1` (o `php artisan db:seed`) se actualiza con esos valores.

## Pruebas

Las pruebas son del backend y se ejecutan dentro del contenedor `api`, con la base y la API levantadas.

```powershell
# SQLite en memoria (el mismo motor que usa el CI)
docker compose exec api php artisan test

# MariaDB, en la base separada encuesta_test
docker compose exec api vendor/bin/phpunit -c phpunit.mariadb.xml
```

Las pruebas nunca usan la base de desarrollo `encuesta`.

Para el frontend:

```powershell
cd frontend
npm run lint
npm run build
```

## Rutas

### Frontend

| Ruta | Para quién |
|---|---|
| `/encuesta` | Participantes. `/` lleva aquí. |
| `/admin` | Administrador, con inicio de sesión. |

### API (`http://localhost:8000/api`)

| Método y ruta | Acceso | Función |
|---|---|---|
| `GET /preguntas` | Público | Preguntas activas con sus opciones y sugerencias |
| `POST /envios` | Público | Registra un envío. Cuerpo: `{"respuestas": [{"pregunta_id": 1, "opcion_id": 2}]}` |
| `POST /login` | Público, máximo 10 intentos por minuto | Inicia sesión. Cuerpo: `{"email": "...", "password": "..."}` |
| `POST /logout` | Administrador | Cierra la sesión |
| `GET /usuario` | Administrador | Datos del administrador conectado |
| `GET /admin/preguntas` | Administrador | Todas las preguntas, activas e inactivas |
| `POST /admin/preguntas` | Administrador | Crea una pregunta con sus opciones |
| `PUT /admin/preguntas/{id}` | Administrador | Edita una pregunta y sus opciones |
| `PATCH /admin/preguntas/{id}/estado` | Administrador | Activa o desactiva. Cuerpo: `{"activa": false}` |

La sesión usa cookies de Laravel Sanctum y solo se acepta desde el frontend (`SANCTUM_STATEFUL_DOMAINS`). Sin sesión, las rutas de administrador responden `401`; los datos no válidos, `422` con el error de cada campo.

## Integración continua

`.github/workflows/ci.yml` ejecuta estos trabajos:

| Trabajo | Cuándo | Qué hace |
|---|---|---|
| Backend (pruebas) | Push y pull request a `main` | Pruebas del backend con SQLite |
| Frontend (lint y build) | Push y pull request a `main` | Revisión y compilación del frontend |
| Imagen del backend | Solo push a `main`, si pasan las pruebas del backend | Construye la imagen de la API, la etiqueta con el SHA del commit y la sube como artefacto (se conserva 7 días) |

### Ejecutar la imagen del CI

La imagen contiene solo la API (no el frontend) y **no incluye ningún archivo `.env`**: la configuración se le pasa con variables al ejecutarla.

1. Descarga el artefacto `encuesta-api-<sha>` desde la ejecución del workflow en GitHub (pestaña *Actions*) y descomprime el `.zip`. Dentro está `encuesta-api-<sha>.tar.gz`.

2. Carga la imagen:

   ```powershell
   $sha = "<sha del commit>"
   docker load -i "encuesta-api-$sha.tar.gz"
   ```

3. Genera una clave para la aplicación:

   ```powershell
   docker run --rm "encuesta-api:$sha" php artisan key:generate --show
   ```

4. Crea un archivo `produccion.env`, fuera del repositorio, con al menos estas variables:

   ```dotenv
   APP_KEY=base64:...la clave del paso anterior...
   APP_URL=http://localhost:8001
   DB_CONNECTION=mariadb
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=encuesta_imagen
   DB_USERNAME=encuesta
   DB_PASSWORD=encuesta
   ADMIN_EMAIL=admin@example.com
   ADMIN_PASSWORD=una-clave-segura
   ```

   Si no se indican, `APP_ENV` vale `production` y `APP_DEBUG` vale `false`, así que los errores no muestran detalles internos.

5. Prepara la base y ejecuta la API. Este ejemplo usa el MariaDB de `docker compose`, con una base aparte para no tocar la de desarrollo:

   ```powershell
   docker compose exec db mariadb -uroot -pencuesta-root -e "CREATE DATABASE encuesta_imagen; GRANT ALL ON encuesta_imagen.* TO 'encuesta'@'%';"

   docker run --rm --network encuesta_default --env-file produccion.env "encuesta-api:$sha" php artisan migrate --seed --force

   docker run -d --name encuesta-api-imagen --network encuesta_default --env-file produccion.env -p 127.0.0.1:8001:8000 "encuesta-api:$sha"
   ```

   La API queda en http://localhost:8001/up. Para detenerla: `docker rm -f encuesta-api-imagen`.

> La imagen arranca con `php artisan serve`, el servidor de desarrollo de Laravel. Sirve para probar la imagen, no para publicarla en internet.

## Problemas frecuentes

- **`failed to connect to the docker API`**: Docker Desktop no está en marcha. Ábrelo y espera a que termine de iniciar.
- **El puerto 5173 está en uso**: el frontend ya está abierto en otra terminal; `preparar.ps1` lo detecta y termina sin error.
- **No puedo entrar en `/admin`**: revisa `ADMIN_EMAIL` y `ADMIN_PASSWORD` en `backend/.env` y vuelve a ejecutar `preparar.ps1`. Tras 10 intentos fallidos hay que esperar un minuto.
- **La página dice que caducó (`419`)**: recárgala.
