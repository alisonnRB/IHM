import { get, idPath } from '../http';

export default {
  enviar: (id_ref) => get(`chats/${idPath(id_ref)}/messages`),
};
