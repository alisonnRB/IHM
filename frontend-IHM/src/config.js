// Configuração vinda das variáveis de ambiente do Vite (definidas no build).
// Sem valor definido, tudo usa a MESMA ORIGEM da página: o servidor do frontend (nginx em
// produção, proxy do Vite em desenvolvimento) encaminha /api, /uploads, /ws e /realms.
// Assim o app funciona por localhost, pelo IP da máquina na rede ou por qualquer nome.
const semBarraFinal = (url) => url.replace(/\/+$/, '');
const ORIGEM = window.location.origin;

export const API_URL = semBarraFinal(import.meta.env.VITE_API_URL || ORIGEM);

export const WS_URL = semBarraFinal(
  import.meta.env.VITE_WS_URL || `${API_URL.replace(/^http/, 'ws')}/ws`,
);

/** Provedor OpenID Connect (realm do Keycloak) e cliente público da SPA. */
export const OIDC_AUTHORITY = semBarraFinal(
  import.meta.env.VITE_OIDC_AUTHORITY || `${ORIGEM}/realms/ihm`,
);
export const OIDC_CLIENT_ID = import.meta.env.VITE_OIDC_CLIENT_ID || 'ihm-web';

/** Exibe o botão "Entrar com Google" (login federado pelo Keycloak). */
export const GOOGLE_LOGIN = import.meta.env.VITE_GOOGLE_LOGIN === 'true';

const arquivo = (pasta, nome) =>
  nome ? `${API_URL}/uploads/${pasta}/${encodeURIComponent(nome)}` : '';

/** URL da capa de um livro a partir do nome do arquivo salvo no banco. */
export const capaUrl = (imagem) => arquivo('capas', imagem);

/** URL da foto de perfil a partir do nome do arquivo salvo no banco. */
export const perfilUrl = (foto) => arquivo('perfil', foto);
