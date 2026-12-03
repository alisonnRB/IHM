import { post } from '../http';

export default {
  enviar: (tipo, id_ref, texto, resposta, idResposta, conversa) =>
    post('comments', { tipo, id_ref, texto, resposta, idResposta, conversa }),
};
