import React, { useEffect, useState } from 'react';
import './avatar.css';
import { iniciais } from '../../utils/iniciais';

// Pares de cores da identidade (tons de azul-petróleo e complementares suaves)
const PALETA = [
    ['#0B6E7D', '#13505C'],
    ['#2B8C9B', '#0B4F5C'],
    ['#C9774B', '#9C4F2C'],
    ['#5B6FB3', '#384A8A'],
    ['#B65A7A', '#8A3D58'],
    ['#4F8A5B', '#2F6640'],
    ['#8A6BB8', '#5E4690'],
    ['#C29A3A', '#94701F'],
];

function corDe(texto) {
    let h = 0;
    for (const c of String(texto || '')) h = (h * 31 + c.codePointAt(0)) >>> 0;
    return PALETA[h % PALETA.length];
}

/**
 * Foto de perfil redonda. Sem foto (ou se a imagem falhar), mostra as iniciais do nome
 * sobre um degradê com cor fixa para cada pessoa.
 */
export default function Avatar({ src, nome, size = 56, className = '' }) {
    const [erro, setErro] = useState(false);
    useEffect(() => setErro(false), [src]);

    const [de, para] = corDe(nome);
    const estilo = { '--av-size': `${size}px`, '--av-from': de, '--av-to': para };

    return (
        <span className={`avatar ${className}`} style={estilo} aria-hidden='true'>
            {src && !erro
                ? <img src={src} alt='' loading='lazy' onError={() => setErro(true)} />
                : <span className='avatar__initials'>{iniciais(nome)}</span>}
        </span>
    );
}
