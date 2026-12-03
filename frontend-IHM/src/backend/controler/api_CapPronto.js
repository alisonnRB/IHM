import { post, idPath } from '../http';

export default {
  enviar: (pronto, cap, idLivro) => post(`books/${idPath(idLivro)}/chapters/${idPath(cap)}/publish`, { pronto }),
};
