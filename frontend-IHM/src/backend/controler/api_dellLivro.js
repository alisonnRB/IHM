import { del, idPath } from '../http';

export default {
  enviar: (idLivro) => del(`books/${idPath(idLivro)}`),
};
