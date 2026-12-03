import { post, idPath } from '../http';

export default {
  enviar: (id_ref) => post(`users/${idPath(id_ref)}/follow`),
};
