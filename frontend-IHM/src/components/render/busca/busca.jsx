import React, { useCallback, useEffect, useRef, useState } from "react";
import { useInView } from 'react-intersection-observer';
import { Search, X, Users, UserX } from 'lucide-react';
import './busca.css';

import api from '../../../backend/controler/api_Usuarios';
import { getIdioma } from '../../../backend/session';
import CardPessoa from "./cardPessoa/cardPessoa.jsx";

import words from './busca.json';

const POR_PAGINA = 20;

/** Busca de pessoas: digite para filtrar; a lista carrega mais ao rolar. */
export default function Busca() {
    const Uword = words[getIdioma()] || words.en;

    const [texto, setTexto] = useState('');
    const [termo, setTermo] = useState('');
    const [pessoas, setPessoas] = useState([]);
    const [fim, setFim] = useState(false);
    const [carregando, setCarregando] = useState(true);

    const offset = useRef(0);
    const pedido = useRef(0);
    const inputRef = useRef(null);
    const [ref, inView] = useInView({ rootMargin: '200px' });

    // Espera o usuário parar de digitar
    useEffect(() => {
        const t = setTimeout(() => setTermo(texto.trim()), 300);
        return () => clearTimeout(t);
    }, [texto]);

    const carregar = useCallback(async (reiniciar) => {
        const meu = ++pedido.current;
        if (reiniciar) offset.current = 0;
        setCarregando(true);
        const r = await api.enviar(termo, offset.current);
        if (meu !== pedido.current) return; // resposta de uma busca antiga
        const lista = r.ok && r.informacoes && typeof r.informacoes === 'object' ? Object.values(r.informacoes) : [];
        setPessoas((antes) => {
            const base = reiniciar ? [] : antes;
            return [...base, ...lista.filter((p) => !base.some((b) => b.id === p.id))];
        });
        offset.current += POR_PAGINA;
        setFim(lista.length < POR_PAGINA);
        setCarregando(false);
    }, [termo]);

    useEffect(() => { carregar(true); }, [carregar]);

    useEffect(() => {
        if (inView && !carregando && !fim) carregar(false);
    }, [inView, carregando, fim, carregar]);

    const limpar = () => { setTexto(''); inputRef.current?.focus(); };
    const vazio = !carregando && pessoas.length === 0;

    return (
        <div className='peoplePage'>
            <header className='peoplePage__head'>
                <h1><Users aria-hidden='true' />{Uword.title}</h1>
                <p>{Uword.subtitulo}</p>
            </header>

            <div className='peopleSearch' role='search'>
                <Search className='peopleSearch__icon' aria-hidden='true' />
                <input
                    ref={inputRef}
                    type='search'
                    value={texto}
                    placeholder={Uword.buscar}
                    aria-label={Uword.buscar}
                    autoComplete='off'
                    enterKeyHint='search'
                    onChange={(e) => setTexto(e.target.value)}
                />
                {texto ? (
                    <button type='button' className='peopleSearch__clear' aria-label={Uword.limpar} onClick={limpar}>
                        <X aria-hidden='true' />
                    </button>
                ) : null}
            </div>

            <p className='peoplePage__count' aria-live='polite'>
                {termo && !carregando ? Uword.resultados.replace('{q}', termo) : termo ? '' : Uword.sugestoes}
            </p>

            {vazio ? (
                <div className='peopleEmpty'>
                    <UserX aria-hidden='true' />
                    <p>{Uword.not}</p>
                    {termo ? <button type='button' className='peopleEmpty__btn' onClick={limpar}>{Uword.limpar}</button> : null}
                </div>
            ) : (
                <div className='peopleGrid'>
                    {pessoas.map((p, i) => <CardPessoa key={p.id} user={p} index={i} />)}
                    {carregando ? Array.from({ length: pessoas.length ? 3 : 6 }, (_, k) => (
                        <div key={`sk${k}`} className='personCard skeleton' aria-hidden='true'>
                            <span className='sk sk--avatar' /><span className='sk sk--line' />
                        </div>
                    )) : null}
                </div>
            )}

            <div className='disparador' ref={ref}>
                {fim && pessoas.length > POR_PAGINA - 1 ? <p className='peoplePage__end'>{Uword.noMore}</p> : null}
            </div>
        </div>
    );
}
