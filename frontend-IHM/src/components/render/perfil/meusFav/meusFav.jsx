import React, { useEffect, useState } from "react";
import { Link } from 'react-router-dom';
import { Star, Compass } from 'lucide-react';
import '../meusLivros/meusLivros.css';

import FloatBt from "../../../BtFloat/btFloat.jsx";
import Livro from "../../../cardLivro/cardLivro.jsx";
import Load from "../../../../components/loading/loading.jsx";
import ListHead from '../listHead/listHead.jsx';
import { emLinhas } from '../meusLivros/meusLivros.jsx';

import api from "../../../../backend/controler/api_meusFavoritos";
import { getIdioma } from '../../../../backend/session';

import words from './meusFav.json';

export default function MeusFav() {
    const Uword = words[getIdioma()] || words.en;
    const [livros, setLivros] = useState(null);

    useEffect(() => {
        api.enviar('i').then((r) => {
            setLivros(r.ok && r.informacoes && typeof r.informacoes === 'object' ? Object.values(r.informacoes) : []);
        });
    }, []);

    return (
        <div className="boxCardMeusLivro">
            <ListHead icon={Star} title={Uword.title} subtitle={Uword.subtitulo} backLabel={Uword.voltar}>
                <Link to='/IHM/Livros' className='btn ghost'><Compass aria-hidden='true' />{Uword.explorar}</Link>
            </ListHead>

            {livros === null ? <Load /> : null}

            {livros && !livros.length ? (
                <div className='listEmpty'>
                    <Star aria-hidden='true' />
                    <p>{Uword.vazio}</p>
                    <Link to='/IHM/Livros' className='btn soft'><Compass aria-hidden='true' />{Uword.explorar}</Link>
                </div>
            ) : null}

            {livros && livros.length ? (
                <div className='listGrid'>
                    {emLinhas(livros, (l) => <Livro mine={false} text={Uword.ler} info={l} />)}
                </div>
            ) : null}

            <FloatBt />
        </div>
    );
}
