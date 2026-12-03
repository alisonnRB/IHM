import { post, idPath } from '../http';

export default {
  enviar: (id_ref) => post(`books/${idPath(id_ref)}/favorite`),
};
