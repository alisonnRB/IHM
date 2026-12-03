import { get } from '../http';

export default {
  enviar: (nome, indice) => get('users/search', { nome, indice }),
};
