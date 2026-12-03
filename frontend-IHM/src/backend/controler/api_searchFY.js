import { get } from '../http';

export default {
  enviar: (indice) => get('feed/all', { indice }),
};
