import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react'
import {
  enviarRespuestas,
  ErrorApi,
  listarPreguntasActivas,
  mensajeDe,
  type Errores,
} from '../api.ts'
import PreguntaEncuesta from '../componentes/PreguntaEncuesta.tsx'
import type { PreguntaActiva } from '../tipos.ts'

/** Id de la opción elegida por cada id de pregunta. */
type Elegidas = Record<number, number>

const CLAVE_PREGUNTA = 'preguntas.'

/** Conserva solo las respuestas que siguen existiendo en la encuesta. */
function respuestasVigentes(elegidas: Elegidas, preguntas: PreguntaActiva[]): Elegidas {
  return Object.fromEntries(
    preguntas
      .filter((p) => p.opciones.some((opcion) => opcion.id === elegidas[p.id]))
      .map((p) => [p.id, elegidas[p.id]]),
  )
}

export default function Encuesta() {
  const [preguntas, setPreguntas] = useState<PreguntaActiva[] | null>(null)
  const [elegidas, setElegidas] = useState<Elegidas>({})
  const [errores, setErrores] = useState<Errores>({})
  const [aviso, setAviso] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [enviada, setEnviada] = useState(false)
  const formulario = useRef<HTMLFormElement>(null)
  const tituloFinal = useRef<HTMLHeadingElement>(null)

  const cargar = useCallback(() => {
    listarPreguntasActivas()
      .then(setPreguntas)
      .catch((error) => setAviso(mensajeDe(error)))
  }, [])

  useEffect(cargar, [cargar])

  // Tras un rechazo, lleva a la primera pregunta con error.
  useEffect(() => {
    const primera = formulario.current?.querySelector('.tarjeta-error')
    primera?.querySelector('input')?.focus({ preventScroll: true })
    primera?.scrollIntoView()
  }, [errores])

  useEffect(() => {
    if (enviada) {
      window.scrollTo(0, 0)
      tituloFinal.current?.focus()
    }
  }, [enviada])

  function elegir(preguntaId: number, opcionId: number | undefined) {
    setElegidas((actuales) => {
      const { [preguntaId]: _anterior, ...resto } = actuales
      return opcionId === undefined ? resto : { ...resto, [preguntaId]: opcionId }
    })
  }

  async function tratarRechazo(error: ErrorApi, actuales: PreguntaActiva[]) {
    // Si el error es de una pregunta respondida o desconocida, el administrador cambió la encuesta.
    const cambio = Object.keys(error.errores)
      .filter((clave) => clave.startsWith(CLAVE_PREGUNTA))
      .map((clave) => Number(clave.slice(CLAVE_PREGUNTA.length)))
      .some((id) => elegidas[id] !== undefined || !actuales.some((p) => p.id === id))

    if (cambio) {
      const nuevas = await listarPreguntasActivas()
      setPreguntas(nuevas)
      setElegidas(respuestasVigentes(elegidas, nuevas))
      setAviso('La encuesta cambió mientras respondías. Revisa tus respuestas y vuelve a enviarla.')
    } else {
      setAviso(
        error.errores.respuestas?.[0] ??
          'No se envió: falta responder las preguntas obligatorias señaladas.',
      )
    }
    setErrores(error.errores)
  }

  async function enviar(evento: FormEvent) {
    evento.preventDefault()
    if (!preguntas) return
    setEnviando(true)
    setAviso('')

    try {
      await enviarRespuestas(
        Object.entries(elegidas).map(([preguntaId, opcionId]) => ({
          pregunta_id: Number(preguntaId),
          opcion_id: opcionId,
        })),
      )
      setEnviada(true)
    } catch (error) {
      try {
        if (!(error instanceof ErrorApi) || error.estado !== 422) throw error
        await tratarRechazo(error, preguntas)
      } catch (otro) {
        setErrores({})
        setAviso(mensajeDe(otro))
      }
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="pagina">
      <main className="contenido">
        {enviada && preguntas ? (
          <>
            <h1 ref={tituloFinal} tabIndex={-1}>
              ¡Gracias por responder!
            </h1>
            <p className="aviso aviso-exito">Tus respuestas se enviaron correctamente.</p>
            <h2>Tus sugerencias</h2>
            <ul className="lista">
              {preguntas.map((pregunta) => {
                const opcion = pregunta.opciones.find((o) => o.id === elegidas[pregunta.id])
                return (
                  opcion && (
                    <li className="tarjeta" key={pregunta.id}>
                      <h3>{pregunta.texto}</h3>
                      <p>{opcion.texto}</p>
                      <p className="sugerencia">{opcion.sugerencia}</p>
                    </li>
                  )
                )
              })}
            </ul>
          </>
        ) : (
          <>
            <header>
              <h1>¿Listo para abrir tu negocio?</h1>
              <p className="texto-suave">
                Responde las preguntas y recibe una sugerencia por cada respuesta.
              </p>
            </header>

            {!preguntas && !aviso && <p>Cargando preguntas…</p>}

            {!preguntas && aviso && (
              <>
                <p className="aviso aviso-error" role="alert">
                  {aviso}
                </p>
                <div>
                  <button
                    type="button"
                    className="boton"
                    onClick={() => {
                      setAviso('')
                      cargar()
                    }}
                  >
                    Reintentar
                  </button>
                </div>
              </>
            )}

            {preguntas?.length === 0 && (
              <p className="tarjeta">La encuesta no tiene preguntas en este momento.</p>
            )}

            {preguntas && preguntas.length > 0 && (
              <form className="contenido-formulario" ref={formulario} onSubmit={enviar} noValidate>
                {preguntas.map((pregunta) => (
                  <PreguntaEncuesta
                    key={pregunta.id}
                    pregunta={pregunta}
                    opcionElegida={elegidas[pregunta.id]}
                    error={
                      elegidas[pregunta.id] === undefined
                        ? errores[`${CLAVE_PREGUNTA}${pregunta.id}`]?.[0]
                        : undefined
                    }
                    alElegir={(opcionId) => elegir(pregunta.id, opcionId)}
                  />
                ))}

                {aviso && (
                  <p className="aviso aviso-error" role="alert">
                    {aviso}
                  </p>
                )}

                <div>
                  <button className="boton" disabled={enviando}>
                    {enviando ? 'Enviando…' : 'Enviar respuestas'}
                  </button>
                </div>
              </form>
            )}
          </>
        )}
      </main>
    </div>
  )
}
