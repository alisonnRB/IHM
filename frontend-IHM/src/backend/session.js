// Preferências locais do usuário (a sessão de login fica em src/auth/oidc.js).

/** Idioma da interface: "pt", "en" ou "es". */
export const getIdioma = () => {
  const idioma = localStorage.getItem('idioma');
  return ['pt', 'en', 'es'].includes(idioma) ? idioma : 'en';
};
