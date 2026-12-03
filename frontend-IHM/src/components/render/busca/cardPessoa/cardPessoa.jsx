import React, { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { Check, UserPlus } from "lucide-react";

import Avatar from '../../../avatar/avatar.jsx';
import Seguir from '../../../../backend/controler/api_seguir';
import Seguindo from '../../../../backend/controler/api_buscaSeguidores';
import { getIdioma } from '../../../../backend/session';
import { perfilUrl } from '../../../../config';
import { medalhaDe } from '../../../../utils/medalha';

import words from './cardPessoa.json';

/** Cartão de uma pessoa na busca: foto, nome, seguidores e botão de seguir. */
function CardPessoa({ user, index = 0 }) {
    const Uword = words[getIdioma()] || words.en;
    const meuId = localStorage.getItem('id');
    const souEu = String(user.id) === String(meuId);

    const [segue, setSegue] = useState(null);
    const [seguidores, setSeguidores] = useState(Number(user.seguidores) || 0);
    const [enviando, setEnviando] = useState(false);

    useEffect(() => {
        setSeguidores(Number(user.seguidores) || 0);
        if (souEu || !user.id) return undefined;
        let vivo = true;
        Seguindo.enviar(user.id).then((r) => { if (vivo) setSegue(Boolean(r.ok && r.informacoes)); });
        return () => { vivo = false; };
    }, [user.id, user.seguidores, souEu]);

    const alternar = async () => {
        if (enviando || segue === null) return;
        setEnviando(true);
        const antes = segue;
        setSegue(!antes);
        setSeguidores((n) => Math.max(0, n + (antes ? -1 : 1)));
        const r = await Seguir.enviar(user.id);
        if (!r.ok) {
            setSegue(antes);
            setSeguidores((n) => Math.max(0, n + (antes ? 1 : -1)));
        }
        setEnviando(false);
    };

    const destino = souEu ? '/IHM/perfil' : `/IHM/Busca/user?id=${encodeURIComponent(JSON.stringify(user.id))}`;
    const [medalha, texto] = medalhaDe(seguidores);

    return (
        <article className="personCard" style={{ '--i': index % 20 }}>
            <Link to={destino} className="personCard__link">
                <Avatar src={user.fotoPerfil ? perfilUrl(user.fotoPerfil) : ''} nome={user.nome} size={56} />
                <span className="personCard__info">
                    <strong className="personCard__name">{user.nome}</strong>
                    <span className="personCard__meta">
                        <img src={medalha} alt="" />
                        <b>{texto}</b>&nbsp;{seguidores === 1 ? Uword.seguidor : Uword.seguidores}
                    </span>
                </span>
            </Link>

            {souEu ? (
                <span className="personCard__you">{Uword.voce}</span>
            ) : (
                <button
                    type="button"
                    className={`personCard__follow ${segue ? 'on' : ''}`}
                    aria-pressed={Boolean(segue)}
                    disabled={segue === null || enviando}
                    onClick={alternar}
                >
                    {segue ? <Check aria-hidden="true" /> : <UserPlus aria-hidden="true" />}
                    {segue ? Uword.seguindo : Uword.seguir}
                </button>
            )}
        </article>
    );
}

export default CardPessoa;
