import { del, idPath } from '../http';

export default {
  enviar: (idPubli) => del(`posts/${idPath(idPubli)}`),
};
