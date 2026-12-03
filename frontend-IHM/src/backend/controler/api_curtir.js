import { post } from '../http';

export default {
  enviar: (id_ref, tipo, coment) => post('likes', { id_ref, tipo, coment }),
};
