// Antes de tudo: SHA-256 para o PKCE quando o app é aberto via HTTP pela rede local
import './cryptoFallback';
import { UserManager, WebStorageStateStore } from 'oidc-client-ts';
import { OIDC_AUTHORITY, OIDC_CLIENT_ID } from '../config';

/**
 * Autenticação OpenID Connect com o Keycloak (Authorization Code + PKCE).
 *
 * - A SPA é um cliente público: nenhum segredo no navegador.
 * - Tokens ficam no sessionStorage (somem ao fechar a aba) e são renovados
 *   com o refresh token antes de expirar.
 * - A API recebe apenas o access token, no cabeçalho Authorization.
 */
const userManager = new UserManager({
  authority: OIDC_AUTHORITY,
  client_id: OIDC_CLIENT_ID,
  redirect_uri: `${window.location.origin}/callback`,
  post_logout_redirect_uri: `${window.location.origin}/`,
  response_type: 'code',
  scope: 'openid profile email',
  userStore: new WebStorageStateStore({ store: window.sessionStorage }),
  // Estado do redirect (inclui o code_verifier do PKCE) também só na aba atual
  stateStore: new WebStorageStateStore({ store: window.sessionStorage }),
  automaticSilentRenew: true,
  // Sem iframe de sessão: a CSP bloqueia frames e o refresh token já basta
  monitorSession: false,
  ui_locales: (localStorage.getItem('idioma') || 'pt').replace('pt', 'pt-BR'),
});

const PENDING_DELETE = 'ihm:excluir-conta';

/** Access token válido, renovando-o se estiver vencido. null = sem sessão. */
export async function getAccessToken() {
  let user = await userManager.getUser();
  if (user && user.expired) {
    try {
      user = await userManager.signinSilent();
    } catch {
      await userManager.removeUser();
      user = null;
    }
  }
  return user && !user.expired ? user.access_token : null;
}

/** Access token com o instante de expiração (ms), para conexões de longa duração. */
export async function getAccessTokenInfo() {
  const token = await getAccessToken();
  if (!token) return null;
  const user = await userManager.getUser();
  return { token, expiresAt: (user?.expires_at ?? 0) * 1000 };
}

export async function isAuthenticated() {
  return Boolean(await getAccessToken());
}

/**
 * Redireciona para a tela de login do provedor.
 * @param {object} opcoes
 * @param {string} [opcoes.returnTo]  rota para voltar depois do login
 * @param {boolean} [opcoes.register] abre direto a tela de cadastro
 * @param {string} [opcoes.idp]       provedor federado (ex.: "google")
 * @param {boolean} [opcoes.reauth]   força digitar a senha de novo (max_age=0)
 */
export function login({ returnTo, register, idp, reauth } = {}) {
  const extraQueryParams = {};
  if (idp) extraQueryParams.kc_idp_hint = idp;

  return userManager.signinRedirect({
    state: { returnTo: returnTo || `${window.location.pathname}${window.location.search}` },
    prompt: register ? 'create' : reauth ? 'login' : undefined,
    max_age: reauth ? 0 : undefined,
    extraQueryParams,
  });
}

/** Conclui o login no retorno do provedor; devolve a rota de destino. */
export async function completeLogin() {
  const user = await userManager.signinRedirectCallback();
  return user.state?.returnTo || '/IHM/perfil';
}

/** Troca de senha feita pelo provedor (ação "UPDATE_PASSWORD" do Keycloak). */
export function changePassword() {
  return userManager.signinRedirect({
    state: { returnTo: `${window.location.pathname}${window.location.search}` },
    extraQueryParams: { kc_action: 'UPDATE_PASSWORD' },
  });
}

/** Dados do usuário no provedor (nome, e-mail...), ou null sem sessão. */
export async function getProfile() {
  const user = await userManager.getUser();
  return user?.profile || null;
}

/** Encerra a sessão na aplicação e no provedor (single logout). */
export async function logout() {
  const user = await userManager.getUser();
  localStorage.removeItem('id');
  if (!user) {
    window.location.assign('/');
    return;
  }
  await userManager.signoutRedirect({ id_token_hint: user.id_token });
}

/** Sessão local encerrada sem passar pelo provedor (ex.: conta já excluída). */
export async function clearLocalSession() {
  localStorage.removeItem('id');
  await userManager.removeUser();
}

export const pendingAccountDeletion = {
  mark: () => sessionStorage.setItem(PENDING_DELETE, '1'),
  take: () => {
    const pendente = sessionStorage.getItem(PENDING_DELETE) === '1';
    sessionStorage.removeItem(PENDING_DELETE);
    return pendente;
  },
};
