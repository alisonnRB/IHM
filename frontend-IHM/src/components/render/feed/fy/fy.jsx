import React from 'react';

import api from "../../../../backend/controler/api_searchFY.js";
import ListaPosts from '../../../listaPosts/listaPosts.jsx';

export default function ForYou(props) {
    return <ListaPosts buscar={(offset) => api.enviar(offset)} fimTexto={props.Uword.noMore} />;
}
