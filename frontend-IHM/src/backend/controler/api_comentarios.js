import { get } from '../http';

export default {
  enviar: (id, tipo) => get('comments', { tipo, id_ref: id }),
};
