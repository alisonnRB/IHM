import { API_URL } from '../config';

/**
 * Sessão com login por e-mail e senha na própria API (branch de deploy, sem Keycloak).
 *
 * Mantém as mesmas funções da versão OpenID Connect (branch main), então o resto do app
 * não muda: a API continua recebendo um access token no cabeçalho Authorization.
 *
 * - O token fica no sessionStorage (some ao fechar a aba).
 * - Sem refresh token: quando o token vence, a pessoa entra de novo.
 */
const SESSAO = 'ihm:sessao';
const DESTINO = 'ihm:destino';
const DESTINO_PADRAO = '/IHM/perfil';

function lerSessao() {
  try {
    const sessao = JSON.parse(sessionStorage.getItem(SESSAO) || 'null');
    if (sessao?.token && sessao.expiresAt > Date.now()) return sessao;
  } catch {
    // valor corrompido: trata como sem sessão
  }
  sessionStorage.removeItem(SESSAO);
  return null;
}

/** Chamada às rotas públicas de autenticação. Lança Error com a mensagem da API. */
async function autenticar(rota, dados) {
  let resposta;
  try {
    resposta = await fetch(`${API_URL}/api/auth/${rota}`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(dados),
    });
  } catch {
    throw new Error('conexao');
  }

  const corpo = await resposta.json().catch(() => null);
  if (!resposta.ok || !corpo?.ok) {
    // 502/503/504 sem JSON: hospedagem gratuita acordando o servidor
    throw new Error(typeof corpo?.informacoes === 'string' ? corpo.informacoes : 'conexao');
  }

  const { token, expires_in: expiraEm } = corpo.informacoes;
  sessionStorage.setItem(SESSAO, JSON.stringify({
    token,
    expiresAt: Date.now() + expiraEm * 1000,
    email: dados.email,
  }));

  const destino = sessionStorage.getItem(DESTINO) || DESTINO_PADRAO;
  sessionStorage.removeItem(DESTINO);
  return destino;
}

/** Entra com e-mail e senha; devolve a rota para onde seguir. */
export const signIn = (email, senha) => autenticar('login', { email, senha });

/** Cria a conta e já entra; devolve a rota para onde seguir. */
export const signUp = (nome, email, senha) => autenticar('register', { nome, email, senha });

/** Access token válido, ou null sem sessão. */
export async function getAccessToken() {
  return lerSessao()?.token ?? null;
}

/** Access token com o instante de expiração (ms), para conexões de longa duração. */
export async function getAccessTokenInfo() {
  const sessao = lerSessao();
  return sessao ? { token: sessao.token, expiresAt: sessao.expiresAt } : null;
}

export async function isAuthenticated() {
  return lerSessao() !== null;
}

/**
 * Leva à tela de login, guardando a rota atual para voltar depois.
 * @param {object} opcoes
 * @param {string} [opcoes.returnTo] rota para voltar depois do login
 * @param {boolean} [opcoes.register] abre direto a aba de cadastro
 */
export function login({ returnTo, register } = {}) {
  sessionStorage.removeItem(SESSAO);
  if (window.location.pathname !== '/login') {
    sessionStorage.setItem(DESTINO, returnTo || `${window.location.pathname}${window.location.search}`);
    window.location.assign(register ? '/login?cadView=1' : '/login');
  }
  return Promise.resolve();
}

/** Compatibilidade com a rota /callback do fluxo OIDC (não usada aqui). */
export async function completeLogin() {
  return DESTINO_PADRAO;
}

/** Dados básicos da sessão (e-mail), ou null sem sessão. */
export async function getProfile() {
  const sessao = lerSessao();
  return sessao ? { email: sessao.email } : null;
}

/** Encerra a sessão e volta para a página inicial. */
export async function logout() {
  await clearLocalSession();
  window.location.assign('/');
}

/** Sessão local encerrada (ex.: conta excluída). */
export async function clearLocalSession() {
  localStorage.removeItem('id');
  sessionStorage.removeItem(SESSAO);
}
