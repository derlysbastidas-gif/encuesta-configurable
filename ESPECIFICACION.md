# Especificación: Encuesta configurable

## 1. Aplicación
Encuesta configurable para personas que quieren abrir un negocio. Una sola
encuesta. El administrador gestiona las preguntas; el participante responde
y recibe una sugerencia por cada respuesta seleccionada.

## 2. Tecnologías
Laravel 12 (API) · React + Vite + TypeScript · MariaDB 11.4 · Docker Compose para desarrollo.

## 3. Estructura
Carpetas backend/ y frontend/. docker-compose.yml con la base y la API.
Script preparar.ps1 que levante todo.

## 4. Funciones
/admin: iniciar sesión; crear, editar, activar/desactivar preguntas; marcar
obligatorias. Solo el administrador modifica preguntas.
/encuesta: muestra las preguntas activas, señala las obligatorias, y ante cada
respuesta seleccionada muestra una sugerencia para quien quiere abrir un negocio.
Sin responder una obligatoria, el envío se rechaza.

## 5. Datos
preguntas(id, texto, activa, obligatoria)
opciones(id, pregunta, texto, sugerencia, orden)
envios(id, fecha de envío)
respuestas(envío, pregunta, texto de la pregunta al responder, valor)
Cada envío se guarda en una transacción. Desactivar una pregunta conserva el historial.

## 6. Diseño
CSS propio en estilos.css con variables de color, tipografía y espaciado.
Adaptable a celular. Accesible (contraste, etiquetas).

## 7. Calidad
Validación en el servidor. Pruebas automáticas. README para levantar el proyecto.

## 8. Forma de trabajo
Propón un plan por etapas y espera mi aprobación antes de crear archivos.
Cambios pequeños.