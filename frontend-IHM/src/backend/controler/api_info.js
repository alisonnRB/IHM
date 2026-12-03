import { get, userPath, temId, SEM_ID } from '../http';

export default {
  enviar: (idUser) => (temId(idUser) ? get(`users/${userPath(idUser)}`) : Promise.resolve(SEM_ID)),
};
