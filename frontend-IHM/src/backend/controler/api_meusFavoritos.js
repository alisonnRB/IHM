import { get } from '../http';

export default {
  enviar: () => get('users/me/favorites'),
};
