import { get, idPath } from '../http';

export default {
  enviar: (id_ref) => get(`books/${idPath(id_ref)}/favorite`),
};
