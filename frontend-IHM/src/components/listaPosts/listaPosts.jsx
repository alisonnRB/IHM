import React from 'react';

import Card from '../render/feed/cardPost/cardPost.jsx';
import Load from '../loading/loading.jsx';
import usePaginacao from '../../hooks/usePaginacao';

export const POSTS_POR_PAGINA = 20;

/** Lista de publicações com scroll infinito (feed, perfil e perfil de outra pessoa). */
export default function ListaPosts({ buscar, chave = '', ativo = true, className = 'renderPosts', fimTexto = '', vazioTexto = '' }) {
    const { itens, carregando, fim, ref } = usePaginacao(buscar, { tamanho: POSTS_POR_PAGINA, chave, ativo });

    return (
        <>
            <div className={className}>
                {itens.map((post, i) => <Card key={post.id ?? i} publi={post} />)}
            </div>

            <div className='disparador' ref={ref}>
                {fim && itens.length && fimTexto ? <p id='notMore'>{fimTexto}</p> : null}
                {fim && !itens.length && vazioTexto ? <p id='notMore'>{vazioTexto}</p> : null}
                {carregando ? <Load /> : null}
            </div>
        </>
    );
}
