import { useCallback, useEffect, useState } from 'react'
import {
  cambiarEstado,
  cerrarSesion,
  ErrorApi,
  listarPreguntas,
  mensajeDe,
  obtenerUsuario,
} from '../api.ts'
import FormularioLogin from '../componentes/FormularioLogin.tsx'
import FormularioPregunta from '../componentes/FormularioPregunta.tsx'
import ListaPreguntas from '../componentes/ListaPreguntas.tsx'
import type { Pregunta, Usuario } from '../tipos.ts'

interface Mensaje {
  tipo: 'exito' | 'error'
  texto: string
}

const esSesionPerdida = (error: unknown) => error instanceof ErrorApi && error.estado === 401

export default function Admin() {
  // undefined: todavía no se sabe si hay sesión.
  const [usuario, setUsuario] = useState<Usuario | null | undefined>(undefined)
  const [preguntas, setPreguntas] = useState<Pregunta[] | null>(null)
  const [enEdicion, setEnEdicion] = useState<Pregunta | 'nueva' | null>(null)
  const [ocupada, setOcupada] = useState<number | null>(null)
  const [mensaje, setMensaje] = useState<Mensaje | null>(null)

  const salir = useCallback((aviso: Mensaje | null) => {
    setUsuario(null)
    setPreguntas(null)
    setEnEdicion(null)
    setMensaje(aviso)
  }, [])

  const tratarError = useCallback(
    (error: unknown) => {
      const aviso: Mensaje = { tipo: 'error', texto: mensajeDe(error) }
      if (esSesionPerdida(error)) salir(aviso)
      else setMensaje(aviso)
    },
    [salir],
  )

  useEffect(() => {
    obtenerUsuario()
      .then(setUsuario)
      .catch((error) => {
        setUsuario(null)
        if (!esSesionPerdida(error)) setMensaje({ tipo: 'error', texto: mensajeDe(error) })
      })
  }, [])

  useEffect(() => {
    if (usuario) listarPreguntas().then(setPreguntas).catch(tratarError)
  }, [usuario, tratarError])

  function abrirFormulario(pregunta: Pregunta | 'nueva') {
    setMensaje(null)
    setEnEdicion(pregunta)
  }

  function incorporar(guardada: Pregunta) {
    setPreguntas((actuales) => {
      const lista = actuales ?? []
      return lista.some((p) => p.id === guardada.id)
        ? lista.map((p) => (p.id === guardada.id ? guardada : p))
        : [...lista, guardada]
    })
  }

  async function alternarEstado(pregunta: Pregunta) {
    setOcupada(pregunta.id)
    setMensaje(null)
    try {
      const guardada = await cambiarEstado(pregunta.id, !pregunta.activa)
      incorporar(guardada)
      setMensaje({
        tipo: 'exito',
        texto: guardada.activa
          ? 'Pregunta activada: ya aparece en la encuesta.'
          : 'Pregunta desactivada: ya no aparece en la encuesta. Sus respuestas se conservan.',
      })
    } catch (error) {
      tratarError(error)
    } finally {
      setOcupada(null)
    }
  }

  async function terminarSesion() {
    try {
      await cerrarSesion()
      salir({ tipo: 'exito', texto: 'Sesión cerrada.' })
    } catch (error) {
      tratarError(error)
    }
  }

  return (
    <div className="pagina">
      <main className="contenido">
        <div className="mensaje-fijo" role="status">
          {mensaje && <p className={`aviso aviso-${mensaje.tipo}`}>{mensaje.texto}</p>}
        </div>

        {usuario === undefined && <p>Cargando…</p>}

        {usuario === null && (
          <>
            <h1>Administrar la encuesta</h1>
            <FormularioLogin
              alEntrar={(entrante) => {
                setMensaje(null)
                setUsuario(entrante)
              }}
            />
          </>
        )}

        {usuario && enEdicion && (
          <FormularioPregunta
            pregunta={enEdicion === 'nueva' ? undefined : enEdicion}
            alGuardar={(guardada) => {
              incorporar(guardada)
              setEnEdicion(null)
              setMensaje({ tipo: 'exito', texto: 'Pregunta guardada.' })
              window.scrollTo(0, 0)
            }}
            alCancelar={() => setEnEdicion(null)}
            alPerderSesion={() =>
              salir({ tipo: 'error', texto: 'Tu sesión terminó. Vuelve a entrar.' })
            }
          />
        )}

        {usuario && !enEdicion && (
          <>
            <header className="fila fila-separada">
              <div>
                <h1>Preguntas de la encuesta</h1>
                <p className="texto-suave">{usuario.nombre}</p>
              </div>
              <div className="fila">
                <button type="button" className="boton" onClick={() => abrirFormulario('nueva')}>
                  Nueva pregunta
                </button>
                <button type="button" className="boton boton-secundario" onClick={terminarSesion}>
                  Cerrar sesión
                </button>
              </div>
            </header>

            {preguntas ? (
              <ListaPreguntas
                preguntas={preguntas}
                ocupada={ocupada}
                alEditar={abrirFormulario}
                alCambiarEstado={alternarEstado}
              />
            ) : (
              !mensaje && <p>Cargando preguntas…</p>
            )}
          </>
        )}
      </main>
    </div>
  )
}
