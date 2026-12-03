import { useCallback, useEffect, useRef, useState } from 'react';

const RECONECTAR_MS = 3000;
const MAX_TENTATIVAS = 20;
// Reconecta pouco antes do access token vencer (a renovação automática ocorre ~60s antes)
const MARGEM_EXPIRACAO_MS = 30 * 1000;

/**
 * Conexão WebSocket com reconexão automática.
 *
 * resolveUrl: função assíncrona que devolve { url, expiresAt } (expiresAt em ms)
 * a cada conexão — assim toda reconexão usa um access token válido.
 * resolveUrl = null mantém o socket fechado (ex.: nenhuma conversa aberta).
 */
export default function useChatSocket(resolveUrl) {
  const [lastJsonMessage, setLastJsonMessage] = useState(null);
  const socketRef = useRef(null);

  useEffect(() => {
    if (!resolveUrl) {
      return undefined;
    }

    let ativo = true;
    let tentativas = 0;
    let timerReconexao;
    let timerExpiracao;

    const agendarReconexao = () => {
      if (ativo && tentativas < MAX_TENTATIVAS) {
        tentativas += 1;
        timerReconexao = setTimeout(conectar, RECONECTAR_MS);
      }
    };

    const conectar = async () => {
      const destino = await resolveUrl().catch(() => null);
      if (!ativo) return;
      if (!destino?.url) {
        agendarReconexao();
        return;
      }

      const socket = new WebSocket(destino.url);
      socketRef.current = socket;

      socket.onopen = () => {
        tentativas = 0;
        clearTimeout(timerExpiracao);
        const restante = destino.expiresAt - Date.now() - MARGEM_EXPIRACAO_MS;
        // Fecha de propósito antes do token vencer; o onclose reconecta com um token novo
        timerExpiracao = setTimeout(() => socket.close(), Math.max(restante, 5000));
      };
      socket.onmessage = (evento) => {
        try {
          setLastJsonMessage(JSON.parse(evento.data));
        } catch {
          // mensagem fora do formato esperado: ignora
        }
      };
      socket.onclose = () => {
        clearTimeout(timerExpiracao);
        if (socketRef.current === socket) socketRef.current = null;
        agendarReconexao();
      };
    };

    conectar();
    return () => {
      ativo = false;
      clearTimeout(timerReconexao);
      clearTimeout(timerExpiracao);
      socketRef.current?.close();
      socketRef.current = null;
    };
  }, [resolveUrl]);

  const sendMessage = useCallback((mensagem) => {
    if (socketRef.current?.readyState === WebSocket.OPEN) {
      socketRef.current.send(mensagem);
      return true;
    }
    return false;
  }, []);

  return { lastJsonMessage, sendMessage };
}
