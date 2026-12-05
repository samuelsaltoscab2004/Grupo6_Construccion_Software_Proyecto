import { useState } from 'react';
import { Navigate } from 'react-router-dom';
import { Boton } from '../componentes/Boton.jsx';
import { Campo, CampoClave } from '../componentes/Campo.jsx';
import { Icono, Marca } from '../componentes/Icono.jsx';
import { usarAutenticacion } from '../contextos/AutenticacionContexto.jsx';
import { api } from '../servicios/api.js';
import { usarPreguntasSeguridad } from '../utilidades/usarPreguntasSeguridad.js';

const TEXTOS = {
  ingreso: { titulo: 'Bienvenido de nuevo', sub: 'Ingresa para ver el resumen de tu mes.', boton: 'Ingresar' },
  registro: { titulo: 'Crea tu cuenta', sub: 'Empieza gratis, sin tarjeta.', boton: 'Crear cuenta' },
  recuperar: { titulo: 'Recupera tu contraseña', sub: 'Responde tu pregunta de seguridad y elige una nueva contraseña.', boton: 'Continuar' },
};

const VACIO = { nombre: '', correo: '', contrasena: '', pregunta_seguridad: '', respuesta_seguridad: '', nueva_contrasena: '' };

/** Pantalla de inicio de sesión, registro y recuperación de contraseña. */
export default function Ingreso() {
  const { usuario, ingresar, registrar, recuperar } = usarAutenticacion();
  const preguntas = usarPreguntasSeguridad();
  const [modo, setModo] = useState('ingreso'); // ingreso | registro | recuperar
  const [datos, setDatos] = useState(VACIO);
  const [preguntaRecuperacion, setPreguntaRecuperacion] = useState(''); // paso 2 de recuperar
  const [enviando, setEnviando] = useState(false);
  const [errores, setErrores] = useState({});
  const [errorGeneral, setErrorGeneral] = useState('');

  if (usuario) return <Navigate to="/" replace />;

  const cambiar = (campo) => (e) => setDatos((d) => ({ ...d, [campo]: e.target.value }));

  const enviar = async (e) => {
    e.preventDefault();
    setEnviando(true);
    setErrores({});
    setErrorGeneral('');
    try {
      if (modo === 'registro') {
        await registrar({
          nombre: datos.nombre, correo: datos.correo, contrasena: datos.contrasena,
          pregunta_seguridad: datos.pregunta_seguridad, respuesta_seguridad: datos.respuesta_seguridad,
        });
      } else if (modo === 'ingreso') {
        await ingresar(datos.correo, datos.contrasena);
      } else if (!preguntaRecuperacion) {
        // Paso 1: buscar la pregunta del correo.
        const r = await api.post('/autenticacion/recuperacion/pregunta', { correo: datos.correo });
        setPreguntaRecuperacion(r.pregunta_seguridad);
        setEnviando(false);
      } else {
        // Paso 2: responder y cambiar la contraseña (inicia sesión al terminar).
        await recuperar({ correo: datos.correo, respuesta_seguridad: datos.respuesta_seguridad, nueva_contrasena: datos.nueva_contrasena });
      }
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  const irA = (nuevoModo) => {
    setModo(nuevoModo);
    setPreguntaRecuperacion('');
    setDatos((d) => ({ ...VACIO, correo: d.correo }));
    setErrores({});
    setErrorGeneral('');
  };

  const texto = TEXTOS[modo];
  const botonPrincipal = modo === 'recuperar' && preguntaRecuperacion ? 'Cambiar contraseña' : texto.boton;

  return (
    <div className="ingreso">
      <section className="ingreso__portada" aria-hidden="true">
        <div className="ingreso__portada-contenido">
          <Marca tamano={44} />
          <h1>Tu dinero, con claridad.</h1>
          <p>Define cuánto quieres gastar cada mes, controla tus gastos por sección y construye tus metas de ahorro paso a paso.</p>
          <ul className="ingreso__ventajas">
            <li><Icono nombre="check" /> Límite mensual y secciones a tu medida</li>
            <li><Icono nombre="check" /> Alertas antes de pasarte del presupuesto</li>
            <li><Icono nombre="check" /> Calculadora de ahorro a largo plazo</li>
          </ul>
        </div>
      </section>

      <section className="ingreso__formulario">
        <form className="tarjeta ingreso__tarjeta" onSubmit={enviar} noValidate>
          <div className="ingreso__encabezado">
            <div className="ingreso__marca-movil"><Marca tamano={40} /></div>
            <h2>{texto.titulo}</h2>
            <p className="texto-suave">{texto.sub}</p>
          </div>

          {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}

          {modo === 'registro' && (
            <Campo etiqueta="Nombre" value={datos.nombre} onChange={cambiar('nombre')} error={errores.nombre} autoComplete="name" required />
          )}
          <Campo
            etiqueta="Correo electrónico" tipo="email" value={datos.correo} onChange={cambiar('correo')} error={errores.correo}
            autoComplete="email" required readOnly={modo === 'recuperar' && Boolean(preguntaRecuperacion)}
          />

          {modo !== 'recuperar' && (
            <CampoClave
              value={datos.contrasena}
              onChange={cambiar('contrasena')}
              error={errores.contrasena}
              ayuda={modo === 'registro' ? 'Mínimo 8 caracteres.' : undefined}
              autoComplete={modo === 'registro' ? 'new-password' : 'current-password'}
            />
          )}

          {modo === 'ingreso' && (
            <p className="ingreso__olvido texto-pequeno">
              <button type="button" className="enlace-boton" onClick={() => irA('recuperar')}>¿Olvidaste tu contraseña?</button>
            </p>
          )}

          {modo === 'registro' && (
            <>
              <Campo
                tipo="select" etiqueta="Pregunta de seguridad" opciones={preguntas} placeholder="Elige una pregunta"
                value={datos.pregunta_seguridad} onChange={cambiar('pregunta_seguridad')} error={errores.pregunta_seguridad}
                ayuda="La usarás si olvidas tu contraseña." required
              />
              <Campo
                etiqueta="Respuesta" value={datos.respuesta_seguridad} onChange={cambiar('respuesta_seguridad')}
                error={errores.respuesta_seguridad} ayuda="No distingue mayúsculas ni tildes." autoComplete="off" required
              />
            </>
          )}

          {modo === 'recuperar' && preguntaRecuperacion && (
            <>
              <div>
                <span className="etiqueta">Tu pregunta de seguridad</span>
                <p className="ingreso__pregunta">{preguntaRecuperacion}</p>
              </div>
              <Campo
                etiqueta="Respuesta" value={datos.respuesta_seguridad} onChange={cambiar('respuesta_seguridad')}
                error={errores.respuesta_seguridad} autoComplete="off" required autoFocus
              />
              <CampoClave
                etiqueta="Nueva contraseña" value={datos.nueva_contrasena} onChange={cambiar('nueva_contrasena')}
                error={errores.nueva_contrasena} ayuda="Mínimo 8 caracteres." autoComplete="new-password"
              />
            </>
          )}

          <Boton type="submit" bloque cargando={enviando}>{botonPrincipal}</Boton>

          <p className="ingreso__cambio texto-pequeno">
            {modo === 'ingreso' && <>¿Aún no tienes cuenta?{' '}<button type="button" className="enlace-boton" onClick={() => irA('registro')}>Regístrate gratis</button></>}
            {modo === 'registro' && <>¿Ya tienes cuenta?{' '}<button type="button" className="enlace-boton" onClick={() => irA('ingreso')}>Ingresa</button></>}
            {modo === 'recuperar' && <>¿La recordaste?{' '}<button type="button" className="enlace-boton" onClick={() => irA('ingreso')}>Vuelve a ingresar</button></>}
          </p>
        </form>
      </section>
    </div>
  );
}
