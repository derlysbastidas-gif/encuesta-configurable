import { useState, type FormEvent } from 'react'
import { ErrorApi, iniciarSesion, mensajeDe, type Errores } from '../api.ts'
import type { Usuario } from '../tipos.ts'
import Campo from './Campo.tsx'

interface Props {
  alEntrar: (usuario: Usuario) => void
}

export default function FormularioLogin({ alEntrar }: Props) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [errores, setErrores] = useState<Errores>({})
  const [errorGeneral, setErrorGeneral] = useState('')
  const [enviando, setEnviando] = useState(false)

  async function enviar(evento: FormEvent) {
    evento.preventDefault()
    setEnviando(true)
    setErrores({})
    setErrorGeneral('')

    try {
      alEntrar(await iniciarSesion(email, password))
    } catch (error) {
      if (error instanceof ErrorApi && error.estado === 422) setErrores(error.errores)
      else setErrorGeneral(mensajeDe(error))
      setEnviando(false)
    }
  }

  // El error de credenciales llega en "email", pero afecta a los dos campos: se muestra arriba.
  const aviso = errorGeneral || errores.email?.[0] || errores.password?.[0]

  return (
    <form className="tarjeta" onSubmit={enviar} noValidate>
      {aviso && (
        <p className="aviso aviso-error" role="alert">
          {aviso}
        </p>
      )}
      <Campo etiqueta="Correo">
        {(control) => (
          <input
            {...control}
            aria-invalid={errores.email !== undefined}
            type="email"
            autoComplete="username"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
          />
        )}
      </Campo>
      <Campo etiqueta="Contraseña">
        {(control) => (
          <input
            {...control}
            aria-invalid={errores.password !== undefined}
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
        )}
      </Campo>
      <button className="boton" disabled={enviando}>
        {enviando ? 'Entrando…' : 'Entrar'}
      </button>
    </form>
  )
}
