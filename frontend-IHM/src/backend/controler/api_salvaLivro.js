import { put, idPath, SEM_ID } from '../http';

export default {
  enviar: (text, cap, id, titulo) =>
    id ? put(`books/${idPath(id)}/chapters/${idPath(cap)}`, { text, titulo }) : Promise.resolve(SEM_ID),
};
