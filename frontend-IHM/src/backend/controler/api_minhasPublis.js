import { get, userPath, temId, SEM_ID } from '../http';

export default {
  enviar: (id_ref, indice) =>
    temId(id_ref) ? get(`users/${userPath(id_ref)}/posts`, { indice }) : Promise.resolve(SEM_ID),
};
