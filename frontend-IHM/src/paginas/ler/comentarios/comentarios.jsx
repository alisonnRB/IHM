import React from "react";
import './comentarios.css';
import { useState, useEffect } from "react";

import Card from '../../../components/cardComent/cardComent.jsx';

import api from '../../../backend/controler/api_comenta';
import apiBusca from '../../../backend/controler/api_comentarios';
import { SendHorizontal } from 'lucide-react';

import words from './comentarios.json';

import audioSrc from '../../../sounds/comentario.mp3';
import { tocar } from '../../../utils/som';

export default function Comentarios(props) {
    const [audio] = useState(() => new Audio(audioSrc));

    const ComentPlay = () => {
        tocar(audio);
    };

    const [comentarios, setComentarios] = useState(0);
    const [verMais, setVerMais] = useState('');

    const [texto, setTexto] = useState('');
    const [rest, setRest] = useState('');
    const [coment, setComent] = useState('');
    const [resposta, setResposta] = useState(false);
    const [idResposta, setIdResposta] = useState(0);
    const [conversa, setConversa] = useState(0);

    const [cor, setCor] = useState('');


    // Resposta aberta: controlada pelo pai quando ele fornece o estado (evita sincronização em loop)
    const [openResLocal, setOpenResLocal] = useState('fechado');
    const openRes = props.setOpenRes ? props.openRes : openResLocal;
    const setOpenRes = props.setOpenRes || setOpenResLocal;
    const [curtindo, setCurtindo] = useState(false);

    const [Uword, setUword] = useState("en");

    useEffect(() => {
        select_idioma();
    }, [])

    const select_idioma = () => {
        let idi = localStorage.getItem('idioma');
        if (!idi || (idi != "pt" && idi != "en" && idi != "es")) {
            idi = "en";
        }
        let word = words[idi];
        setUword(word);
    }


    useEffect(() => {
        setCor(props.cor);
    }, [props.cor]);

    useEffect(() => {
        if (curtindo) {
            props.setCurtindo(true);
            setCurtindo(false);
        }
    }, [curtindo]);



    const Comentar = async (event) => {
        if (event) {
            event.preventDefault();
        }
        const response = await api.enviar(props.tipo, props.idLivro, texto, resposta, idResposta, conversa);
        if (response.ok) {
            ComentPlay();
            setTexto('');
            setComent('');
            setResposta(0);
            setConversa(0);
            setRest('');
            Busca();
        }
    }

    const Busca = async () => {

        const response = await apiBusca.enviar(props.idLivro, props.tipo);
        if (response.ok) {
            setComentarios(response.informacoes);
        }
    }

    const GeraComents = () => {
        const list = [];
        let quant = Object.keys(comentarios).length;

        for (let i = 0; i < quant; i++) {
            if (comentarios[i].resposta == 0) {
                let a = <span className="comentaP" key={`c-${i}`}><Card
                    rest={rest}
                    setConversa={setConversa}
                    idConv={comentarios[i].id}
                    key={`${i}`}
                    cor={cor}
                    chave={`${i}`}
                    infos={comentarios[i]}
                    openRes={openRes}
                    setOpenRes={setOpenRes}
                    setTexto={setTexto}
                    setResposta={setResposta}
                    setIdResposta={setIdResposta}
                    Comentar={Comentar}
                    res={false}
                    setCurtindo={setCurtindo}
                    curtindo={curtindo}
                    curtidas={props.curtidas ? props.curtidas : "none"}
                    tipo={props.tipo}
                    setVerMais={setVerMais}
                    verMais={verMais}
                /></span>;
                list.push(a);

                for (let b = 0; b < quant; b++) {
                    if (comentarios[b].resposta && comentarios[b].id_resposta == comentarios[i].id && comentarios[b].id_resposta == comentarios[b].conversa) {
                        let a = <span key={`r-${i}-${b}`} className={`replyBOX ${verMais === comentarios[i].id ? 'aparece' : null}`}>
                            <Card
                                rest={rest}
                                setConversa={setConversa}
                                key={`${i}-${b}`}
                                cor={cor}
                                chave={`${i}-${b}`}
                                infos={comentarios[b]}
                                idRes={comentarios[i].user}
                                idConv={comentarios[i].id}
                                openRes={openRes}
                                setOpenRes={setOpenRes}
                                setTexto={setTexto}
                                setResposta={setResposta}
                                setIdResposta={setIdResposta}
                                Comentar={Comentar}
                                res={true}
                                curtindo={curtindo}
                                setCurtindo={setCurtindo}
                                curtidas={props.curtidas ? props.curtidas : "none"}
                                tipo={props.tipo}
                            /></span>;
                        list.push(a);

                    }
                    for (let c = 0; c < quant; c++) {
                        if (comentarios[c].resposta && comentarios[c].id_resposta == comentarios[b].id && comentarios[c].id_resposta != comentarios[c].conversa && comentarios[c].conversa == comentarios[i].id) {
                            let a = <span key={`r-${i}-${b}-${c}`} className={`replyBOX ${verMais === comentarios[i].id ? 'aparece' : null}`}>
                                <Card
                                    rest={rest}
                                    setConversa={setConversa}
                                    idConv={comentarios[i].id}
                                    key={`${i}-${b}-${c}`}
                                    cor={cor}
                                    chave={`${i}-${b}-${c}`}
                                    infos={comentarios[c]}
                                    idRes={comentarios[b].user}
                                    openRes={openRes}
                                    setOpenRes={setOpenRes}
                                    setTexto={setTexto}
                                    setResposta={setResposta}
                                    setIdResposta={setIdResposta}
                                    Comentar={Comentar}
                                    curtindo={curtindo}
                                    curtidas={props.curtidas ? props.curtidas : "none"}
                                    setCurtindo={setCurtindo}
                                    tipo={props.tipo}
                                    res={true} /></span>;
                            list.push(a);
                        }
                    }
                }
            }

        }

        let a = <span className="interval" key="interval"></span>;
        list.push(a);

        return list;

    }

    useEffect(() => {
        if (props.idLivro) {
            Busca();
        }
    }, [props.idLivro])

    return (
        <div id="boxComent">
            <form className="campoComent" onSubmit={(event) => { Comentar(event); }}>
                <input type="text" aria-label={Uword.place} value={coment} onChange={(event) => { setComent(event.target.value); setTexto(event.target.value) }} placeholder={Uword.place} />
                <button type="submit" id="enviaCom" aria-label={Uword.enviar || 'Enviar'} title={Uword.enviar || 'Enviar'} disabled={!coment.trim()}>
                    <SendHorizontal aria-hidden="true" />
                </button>
            </form>

            <div className="comentarios">
                {GeraComents()}
            </div>

        </div>
    );
}