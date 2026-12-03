import React from "react";
import './slideLivro.css';
import { capaUrl } from '../../../../config';

const MAX = 10;

/** Prateleira com as capas (prévia de "Meus livros" / "Meus favoritos" no perfil). */
export default function SlideLivro({ livro, vazio = '' }) {
    const lista = livro && typeof livro === 'object' ? Object.values(livro).filter(Boolean).slice(0, MAX) : [];

    if (!lista.length) {
        return <div className="shelf empty"><p>{vazio}</p></div>;
    }

    return (
        <div className="shelf">
            <ul className="shelf__row">
                {lista.map((l, i) => (
                    <li key={l.id ?? i} className="shelf__book" style={{ '--i': i }}>
                        {l.imagem
                            ? <img src={capaUrl(l.imagem)} alt={l.nome || ''} loading="lazy" />
                            : <span className="shelf__noCover">{l.nome}</span>}
                    </li>
                ))}
            </ul>
        </div>
    );
}
