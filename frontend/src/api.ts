import type {
  DatosPregunta,
  Pregunta,
  PreguntaActiva,
  RespuestaElegida,
  Usuario,
} from './tipos.ts'

/** Error por campo, con las claves de Laravel: "texto", "opciones.0.texto", "preguntas.3"... */
export type Errores = Record<string, string[]>

export class ErrorApi extends Error {
  estado: number
  errores: Errores

  constructor(estado: number, mensaje: string, errores: Errores = {}) {
    super(mensaje)
    this.estado = estado
    this.errores = errores
  }
}

export function mensajeDe(error: unknown): string {
  return error instanceof ErrorApi ? error.message : 'Ocurrió un error inesperado.'
}

const SIN_CONEXION = 'No se pudo conectar con el servidor. Inténtalo de nuevo.'

const MENSAJES: Record<number, string> = {
  401: 'Tu sesión terminó. Vuelve a entrar.',
  404: 'No se encontró lo que buscabas. Recarga la página.',
  419: 'La página caducó. Recárgala e inténtalo de nuevo.',
  422: 'Revisa los campos marcados.',
  429: 'Demasiados intentos. Espera un minuto y vuelve a probar.',
}

function leerTokenCsrf(): string | null {
  const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : null
}

async function solicitar(ruta: string, opciones?: RequestInit): Promise<Response> {
  try {
    return await fetch(ruta, opciones)
  } catch {
    throw new ErrorApi(0, SIN_CONEXION)
  }
}

async function pedir<T>(metodo: string, ruta: string, datos?: unknown): Promise<T> {
  const enviar = () => {
    const cabeceras: Record<string, string> = { Accept: 'application/json' }
    const token = leerTokenCsrf()
    if (token) cabeceras['X-XSRF-TOKEN'] = token
    if (datos !== undefined) cabeceras['Content-Type'] = 'application/json'

    return solicitar(`/api${ruta}`, {
      method: metodo,
      headers: cabeceras,
      body: datos === undefined ? undefined : JSON.stringify(datos),
    })
  }

  if (metodo !== 'GET' && !leerTokenCsrf()) await solicitar('/sanctum/csrf-cookie')

  let respuesta = await enviar()
  if (respuesta.status === 419) {
    // El token caducó: se pide otro y se reintenta una vez.
    await solicitar('/sanctum/csrf-cookie')
    respuesta = await enviar()
  }

  if (!respuesta.ok) {
    const cuerpo = await respuesta.json().catch(() => null)
    throw new ErrorApi(
      respuesta.status,
      MENSAJES[respuesta.status] ?? 'El servidor no pudo completar la operación. Inténtalo de nuevo.',
      cuerpo?.errors,
    )
  }

  return respuesta.status === 204 ? (undefined as T) : respuesta.json()
}

export const listarPreguntasActivas = () => pedir<PreguntaActiva[]>('GET', '/preguntas')

export const enviarRespuestas = (respuestas: RespuestaElegida[]) =>
  pedir<{ id: number }>('POST', '/envios', { respuestas })

export const obtenerUsuario = () => pedir<Usuario>('GET', '/usuario')

export const iniciarSesion = (email: string, password: string) =>
  pedir<Usuario>('POST', '/login', { email, password })

export const cerrarSesion = () => pedir<void>('POST', '/logout')

export const listarPreguntas = () => pedir<Pregunta[]>('GET', '/admin/preguntas')

export const guardarPregunta = (datos: DatosPregunta, id?: number) =>
  id === undefined
    ? pedir<Pregunta>('POST', '/admin/preguntas', datos)
    : pedir<Pregunta>('PUT', `/admin/preguntas/${id}`, datos)

export const cambiarEstado = (id: number, activa: boolean) =>
  pedir<Pregunta>('PATCH', `/admin/preguntas/${id}/estado`, { activa })
