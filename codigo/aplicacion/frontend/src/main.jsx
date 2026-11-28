import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { HashRouter } from 'react-router-dom';
import App from './App.jsx';
import { ProveedorAutenticacion } from './contextos/AutenticacionContexto.jsx';
import { ProveedorAvisos } from './contextos/AvisosContexto.jsx';
import { ProveedorTema } from './contextos/TemaContexto.jsx';
import './estilos/base.css';
import './estilos/componentes.css';
import { aplicarTema, leerTemaLocal } from './utilidades/temas.js';

// Se aplica el último tema recordado antes de pintar, para evitar un parpadeo de colores.
const temaInicial = leerTemaLocal();
aplicarTema(temaInicial.paleta, temaInicial.modo);

// HashRouter: las rutas funcionan en GitHub Pages sin configuración del servidor.
createRoot(document.getElementById('raiz')).render(
  <StrictMode>
    <HashRouter>
      <ProveedorAvisos>
        <ProveedorAutenticacion>
          <ProveedorTema>
            <App />
          </ProveedorTema>
        </ProveedorAutenticacion>
      </ProveedorAvisos>
    </HashRouter>
  </StrictMode>
);
