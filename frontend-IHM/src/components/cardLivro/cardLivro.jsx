import React, { useMemo } from "react";
import { Link } from "react-router-dom";
import { Eye, Heart, Star, BookOpen, PenLine } from "lucide-react";
import './cardLivro.css';

import words from './cardLivro.json';
import { capaUrl } from '../../config';
import { sanitizeHtml } from '../../utils/sanitize';
import { getIdioma } from '../../backend/session';

/* Classificação indicativa: mesmas cores e rótulos das telas de livro */
const RATINGS = {
    livre: { label: 'L', color: '#0C9447' },
    dez: { label: '10', color: '#0F7DC2' },
    doze: { label: '12', color: '#E5B80B' },
    quatorze: { label: '14', color: '#E67824' },
    dezeseis: { label: '16', color: '#DB2827' },
    dezoito: { label: '18', color: '#1D1815' },
};

/** 1234 -> "1,2K"; 2500000 -> "2,5M" */
const compacto = (valor) => {
    const n = Number(valor) || 0;
    if (n >= 1000000) return `${(n / 1000000).toFixed(1).replace(/\.0$/, '')}M`;
    if (n >= 1000) return `${(n / 1000).toFixed(1).replace(/\.0$/, '')}K`;
    return String(n);
};

export default function Livro({ info = {}, mine = false }) {
    const Uword = words[getIdioma()] || words.en;
    const nome = info.nome || '...';
    const rating = RATINGS[info.classificacao] || RATINGS.livre;
    const capa = info.imagem ? capaUrl(info.imagem) : '';
    const sinopse = useMemo(() => sanitizeHtml(info.sinopse || ''), [info.sinopse]);
    const id = encodeURIComponent(JSON.stringify(info.id));

    return (
        <article className="CardLivro">
            <Link to={`/Ler/?id=${id}`} className="CardLivro__cover" aria-label={`${Uword.ler}: ${nome}`}>
                {capa
                    ? <img src={capa} alt="" loading="lazy" />
                    : <span className="CardLivro__noCover">{nome}</span>}
                <span className="CardLivro__rating" style={{ backgroundColor: rating.color }} title={info.classificacao}>
                    {rating.label}
                </span>
                {sinopse ? (
                    <span className="CardLivro__overlay" aria-hidden="true">
                        <span className="CardLivro__overlayText" dangerouslySetInnerHTML={{ __html: sinopse }} />
                    </span>
                ) : null}
            </Link>

            <div className="CardLivro__body">
                <h3 className="CardLivro__title" title={nome}>{nome}</h3>

                <ul className="CardLivro__stats">
                    <li title={Uword.visus}><Eye aria-hidden="true" /><span>{compacto(info.visus)}</span><span className="sr-only">{Uword.visus}</span></li>
                    <li title={Uword.curtidas}><Heart aria-hidden="true" /><span>{compacto(info.curtidas)}</span><span className="sr-only">{Uword.curtidas}</span></li>
                    <li title={Uword.favoritos}><Star aria-hidden="true" /><span>{compacto(info.favoritos)}</span><span className="sr-only">{Uword.favoritos}</span></li>
                </ul>

                {sinopse ? <div className="CardLivro__sinopse" dangerouslySetInnerHTML={{ __html: sinopse }} /> : null}

                <div className="CardLivro__actions">
                    <Link className="CardLivro__btn primary" to={`/Ler/?id=${id}`}>
                        <BookOpen aria-hidden="true" />
                        <span>{mine ? Uword.visu : Uword.ler}</span>
                    </Link>
                    {mine ? (
                        <Link className="CardLivro__btn soft" to={`/IHM/perfil/MeusLivros/escreva?id=${id}`}>
                            <PenLine aria-hidden="true" />
                            <span>{Uword.edit}</span>
                        </Link>
                    ) : null}
                </div>
            </div>
        </article>
    );
}
