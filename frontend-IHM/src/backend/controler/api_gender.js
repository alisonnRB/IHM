import { get } from '../http';
import { getIdioma } from '../session';

export default {
  enviar: () => get('genres', { idioma: getIdioma() }, { auth: false }),
};
