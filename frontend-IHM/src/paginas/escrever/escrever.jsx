import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import JoditEditor from 'jodit-react';
import { BookOpen, Check, CloudOff, FileText, Loader2, Plus, Settings2, Trash2 } from "lucide-react";

import './escrever.css';

import apiBook from '../../backend/controler/api_InfosLivro';
import apiSalva from '../../backend/controler/api_salvaLivro';
import apiDell from '../../backend/controler/api_DellCap';
import apiPronto from '../../backend/controler/api_CapPronto';
import apiCap from '../../backend/controler/api_contentCap';
import { capaUrl } from '../../config';
import { getIdioma } from '../../backend/session';
import { BookTopBar, ConfirmDialog, RatingBadge } from '../../components/bookForm/bookForm.jsx';

import words from './escrever.json';

const AUTOSAVE_MS = 1500;

const parseObj = (valor) => {
    try {
        const obj = typeof valor === 'string' ? JSON.parse(valor || '{}') : valor;
        return obj && typeof obj === 'object' ? obj : {};
    } catch {
        return {};
    }
};

const contaPalavras = (html) => {
    const texto = String(html || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').trim();
    return texto ? texto.split(/\s+/).length : 0;
};

/**
 * Escrita do livro: sumário à esquerda (sinopse + capítulos) e a folha à direita.
 * O texto é salvo sozinho alguns segundos depois de cada alteração e ao trocar de capítulo.
 */
export default function Escrever() {
    const navigate = useNavigate();
    const location = useLocation();
    const Uword = words[getIdioma()];
    const dark = localStorage.getItem('tema') === 'dark';
    const idLivro = useMemo(() => {
        try {
            return JSON.parse(new URLSearchParams(location.search).get('id'));
        } catch {
            return null;
        }
    }, [location.search]);

    const [info, setInfo] = useState(null);
    const [titulos, setTitulos] = useState({});
    const [prontos, setProntos] = useState({});

    const [cap, setCap] = useState(0);
    const [titulo, setTitulo] = useState('');
    const [htmlInicial, setHtmlInicial] = useState('');
    const [editorKey, setEditorKey] = useState(0);
    const [palavras, setPalavras] = useState(0);
    const [status, setStatus] = useState('salvo'); // salvo | pendente | salvando | erro
    const [confirmar, setConfirmar] = useState(false);
    const [ocupado, setOcupado] = useState(false);

    // Estado lido pelo salvamento (que roda fora do ciclo de render)
    const atual = useRef({ cap: 0, titulo: '', html: '', sujo: false });
    const timer = useRef(null);
    const abertoEm = useRef(0);

    const carregarLivro = useCallback(async () => {
        const r = await apiBook.enviar(idLivro);
        if (!r.ok || !r.informacoes) return null;
        setInfo(r.informacoes);
        setTitulos(parseObj(r.informacoes.texto));
        setProntos(parseObj(r.informacoes.pronto));
        return r.informacoes;
    }, [idLivro]);

    const abrir = useCallback(async (n, livro) => {
        let html = '';
        let nomeCap = '';
        if (n === 0) {
            html = livro?.sinopse || '';
        } else {
            const r = await apiCap.enviar(null, n, idLivro);
            html = r.ok && typeof r.informacoes === 'string' ? r.informacoes : '';
            nomeCap = parseObj(livro?.texto)[n] || '';
        }
        atual.current = { cap: n, titulo: nomeCap, html, sujo: false };
        abertoEm.current = Date.now();
        setCap(n);
        setTitulo(nomeCap);
        setHtmlInicial(html);
        setPalavras(contaPalavras(html));
        setEditorKey((k) => k + 1);
        setStatus('salvo');
    }, [idLivro]);

    const salvar = useCallback(async () => {
        clearTimeout(timer.current);
        const { cap: n, titulo: t, html, sujo } = atual.current;
        if (!sujo) return true;
        setStatus('salvando');
        const r = await apiSalva.enviar(html, n, idLivro, t);
        if (!r.ok) {
            setStatus('erro');
            return false;
        }
        // Só marca como limpo se nada mudou durante o envio
        if (atual.current.cap === n && atual.current.html === html && atual.current.titulo === t) {
            atual.current.sujo = false;
            setStatus('salvo');
        } else {
            setStatus('pendente');
        }
        if (n === 0) {
            setInfo((i) => (i ? { ...i, sinopse: html } : i));
        } else {
            setTitulos((old) => ({ ...old, [n]: t }));
        }
        return true;
    }, [idLivro]);

    const marcarSujo = () => {
        atual.current.sujo = true;
        setStatus('pendente');
        clearTimeout(timer.current);
        timer.current = setTimeout(salvar, AUTOSAVE_MS);
    };

    // Primeira carga
    useEffect(() => {
        // rascunho local da versão antiga do editor (era reenviado a cada visita)
        localStorage.removeItem('dadosUsuario');
        if (!idLivro) return;
        carregarLivro().then((livro) => { if (livro) abrir(0, livro); });
    }, [idLivro, carregarLivro, abrir]);

    // Salva ao sair da página e avisa se o navegador for fechado com algo pendente
    useEffect(() => {
        const antesDeSair = (e) => {
            if (atual.current.sujo) {
                salvar();
                e.preventDefault();
                e.returnValue = '';
            }
        };
        window.addEventListener('beforeunload', antesDeSair);
        return () => {
            window.removeEventListener('beforeunload', antesDeSair);
            salvar();
        };
    }, [salvar]);

    const selecionar = async (n) => {
        if (n === cap || ocupado) return;
        setOcupado(true);
        await salvar();
        await abrir(n, { ...info, texto: JSON.stringify(titulos) });
        setOcupado(false);
    };

    const novoCapitulo = async () => {
        if (ocupado) return;
        setOcupado(true);
        await salvar();
        const numeros = Object.keys(titulos).map(Number).filter((x) => x > 0);
        const n = numeros.length ? Math.max(...numeros) + 1 : 1;
        const r = await apiSalva.enviar('', n, idLivro, Uword.novo);
        if (r.ok) {
            const livro = await carregarLivro();
            await abrir(n, livro);
        }
        setOcupado(false);
    };

    const excluir = async () => {
        setConfirmar(false);
        setOcupado(true);
        clearTimeout(timer.current);
        atual.current.sujo = false;
        const r = await apiDell.enviar(cap, idLivro);
        if (r.ok) {
            const livro = await carregarLivro();
            await abrir(0, livro);
        }
        setOcupado(false);
    };

    // O servidor recebe o estado atual e inverte (1 = publicado)
    const alternarPublicado = async () => {
        if (cap === 0) return;
        await salvar();
        const publicado = Number(prontos[cap]) === 1;
        const r = await apiPronto.enviar(publicado, cap, idLivro);
        if (r.ok) {
            setProntos((p) => ({ ...p, [cap]: publicado ? 0 : 1 }));
        }
    };

    const config = useMemo(() => ({
        readonly: false,
        theme: dark ? 'dark' : 'default',
        placeholder: Uword.placeholder,
        language: getIdioma() === 'pt' ? 'pt_br' : getIdioma(),
        minHeight: 480,
        toolbarAdaptive: false,
        toolbarSticky: true,
        toolbarStickyOffset: 68,
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        statusbar: false,
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        defaultActionOnPaste: 'insert_clear_html',
        buttons: [
            'paragraph', '|', 'bold', 'italic', 'underline', 'strikethrough', '|',
            'ul', 'ol', 'align', '|', 'link', 'hr', '|', 'undo', 'redo', '|', 'fullsize',
        ],
    }), [dark, Uword]);

    const capitulos = Object.keys(titulos).map(Number).filter((n) => n > 0).sort((a, b) => a - b);
    const publicado = Number(prontos[cap]) === 1;

    const statusInfo = {
        salvo: { icon: <Check aria-hidden="true" />, text: Uword.salvo },
        pendente: { icon: <span className="dotPending" aria-hidden="true" />, text: Uword.pendente },
        salvando: { icon: <Loader2 className="spin" aria-hidden="true" />, text: Uword.salvando },
        erro: { icon: <CloudOff aria-hidden="true" />, text: Uword.erro },
    }[status];

    return (
        <div className="bookPage writePage">
            <BookTopBar
                title={info ? info.nome : '...'}
                subtitle={<span className={`saveStatus ${status}`} role="status">{statusInfo.icon}{statusInfo.text}</span>}
                onBack={() => navigate('/IHM/perfil/MeusLivros')}
                backLabel={Uword.voltar}
            >
                <Link className="btn ghost sm" to={`/Ler/?id=${encodeURIComponent(JSON.stringify(idLivro))}`} title={Uword.ler}>
                    <BookOpen aria-hidden="true" /><span className="hideMobile">{Uword.ler}</span>
                </Link>
                <Link className="btn ghost sm" to={`/IHM/perfil/MeusLivros/escreva/editar?id=${encodeURIComponent(idLivro)}`} title={Uword.detalhes}>
                    <Settings2 aria-hidden="true" /><span className="hideMobile">{Uword.detalhes}</span>
                </Link>
                <button type="button" className="btn primary sm" onClick={salvar} disabled={status === 'salvo' || status === 'salvando'}>
                    {Uword.salvar}
                </button>
            </BookTopBar>

            <div className="writeLayout">
                <aside className="chapterNav" aria-label={Uword.capitulos}>
                    {info ? (
                        <div className="chapterNav__book">
                            <div className="chapterNav__cover">
                                {info.imagem ? <img src={capaUrl(info.imagem)} alt="" /> : <span>{info.nome}</span>}
                            </div>
                            <div className="chapterNav__meta">
                                <RatingBadge value={info.classificacao} size="sm" />
                                <span>{capitulos.length} {capitulos.length === 1 ? Uword.cap.toLowerCase() : `${Uword.cap.toLowerCase()}s`}</span>
                            </div>
                        </div>
                    ) : null}

                    <p className="chapterNav__label">{Uword.capitulos}</p>
                    <ol className="chapterNav__list">
                        <li>
                            <button type="button" className={`chapterItem ${cap === 0 ? 'on' : ''}`} aria-current={cap === 0} onClick={() => selecionar(0)}>
                                <span className="chapterItem__num"><FileText aria-hidden="true" /></span>
                                <span className="chapterItem__title">{Uword.sinopse}</span>
                            </button>
                        </li>
                        {capitulos.map((n) => (
                            <li key={n}>
                                <button type="button" className={`chapterItem ${cap === n ? 'on' : ''}`} aria-current={cap === n} onClick={() => selecionar(n)}>
                                    <span className="chapterItem__num">{n}</span>
                                    <span className="chapterItem__title">{(cap === n ? titulo : titulos[n]) || Uword.semTitulo}</span>
                                    <span
                                        className={`chapterItem__state ${Number(prontos[n]) === 1 ? 'pub' : ''}`}
                                        title={Number(prontos[n]) === 1 ? Uword.publicado : Uword.rascunho}
                                    />
                                </button>
                            </li>
                        ))}
                    </ol>
                    <button type="button" className="btn soft addChapter" onClick={novoCapitulo} disabled={ocupado || !info}>
                        <Plus aria-hidden="true" />{Uword.novo}
                    </button>
                </aside>

                <main className="writeMain">
                    <div className="paperBar">
                        <span className="paperBar__label">
                            {cap === 0 ? Uword.sinopse : `${Uword.cap} ${cap}`}
                            <span className="paperBar__words">· {palavras} {Uword.palavras}</span>
                        </span>
                        {cap !== 0 ? (
                            <div className="paperBar__actions">
                                <label className="inlineSwitch" title={Uword.publicarDica}>
                                    <input type="checkbox" role="switch" checked={publicado} onChange={alternarPublicado} />
                                    <span className="switch" aria-hidden="true" />
                                    {Uword.publicar}
                                </label>
                                <button type="button" className="iconBtn danger" onClick={() => setConfirmar(true)} aria-label={Uword.excluir} title={Uword.excluir}>
                                    <Trash2 aria-hidden="true" />
                                </button>
                            </div>
                        ) : null}
                    </div>

                    <article className="paper">
                        {cap === 0 ? (
                            <div className="paper__head">
                                <h1 className="paper__title">{Uword.sinopse}</h1>
                                <p className="paper__hint">{Uword.sinopseDica}</p>
                            </div>
                        ) : (
                            <input
                                className="paper__title"
                                type="text"
                                maxLength={100}
                                value={titulo}
                                placeholder={Uword.tituloPlaceholder}
                                aria-label={Uword.tituloPlaceholder}
                                onChange={(e) => { setTitulo(e.target.value); atual.current.titulo = e.target.value; marcarSujo(); }}
                            />
                        )}
                        {info ? (
                            <JoditEditor
                                key={editorKey}
                                value={htmlInicial}
                                config={config}
                                onChange={(html) => {
                                    if (html === atual.current.html) return;
                                    atual.current.html = html;
                                    setPalavras(contaPalavras(html));
                                    // O editor normaliza o HTML logo ao abrir; isso não é edição
                                    if (Date.now() - abertoEm.current > 600) marcarSujo();
                                }}
                            />
                        ) : null}
                    </article>
                </main>
            </div>

            <ConfirmDialog
                open={confirmar}
                danger
                title={Uword.excluirTitulo}
                text={Uword.excluirTexto}
                confirmLabel={Uword.excluirConfirmar}
                cancelLabel={Uword.cancelar}
                onConfirm={excluir}
                onCancel={() => setConfirmar(false)}
            />
        </div>
    );
}
