import { useEffect, useRef, useState, type FormEvent } from 'react'
import { ErrorApi, guardarPregunta, mensajeDe, type Errores } from '../api.ts'
import type { Pregunta } from '../tipos.ts'
import Campo from './Campo.tsx'

const MINIMO_OPCIONES = 2
const MAXIMO_TEXTO = 500

interface OpcionEditable {
  clave: number
  id?: number
  texto: string
  sugerencia: string
}

interface Props {
  /** Sin pregunta, el formulario crea una nueva. */
  pregunta?: Pregunta
  alGuardar: (pregunta: Pregunta) => void
  alCancelar: () => void
  alPerderSesion: () => void
}

let ultimaClave = 0
const opcionVacia = (): OpcionEditable => ({ clave: ++ultimaClave, texto: '', sugerencia: '' })

export default function FormularioPregunta({
  pregunta,
  alGuardar,
  alCancelar,
  alPerderSesion,
}: Props) {
  const [texto, setTexto] = useState(pregunta?.texto ?? '')
  const [activa, setActiva] = useState(pregunta?.activa ?? true)
  const [obligatoria, setObligatoria] = useState(pregunta?.obligatoria ?? false)
  const [opciones, setOpciones] = useState<OpcionEditable[]>(
    () =>
      pregunta?.opciones.map(({ id, texto, sugerencia }) => ({
        ...opcionVacia(),
        id,
        texto,
        sugerencia,
      })) ?? [opcionVacia(), opcionVacia()],
  )
  const [errores, setErrores] = useState<Errores>({})
  const [errorGeneral, setErrorGeneral] = useState('')
  const [enviando, setEnviando] = useState(false)
  const formulario = useRef<HTMLFormElement>(null)
  const titulo = useRef<HTMLHeadingElement>(null)

  useEffect(() => titulo.current?.focus(), [])

  // Tras un rechazo, lleva al primer campo con error.
  useEffect(() => {
    formulario.current?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }, [errores])

  function cambiarOpcion(clave: number, cambios: Partial<OpcionEditable>) {
    setOpciones((actuales) => actuales.map((o) => (o.clave === clave ? { ...o, ...cambios } : o)))
  }

  function quitarOpcion(clave: number) {
    setOpciones((actuales) => actuales.filter((o) => o.clave !== clave))
    // Los errores van por posición y dejarían de corresponder.
    setErrores({})
  }

  async function enviar(evento: FormEvent) {
    evento.preventDefault()
    setEnviando(true)
    setErrorGeneral('')

    try {
      const datos = {
        texto,
        activa,
        obligatoria,
        opciones: opciones.map(({ id, texto, sugerencia }) => ({ id, texto, sugerencia })),
      }
      alGuardar(await guardarPregunta(datos, pregunta?.id))
    } catch (error) {
      if (error instanceof ErrorApi && error.estado === 401) {
        alPerderSesion()
        return
      }
      setErrores(error instanceof ErrorApi ? error.errores : {})
      setErrorGeneral(mensajeDe(error))
      setEnviando(false)
    }
  }

  return (
    <form className="contenido-formulario" ref={formulario} onSubmit={enviar} noValidate>
      <h1 ref={titulo} tabIndex={-1}>
        {pregunta ? 'Editar pregunta' : 'Nueva pregunta'}
      </h1>

      <div className="tarjeta">
        <Campo etiqueta="Texto de la pregunta" error={errores.texto?.[0]}>
          {(control) => (
            <textarea
              {...control}
              rows={2}
              value={texto}
              onChange={(e) => setTexto(e.target.value)}
            />
          )}
        </Campo>
                <p className={texto.length > MAXIMO_TEXTO ? 'contador contador-excedido' : 'contador'}>
          {texto.length}/{MAXIMO_TEXTO} caracteres
        </p>
        <label className="opcion">
          <input
            type="checkbox"
            checked={obligatoria}
            onChange={(e) => setObligatoria(e.target.checked)}
          />
          Obligatoria: no se puede enviar la encuesta sin responderla
        </label>
        <label className="opcion">
          <input type="checkbox" checked={activa} onChange={(e) => setActiva(e.target.checked)} />
          Activa: aparece en la encuesta
        </label>
      </div>

      {errores.opciones && <p className="error-campo">{errores.opciones[0]}</p>}

      {opciones.map((opcion, indice) => (
        <fieldset className="tarjeta" key={opcion.clave}>
          <legend>Opción {indice + 1}</legend>
          <Campo
            etiqueta="Respuesta"
            error={(errores[`opciones.${indice}.texto`] ?? errores[`opciones.${indice}.id`])?.[0]}
          >
            {(control) => (
              <input
                {...control}
                value={opcion.texto}
                onChange={(e) => cambiarOpcion(opcion.clave, { texto: e.target.value })}
              />
            )}
          </Campo>
          <Campo
            etiqueta="Sugerencia que verá quien la elija"
            error={errores[`opciones.${indice}.sugerencia`]?.[0]}
          >
            {(control) => (
              <textarea
                {...control}
                rows={3}
                value={opcion.sugerencia}
                onChange={(e) => cambiarOpcion(opcion.clave, { sugerencia: e.target.value })}
              />
            )}
          </Campo>
          {opciones.length > MINIMO_OPCIONES && (
            <div>
              <button
                type="button"
                className="boton boton-secundario"
                onClick={() => quitarOpcion(opcion.clave)}
              >
                Quitar opción {indice + 1}
              </button>
            </div>
          )}
        </fieldset>
      ))}

      <div>
        <button
          type="button"
          className="boton boton-secundario"
          onClick={() => setOpciones((actuales) => [...actuales, opcionVacia()])}
        >
          Añadir opción
        </button>
      </div>

      {errorGeneral && (
        <p className="aviso aviso-error" role="alert">
          {errorGeneral}
        </p>
      )}

      <div className="fila">
        <button className="boton" disabled={enviando}>
          {enviando ? 'Guardando…' : 'Guardar pregunta'}
        </button>
        <button type="button" className="boton boton-secundario" onClick={alCancelar}>
          Cancelar
        </button>
      </div>
    </form>
  )
}
