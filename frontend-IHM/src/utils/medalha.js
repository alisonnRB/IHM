import comum from '../imgs/comum.png';
import bronze from '../imgs/bronze.png';
import prata from '../imgs/prata.png';
import ouro from '../imgs/ouro.png';
import diamante from '../imgs/diamante.png';

/** Medalha (imagem) e texto curto do número de seguidores. */
export function medalhaDe(valor) {
  const n = Number(valor) || 0;
  if (n >= 1000000) return [diamante, `${+(n / 1000000).toFixed(1)} mi`];
  if (n >= 50000) return [ouro, `${+(n / 1000).toFixed(1)} mil`];
  if (n >= 1000) return [prata, `${+(n / 1000).toFixed(1)} mil`];
  if (n >= 500) return [bronze, String(n)];
  return [comum, String(n)];
}
