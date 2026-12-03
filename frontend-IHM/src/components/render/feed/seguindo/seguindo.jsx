import React from 'react';

import api from "../../../../backend/controler/api_searchFeed";
import ListaPosts from '../../../listaPosts/listaPosts.jsx';

export default function Seguindo(props) {
    return <ListaPosts buscar={(offset) => api.enviar(offset)} fimTexto={props.Uword.noMore} />;
}
