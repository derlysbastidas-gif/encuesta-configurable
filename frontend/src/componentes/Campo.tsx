import { useId, type ReactNode } from 'react'

interface PropsControl {
  id: string
  'aria-invalid': boolean
  'aria-describedby': string | undefined
}

interface Props {
  etiqueta: string
  error?: string
  children: (control: PropsControl) => ReactNode
}

/** Une la etiqueta, el control y su mensaje de error para que sean accesibles. */
export default function Campo({ etiqueta, error, children }: Props) {
  const id = useId()
  const idError = `${id}-error`

  return (
    <div className="campo">
      <label htmlFor={id}>{etiqueta}</label>
      {children({
        id,
        'aria-invalid': error !== undefined,
        'aria-describedby': error ? idError : undefined,
      })}
      {error && (
        <span className="error-campo" id={idError}>
          {error}
        </span>
      )}
    </div>
  )
}
