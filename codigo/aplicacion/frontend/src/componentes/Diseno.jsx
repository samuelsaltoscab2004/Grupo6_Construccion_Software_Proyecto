import { NavLink } from 'react-router-dom';
import { usarAutenticacion } from '../contextos/AutenticacionContexto.jsx';
import { Icono, Marca } from './Icono.jsx';

const ENLACES = [
  { ruta: '/', texto: 'Panel', icono: 'inicio', fin: true },
  { ruta: '/gastos', texto: 'Mis gastos', icono: 'billetera' },
  { ruta: '/acumulado', texto: 'Acumulado', icono: 'grafico' },
  { ruta: '/metas', texto: 'Ahorro', icono: 'objetivo' },
  { ruta: '/ajustes', texto: 'Ajustes', icono: 'ajustes' },
];

/** Estructura general: barra lateral en escritorio, barra inferior en móvil. */
export function Diseno({ children }) {
  const { usuario, salir } = usarAutenticacion();
  const iniciales = usuario.nombre.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();

  return (
    <div className="diseno">
      <aside className="barra-lateral">
        <div className="barra-lateral__marca">
          <Marca />
          <span>Cuentas Claras</span>
        </div>
        <nav aria-label="Principal" className="barra-lateral__nav">
          {ENLACES.map((e) => (
            <NavLink key={e.ruta} to={e.ruta} end={e.fin} className="enlace-nav">
              <Icono nombre={e.icono} />
              <span>{e.texto}</span>
            </NavLink>
          ))}
        </nav>
        <div className="barra-lateral__usuario">
          <span className="avatar" aria-hidden="true">{iniciales}</span>
          <div className="barra-lateral__datos">
            <strong>{usuario.nombre}</strong>
            <small>{usuario.correo}</small>
          </div>
          <button onClick={salir} className="barra-lateral__salir" aria-label="Cerrar sesión" title="Cerrar sesión">
            <Icono nombre="salir" />
          </button>
        </div>
      </aside>

      <header className="barra-superior">
        <div className="barra-lateral__marca"><Marca tamano={30} /><span>Cuentas Claras</span></div>
        <button onClick={salir} className="barra-superior__salir" aria-label="Cerrar sesión"><Icono nombre="salir" /></button>
      </header>

      <main className="contenido">{children}</main>

      <nav className="barra-inferior" aria-label="Principal">
        {ENLACES.map((e) => (
          <NavLink key={e.ruta} to={e.ruta} end={e.fin} className="enlace-inferior">
            <Icono nombre={e.icono} />
            <span>{e.texto}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
}
