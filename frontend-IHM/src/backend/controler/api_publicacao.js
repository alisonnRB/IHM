import { post } from '../http';

export default {
  enviar: (texto, livro, enquete, titleEnquete) => post('posts', { texto, livro, enquete, titleEnquete }),
};
