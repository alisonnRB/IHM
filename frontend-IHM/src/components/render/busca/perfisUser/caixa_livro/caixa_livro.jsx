import React from 'react';

import Livro from '../../../../cardLivro/cardLivro.jsx';
import Load from "../../../../../components/loading/loading.jsx";
import apiLivros from '../../../../../backend/controler/api_meusLivros.js';
import usePaginacao from '../../../../../hooks/usePaginacao';
import { emLinhas } from '../../../perfil/meusLivros/meusLivros.jsx';

const POR_PAGINA = 18;

export default function Caixa_livro({ idUser, Uword = {} }) {
    const { itens, carregando, fim, ref } = usePaginacao(
        (offset) => apiLivros.enviar(idUser, offset),
        { tamanho: POR_PAGINA, chave: String(idUser ?? ''), ativo: !!idUser }
    );

    return (
        <section className='boxMeulivroUser'>
            <div className='livrosUser'>
                {emLinhas(itens, (l) => <Livro mine={false} info={l} />)}

                <div className='disparador' ref={ref}>
                    {fim && itens.length > POR_PAGINA ? <p id='notMore'>{Uword.noMoreLivros}</p> : null}
                    {fim && !itens.length ? <p id='notMore'>{Uword.semLivros}</p> : null}
                    {carregando ? <Load /> : null}
                </div>
            </div>
        </section>
    );
}
