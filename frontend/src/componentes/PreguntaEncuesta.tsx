import { useId } from 'react'
import type { PreguntaActiva } from '../tipos.ts'

interface Props {
  pregunta: PreguntaActiva
  opcionElegida?: number
  error?: string
  /** Con undefined se quita la respuesta. */
  alElegir: (opcionId: number | undefined) => void
}

export default function PreguntaEncuesta({ pregunta, opcionElegida, error, alElegir }: Props) {
  const idError = useId()
  const elegida = pregunta.opciones.find((opcion) => opcion.id === opcionElegida)

  return (
    <fieldset
      className={error ? 'tarjeta tarjeta-error' : 'tarjeta'}
      aria-describedby={error ? idError : undefined}
    >
      <legend className="titulo-pregunta">
        <span className={pregunta.obligatoria ? 'etiqueta etiqueta-principal' : 'etiqueta'}>
          {pregunta.obligatoria ? 'Obligatoria' : 'Opcional'}
        </span>
        <h2>{pregunta.texto}</h2>
      </legend>

      {error && (
        <p className="error-campo" id={idError}>
          {error}
        </p>
      )}

      {pregunta.opciones.map((opcion) => (
        <label className="opcion" key={opcion.id}>
          <input
            type="radio"
            name={`pregunta-${pregunta.id}`}
            checked={opcion.id === opcionElegida}
            onChange={() => alElegir(opcion.id)}
          />
          {opcion.texto}
        </label>
      ))}

      <div className="zona-sugerencia" role="status">
        {elegida && (
          <p className="sugerencia">
            <strong>Sugerencia</strong>
            {elegida.sugerencia}
          </p>
        )}
      </div>

      {elegida && !pregunta.obligatoria && (
        <div>
          <button
            type="button"
            className="boton boton-secundario"
            aria-label={`Quitar respuesta: ${pregunta.texto}`}
            onClick={() => alElegir(undefined)}
          >
            Quitar respuesta
          </button>
        </div>
      )}
    </fieldset>
  )
}
