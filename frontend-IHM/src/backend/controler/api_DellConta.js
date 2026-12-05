import { del } from '../http';

export default {
  // A exclusão exige a senha atual, conferida pela API
  enviar: (senha) => del('users/me', { body: { senha } }),
};
