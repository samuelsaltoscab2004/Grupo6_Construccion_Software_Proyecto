import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Boton } from '../componentes/Boton.jsx';
import { Campo, CampoClave } from '../componentes/Campo.jsx';
import { Icono } from '../componentes/Icono.jsx';
import { usarAutenticacion } from '../contextos/AutenticacionContexto.jsx';
import { usarAvisos } from '../contextos/AvisosContexto.jsx';
import { usarTema } from '../contextos/TemaContexto.jsx';
import { api } from '../servicios/api.js';
import { fechaCorta } from '../utilidades/formato.js';
import { MODOS, PALETAS, muestra } from '../utilidades/temas.js';
import { usarCarga } from '../utilidades/usarCarga.js';
import { usarPreguntasSeguridad } from '../utilidades/usarPreguntasSeguridad.js';

/** Ajustes: apariencia (12 paletas x claro/oscuro), plan, cuenta y seguridad. */
export default function Ajustes() {
  const { usuario, salir } = usarAutenticacion();
  const { paleta, modo, modoEfectivo, cambiar } = usarTema();
  const { datos: plan } = usarCarga(() => api.get('/suscripcion'), []);

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">Personaliza tu espacio</p>
          <h1>Ajustes</h1>
        </div>
      </header>

      <section className="tarjeta" aria-labelledby="titulo-apariencia">
        <div className="tarjeta__cabecera">
          <h3 id="titulo-apariencia">Apariencia</h3>
          <span className="chip chip--dorado">{PALETAS.length} paletas · {PALETAS.length * 2} combinaciones</span>
        </div>

        <span className="etiqueta">Modo</span>
        <div className="segmentos segmentos--ancho" role="radiogroup" aria-label="Modo de color">
          {MODOS.map((m) => (
            <button
              key={m.id} type="button" role="radio" aria-checked={modo === m.id}
              className={modo === m.id ? 'segmentos--activo' : ''}
              onClick={() => cambiar({ modo: m.id })}
            >{m.nombre}</button>
          ))}
        </div>
        {modo === 'sistema' && (
          <p className="texto-suave texto-pequeno">Sigue el modo de tu dispositivo. Ahora mismo: {modoEfectivo}.</p>
        )}

        <span className="etiqueta paletas__titulo">Paleta de colores</span>
        <div className="paletas" role="radiogroup" aria-label="Paleta de colores">
          {PALETAS.map((p) => {
            const c = muestra(p, modoEfectivo);
            const activa = paleta === p.id;
            return (
              <button
                key={p.id} type="button" role="radio" aria-checked={activa}
                className={`paleta ${activa ? 'paleta--activa' : ''}`}
                onClick={() => cambiar({ paleta: p.id })}
              >
                <span className="paleta__vista" style={{ background: c.fondo }} aria-hidden="true">
                  <span className="paleta__lateral" style={{ background: c.lateral }} />
                  <span className="paleta__tarjeta" style={{ background: c.superficie }}>
                    <span className="paleta__barra" style={{ background: c.boton }} />
                    <span className="paleta__linea" style={{ background: c.acento }} />
                  </span>
                </span>
                <span className="paleta__texto">
                  <strong>{p.nombre}</strong>
                  <small>{p.descripcion}</small>
                </span>
                {activa && <span className="paleta__marca"><Icono nombre="check" tamano={16} /></span>}
              </button>
            );
          })}
        </div>
        <p className="texto-suave texto-pequeno nota">Tu elección se guarda en tu cuenta y te acompaña en cualquier dispositivo.</p>
      </section>

      <div className="cuadricula-2">
        <section className="tarjeta">
          <h3>Tu plan</h3>
          {plan && (
            <>
              <p className="plan__precio num">{plan.nombre}</p>
              <p className="texto-suave texto-pequeno">
                {plan.max_secciones === null ? 'Secciones de gasto ilimitadas.' : `Hasta ${plan.max_secciones} secciones de gasto por mes.`}
                {plan.vence_el ? ` Vigente hasta el ${fechaCorta(plan.vence_el)}.` : ''}
              </p>
            </>
          )}
          <Link to="/planes" className="boton boton--secundario ajustes__boton"><Icono nombre="corona" tamano={18} /> Ver planes</Link>
        </section>

        <section className="tarjeta">
          <h3>Cuenta</h3>
          <p><strong>{usuario.nombre}</strong></p>
          <p className="texto-suave texto-pequeno">{usuario.correo}</p>
          <button className="boton boton--secundario ajustes__boton" onClick={salir}><Icono nombre="salir" tamano={18} /> Cerrar sesión</button>
        </section>
      </div>

      <SeccionSeguridad />
    </>
  );
}

/** Pregunta de seguridad: permite recuperar la contraseña si se olvida. */
function SeccionSeguridad() {
  const { usuario, actualizarUsuario } = usarAutenticacion();
  const { avisar } = usarAvisos();
  const preguntas = usarPreguntasSeguridad();
  const [abierto, setAbierto] = useState(false);
  const [datos, setDatos] = useState({ pregunta_seguridad: '', respuesta_seguridad: '', contrasena: '' });
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');
  const [enviando, setEnviando] = useState(false);

  const cambiar = (campo) => (e) => setDatos((d) => ({ ...d, [campo]: e.target.value }));
  const cerrar = () => {
    setAbierto(false);
    setDatos({ pregunta_seguridad: '', respuesta_seguridad: '', contrasena: '' });
    setErrores({});
    setErrorGeneral('');
  };

  const guardar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      const r = await api.put('/autenticacion/pregunta-seguridad', datos);
      actualizarUsuario(r);
      avisar('Pregunta de seguridad guardada.');
      cerrar();
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
    } finally {
      setEnviando(false);
    }
  };

  return (
    <section className="tarjeta" aria-labelledby="titulo-seguridad">
      <div className="tarjeta__cabecera">
        <h3 id="titulo-seguridad">Seguridad</h3>
        {usuario.tiene_pregunta_seguridad
          ? <span className="chip chip--exito"><Icono nombre="check" tamano={14} /> Configurada</span>
          : <span className="chip chip--aviso">Sin configurar</span>}
      </div>

      {!usuario.tiene_pregunta_seguridad && !abierto && (
        <div className="alerta alerta--aviso" role="status">
          <Icono nombre="alerta" />
          Aún no tienes pregunta de seguridad. Sin ella no podrás recuperar tu contraseña si la olvidas.
        </div>
      )}
      {usuario.pregunta_seguridad && !abierto && (
        <p className="texto-suave texto-pequeno">Tu pregunta: <strong>{usuario.pregunta_seguridad}</strong></p>
      )}

      {!abierto ? (
        <button className="boton boton--secundario ajustes__boton" onClick={() => setAbierto(true)}>
          <Icono nombre="editar" tamano={18} /> {usuario.tiene_pregunta_seguridad ? 'Cambiar pregunta de seguridad' : 'Configurar pregunta de seguridad'}
        </button>
      ) : (
        <form className="formulario" onSubmit={guardar} noValidate>
          {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}
          <Campo
            tipo="select" etiqueta="Pregunta de seguridad" opciones={preguntas} placeholder="Elige una pregunta"
            value={datos.pregunta_seguridad} onChange={cambiar('pregunta_seguridad')} error={errores.pregunta_seguridad}
          />
          <Campo
            etiqueta="Respuesta" value={datos.respuesta_seguridad} onChange={cambiar('respuesta_seguridad')}
            error={errores.respuesta_seguridad} ayuda="No distingue mayúsculas ni tildes." autoComplete="off"
          />
          <CampoClave
            etiqueta="Tu contraseña actual" value={datos.contrasena} onChange={cambiar('contrasena')}
            error={errores.contrasena} ayuda="Para confirmar que eres tú." autoComplete="current-password"
          />
          <div className="formulario__acciones">
            <Boton type="button" variante="secundario" onClick={cerrar}>Cancelar</Boton>
            <Boton type="submit" cargando={enviando}>Guardar</Boton>
          </div>
        </form>
      )}
    </section>
  );
}
