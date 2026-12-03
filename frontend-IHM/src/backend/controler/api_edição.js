import { request } from '../http';
import { getIdioma } from '../session';

export default {
  enviar: (formData, nome) => {
    formData.append('nome', nome);
    formData.append('idioma', getIdioma());
    return request('users/me/profile', { method: 'POST', form: formData });
  },
};
