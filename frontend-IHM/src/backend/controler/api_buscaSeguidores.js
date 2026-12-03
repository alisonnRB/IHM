import { get, idPath, temId, SEM_ID } from '../http';

export default {
  enviar: (id_ref) => (temId(id_ref) ? get(`users/${idPath(id_ref)}/follow`) : Promise.resolve(SEM_ID)),
};
