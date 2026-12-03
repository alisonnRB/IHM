import React, { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import { BookMarked, ChartColumnBig, Plus, Search, X, Send } from "lucide-react";
import './novaPubli.css';

import { BookTopBar } from '../../components/bookForm/bookForm.jsx';
import Load from '../../components/loading/loading.jsx';
import apiPublicar from '../../backend/controler/api_publicacao';
import apiBusca from '../../backend/controler/api_search';
import { getIdioma } from '../../backend/session';
import { capaUrl } from '../../config';
import { sanitizeHtml } from '../../utils/sanitize';
import words from './novaPubli.json';

const LIMITE = 306;
const POR_PAGINA = 18;

/** Diálogo para escolher o livro anexado (busca com paginação simples). */
function EscolherLivro({ Uword, onEscolher, onFechar }) {
    const [busca, setBusca] = useState('');
    const [livros, setLivros] = useState([]);
    const [carregando, setCarregando] = useState(false);
    const [temMais, setTemMais] = useState(false);
    const pagina = useRef(0);
    const inputRef = useRef(null);

    const carregar = useCallback(async (termo, reiniciar) => {
        setCarregando(true);
        if (reiniciar) pagina.current = 0;
        const r = await apiBusca.enviar(termo, null, null, null, null, pagina.current);
        const lista = r.ok && r.informacoes && typeof r.informacoes === 'object' ? Object.values(r.informacoes) : [];
        setLivros((antes) => {
            const base = reiniciar ? [] : antes;
            return [...base, ...lista.filter((l) => !base.some((b) => b.id === l.id))];
        });
        setTemMais(lista.length >= POR_PAGINA);
        pagina.current += POR_PAGINA;
        setCarregando(false);
    }, []);

    useEffect(() => {
        const t = setTimeout(() => carregar(busca.trim(), true), 350);
        return () => clearTimeout(t);
    }, [busca, carregar]);

    useEffect(() => {
        inputRef.current?.focus();
        const esc = (e) => { if (e.key === 'Escape') onFechar(); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, [onFechar]);

    return (
        <div className="dialogBackdrop" onClick={onFechar}>
            <div className="dialog pickBook" role="dialog" aria-modal="true" aria-labelledby="pickBookTitle" onClick={(e) => e.stopPropagation()}>
                <div className="pickBook__head">
                    <h2 id="pickBookTitle">{Uword.anexar}</h2>
                    <button type="button" className="iconBtn" aria-label={Uword.fechar} onClick={onFechar}><X aria-hidden="true" /></button>
                </div>
                <label className="pickBook__search">
                    <Search aria-hidden="true" />
                    <input ref={inputRef} type="search" value={busca} placeholder={Uword.buscarLivro} onChange={(e) => setBusca(e.target.value)} />
                </label>
                <ul className="pickBook__list">
                    {livros.map((l) => (
                        <li key={l.id}>
                            <button type="button" className="pickBook__item" onClick={() => onEscolher({ id: l.id, nome: l.nome, imagem: l.imagem })}>
                                <span className="pickBook__cover">
                                    {l.imagem ? <img src={capaUrl(l.imagem)} alt="" loading="lazy" /> : <span>{l.nome}</span>}
                                </span>
                                <span className="pickBook__info">
                                    <strong>{l.nome}</strong>
                                    <span dangerouslySetInnerHTML={{ __html: sanitizeHtml(l.sinopse || '') }} />
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
                {carregando ? <Load /> : null}
                {!carregando && livros.length === 0 ? <p className="pickBook__empty">{Uword.nenhumLivro}</p> : null}
                {!carregando && temMais ? (
                    <button type="button" className="btn ghost sm pickBook__more" onClick={() => carregar(busca.trim(), false)}>{Uword.carregarMais}</button>
                ) : null}
            </div>
        </div>
    );
}

export default function NovaPubli() {
    const navigate = useNavigate();
    const Uword = words[getIdioma()] || words.en;

    const [texto, setTexto] = useState('');
    const [livro, setLivro] = useState(null);
    const [escolhendo, setEscolhendo] = useState(false);

    const [comEnquete, setComEnquete] = useState(false);
    const [pergunta, setPergunta] = useState('');
    const [opcoes, setOpcoes] = useState(['', '']);

    const [enviando, setEnviando] = useState(false);
    const [erro, setErro] = useState('');
    const textoRef = useRef(null);

    useEffect(() => { textoRef.current?.focus(); }, []);

    // textarea cresce com o conteúdo
    useEffect(() => {
        const el = textoRef.current;
        if (!el) return;
        el.style.height = 'auto';
        el.style.height = `${el.scrollHeight}px`;
    }, [texto]);

    const opcoesValidas = opcoes.map((o) => o.trim()).filter(Boolean);
    const enqueteOk = !comEnquete || opcoesValidas.length >= 2;
    const vazio = !texto.trim() && !livro && !(comEnquete && opcoesValidas.length);
    const podePublicar = !vazio && enqueteOk && !enviando;

    const mudarOpcao = (i, valor) => setOpcoes((lista) => lista.map((o, j) => (j === i ? valor : o)));
    const removerOpcao = (i) => setOpcoes((lista) => lista.filter((_, j) => j !== i));

    const alternarEnquete = () => {
        if (comEnquete) {
            setComEnquete(false);
            setPergunta('');
            setOpcoes(['', '']);
        } else {
            setComEnquete(true);
        }
    };

    const publicar = async () => {
        if (!podePublicar) {
            if (!enqueteOk) setErro(Uword.enqueteMin);
            return;
        }
        setEnviando(true);
        setErro('');
        const enquete = { 0: '', 1: '', 2: '', 3: '' };
        if (comEnquete) opcoesValidas.forEach((o, i) => { enquete[i] = o; });
        const r = await apiPublicar.enviar(texto.trim(), livro ? { id: livro.id } : '', enquete, comEnquete ? pergunta.trim() : '');
        setEnviando(false);
        if (r.ok) {
            navigate(-1);
        } else {
            setErro(Uword.erro);
        }
    };

    const restante = LIMITE - texto.length;

    return (
        <div className="bookPage postPage">
            <BookTopBar title={Uword.titulo} subtitle={Uword.subtitulo} onBack={() => navigate(-1)} backLabel={Uword.voltar}>
                <button type="button" className="btn ghost hideMobile" onClick={() => navigate(-1)}>{Uword.cancelar}</button>
                <button type="button" className="btn primary" disabled={!podePublicar} onClick={publicar}>
                    <Send aria-hidden="true" />{enviando ? Uword.publicando : Uword.publicar}
                </button>
            </BookTopBar>

            <main className="composer">
                <section className="composer__card">
                    <label htmlFor="textoPubli" className="sr-only">{Uword.titulo}</label>
                    <textarea
                        id="textoPubli"
                        ref={textoRef}
                        className="composer__text"
                        rows={4}
                        value={texto}
                        maxLength={LIMITE}
                        placeholder={Uword.placeholder}
                        onChange={(e) => setTexto(e.target.value.slice(0, LIMITE))}
                    />

                    {livro ? (
                        <div className="composer__book">
                            <span className="composer__bookCover">
                                {livro.imagem ? <img src={capaUrl(livro.imagem)} alt="" /> : <span>{livro.nome}</span>}
                            </span>
                            <span className="composer__bookInfo">
                                <small>{Uword.livroAnexado}</small>
                                <strong>{livro.nome}</strong>
                            </span>
                            <button type="button" className="iconBtn" aria-label={Uword.removerLivro} title={Uword.removerLivro} onClick={() => setLivro(null)}>
                                <X aria-hidden="true" />
                            </button>
                        </div>
                    ) : null}

                    {comEnquete ? (
                        <div className="composer__poll">
                            <div className="composer__pollHead">
                                <span><ChartColumnBig aria-hidden="true" />{Uword.enquete}</span>
                                <button type="button" className="btn dangerGhost sm" onClick={alternarEnquete}>{Uword.removerEnquete}</button>
                            </div>
                            <input
                                type="text"
                                className="composer__input question"
                                value={pergunta}
                                maxLength={200}
                                placeholder={Uword.pergunta}
                                onChange={(e) => setPergunta(e.target.value)}
                            />
                            {opcoes.map((o, i) => (
                                <div className="composer__option" key={i}>
                                    <input
                                        type="text"
                                        className="composer__input"
                                        value={o}
                                        maxLength={100}
                                        placeholder={`${Uword.opcao} ${i + 1}`}
                                        onChange={(e) => mudarOpcao(i, e.target.value)}
                                    />
                                    {opcoes.length > 2 ? (
                                        <button type="button" className="iconBtn" aria-label={`${Uword.removerOpcao} ${i + 1}`} onClick={() => removerOpcao(i)}>
                                            <X aria-hidden="true" />
                                        </button>
                                    ) : null}
                                </div>
                            ))}
                            {opcoes.length < 4 ? (
                                <button type="button" className="btn soft sm composer__addOption" onClick={() => setOpcoes((l) => [...l, ''])}>
                                    <Plus aria-hidden="true" />{Uword.adicionarOpcao}
                                </button>
                            ) : null}
                        </div>
                    ) : null}

                    <div className="composer__toolbar">
                        <div className="composer__tools">
                            <button type="button" className={`composer__tool ${livro ? 'on' : ''}`} aria-pressed={Boolean(livro)} aria-label={livro ? Uword.trocarLivro : Uword.anexar} title={livro ? Uword.trocarLivro : Uword.anexar} onClick={() => setEscolhendo(true)}>
                                <BookMarked aria-hidden="true" /><span>{livro ? Uword.trocarLivro : Uword.anexar}</span>
                            </button>
                            <button type="button" className={`composer__tool ${comEnquete ? 'on' : ''}`} aria-pressed={comEnquete} aria-label={Uword.enquete} title={Uword.enquete} onClick={alternarEnquete}>
                                <ChartColumnBig aria-hidden="true" /><span>{Uword.enquete}</span>
                            </button>
                        </div>
                        <span className={`composer__count ${restante <= 20 ? 'danger' : restante <= 46 ? 'warn' : ''}`} aria-live="polite">
                            {texto.length}/{LIMITE}
                        </span>
                    </div>
                </section>

                {erro ? <p className="composer__error" role="alert">{erro}</p> : null}
            </main>

            {escolhendo ? (
                <EscolherLivro
                    Uword={Uword}
                    onFechar={() => setEscolhendo(false)}
                    onEscolher={(l) => { setLivro(l); setEscolhendo(false); }}
                />
            ) : null}
        </div>
    );
}
