// Preferência de sons (curtidas, comentários, notificações, chat), guardada no navegador.
const CHAVE = 'sons';

export const sonsAtivos = () => localStorage.getItem(CHAVE) !== 'off';

export const definirSons = (ativo) => localStorage.setItem(CHAVE, ativo ? 'on' : 'off');

/** Toca o áudio se os sons estiverem ligados (falhas de autoplay são ignoradas). */
export function tocar(audio) {
  if (!audio || !sonsAtivos()) return;
  try {
    audio.currentTime = 0;
    const p = audio.play();
    if (p && typeof p.catch === 'function') p.catch(() => {});
  } catch {
    /* navegador sem suporte a áudio */
  }
}
