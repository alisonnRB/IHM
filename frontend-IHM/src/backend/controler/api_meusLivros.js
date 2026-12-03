import { get, userPath, temId, SEM_ID } from '../http';

export default {
  enviar: (idUser, indice) =>
    temId(idUser) ? get(`users/${userPath(idUser)}/books`, { indice }) : Promise.resolve(SEM_ID),
};
