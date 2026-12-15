import type { Pregunta } from '../tipos.ts'

interface Props {
  preguntas: Pregunta[]
  /** Pregunta cuyo estado se está guardando. */
  ocupada: number | null
  alEditar: (pregunta: Pregunta) => void
  alCambiarEstado: (pregunta: Pregunta) => void
}

export default function ListaPreguntas({ preguntas, ocupada, alEditar, alCambiarEstado }: Props) {
  if (preguntas.length === 0) {
    return <p className="tarjeta">Todavía no hay preguntas. Crea la primera con «Nueva pregunta».</p>
  }

  return (
    <ul className="lista">
      {preguntas.map((pregunta) => (
        <li className="tarjeta" key={pregunta.id}>
          <div className="fila">
            <span className={pregunta.activa ? 'etiqueta etiqueta-principal' : 'etiqueta'}>
              {pregunta.activa ? 'Activa' : 'Inactiva'}
            </span>
            <span className="etiqueta">{pregunta.obligatoria ? 'Obligatoria' : 'Opcional'}</span>
          </div>

          <h2>{pregunta.texto}</h2>

          <details className="detalle">
            <summary>Ver {pregunta.opciones.length} opciones y sugerencias</summary>
            <dl>
              {pregunta.opciones.map((opcion) => (
                <div key={opcion.id}>
                  <dt>{opcion.texto}</dt>
                  <dd>{opcion.sugerencia}</dd>
                </div>
              ))}
            </dl>
          </details>

          <div className="fila">
            <button
              type="button"
              className="boton boton-secundario"
              aria-label={`Editar: ${pregunta.texto}`}
              onClick={() => alEditar(pregunta)}
            >
              Editar
            </button>
            <button
              type="button"
              className="boton boton-secundario"
              aria-label={`${pregunta.activa ? 'Desactivar' : 'Activar'}: ${pregunta.texto}`}
              disabled={ocupada === pregunta.id}
              onClick={() => alCambiarEstado(pregunta)}
            >
              {pregunta.activa ? 'Desactivar' : 'Activar'}
            </button>
          </div>
        </li>
      ))}
    </ul>
  )
}
