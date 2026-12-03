import { del } from '../http';

export default {
  // Exige login recente (auth_time): se necessário, a tela de opções pede para entrar de novo
  enviar: () => del('users/me'),
};
