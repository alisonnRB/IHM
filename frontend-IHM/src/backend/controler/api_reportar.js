import { post, idPath } from '../http';

export default {
  enviar: (denuncia, idLivro) => post(`books/${idPath(idLivro)}/report`, { denuncia }),
};
