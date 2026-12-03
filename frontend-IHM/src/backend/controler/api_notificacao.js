import { get } from '../http';

export default {
  enviar: () => get('notifications'),
};
