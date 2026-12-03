import React, { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, MessagesSquare, Search, SendHorizontal, UserRound, Users, X } from 'lucide-react';
import './chat.css';

import Avatar from '../../avatar/avatar.jsx';
import useChatSocket from '../../../utils/useChatSocket';
import apiAmigos from '../../../backend/controler/api_buscaamigos';
import apiMensagens from '../../../backend/controler/api_chats';
import { getAccessTokenInfo } from '../../../auth/oidc';
import { getIdioma } from '../../../backend/session';
import { WS_URL, perfilUrl } from '../../../config';

import somEnvio from '../../../sounds/mensagem.mp3';
import somChegada from '../../../sounds/notificacao.mp3';
import words from './chat.json';
import { tocar } from '../../../utils/som';

const ATUALIZAR_LISTA_MS = 15000;

const perfilDe = (id) => `/IHM/Busca/user?id=${encodeURIComponent(JSON.stringify(id))}`;
const paraData = (tempo) => (tempo ? new Date(String(tempo).replace(' ', 'T')) : null);
const doisDig = (n) => String(n).padStart(2, '0');
/** "AAAA-MM-DD HH:MM:SS" no horário local, como o servidor grava */
const agoraLocal = () => {
    const d = new Date();
    return `${d.getFullYear()}-${doisDig(d.getMonth() + 1)}-${doisDig(d.getDate())} ${doisDig(d.getHours())}:${doisDig(d.getMinutes())}:${doisDig(d.getSeconds())}`;
};
const mesmoDia = (a, b) => a && b && a.toDateString() === b.toDateString();

function horaCurta(data, lingua) {
    if (!data || Number.isNaN(data.getTime())) return '';
    const hoje = new Date();
    const ontem = new Date(); ontem.setDate(hoje.getDate() - 1);
    if (mesmoDia(data, hoje)) return data.toLocaleTimeString(lingua, { hour: '2-digit', minute: '2-digit' });
    if (mesmoDia(data, ontem)) return words[getIdioma()]?.ontem || 'ontem';
    return data.toLocaleDateString(lingua, { day: '2-digit', month: '2-digit' });
}

function rotuloDia(data, lingua, Uword) {
    const hoje = new Date();
    const ontem = new Date(); ontem.setDate(hoje.getDate() - 1);
    if (mesmoDia(data, hoje)) return Uword.hoje;
    if (mesmoDia(data, ontem)) return Uword.ontemTitulo;
    return data.toLocaleDateString(lingua, { day: 'numeric', month: 'long', year: data.getFullYear() === hoje.getFullYear() ? undefined : 'numeric' });
}

/* ------------------------------------------------------------------ lista de conversas */

function Conversas({ amigos, carregando, ativo, onAbrir, Uword, lingua, meuId }) {
    const [filtro, setFiltro] = useState('');
    const lista = useMemo(() => {
        const f = filtro.trim().toLowerCase();
        return f ? amigos.filter((a) => a.nome.toLowerCase().includes(f)) : amigos;
    }, [amigos, filtro]);

    return (
        <aside className='chatList'>
            <header className='chatList__head'>
                <h1><MessagesSquare aria-hidden='true' />{Uword.titulo}</h1>
                <label className='chatList__search'>
                    <Search aria-hidden='true' />
                    <input type='search' value={filtro} placeholder={Uword.buscar} aria-label={Uword.buscar} onChange={(e) => setFiltro(e.target.value)} />
                    {filtro ? <button type='button' aria-label={Uword.limpar} onClick={() => setFiltro('')}><X aria-hidden='true' /></button> : null}
                </label>
            </header>

            {carregando && !amigos.length ? (
                <ul className='chatList__items' aria-hidden='true'>
                    {Array.from({ length: 5 }, (_, k) => <li key={k} className='chatItem skeleton'><span className='sk av' /><span className='sk ln' /></li>)}
                </ul>
            ) : null}

            {!carregando && !amigos.length ? (
                <div className='chatList__empty'>
                    <Users aria-hidden='true' />
                    <strong>{Uword.semAmigosTitulo}</strong>
                    <p>{Uword.semAmigos}</p>
                    <Link to='/IHM/Busca' className='chatBtn'>{Uword.acharPessoas}</Link>
                </div>
            ) : null}

            {amigos.length ? (
                <ul className='chatList__items'>
                    {lista.map((a) => {
                        const minha = String(a.ultima_de) === String(meuId);
                        const naoLidas = Number(a.msgs_nao_lidas) || 0;
                        return (
                            <li key={a.user_id}>
                                <button
                                    type='button'
                                    className={`chatItem ${ativo === a.user_id ? 'on' : ''} ${naoLidas ? 'unread' : ''}`}
                                    aria-current={ativo === a.user_id ? 'true' : undefined}
                                    onClick={() => onAbrir(a.user_id)}
                                >
                                    <Avatar src={a.fotoPerfil ? perfilUrl(a.fotoPerfil) : ''} nome={a.nome} size={48} />
                                    <span className='chatItem__text'>
                                        <span className='chatItem__top'>
                                            <strong>{a.nome}</strong>
                                            <time>{horaCurta(paraData(a.ultima_tempo), lingua)}</time>
                                        </span>
                                        <span className='chatItem__bottom'>
                                            <span className='chatItem__preview'>
                                                {a.ultima_msg ? `${minha ? `${Uword.voce}: ` : ''}${a.ultima_msg}` : Uword.comecar}
                                            </span>
                                            {naoLidas ? <span className='chatItem__badge'>{naoLidas > 99 ? '99+' : naoLidas}</span> : null}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        );
                    })}
                    {!lista.length ? <li className='chatList__none'>{Uword.nenhum}</li> : null}
                </ul>
            ) : null}
        </aside>
    );
}

/* ------------------------------------------------------------------ conversa aberta */

function Conversa({ amigo, meuId, Uword, lingua, onVoltar, onAtividade }) {
    const [mensagens, setMensagens] = useState([]);
    const [carregando, setCarregando] = useState(true);
    const [texto, setTexto] = useState('');
    const [falhou, setFalhou] = useState(false);
    const [envio] = useState(() => new Audio(somEnvio));
    const fimRef = useRef(null);
    const areaRef = useRef(null);
    const campoRef = useRef(null);

    const resolveUrl = useCallback(async () => {
        const info = await getAccessTokenInfo();
        return info ? { url: `${WS_URL}?${new URLSearchParams({ token: info.token, for: amigo.user_id })}`, expiresAt: info.expiresAt } : null;
    }, [amigo.user_id]);
    const { lastJsonMessage, sendMessage } = useChatSocket(resolveUrl);

    useEffect(() => {
        let vivo = true;
        setCarregando(true);
        setMensagens([]);
        apiMensagens.enviar(amigo.user_id).then((r) => {
            if (!vivo) return;
            setMensagens(r.ok && Array.isArray(r.informacoes) ? r.informacoes : Object.values(r.informacoes || {}));
            setCarregando(false);
            onAtividade({ lida: amigo.user_id });
        });
        campoRef.current?.focus();
        return () => { vivo = false; };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [amigo.user_id]);

    // Mensagens recebidas em tempo real
    useEffect(() => {
        const m = lastJsonMessage;
        if (!m || !m.message || !m.by) return;
        const agora = agoraLocal();
        if (Number(m.by) === Number(amigo.user_id) && m.code !== 500) {
            setMensagens((l) => [...l, { id: `ws${Date.now()}`, id_user1: Number(m.by), id_user2: Number(meuId), texto: m.message, tempo: agora }]);
            onAtividade({ de: Number(m.by), texto: m.message, tempo: agora, aberta: true });
        } else {
            onAtividade({ de: Number(m.by), texto: m.message, tempo: agora, aberta: false });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [lastJsonMessage]);

    // Rola para a última mensagem
    useLayoutEffect(() => {
        fimRef.current?.scrollIntoView({ block: 'end' });
    }, [mensagens.length, carregando]);

    // Campo cresce com o texto (até um limite)
    useLayoutEffect(() => {
        const el = campoRef.current;
        if (!el) return;
        el.style.height = 'auto';
        el.style.height = `${Math.min(el.scrollHeight, 140)}px`;
    }, [texto]);

    const enviar = (e) => {
        e?.preventDefault();
        const t = texto.trim();
        if (!t) return;
        if (!sendMessage(JSON.stringify({ message: t, for: amigo.user_id }))) {
            setFalhou(true);
            return;
        }
        setFalhou(false);
        const agora = agoraLocal();
        setMensagens((l) => [...l, { id: `eu${Date.now()}`, id_user1: Number(meuId), id_user2: amigo.user_id, texto: t, tempo: agora }]);
        onAtividade({ de: Number(meuId), para: amigo.user_id, texto: t, tempo: agora, aberta: true });
        setTexto('');
        tocar(envio);
    };

    // Agrupa por dia e marca a primeira/última de cada sequência do mesmo autor
    const blocos = [];
    let diaAnterior = null;
    mensagens.forEach((m, i) => {
        const data = paraData(m.tempo) || new Date();
        if (!mesmoDia(data, diaAnterior)) {
            blocos.push(<div key={`d${i}`} className='msgDay'><span>{rotuloDia(data, lingua, Uword)}</span></div>);
            diaAnterior = data;
        }
        const minha = String(m.id_user1) === String(meuId);
        const prox = mensagens[i + 1];
        const ultimaDoGrupo = !prox || String(prox.id_user1) !== String(m.id_user1) || !mesmoDia(paraData(prox.tempo), data);
        blocos.push(
            <div key={m.id ?? i} className={`message ${minha ? 'mine' : 'by'} ${ultimaDoGrupo ? 'last' : ''}`}>
                <span className={`msg ${minha ? 'mine' : 'by'}`}>
                    {m.texto}
                    <time>{data.toLocaleTimeString(lingua, { hour: '2-digit', minute: '2-digit' })}</time>
                </span>
            </div>
        );
    });

    return (
        <section className='chatRoom' aria-label={`${Uword.conversaCom} ${amigo.nome}`}>
            <header className='chatRoom__head'>
                <button type='button' className='chatRoom__back' aria-label={Uword.voltar} onClick={onVoltar}>
                    <ArrowLeft aria-hidden='true' />
                </button>
                <Link to={perfilDe(amigo.user_id)} className='chatRoom__who' title={Uword.verPerfil}>
                    <Avatar src={amigo.fotoPerfil ? perfilUrl(amigo.fotoPerfil) : ''} nome={amigo.nome} size={42} />
                    <span>
                        <strong>{amigo.nome}</strong>
                        <small>{Uword.tocarPerfil}</small>
                    </span>
                </Link>
                <Link to={perfilDe(amigo.user_id)} className='chatBtn ghost sm hideMobile'>
                    <UserRound aria-hidden='true' />{Uword.verPerfil}
                </Link>
            </header>

            <div className='renderMsg' ref={areaRef}>
                {carregando ? <p className='chatRoom__hint'>{Uword.carregando}</p> : null}
                {!carregando && !mensagens.length ? (
                    <div className='chatRoom__start'>
                        <Avatar src={amigo.fotoPerfil ? perfilUrl(amigo.fotoPerfil) : ''} nome={amigo.nome} size={72} />
                        <strong>{amigo.nome}</strong>
                        <p>{Uword.primeiraMsg}</p>
                    </div>
                ) : null}
                {blocos}
                <div ref={fimRef} />
            </div>

            <form className='caixaEnviar' onSubmit={enviar}>
                <textarea
                    ref={campoRef}
                    className='inputEnvio'
                    rows={1}
                    maxLength={2000}
                    aria-label={Uword.mensagem}
                    placeholder={Uword.escreva}
                    value={texto}
                    onChange={(e) => { setTexto(e.target.value); setFalhou(false); }}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) { e.preventDefault(); enviar(); }
                    }}
                />
                <button type='submit' aria-label={Uword.enviar} disabled={!texto.trim()}>
                    <SendHorizontal aria-hidden='true' />
                </button>
            </form>
            {falhou ? <p className='chatRoom__error' role='alert'>{Uword.offline}</p> : null}
        </section>
    );
}

/* ------------------------------------------------------------------ página */

export default function Chat() {
    const Uword = words[getIdioma()] || words.en;
    const lingua = { pt: 'pt-BR', en: 'en-US', es: 'es-ES' }[getIdioma()] || 'pt-BR';
    const meuId = localStorage.getItem('id');
    const [params, setParams] = useSearchParams();
    const navigate = useNavigate();

    const [amigos, setAmigos] = useState([]);
    const [carregando, setCarregando] = useState(true);
    const [chegada] = useState(() => new Audio(somChegada));
    const ativo = Number(params.get('com')) || null;

    const carregar = useCallback(async () => {
        const r = await apiAmigos.enviar();
        if (r.ok && Array.isArray(r.informacoes)) {
            setAmigos(r.informacoes.map((a) => ({ ...a, user_id: Number(a.user_id) })));
        }
        setCarregando(false);
    }, []);

    useEffect(() => {
        carregar();
        const t = setInterval(carregar, ATUALIZAR_LISTA_MS);
        return () => clearInterval(t);
    }, [carregar]);

    const abrir = (id) => setParams(id ? { com: String(id) } : {});

    // Atualiza a lista (prévia, horário, não lidas) conforme a conversa acontece
    const atividade = useCallback((ev) => {
        setAmigos((lista) => {
            const nova = lista.map((a) => {
                if (ev.lida === a.user_id) return { ...a, msgs_nao_lidas: 0 };
                const dela = ev.de === a.user_id;
                const paraEla = ev.para === a.user_id;
                if (!dela && !paraEla) return a;
                return {
                    ...a,
                    ultima_msg: ev.texto,
                    ultima_tempo: ev.tempo,
                    ultima_de: ev.de,
                    msgs_nao_lidas: dela && !ev.aberta ? (Number(a.msgs_nao_lidas) || 0) + 1 : a.msgs_nao_lidas,
                };
            });
            return nova.sort((x, y) => String(y.ultima_tempo || '').localeCompare(String(x.ultima_tempo || '')));
        });
        if (ev.de && String(ev.de) !== String(meuId) && !ev.aberta) tocar(chegada);
    }, [meuId, chegada]);

    const amigo = amigos.find((a) => a.user_id === ativo);

    // Link direto para alguém que não é amigo mútuo: volta para a lista
    useEffect(() => {
        if (ativo && !carregando && amigos.length && !amigo) navigate('/IHM/Chat', { replace: true });
    }, [ativo, carregando, amigos.length, amigo, navigate]);

    return (
        <div className={`chatPage ${amigo ? 'hasRoom' : ''}`}>
            <Conversas amigos={amigos} carregando={carregando} ativo={ativo} onAbrir={abrir} Uword={Uword} lingua={lingua} meuId={meuId} />
            {amigo ? (
                <Conversa key={amigo.user_id} amigo={amigo} meuId={meuId} Uword={Uword} lingua={lingua} onVoltar={() => abrir(null)} onAtividade={atividade} />
            ) : (
                <section className='chatRoom empty'>
                    <MessagesSquare aria-hidden='true' />
                    <strong>{Uword.escolhaTitulo}</strong>
                    <p>{Uword.escolha}</p>
                </section>
            )}
        </div>
    );
}
