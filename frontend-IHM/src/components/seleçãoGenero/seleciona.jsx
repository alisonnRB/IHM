import React, { useEffect, useMemo, useState } from "react";
import { Check } from "lucide-react";
import './seleciona.css';

import api from '../../backend/controler/api_gender';

/**
 * Grade de gêneros para marcar/desmarcar (até `Limit`).
 * Props:
 *  - generos: índices (base 0) já escolhidos;
 *  - setSelecao(obj): recebe { 0: bool, 1: bool, ... } a cada mudança;
 *  - setConta(n): recebe quantos estão marcados.
 */
export default function SelecionaGeneros({ Limit = 7, generos, setSelecao, setConta }) {
    const [lista, setLista] = useState([]);
    const [marcados, setMarcados] = useState(() => new Set());

    useEffect(() => {
        let vivo = true;
        api.enviar().then((r) => {
            if (!vivo || !r.ok || !r.informacoes || typeof r.informacoes !== 'object') return;
            const itens = Object.entries(r.informacoes)
                .map(([k, nome]) => ({ i: Number(k) - 1, nome: String(nome) }))
                .filter((g) => Number.isInteger(g.i) && g.i >= 0)
                .sort((a, b) => a.i - b.i);
            setLista(itens);
        });
        return () => { vivo = false; };
    }, []);

    // Seleção inicial vinda de fora (ex.: gêneros já salvos no perfil)
    useEffect(() => {
        if (Array.isArray(generos)) {
            setMarcados(new Set(generos.map(Number).filter((n) => Number.isInteger(n) && n >= 0).slice(0, Limit)));
        }
    }, [generos, Limit]);

    // Mantém o formulário pai em dia
    useEffect(() => {
        const total = Math.max(17, lista.length);
        const obj = {};
        for (let i = 0; i < total; i++) obj[i] = marcados.has(i);
        setSelecao?.(obj);
        setConta?.(marcados.size);
    }, [marcados, lista.length, setSelecao, setConta]);

    const cheio = marcados.size >= Limit;

    const alternar = (i) => {
        setMarcados((antes) => {
            const novo = new Set(antes);
            if (novo.has(i)) novo.delete(i);
            else if (novo.size < Limit) novo.add(i);
            return novo;
        });
    };

    const carregando = useMemo(() => lista.length === 0, [lista]);

    return (
        <div className={`genreGrid ${carregando ? 'loading' : ''}`} role='group'>
            {carregando
                ? Array.from({ length: 12 }, (_, k) => <span key={k} className='genreOpt skeleton' aria-hidden='true' />)
                : lista.map(({ i, nome }, k) => {
                    const on = marcados.has(i);
                    return (
                        <button
                            key={i}
                            type='button'
                            className={`genreOpt ${on ? 'on' : ''}`}
                            aria-pressed={on}
                            disabled={!on && cheio}
                            onClick={() => alternar(i)}
                            style={{ '--k': k }}
                        >
                            <span className='genreOpt__check' aria-hidden='true'><Check /></span>
                            <span className='genreOpt__name'>{nome.toLowerCase()}</span>
                        </button>
                    );
                })}
        </div>
    );
}
