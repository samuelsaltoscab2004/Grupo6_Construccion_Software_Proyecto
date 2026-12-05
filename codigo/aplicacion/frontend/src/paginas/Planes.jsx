import { useState } from 'react';
import { Boton } from '../componentes/Boton.jsx';
import { Icono } from '../componentes/Icono.jsx';
import { Modal } from '../componentes/Modal.jsx';
import { Esqueleto, EstadoError } from '../componentes/Visuales.jsx';
import { usarAvisos } from '../contextos/AvisosContexto.jsx';
import { api } from '../servicios/api.js';
import { fechaCorta, moneda } from '../utilidades/formato.js';
import { usarCarga } from '../utilidades/usarCarga.js';

const BENEFICIOS = {
  gratuito: ['Hasta 5 secciones de gasto por mes', 'Gastos ilimitados dentro de cada sección', 'Hasta 3 metas de ahorro', 'Calculadora de ahorro'],
  mensual: ['Secciones de gasto ilimitadas', 'Gastos ilimitados dentro de cada sección', 'Hasta 3 metas de ahorro', 'Calculadora de ahorro'],
  anual: ['Secciones de gasto ilimitadas', 'Gastos ilimitados dentro de cada sección', 'Hasta 3 metas de ahorro', 'Ahorras el equivalente a 2 meses'],
};
const PERIODO = { gratuito: 'para siempre', mensual: 'al mes', anual: 'al año' };

export default function Planes() {
  const { avisar } = usarAvisos();
  const [elegido, setElegido] = useState(null);
  const [procesando, setProcesando] = useState(false);
  const { datos: planes, cargando, error, recargar } = usarCarga(() => api.get('/planes'), []);
  const { datos: actual, recargar: recargarActual } = usarCarga(() => api.get('/suscripcion'), []);

  const contratar = async () => {
    setProcesando(true);
    try {
      await api.post('/suscripcion', { plan: elegido.codigo });
      avisar(`Plan ${elegido.nombre} activado. ¡Gracias!`);
      setElegido(null);
      recargarActual();
    } catch (e) {
      avisar(e.message, 'error');
    } finally {
      setProcesando(false);
    }
  };

  return (
    <>
      <header className="pagina__cabecera">
        <div>
          <p className="etiqueta">Suscripción</p>
          <h1>Elige tu plan</h1>
        </div>
        {actual && (
          <span className="chip chip--dorado">
            Plan actual: {actual.nombre}{actual.vence_el ? ` · hasta el ${fechaCorta(actual.vence_el)}` : ''}
          </span>
        )}
      </header>

      <p className="texto-suave planes__intro">
        Empieza gratis con hasta 5 secciones de gasto por mes. Si necesitas más, pasa a un plan de pago.
      </p>

      {cargando && !planes && <div className="planes"><div className="tarjeta"><Esqueleto alto={280} /></div><div className="tarjeta"><Esqueleto alto={280} /></div><div className="tarjeta"><Esqueleto alto={280} /></div></div>}
      {error && <EstadoError error={error} alReintentar={recargar} />}

      {planes && (
        <div className="planes">
          {planes.map((p) => {
            const esActual = actual?.codigo === p.codigo;
            const destacado = p.codigo === 'anual';
            return (
              <article key={p.codigo} className={`tarjeta plan ${destacado ? 'plan--destacado' : ''}`}>
                {destacado && <span className="plan__cinta">Mejor valor</span>}
                <h3>{p.nombre}</h3>
                <p className="plan__precio num">
                  {p.precio === 0 ? 'Gratis' : moneda(p.precio)}
                  <small> {PERIODO[p.codigo]}</small>
                </p>
                <p className="texto-suave texto-pequeno">{p.descripcion}</p>
                <ul className="plan__beneficios">
                  {(BENEFICIOS[p.codigo] ?? []).map((b) => (
                    <li key={b}><Icono nombre="check" tamano={18} />{b}</li>
                  ))}
                </ul>
                {p.codigo === 'gratuito'
                  ? <Boton variante="secundario" bloque disabled>{esActual ? 'Tu plan actual' : 'Incluido'}</Boton>
                  : <Boton variante={destacado ? 'dorado' : 'primario'} bloque disabled={esActual} onClick={() => setElegido(p)}>{esActual ? 'Tu plan actual' : `Elegir ${p.nombre.toLowerCase()}`}</Boton>}
              </article>
            );
          })}
        </div>
      )}

      {elegido && (
        <Modal titulo={`Plan ${elegido.nombre}`} descripcion="Revisa tu suscripción antes de confirmar." alCerrar={() => setElegido(null)} ancho={440}>
          <div className="formulario">
            <div className="resumen-pago">
              <span>{elegido.nombre}</span>
              <strong className="num">{moneda(elegido.precio)} {PERIODO[elegido.codigo]}</strong>
            </div>
            <div className="alerta alerta--info">
              <Icono nombre="alerta" />
              Este es un pago simulado: no se realizará ningún cobro real.
            </div>
            <div className="formulario__acciones">
              <Boton variante="secundario" onClick={() => setElegido(null)}>Cancelar</Boton>
              <Boton cargando={procesando} onClick={contratar}>Confirmar suscripción</Boton>
            </div>
          </div>
        </Modal>
      )}
    </>
  );
}
