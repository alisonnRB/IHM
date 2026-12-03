import { useCallback, useEffect, useRef, useState } from 'react';
import { useInView } from 'react-intersection-observer';

/**
 * Scroll infinito: busca páginas de `tamanho` itens quando o sentinela entra na tela.
 * - uma requisição por vez (sem páginas duplicadas, mesmo com StrictMode);
 * - fim detectado por página incompleta ou resposta vazia ('nao', '', []);
 * - itens repetidos (mesmo id) são descartados;
 * - `chave` diferente reinicia a lista e descarta respostas antigas.
 */
export default function usePaginacao(buscarPagina, { tamanho, chave = '', ativo = true } = {}) {
    const [itens, setItens] = useState([]);
    const [carregando, setCarregando] = useState(false);
    const [fim, setFim] = useState(false);
    const [ref, inView] = useInView({ rootMargin: '300px' });

    const offset = useRef(0);
    const ocupado = useRef(false);
    const acabou = useRef(false);
    const geracao = useRef(0);
    const buscarRef = useRef(buscarPagina);
    buscarRef.current = buscarPagina;

    const carregar = useCallback(async () => {
        if (ocupado.current || acabou.current) return;
        ocupado.current = true;
        const minha = geracao.current;
        setCarregando(true);
        let lista = [];
        let ok = false;
        try {
            const r = await buscarRef.current(offset.current);
            ok = !!r?.ok;
            const info = r?.informacoes;
            lista = ok && info && typeof info === 'object' ? Object.values(info).filter(Boolean) : [];
        } catch {
            ok = false;
        }
        if (minha !== geracao.current) return; // a lista foi reiniciada no meio do caminho
        if (ok) {
            offset.current += tamanho;
            setItens((antes) => {
                const ids = new Set(antes.map((a) => a?.id));
                return [...antes, ...lista.filter((l) => l?.id === undefined || !ids.has(l.id))];
            });
            if (lista.length < tamanho) {
                acabou.current = true;
                setFim(true);
            }
        } else {
            // Falha de rede: para aqui para não ficar em loop; recarregar a página tenta de novo
            acabou.current = true;
            setFim(true);
        }
        ocupado.current = false;
        setCarregando(false);
    }, [tamanho]);

    // Reinicia quando a chave muda (e na montagem)
    useEffect(() => {
        if (!ativo) return;
        geracao.current += 1;
        offset.current = 0;
        ocupado.current = false;
        acabou.current = false;
        setItens([]);
        setFim(false);
        carregar();
    }, [chave, ativo, carregar]);

    // Sentinela visível (ou continua visível depois de uma página curta): busca a próxima
    useEffect(() => {
        if (ativo && inView && !fim && !carregando && itens.length) carregar();
    }, [ativo, inView, fim, carregando, itens.length, carregar]);

    return { itens, setItens, carregando, fim, ref };
}
