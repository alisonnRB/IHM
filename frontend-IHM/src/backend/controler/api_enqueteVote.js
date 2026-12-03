import { get, idPath } from '../http';

export default {
  enviar: (id_ref) => get(`polls/${idPath(id_ref)}/results`),
};
