import React from 'react';
import { Link } from 'react-router-dom';
import { BookOpen, Plus } from 'lucide-react';
import './meusLivros.css';

import FloatBt from "../../../BtFloat/btFloat.jsx";
import Livro from "../../../cardLivro/cardLivro.jsx";
import Load from "../../../../components/loading/loading.jsx";
import ListHead from '../listHead/listHead.jsx';

import api from "../../../../backend/controler/api_meusLivros";
import usePaginacao from '../../../../hooks/usePaginacao';
import { getIdioma } from '../../../../backend/session';

import words from './meusLivros.json';

const POR_PAGINA = 18;

/** Agrupa os cards em linhas de 3 (o layout de .linha já é responsivo). */
export function emLinhas(lista, render) {
    const linhas = [];
    for (let i = 0; i < lista.length; i += 3) {
        linhas.push(
            <div className="linha" key={i}>
                {lista.slice(i, i + 3).map((item, j) => <div className="coluna" key={item.id ?? i + j}>{render(item)}</div>)}
            </div>
        );
    }
    return linhas;
}

export default function MeusLivros() {
    const Uword = words[getIdioma()] || words.en;

    const { itens: livros, carregando, fim, ref } = usePaginacao((offset) => api.enviar('i', offset), { tamanho: POR_PAGINA });

    const vazio = fim && !livros.length;

    return (
        <div className="boxCardMeusLivro">
            <ListHead icon={BookOpen} title={Uword.title} subtitle={Uword.subtitulo} backLabel={Uword.voltar}>
                <Link to='/novo-livro' className='btn primary'><Plus aria-hidden='true' />{Uword.novo}</Link>
            </ListHead>

            {vazio ? (
                <div className='listEmpty'>
                    <BookOpen aria-hidden='true' />
                    <p>{Uword.vazio}</p>
                    <Link to='/novo-livro' className='btn soft'><Plus aria-hidden='true' />{Uword.novo}</Link>
                </div>
            ) : (
                <div className='listGrid'>
                    {emLinhas(livros, (l) => <Livro mine={true} info={l} />)}
                </div>
            )}

            <div className='disparador' ref={ref}>
                {carregando ? <Load /> : null}
            </div>

            <FloatBt />
        </div>
    );
}
