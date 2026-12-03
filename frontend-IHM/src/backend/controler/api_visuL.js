import { post, idPath } from '../http';

export default {
  enviar: (id) => post(`books/${idPath(id)}/view`),
};
