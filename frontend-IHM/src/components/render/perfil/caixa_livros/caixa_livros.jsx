import React from "react";
import { Link } from "react-router-dom";
import { BookOpen, Pencil, Star, ChevronRight } from "lucide-react";

import MeusLivros from '../slideLivro/slideLivro.jsx';

export default function Caixa_livros(props) {
    const { Uword } = props;

    return (
        <>
            <section className='boxMeulivro'>
                <div className='sectionHead wide'>
                    <h2><BookOpen aria-hidden='true' />{Uword.meusLivros}</h2>
                    <Link to='/IHM/perfil/MeusLivros' className='pillAction sm'>
                        <Pencil aria-hidden='true' />{Uword.gerenciar}
                    </Link>
                </div>
                <Link to='/IHM/perfil/MeusLivros' id='link' aria-label={Uword.meusLivros}>
                    <MeusLivros livro={props.livro} vazio={Uword.semLivros} />
                </Link>
            </section>

            <section className='boxMeulivro'>
                <div className='sectionHead wide'>
                    <h2><Star aria-hidden='true' />{Uword.meusFavoritos}</h2>
                    <Link to='/IHM/perfil/MeusFavoritos' className='pillAction sm'>
                        {Uword.verTodos}<ChevronRight aria-hidden='true' />
                    </Link>
                </div>
                <Link to='/IHM/perfil/MeusFavoritos' id='link' aria-label={Uword.meusFavoritos}>
                    <MeusLivros livro={props.livroF} vazio={Uword.semFavoritos} />
                </Link>
            </section>

            <div className="space" />
        </>
    );
}
