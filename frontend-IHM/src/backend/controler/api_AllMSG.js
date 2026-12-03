import { get } from '../http';

export default {
  enviar: () => get('chats/unread'),
};
