import { useEffect, useState } from 'react';

import auth from './backend/controler/api_autenticar';
import { isAuthenticated, login } from './auth/oidc';

const REVALIDAR_A_CADA_MS = 30 * 60 * 1000;

/**
 * Protege rotas que exigem login. A validação real acontece na API (access token
 * em toda requisição); aqui apenas evitamos exibir telas privadas sem sessão.
 */
export default function PrivateRoute({ children }) {
  const [autorizado, setAutorizado] = useState(false);

  useEffect(() => {
    let ativo = true;

    const validar = async () => {
      if (!(await isAuthenticated())) {
        login();
        return;
      }
      if (ativo) setAutorizado(true);
      // Confirma com a API (token aceito e conta existente); 401 redireciona ao login
      await auth.enviar();
    };

    validar();
    const intervalo = setInterval(validar, REVALIDAR_A_CADA_MS);
    return () => {
      ativo = false;
      clearInterval(intervalo);
    };
  }, []);

  return autorizado ? children : null;
}
