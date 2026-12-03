import React, { useCallback, useEffect, useRef, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { Bell, X, BellOff, UserPlus, Check, Heart, MessageCircle, Reply, Star, UserRoundPlus } from "lucide-react";
import './notificacao.css';

import Avatar from '../avatar/avatar.jsx';
import api from "../../backend/controler/api_notificacao.js";
import ver from "../../backend/controler/api_visuNotifica.js";
import apiSeguir from "../../backend/controler/api_seguir";
import { getIdioma } from '../../backend/session';
import { capaUrl, perfilUrl } from '../../config';

import audioSrc from '../../sounds/notificacao.mp3';
import words from './notificacao.json';
import { tocar } from '../../utils/som';

// Ordem de exibição e ícone de cada tipo
const TIPOS = [
    ['seguidores', UserRoundPlus],
    ['coment-coment', Reply],
    ['livros-coment', MessageCircle],
    ['publi', MessageCircle],
    ['curtidas-livro', Heart],
    ['curtidas-publi', Heart],
    ['curtidas-coment', Heart],
    ['curtidas-Pcoment', Heart],
    ['favoritos', Star],
];

/** Lista plana (mais recentes primeiro dentro de cada tipo) a partir da resposta da API. */
function achatar(resposta) {
    if (!resposta || typeof resposta !== 'object') return [];
    const lista = [];
    TIPOS.forEach(([tipo]) => {
        (Array.isArray(resposta[tipo]) ? resposta[tipo] : []).forEach((info) => {
            lista.push({ key: `${tipo}:${info.id}`, tipo, info });
        });
    });
    return lista;
}

const perfilDe = (id) => (String(id) === String(localStorage.getItem('id'))
    ? '/IHM/perfil'
    : `/IHM/Busca/user?id=${encodeURIComponent(JSON.stringify(id))}`);

function Item({ item, Uword, onSeguir, onAbrir }) {
    const { tipo, info, vista } = item;
    const Icone = (TIPOS.find(([t]) => t === tipo) || [null, Bell])[1];
    const actor = info.actor;
    const livro = info.livro;

    if (tipo === 'favoritos') {
        return (
            <li className={`notifItem ${vista ? 'seen' : ''}`}>
                <Link to={livro ? `/Ler/?id=${livro.id}` : '#'} className="notifItem__cover big" onClick={onAbrir}>
                    {livro?.imagem ? <img src={capaUrl(livro.imagem)} alt="" /> : <span>{livro?.nome}</span>}
                </Link>
                <div className="notifItem__body">
                    <p><b>{livro?.nome || Uword.livro}</b> {Uword.favoritos}</p>
                </div>
            </li>
        );
    }

    if (!actor) return null;
    const segueDeVolta = tipo === 'seguidores';

    return (
        <li className={`notifItem ${vista ? 'seen' : ''}`}>
            <Link to={perfilDe(actor.id)} className="notifItem__avatar" onClick={onAbrir} aria-label={`${Uword.verPerfil} ${actor.nome}`}>
                <Avatar src={actor.fotoPerfil ? perfilUrl(actor.fotoPerfil) : ''} nome={actor.nome} size={46} />
                <span className={`notifItem__badge t-${tipo.split('-')[0]}`} aria-hidden="true"><Icone /></span>
            </Link>

            <div className="notifItem__body">
                <p>
                    <Link to={perfilDe(actor.id)} className="notifItem__name" onClick={onAbrir}>{actor.nome}</Link>
                    {' '}{Uword[tipo]}
                </p>
                {segueDeVolta ? (
                    actor.sigo ? (
                        <span className="notifItem__following"><Check aria-hidden="true" />{Uword.seguindo}</span>
                    ) : (
                        <button type="button" className="notifItem__follow" disabled={item.enviando} onClick={() => onSeguir(item)}>
                            <UserPlus aria-hidden="true" />{Uword.seguirVolta}
                        </button>
                    )
                ) : null}
            </div>

            {livro ? (
                <Link to={`/Ler/?id=${livro.id}`} className="notifItem__cover" onClick={onAbrir} aria-label={livro.nome} title={livro.nome}>
                    {livro.imagem ? <img src={capaUrl(livro.imagem)} alt="" /> : <span>{livro.nome}</span>}
                </Link>
            ) : null}
        </li>
    );
}

export default function Notificacoes() {
    const Uword = words[getIdioma()] || words.en;
    const navigate = useNavigate();
    const [audio] = useState(() => new Audio(audioSrc));

    const [aberto, setAberto] = useState(false);
    // Notificações da sessão: as novas (não vistas) e as já vistas desde que a página abriu
    const [itens, setItens] = useState([]);
    const conhecidas = useRef(new Set());
    const primeira = useRef(true);
    const painelRef = useRef(null);

    const buscar = useCallback(async () => {
        const r = await api.enviar();
        if (!r.ok) return;
        const novas = achatar(r.informacoes);
        const inéditas = novas.filter((n) => !conhecidas.current.has(n.key));
        if (inéditas.length && !primeira.current) {
            tocar(audio);
        }
        primeira.current = false;
        inéditas.forEach((n) => conhecidas.current.add(n.key));
        setItens((antes) => {
            const naoVistas = new Set(novas.map((n) => n.key));
            const mantidas = antes.filter((a) => !naoVistas.has(a.key)).map((a) => ({ ...a, vista: true }));
            return [...novas.map((n) => ({ ...n, vista: false, ...(antes.find((a) => a.key === n.key) || {}), info: n.info })), ...mantidas];
        });
    }, [audio]);

    useEffect(() => {
        buscar();
        const t = setInterval(buscar, 30000);
        return () => clearInterval(t);
    }, [buscar]);

    const fechar = useCallback(() => {
        setAberto(false);
        if (itens.some((i) => !i.vista)) {
            setItens((lista) => lista.map((i) => ({ ...i, vista: true })));
            ver.enviar();
        }
    }, [itens]);

    useEffect(() => {
        if (!aberto) return undefined;
        painelRef.current?.focus();
        const esc = (e) => { if (e.key === 'Escape') fechar(); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, [aberto, fechar]);

    const seguirDeVolta = async (item) => {
        const marcar = (patch) => setItens((lista) => lista.map((i) => (i.key === item.key ? { ...i, ...patch(i) } : i)));
        marcar(() => ({ enviando: true }));
        const r = await apiSeguir.enviar(item.info.actor.id);
        marcar((i) => ({ enviando: false, info: r.ok ? { ...i.info, actor: { ...i.info.actor, sigo: true } } : i.info }));
        // Outras notificações da mesma pessoa também passam a mostrar "Seguindo"
        if (r.ok) {
            setItens((lista) => lista.map((i) => (i.info.actor?.id === item.info.actor.id
                ? { ...i, info: { ...i.info, actor: { ...i.info.actor, sigo: true } } } : i)));
        }
    };

    const novas = itens.filter((i) => !i.vista).length;

    return (
        <>
            <button
                type="button"
                className="content-notifica"
                aria-label={novas ? `${Uword.noti} (${novas})` : Uword.noti}
                aria-expanded={aberto}
                onClick={() => setAberto(true)}
            >
                <Bell aria-hidden="true" strokeWidth={2} />
                {novas ? <span className="notifCount">{novas > 9 ? '9+' : novas}</span> : null}
            </button>

            {aberto ? (
                <div className="notifBackdrop" onMouseDown={(e) => { if (e.target === e.currentTarget) fechar(); }}>
                    <aside className="notifPanel" role="dialog" aria-modal="true" aria-labelledby="notifTitle" tabIndex={-1} ref={painelRef}>
                        <header className="notifPanel__head">
                            <h2 id="notifTitle">{Uword.noti}</h2>
                            {novas ? <span className="notifPanel__new">{Uword.novas.replace('{n}', novas)}</span> : null}
                            <button type="button" className="notifPanel__close" aria-label={Uword.fechar} onClick={fechar}>
                                <X aria-hidden="true" />
                            </button>
                        </header>

                        {itens.length ? (
                            <ul className="notifList">
                                {itens.map((item) => (
                                    <Item key={item.key} item={item} Uword={Uword} onSeguir={seguirDeVolta} onAbrir={fechar} />
                                ))}
                            </ul>
                        ) : (
                            <div className="notifEmpty">
                                <BellOff aria-hidden="true" />
                                <strong>{Uword.vazioTitulo}</strong>
                                <p>{Uword.vazio}</p>
                                <button type="button" className="notifEmpty__btn" onClick={() => { fechar(); navigate('/IHM/Busca'); }}>
                                    {Uword.acharPessoas}
                                </button>
                            </div>
                        )}
                    </aside>
                </div>
            ) : null}
        </>
    );
}
