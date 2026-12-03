import { post, idPath } from '../http';

export default {
  enviar: (id_ref, chave) => post(`polls/${idPath(id_ref)}/vote`, { chave }),
};
