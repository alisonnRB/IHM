import { request, idPath } from '../http';

export default {
  enviar: (idLivro, formData, nome, selecao, classificacao, publico, finalizado, color, tag) => {
    formData.append('nome', nome);
    formData.append('selecao', JSON.stringify(selecao));
    formData.append('classificacao', classificacao);
    formData.append('publico', publico);
    formData.append('finalizado', finalizado);
    formData.append('color', color);
    formData.append('tags', JSON.stringify(tag));
    // POST (e não PUT) porque o PHP só processa multipart/form-data em POST
    return request(`books/${idPath(idLivro)}`, { method: 'POST', form: formData });
  },
};
