import { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';

/**
 * Rota de retorno do fluxo OpenID Connect (branch main). No deploy com login por senha
 * não há redirecionamento externo: quem cair aqui segue para a tela de login.
 */
export default function Callback() {
  const navigate = useNavigate();

  useEffect(() => {
    navigate('/login', { replace: true });
  }, [navigate]);

  return null;
}
