import { API_URL } from '../config';
import { getAccessToken, login } from '../auth/oidc';

const ERRO_CONEXAO = { ok: false, informacoes: 'Não foi possível conectar ao servidor.' };
const ERRO_RESPOSTA = { ok: false, informacoes: 'O servidor retornou uma resposta inválida.' };

/**
 * Chama a API REST (/api/...) e devolve sempre { ok, informacoes }.
 * O access token OIDC vai no cabeçalho Authorization — nunca no corpo ou na URL.
 */
export async function request(path, { method = 'GET', body, form, query, auth = true } = {}) {
  const headers = { Accept: 'application/json' };
  if (auth) {
    const token = await getAccessToken();
    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }
  }

  let payload;
  if (form) {
    payload = form;
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  const url = new URL(`${API_URL}/api/${path}`);
  Object.entries(query || {}).forEach(([chave, valor]) => {
    if (valor !== undefined && valor !== null) url.searchParams.set(chave, valor);
  });

  let response;
  try {
    response = await fetch(url, { method, headers, body: payload });
  } catch {
    return ERRO_CONEXAO;
  }

  // Sessão ausente/expirada: volta para o login do provedor e retorna à mesma tela
  if (response.status === 401 && auth) {
    login();
  }

  try {
    return await response.json();
  } catch {
    return ERRO_RESPOSTA;
  }
}

export const get = (path, query, options = {}) => request(path, { method: 'GET', query, ...options });
export const post = (path, body = {}, options = {}) => request(path, { method: 'POST', body, ...options });
export const put = (path, body = {}, options = {}) => request(path, { method: 'PUT', body, ...options });
export const del = (path, options = {}) => request(path, { method: 'DELETE', ...options });

/** Resposta usada quando o componente ainda não tem o id necessário. */
export const SEM_ID = Object.freeze({ ok: false, informacoes: '' });

/** true se o valor é um id utilizável (número positivo ou "i" = usuário logado). */
export const temId = (valor) => valor === 'i' || Number(valor) > 0;

/** Segmento de rota para um id numérico. */
export const idPath = (valor) => encodeURIComponent(String(valor));

/** Segmento de rota de usuário: "i" (usuário logado) vira "me". */
export const userPath = (valor) => (valor === 'i' ? 'me' : idPath(valor));
