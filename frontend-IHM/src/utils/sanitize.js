import DOMPurify from 'dompurify';

// Defesa em profundidade: o backend já sanitiza, mas todo HTML vindo da API
// é limpo novamente antes de ir para dangerouslySetInnerHTML.
export const sanitizeHtml = (html) =>
  DOMPurify.sanitize(typeof html === 'string' ? html : '', { USE_PROFILES: { html: true } });
