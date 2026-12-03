import { post } from '../http';

export default {
  enviar: () => post('notifications/seen'),
};
