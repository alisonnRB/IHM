import React from 'react';
import './caixa_publi.css';

import api from "../../../../backend/controler/api_minhasPublis.js";
import ListaPosts from '../../../listaPosts/listaPosts.jsx';

export default function Caixa_publi(props) {
    return (
        <section className='boxMeuPubli'>
            <ListaPosts buscar={(offset) => api.enviar('i', offset)} className='MyPosts' fimTexto={props.Uword.noMore} />
        </section>
    );
}
