import React from 'react';

import api from "../../../../../backend/controler/api_minhasPublis.js";
import ListaPosts from '../../../../listaPosts/listaPosts.jsx';

export default function Caixa_publi({ idUser, Uword = {} }) {
    return (
        <section className='boxMeuPubli'>
            <ListaPosts
                buscar={(offset) => api.enviar(idUser, offset)}
                chave={String(idUser ?? '')}
                ativo={!!idUser}
                className='MyPosts'
                fimTexto={Uword.noMore}
                vazioTexto={Uword.semPublis}
            />
        </section>
    );
}
