import React from 'react';
import ReactDOM from 'react-dom/client';
// Fontes servidas pelo próprio app (CSP font-src 'self'): Inter na interface, Lora na leitura
import '@fontsource-variable/inter';
import '@fontsource-variable/lora';
import './index.css';
import App from './App';

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(
  <React.StrictMode>
    <App />
  </React.StrictMode>
);
