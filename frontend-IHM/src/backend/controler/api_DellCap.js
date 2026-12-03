import { del, idPath } from '../http';

export default {
  enviar: (cap, id) => del(`books/${idPath(id)}/chapters/${idPath(cap)}`),
};
