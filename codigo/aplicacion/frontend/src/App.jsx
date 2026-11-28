import { Navigate, Outlet, Route, Routes } from 'react-router-dom';
import { Diseno } from './componentes/Diseno.jsx';
import { usarAutenticacion } from './contextos/AutenticacionContexto.jsx';
import { ProveedorMes } from './contextos/MesContexto.jsx';
import Acumulado from './paginas/Acumulado.jsx';
import Ajustes from './paginas/Ajustes.jsx';
import Gastos from './paginas/Gastos.jsx';
import Ingreso from './paginas/Ingreso.jsx';
import Metas from './paginas/Metas.jsx';
import Panel from './paginas/Panel.jsx';
import Planes from './paginas/Planes.jsx';

/** Solo deja pasar a usuarios con sesión; el resto va a /ingreso. */
function RutaProtegida() {
  const { usuario, cargando } = usarAutenticacion();
  if (cargando) return <div className="pantalla-carga" role="status" aria-label="Cargando" />;
  if (!usuario) return <Navigate to="/ingreso" replace />;
  return (
    <ProveedorMes>
      <Diseno><Outlet /></Diseno>
    </ProveedorMes>
  );
}

export default function App() {
  return (
    <Routes>
      <Route path="/ingreso" element={<Ingreso />} />
      <Route element={<RutaProtegida />}>
        <Route path="/" element={<Panel />} />
        <Route path="/gastos" element={<Gastos />} />
        <Route path="/acumulado" element={<Acumulado />} />
        <Route path="/metas" element={<Metas />} />
        <Route path="/planes" element={<Planes />} />
        <Route path="/ajustes" element={<Ajustes />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
