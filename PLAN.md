# Plan: Encuesta configurable en 4 etapas

## Context

El repositorio solo contiene `ESPECIFICACION.md` y `README.md`. Hay que construir desde cero una encuesta para personas que quieren abrir un negocio: el administrador gestiona las preguntas y el participante responde y recibe una sugerencia por cada respuesta seleccionada.

Al terminar cada etapa, y entre los bloques A y B de la etapa 2, me detengo para que compruebes el resultado y lo apruebes. Solo haré commits si me lo pides.

**Decisiones tuyas**
- Cada pregunta tiene opciones propias, cada una con su sugerencia. Esto añade a la sección 5 la tabla `opciones(id, pregunta, texto, sugerencia, orden)`.
- No habrá pantalla para consultar los envíos; quedan guardados en la base.
- Las pruebas automáticas son solo del backend y deben pasar con SQLite (el motor del CI) y con MariaDB.

**Decisiones mías (corrígelas si no te convencen)**
- Docker ejecuta MariaDB y la API; React corre en Windows con tu Node. PHP y Composer se usan siempre desde Docker.
- Inicio de sesión con Laravel Sanctum por cookie de sesión. Vite reenvía `/api` y `/sanctum` a Laravel, así que no hace falta CORS ni guardar tokens en el navegador.
- Un único administrador, creado desde variables de `.env`. Sin registro ni recuperación de contraseña.
- Cada pregunta necesita al menos 2 opciones, todas con sugerencia. Las preguntas no se borran, solo se desactivan.
- Un envío sin ninguna respuesta se rechaza, aunque no haya preguntas obligatorias.

## Etapa 1: esqueleto y Docker

**Archivos**
- `ESPECIFICACION.md`: añadir `opciones` a la sección 5
- `.gitignore`, `.gitattributes` (fin de línea LF en los scripts de Linux)
- `docker-compose.yml`: `db` (mariadb:11.4, volumen y healthcheck) y `api` (puerto 8000, espera a que `db` esté sana)
- `docker/db/crear-base-pruebas.sql`: base `encuesta_test`, separada de la de desarrollo
- `backend/`: Laravel 12 generado, más `Dockerfile` (PHP 8.4 con pdo_mysql y pdo_sqlite)
- `backend/.env.example`: conexión a MariaDB y valores de ejemplo del administrador: `ADMIN_NOMBRE="Administrador Demo"`, `ADMIN_EMAIL=admin@example.com`, `ADMIN_PASSWORD=demo-encuesta-2026`
- `frontend/`: plantilla React + TypeScript generada, con el proxy en `vite.config.ts`
- `preparar.ps1`: comprueba Docker y Node, crea `.env` desde `.env.example` si falta, levanta los contenedores, instala dependencias, genera la clave solo si falta, migra y arranca Vite. Se puede ejecutar varias veces sin perder datos.

**Comandos**
```powershell
docker run --rm -v "${PWD}/backend:/app" composer:2 create-project laravel/laravel:^12.0 .
npm create vite@latest frontend -- --template react-ts
docker compose up -d --build
docker compose exec api php artisan install:api   # instala Sanctum
powershell -ExecutionPolicy Bypass -File .\preparar.ps1
```

**Cómo lo compruebas**
1. `docker compose ps`: `db` aparece como `healthy` y `api` como `running`.
2. http://localhost:8000/up responde correctamente.
3. http://localhost:5173 muestra la página inicial de React.
4. Ejecutas `preparar.ps1` por segunda vez y termina sin errores.

## Etapa 2: backend y datos

Los archivos de esta etapa van en `backend/`.

### Bloque A: datos y gestión de preguntas

**Archivos**
- Migraciones: `preguntas`, `opciones`, `envios`, `respuestas`, compatibles con MariaDB y SQLite. `preguntas.texto` es de tipo `text`.
- Modelos: `Pregunta`, `Opcion`, `Envio`, `Respuesta`
- Seeders: administrador desde `.env` y unas preguntas de ejemplo; se pueden repetir sin duplicar datos
- Controladores: `SesionController`, `Admin/PreguntaController`
- Validación: `GuardarPreguntaRequest`, todavía sin el límite de 500 caracteres (se añade con TDD en la etapa 4)
- `routes/api.php`, `bootstrap/app.php`
- `phpunit.xml` (SQLite en memoria, por defecto) y `phpunit.mariadb.xml` (base `encuesta_test`)
- `tests/Feature/PreguntaAdminTest.php`: crear, editar, activar/desactivar y rechazo sin sesión

| Ruta | Acceso | Función |
|---|---|---|
| `POST /api/login` | público, con límite de intentos | Iniciar sesión |
| `POST /api/logout`, `GET /api/usuario` | administrador | Sesión |
| `GET /api/admin/preguntas` | administrador | Todas las preguntas |
| `POST /api/admin/preguntas`, `PUT /api/admin/preguntas/{id}` | administrador | Crear y editar, con opciones, activa y obligatoria |
| `PATCH /api/admin/preguntas/{id}/estado` | administrador | Activar o desactivar |

**Comandos**
```powershell
docker compose exec api php artisan migrate --seed
docker compose exec api php artisan route:list --path=api
docker compose exec api php artisan db:table preguntas
docker compose exec api php artisan test
docker compose exec api php artisan test --configuration=phpunit.mariadb.xml
```

**Cómo lo compruebas**
1. Las pruebas pasan con los dos motores.
2. `db:table preguntas` muestra las columnas esperadas.
3. `curl.exe -i -H "Accept: application/json" http://localhost:8000/api/admin/preguntas` responde 401.

**PAUSA: no empiezo el Bloque B hasta que apruebes el Bloque A.**

### Bloque B: encuesta y envíos

**Archivos**
- `EncuestaController`, `GuardarEnvioRequest`
- `app/Services/RegistrarEnvio.php`: guarda el envío en una transacción
- `routes/api.php`: añadir las dos rutas públicas
- `tests/Feature/EnvioTest.php`: envío válido, falta de obligatoria sin registros parciales y pregunta inactiva

| Ruta | Acceso | Función |
|---|---|---|
| `GET /api/encuesta` | público | Preguntas activas con opciones y sugerencias |
| `POST /api/envios` | público | Registrar un envío |

**Reglas del envío**
- El navegador manda solo `pregunta_id` y `opcion_id`; el servidor obtiene los textos.
- Error 422 si falta una obligatoria activa, la pregunta está inactiva o repetida, o la opción no pertenece a la pregunta.
- `respuestas` guarda una copia del texto de la pregunta y del texto de la opción (`valor`), sin clave foránea a `opciones`. Así, editar o desactivar no altera el historial.

**Comandos**
```powershell
docker compose exec api php artisan test
docker compose exec api php artisan test --configuration=phpunit.mariadb.xml
```

**Cómo lo compruebas**
1. Las pruebas pasan con los dos motores.
2. http://localhost:8000/api/encuesta devuelve las preguntas de ejemplo en JSON.
3. Un envío vacío responde 422:
   `curl.exe -i -X POST -H "Accept: application/json" http://localhost:8000/api/envios`

## Etapa 3: pantallas y diseño

**Archivos (en `frontend/src/`)**
- `main.tsx`, `App.tsx`: rutas `/encuesta` y `/admin`; `/` redirige a `/encuesta`
- `api.ts`, `tipos.ts`: llamadas a la API (cookie y CSRF) y tipos compartidos
- `paginas/Encuesta.tsx`, `paginas/Admin.tsx`
- `componentes/PreguntaEncuesta.tsx`, `FormularioLogin.tsx`, `ListaPreguntas.tsx`, `FormularioPregunta.tsx`
- `estilos.css`: variables de color, tipografía y espaciado; diseño pensado primero para celular
- Se eliminan los estilos y las imágenes de la plantilla

**Comportamiento**
- Encuesta: opciones como botones de radio en `fieldset`/`legend`, «Obligatoria» escrito en texto y no solo con color, sugerencia anunciada con `aria-live`. Si falta una obligatoria, se muestra el error y el foco va a esa pregunta. Tras enviar, hay una confirmación.
- Admin: inicio de sesión, lista con estado, formulario para crear y editar con opciones y sugerencias, y cierre de sesión.

**Comandos**
```powershell
cd frontend
npm install react-router
npm run dev
npm run build
```

**Cómo lo compruebas**
1. En `/admin` entras con las credenciales de `.env`, creas una pregunta obligatoria y la ves en `/encuesta`.
2. Al elegir una opción aparece su sugerencia; al cambiarla, cambia.
3. Enviar sin la obligatoria se rechaza; al completarla, se acepta.
4. Desactivas la pregunta: desaparece de `/encuesta`, y sus respuestas siguen en la tabla `respuestas`.
5. Con F12 a 360 px de ancho no hay desplazamiento horizontal, y todo se puede usar solo con el teclado.
6. Cada campo tiene una etiqueta visible. Calcularé el contraste de los colores de texto de `estilos.css` (mínimo 4.5:1) y te mostraré los valores.

## Etapa 4: pruebas

**Archivos**
- `backend/tests/Feature/`: ampliar `PreguntaAdminTest.php` y `EnvioTest.php`, y añadir `SesionTest.php`
- `backend/app/Http/Requests/GuardarPreguntaRequest.php` y `backend/app/Models/Pregunta.php`: límite de 500 caracteres
- `probar.ps1`: ejecuta solo las pruebas del backend, primero con SQLite y luego con MariaDB, y falla si falla cualquiera de las dos
- `README.md`: requisitos, puesta en marcha, usuario de demostración (`admin@example.com` / `demo-encuesta-2026`, solo para uso local), pruebas y problemas frecuentes

**Ciclo TDD: «el texto de una pregunta no puede superar 500 caracteres»**
1. **Rojo:** escribo solo las pruebas. Con 501 caracteres, crear y editar responden 422 y no guardan cambios; con 500, tildes incluidas, se acepta. Las ejecuto y te muestro que fallan las de 501 porque la API todavía los acepta.
2. **Verde:** añado lo mínimo, `max:500` en `GuardarPreguntaRequest`, y te muestro todas las pruebas en verde.
3. **Refactor:** llevo el límite a una constante en `Pregunta`, la uso en la validación, quito repeticiones en las pruebas y las ejecuto de nuevo: siguen en verde.

**Qué cubren las pruebas**
- Envío válido: guarda el envío y sus respuestas con los textos copiados.
- Falta una obligatoria: 422 y ningún registro en `envios` ni en `respuestas`.
- Pregunta inactiva: no aparece en la encuesta, y responderla da 422 sin guardar nada.
- Fallo a mitad del guardado: la transacción se revierte completa.
- Editar o desactivar una pregunta conserva el historial.
- Inicio y cierre de sesión; sin sesión no se accede a `/api/admin`.

**Comandos**
```powershell
docker compose exec api php artisan test --filter=500
docker compose exec api php artisan test
docker compose exec api php artisan test --configuration=phpunit.mariadb.xml
powershell -ExecutionPolicy Bypass -File .\probar.ps1
```

**Cómo lo compruebas**
1. Ves las tres salidas del ciclo TDD: rojo, verde y verde tras el refactor.
2. `probar.ps1` termina sin fallos con SQLite y con MariaDB.
3. Tus preguntas de desarrollo siguen intactas, porque las pruebas usan SQLite en memoria y `encuesta_test`.
4. Prueba final: clonas el repositorio en otra carpeta, detienes el proyecto original para liberar los puertos, sigues solo el README, entras con el usuario de demostración y completas una encuesta.

El archivo del flujo de CI no está incluido. El proyecto queda listo para que el CI ejecute `php artisan test` con SQLite.

## Verificación

En cada etapa y bloque ejecuto yo primero sus comprobaciones y te muestro los resultados, incluidos los fallos. Las que dependen de tu criterio visual (etapa 3) te las dejo señaladas.
