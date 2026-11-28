import { useState } from 'react';
import { Navigate } from 'react-router-dom';
import { Boton } from '../componentes/Boton.jsx';
import { Campo } from '../componentes/Campo.jsx';
import { Icono, Marca } from '../componentes/Icono.jsx';
import { usarAutenticacion } from '../contextos/AutenticacionContexto.jsx';

/** Pantalla de inicio de sesión y registro. */
export default function Ingreso() {
  const { usuario, ingresar, registrar } = usarAutenticacion();
  const [modoRegistro, setModoRegistro] = useState(false);
  const [datos, setDatos] = useState({ nombre: '', correo: '', contrasena: '' });
  const [verClave, setVerClave] = useState(false);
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
      if (modoRegistro) await registrar(datos.nombre, datos.correo, datos.contrasena);
      else await ingresar(datos.correo, datos.contrasena);
    } catch (error) {
      setErrores(error.detalles ?? {});
      setErrorGeneral(error.codigo === 'VALIDACION' ? '' : error.message);
      setEnviando(false);
    }
  };

  const alternar = () => {
    setModoRegistro((m) => !m);
    setErrores({});
    setErrorGeneral('');
  };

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
            <h2>{modoRegistro ? 'Crea tu cuenta' : 'Bienvenido de nuevo'}</h2>
            <p className="texto-suave">
              {modoRegistro ? 'Empieza gratis, sin tarjeta.' : 'Ingresa para ver el resumen de tu mes.'}
            </p>
          </div>

          {errorGeneral && <div className="alerta alerta--peligro" role="alert"><Icono nombre="alerta" />{errorGeneral}</div>}

          {modoRegistro && (
            <Campo etiqueta="Nombre" value={datos.nombre} onChange={cambiar('nombre')} error={errores.nombre} autoComplete="name" required />
          )}
          <Campo etiqueta="Correo electrónico" tipo="email" value={datos.correo} onChange={cambiar('correo')} error={errores.correo} autoComplete="email" required />

          <div className="campo-clave">
            <Campo
              etiqueta="Contraseña"
              tipo={verClave ? 'text' : 'password'}
              value={datos.contrasena}
              onChange={cambiar('contrasena')}
              error={errores.contrasena}
              ayuda={modoRegistro ? 'Mínimo 8 caracteres.' : undefined}
              autoComplete={modoRegistro ? 'new-password' : 'current-password'}
              required
            />
            <button type="button" className="campo-clave__ojo" onClick={() => setVerClave((v) => !v)} aria-label={verClave ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
              <Icono nombre={verClave ? 'ojoCerrado' : 'ojo'} />
            </button>
          </div>

          <Boton type="submit" bloque cargando={enviando}>{modoRegistro ? 'Crear cuenta' : 'Ingresar'}</Boton>

          <p className="ingreso__cambio texto-pequeno">
            {modoRegistro ? '¿Ya tienes cuenta?' : '¿Aún no tienes cuenta?'}{' '}
            <button type="button" className="enlace-boton" onClick={alternar}>
              {modoRegistro ? 'Ingresa' : 'Regístrate gratis'}
            </button>
          </p>
        </form>
      </section>
    </div>
  );
}
