export interface Usuario {
  nombre: string
  email: string
}

export interface Opcion {
  id: number
  texto: string
  sugerencia: string
}

export interface Pregunta {
  id: number
  texto: string
  activa: boolean
  obligatoria: boolean
  opciones: Opcion[]
}

/** Pregunta tal como la recibe el participante: todas están activas. */
export type PreguntaActiva = Omit<Pregunta, 'activa'>

export interface RespuestaElegida {
  pregunta_id: number
  opcion_id: number
}

/** Lo que se envía al crear o editar. Las opciones nuevas no llevan id. */
export interface DatosPregunta {
  texto: string
  activa: boolean
  obligatoria: boolean
  opciones: { id?: number; texto: string; sugerencia: string }[]
}
