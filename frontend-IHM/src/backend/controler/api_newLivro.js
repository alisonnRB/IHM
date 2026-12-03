import { request } from '../http';

export default {
  enviar: (formData, nome, selecao, classificacao) => {
    formData.append('nome', nome);
    formData.append('selecao', JSON.stringify(selecao));
    formData.append('classificacao', classificacao);
    return request('books', { method: 'POST', form: formData });
  },
};
