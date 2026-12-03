import { get, idPath } from '../http';

export default {
  enviar: (_idAutor, cap, idLivro) => get(`books/${idPath(idLivro)}/chapters/${idPath(cap)}`),
};
