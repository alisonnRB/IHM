import { get, idPath, temId, SEM_ID } from '../http';

export default {
  enviar: (idLivro) => (temId(idLivro) ? get(`books/${idPath(idLivro)}`) : Promise.resolve(SEM_ID)),
};
