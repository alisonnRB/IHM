import { post } from '../http';

export default {
  // POST porque os filtros incluem um objeto (seleção de gêneros); a rota é pública
  enviar: (nome, Novo, Finalizado, classificacao, selecao, indice) =>
    post('books/search', { nome, Novo, Finalizado, classificacao, selecao, indice }, { auth: false }),
};
