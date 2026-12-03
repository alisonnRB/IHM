import { useEffect, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { clearLocalSession, completeLogin, pendingAccountDeletion } from '../../auth/oidc';
import deleteAccount from '../../backend/controler/api_DellConta';

/**
 * Retorno do provedor OpenID Connect (redirect_uri): troca o "code" pelos tokens (PKCE)
 * e segue para a tela de origem. Também conclui a exclusão de conta que exigiu novo login.
 */
export default function Callback() {
  const navigate = useNavigate();
  const [erro, setErro] = useState('');
  const executado = useRef(false);

  useEffect(() => {
    // StrictMode executa efeitos duas vezes em dev; o "code" só pode ser usado uma vez
    if (executado.current) return;
    executado.current = true;

    (async () => {
      let destino;
      try {
        destino = await completeLogin();
      } catch {
        setErro('Não foi possível concluir o login.');
        setTimeout(() => navigate('/login', { replace: true }), 2000);
        return;
      }

      if (pendingAccountDeletion.take()) {
        const resposta = await deleteAccount.enviar();
        if (resposta.ok) {
          await clearLocalSession();
          navigate('/', { replace: true });
          return;
        }
      }
      navigate(destino, { replace: true });
    })();
  }, [navigate]);

  return <p style={{ textAlign: 'center', marginTop: '40vh' }}>{erro || '...'}</p>;
}
