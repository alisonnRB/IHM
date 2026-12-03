import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { useLocation, Link, useNavigate } from "react-router-dom";
import {
    ArrowLeft, Star, Heart, Flag, ListOrdered, X, ChevronLeft, ChevronRight, Type, Minus, Plus, Check,
} from "lucide-react";
import './ler.css';

import apiLivro from '../../backend/controler/api_InfosLivro';
import apiCapitulo from '../../backend/controler/api_contentCap';
import apiAutor from '../../backend/controler/api_info';
import vision from '../../backend/controler/api_visuL.js';
import Report from '../../backend/controler/api_reportar.js';
import curtida from '../../backend/controler/api_curtir';
import curtiram from '../../backend/controler/api_buscaCurtidas';
import favorito from '../../backend/controler/api_favoritar';
import favoritou from '../../backend/controler/api_buscaFavoritos';
import Seguir from '../../backend/controler/api_seguir';
import Seguindo from '../../backend/controler/api_buscaSeguidores';

import Comentarios from "./comentarios/comentarios.jsx";
import { getIdioma } from '../../backend/session';
import { capaUrl, perfilUrl } from '../../config';
import { sanitizeHtml } from '../../utils/sanitize';
import words from './ler.json';
import audioSrc from '../../sounds/curtida.mp3';
import noF from '../../imgs/perfil.png';
import { tocar } from '../../utils/som';

const COR_PADRAO = '#0B6E7D';
const TAMANHOS = [0.95, 1.05, 1.15, 1.28, 1.42];
const DENUNCIAS = [
    { value: 'Conteudo inapropriado', key: 'content' },
    { value: 'Plagio', key: 'plagio' },
    { value: 'Violacao dos Direitos Autorais', key: 'viola' },
    { value: 'incitacao a ilegalidade', key: 'ilegal' },
];

const lerJson = (valor, padrao) => {
    try {
        const v = typeof valor === 'string' ? JSON.parse(valor) : valor;
        return v && typeof v === 'object' ? v : padrao;
    } catch {
        return padrao;
    }
};

export default function Ler() {
    const location = useLocation();
    const navigate = useNavigate();
    const Uword = words[getIdioma()] || words.en;
    const meuId = localStorage.getItem('id');
    const [audio] = useState(() => new Audio(audioSrc));

    const idLivro = useMemo(() => {
        try {
            return JSON.parse(new URLSearchParams(location.search).get('id'));
        } catch {
            return 0;
        }
    }, [location.search]);

    const [livro, setLivro] = useState(null);
    const [autor, setAutor] = useState(null);
    const [cap, setCap] = useState(0);
    const [conteudo, setConteudo] = useState('');
    const [carregandoCap, setCarregandoCap] = useState(false);

    const [curtidas, setCurtidas] = useState('');
    const [curtido, setCurtido] = useState(false);
    const [fav, setFav] = useState(false);
    const [seguindo, setSeguindo] = useState(false);
    const [curtindo, setCurtindo] = useState(false);
    const [openRes, setOpenRes] = useState('');

    const [sumarioAberto, setSumarioAberto] = useState(false);
    const [ajustes, setAjustes] = useState(false);
    const [denunciando, setDenunciando] = useState(false);
    const [denunciado, setDenunciado] = useState(false);
    const [fonte, setFonte] = useState(() => {
        const v = Number(localStorage.getItem('leituraFonte'));
        return Number.isInteger(v) && v >= 0 && v < TAMANHOS.length ? v : 1;
    });
    const [progresso, setProgresso] = useState(0);
    const artigoRef = useRef(null);

    const cor = livro && livro.tema ? livro.tema : COR_PADRAO;
    const titulos = useMemo(() => lerJson(livro && livro.texto, {}), [livro]);
    const prontos = useMemo(() => lerJson(livro && livro.pronto, {}), [livro]);

    // Sinopse (0) + capítulos publicados, na ordem
    const capitulos = useMemo(() => {
        const lista = [{ n: 0, titulo: Uword.sinopse }];
        Object.keys(titulos).map(Number).filter((n) => n > 0 && prontos[n]).sort((a, b) => a - b)
            .forEach((n) => lista.push({ n, titulo: titulos[n] || `${Uword.capitulo} ${n}` }));
        return lista;
    }, [titulos, prontos, Uword]);

    const indice = capitulos.findIndex((c) => c.n === cap);
    const anterior = indice > 0 ? capitulos[indice - 1] : null;
    const proximo = indice >= 0 && indice < capitulos.length - 1 ? capitulos[indice + 1] : null;
    const atual = capitulos[indice] || capitulos[0];

    // ---------- Dados ----------

    const buscarLivro = useCallback(async () => {
        if (!idLivro) return;
        const r = await apiLivro.enviar(idLivro);
        if (r.ok && r.informacoes) setLivro(r.informacoes);
    }, [idLivro]);

    const buscarInteracoes = useCallback(async (userId) => {
        if (!userId) return;
        const [a, c, f, s] = await Promise.all([
            apiAutor.enviar(userId),
            curtiram.enviar(userId, idLivro, 'livro'),
            favoritou.enviar(idLivro),
            Seguindo.enviar(userId),
        ]);
        if (a.ok) setAutor(a.informacoes);
        if (c.ok) setCurtidas(c.informacoes);
        setFav(Boolean(f.informacoes));
        setSeguindo(Boolean(s.informacoes));
    }, [idLivro]);

    useEffect(() => {
        buscarLivro();
        if (idLivro) vision.enviar(idLivro);
    }, [buscarLivro, idLivro]);

    useEffect(() => {
        if (livro && livro.user_id) buscarInteracoes(livro.user_id);
    }, [livro, buscarInteracoes]);

    useEffect(() => {
        if (curtindo && livro) {
            buscarInteracoes(livro.user_id);
            setCurtindo(false);
        }
    }, [curtindo, livro, buscarInteracoes]);

    useEffect(() => {
        const lista = curtidas && typeof curtidas === 'object' ? Object.values(curtidas) : [];
        setCurtido(lista.some((c) => Number(c.coment) === 0 && String(c.id_user) === String(meuId)));
    }, [curtidas, meuId]);

    const totalCurtidas = useMemo(() => {
        const lista = curtidas && typeof curtidas === 'object' ? Object.values(curtidas) : [];
        return lista.filter((c) => Number(c.coment) === 0).length;
    }, [curtidas]);

    // Conteúdo do capítulo
    useEffect(() => {
        if (!livro) return undefined;
        if (cap === 0) {
            setConteudo(livro.sinopse || '');
            return undefined;
        }
        let vivo = true;
        setCarregandoCap(true);
        apiCapitulo.enviar(livro.user_id, cap, livro.id).then((r) => {
            if (!vivo) return;
            setConteudo(r.ok ? r.informacoes || '' : '');
            setCarregandoCap(false);
        });
        return () => { vivo = false; };
    }, [livro, cap]);

    // ---------- Navegação ----------

    const irPara = useCallback((n) => {
        setCap(n);
        setSumarioAberto(false);
        setOpenRes('fechado');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }, []);

    useEffect(() => {
        const teclas = (e) => {
            const alvo = e.target;
            if (alvo && (alvo.tagName === 'INPUT' || alvo.tagName === 'TEXTAREA' || alvo.isContentEditable)) return;
            if (e.key === 'ArrowRight' && proximo) irPara(proximo.n);
            if (e.key === 'ArrowLeft' && anterior) irPara(anterior.n);
            if (e.key === 'Escape') { setSumarioAberto(false); setAjustes(false); setDenunciando(false); }
        };
        window.addEventListener('keydown', teclas);
        return () => window.removeEventListener('keydown', teclas);
    }, [proximo, anterior, irPara]);

    // Barra de progresso de leitura
    useEffect(() => {
        let frame = 0;
        const medir = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const el = artigoRef.current;
                if (!el) return;
                const r = el.getBoundingClientRect();
                const total = r.height - window.innerHeight * 0.6;
                const lido = Math.min(Math.max(-r.top + 80, 0), Math.max(total, 1));
                setProgresso(total > 0 ? lido / total : 1);
            });
        };
        medir();
        window.addEventListener('scroll', medir, { passive: true });
        window.addEventListener('resize', medir);
        return () => {
            cancelAnimationFrame(frame);
            window.removeEventListener('scroll', medir);
            window.removeEventListener('resize', medir);
        };
    }, [conteudo]);

    useEffect(() => { localStorage.setItem('leituraFonte', String(fonte)); }, [fonte]);

    // ---------- Ações ----------

    const curtir = async () => {
        if (!curtido) tocar(audio);
        setCurtido(!curtido);
        const r = await curtida.enviar(idLivro, 'livro', 0);
        if (r.ok && livro) buscarInteracoes(livro.user_id);
    };

    const favoritar = async () => {
        setFav(!fav);
        const r = await favorito.enviar(idLivro);
        if (r.ok && livro) buscarInteracoes(livro.user_id);
    };

    const seguir = async () => {
        setSeguindo(!seguindo);
        const r = await Seguir.enviar(livro.user_id);
        if (r.ok) buscarInteracoes(livro.user_id);
    };

    const denunciar = async (valor) => {
        const r = await Report.enviar(valor, idLivro);
        if (r.ok) {
            setDenunciado(true);
            setTimeout(() => { setDenunciando(false); setDenunciado(false); }, 1600);
        }
    };

    const voltar = () => {
        if (window.history.length > 1) navigate(-1);
        else navigate('/IHM/Livros');
    };

    const perfilAutor = autor && String(meuId) !== String(autor.id)
        ? `/IHM/Busca/user?id=${encodeURIComponent(JSON.stringify(autor.id))}`
        : '/IHM/perfil';
    const ehAutor = livro && String(meuId) === String(livro.user_id);

    const Sumario = (
        <>
            <div className="readSide__book">
                <div className="readSide__cover">
                    {livro && livro.imagem ? <img src={capaUrl(livro.imagem)} alt="" /> : <span>{livro ? livro.nome : ''}</span>}
                </div>
                <div className="readSide__bookInfo">
                    <strong>{livro ? livro.nome : Uword.load}</strong>
                    <span>{Math.max(capitulos.length - 1, 0)} {capitulos.length - 1 === 1 ? Uword.capitulo.toLowerCase() : Uword.capitulos}</span>
                </div>
            </div>

            {autor ? (
                <div className="readAuthor">
                    <Link to={perfilAutor} className="readAuthor__who">
                        <img src={autor.fotoPerfil ? perfilUrl(autor.fotoPerfil) : noF} alt="" onError={(e) => { e.target.src = noF; }} />
                        <span>
                            <small>{Uword.autor}</small>
                            <b>{autor.nome}</b>
                        </span>
                    </Link>
                    {!ehAutor ? (
                        <button type="button" className={`readAuthor__follow ${seguindo ? 'on' : ''}`} onClick={seguir} aria-pressed={seguindo}>
                            {seguindo ? <><Check aria-hidden="true" />{Uword.seguindo}</> : Uword.seguir}
                        </button>
                    ) : null}
                </div>
            ) : null}

            <p className="readSide__label">{Uword.sumario}</p>
            <ol className="readToc">
                {capitulos.map((c) => (
                    <li key={c.n}>
                        <button type="button" className={c.n === cap ? 'on' : ''} aria-current={c.n === cap ? 'page' : undefined} onClick={() => irPara(c.n)}>
                            <span className="readToc__num">{c.n === 0 ? '✦' : c.n}</span>
                            <span className="readToc__title">{c.titulo}</span>
                        </button>
                    </li>
                ))}
            </ol>
        </>
    );

    return (
        <div className="readPage" style={{ '--book': cor, '--read-size': `${TAMANHOS[fonte]}rem` }} onClick={() => setOpenRes('fechado')}>
            <header className="readBar">
                <div className="readBar__start">
                    <button type="button" className="readIcon" onClick={voltar} aria-label={Uword.voltar} title={Uword.voltar}>
                        <ArrowLeft aria-hidden="true" />
                    </button>
                    <button type="button" className="readIcon onlyMobile" onClick={(e) => { e.stopPropagation(); setSumarioAberto(true); }} aria-label={Uword.sumario} title={Uword.sumario}>
                        <ListOrdered aria-hidden="true" />
                    </button>
                    <div className="readBar__titles">
                        <span className="readBar__book">{livro ? livro.nome : Uword.load}</span>
                        <span className="readBar__chapter">{atual ? (atual.n === 0 ? Uword.sinopse : `${Uword.capitulo} ${atual.n} · ${atual.titulo}`) : ''}</span>
                    </div>
                </div>

                <div className="readBar__actions">
                    <button type="button" className={`readAction fav ${fav ? 'on' : ''}`} onClick={favoritar} aria-pressed={fav} title={Uword.fav}>
                        <Star aria-hidden="true" /><span>{Uword.fav}</span>
                    </button>
                    <button type="button" className={`readAction like ${curtido ? 'on' : ''}`} onClick={curtir} aria-pressed={curtido} title={Uword.curti}>
                        <Heart aria-hidden="true" /><span>{totalCurtidas}</span>
                    </button>
                    <div className="readMenu" onClick={(e) => e.stopPropagation()}>
                        <button type="button" className={`readIcon ${ajustes ? 'on' : ''}`} onClick={() => setAjustes(!ajustes)} aria-expanded={ajustes} aria-label={Uword.texto} title={Uword.texto}>
                            <Type aria-hidden="true" />
                        </button>
                        {ajustes ? (
                            <div className="readMenu__pop" role="group" aria-label={Uword.texto}>
                                <span>{Uword.tamanho}</span>
                                <div className="readMenu__size">
                                    <button type="button" onClick={() => setFonte(Math.max(fonte - 1, 0))} disabled={fonte === 0} aria-label={Uword.menor}><Minus aria-hidden="true" /></button>
                                    <span className="readMenu__dots" aria-hidden="true">
                                        {TAMANHOS.map((_, i) => <i key={i} className={i <= fonte ? 'on' : ''} />)}
                                    </span>
                                    <button type="button" onClick={() => setFonte(Math.min(fonte + 1, TAMANHOS.length - 1))} disabled={fonte === TAMANHOS.length - 1} aria-label={Uword.maior}><Plus aria-hidden="true" /></button>
                                </div>
                            </div>
                        ) : null}
                    </div>
                    {!ehAutor ? (
                        <button type="button" className="readIcon" onClick={(e) => { e.stopPropagation(); setDenunciando(true); }} aria-label={Uword.alert} title={Uword.alert}>
                            <Flag aria-hidden="true" />
                        </button>
                    ) : null}
                </div>
                <span className="readBar__progress" style={{ transform: `scaleX(${progresso})` }} aria-hidden="true" />
            </header>

            <div className="readLayout">
                <aside className="readSide">{Sumario}</aside>

                <main className="readMain">
                    <article className={`readArticle ${carregandoCap ? 'loading' : ''}`} ref={artigoRef} key={cap}>
                        <p className="readArticle__eyebrow">{cap === 0 ? Uword.sinopse : `${Uword.capitulo} ${cap}`}</p>
                        <h1 className="readArticle__title">{cap === 0 ? (livro ? livro.nome : Uword.load) : atual.titulo}</h1>
                        <span className="readArticle__rule" aria-hidden="true" />
                        <div className="readArticle__text" dangerouslySetInnerHTML={{ __html: sanitizeHtml(conteudo) }} />
                        {!carregandoCap && !conteudo ? <p className="readArticle__empty">{Uword.vazio}</p> : null}
                    </article>

                    <nav className="readPager" aria-label={Uword.navegacao}>
                        {anterior ? (
                            <button type="button" className="readPager__btn prev" onClick={() => irPara(anterior.n)}>
                                <ChevronLeft aria-hidden="true" />
                                <span><small>{Uword.anterior}</small><b>{anterior.titulo}</b></span>
                            </button>
                        ) : <span />}
                        {proximo ? (
                            <button type="button" className="readPager__btn next" onClick={() => irPara(proximo.n)}>
                                <span><small>{Uword.proximo}</small><b>{proximo.titulo}</b></span>
                                <ChevronRight aria-hidden="true" />
                            </button>
                        ) : <span />}
                    </nav>

                    <section className="readComments" aria-label={Uword.comentarios}>
                        <h2>{Uword.comentarios}</h2>
                        <Comentarios setCurtindo={setCurtindo} curtidas={curtidas} idLivro={idLivro} tipo={'livro'} setOpenRes={setOpenRes} openRes={openRes} cor={cor} />
                    </section>
                </main>
            </div>

            {sumarioAberto ? (
                <div className="readDrawer" onClick={(e) => { e.stopPropagation(); setSumarioAberto(false); }}>
                    <aside className="readDrawer__panel" role="dialog" aria-modal="true" aria-label={Uword.sumario} onClick={(e) => e.stopPropagation()}>
                        <button type="button" className="readIcon readDrawer__close" onClick={() => setSumarioAberto(false)} aria-label={Uword.fechar}>
                            <X aria-hidden="true" />
                        </button>
                        {Sumario}
                    </aside>
                </div>
            ) : null}

            {denunciando ? (
                <div className="readDialog" onClick={(e) => { e.stopPropagation(); setDenunciando(false); }}>
                    <div className="readDialog__box" role="dialog" aria-modal="true" aria-labelledby="reportTitle" onClick={(e) => e.stopPropagation()}>
                        <span className="readDialog__icon"><Flag aria-hidden="true" /></span>
                        <h2 id="reportTitle">{Uword.reportTitulo}</h2>
                        {denunciado ? (
                            <p className="readDialog__ok"><Check aria-hidden="true" />{Uword.reportOk}</p>
                        ) : (
                            <>
                                <p>{Uword.reportTexto}</p>
                                <div className="readDialog__options">
                                    {DENUNCIAS.map((d) => (
                                        <button key={d.value} type="button" onClick={() => denunciar(d.value)}>{Uword[d.key]}</button>
                                    ))}
                                </div>
                                <button type="button" className="readDialog__cancel" onClick={() => setDenunciando(false)}>{Uword.cancelar}</button>
                            </>
                        )}
                    </div>
                </div>
            ) : null}
        </div>
    );
}
