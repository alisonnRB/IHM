import { get } from '../http';

export default {
  enviar: (_idUser, id_ref, tipo) => get('likes', { tipo, id_ref }),
};
