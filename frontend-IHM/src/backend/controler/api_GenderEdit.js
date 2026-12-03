import { put } from '../http';

export default {
  enviar: (selecionados) => put('users/me/genres', { selecionados }),
};
