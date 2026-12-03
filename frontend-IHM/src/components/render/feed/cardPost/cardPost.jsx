import React from 'react';
import './cardPost.css';

import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Heart, MessageCircle, Trash2 } from 'lucide-react';




import curtida from '../../../../backend/controler/api_curtir';
import curtiram from '../../../../backend/controler/api_buscaCurtidas';

import vote from '../../../../backend/controler/api_votar';
import SearchVote from '../../../../backend/controler/api_BuscaVotos';

import Comentarios from '../../../../paginas/ler/comentarios/comentarios.jsx';

import api from '../../../../backend/controler/api_enqueteVote';
import dell from '../../../../backend/controler/api_dellPubli.js';

import audioSrc from '../../../../sounds/curtida.mp3';

import words from './cardPost.json';

import noF from '../../../../imgs/perfil.png';
import { capaUrl, perfilUrl } from '../../../../config';
import { tocar } from '../../../../utils/som';

export default function Card(props) {
  const [audio] = useState(() => new Audio(audioSrc));

  const CurtiPlay = () => {
    if (!curtido) {
      tocar(audio);
    }

  };

  const [semIMG, setSemImg] = useState(false);

  const id = localStorage.getItem('id');
  const [deletar, setDeletar] = useState(false);

  const [theme, setTheme] = useState('light');


  //TODo coment function 
  const [openRes, setOpenRes] = useState('');
  const [curtidas, setCurtidas] = useState('');
  const [curtido, setCurtido] = useState(false);
  const [curtindo, setCurtindo] = useState(false);

  const [abreComent, setAbreComent] = useState(false);
  const [abrir, setAbrir] = useState(true);
  const [votado, setVotado] = useState(false);

  const [texto, setTexto] = useState('');
  const [link, setLink] = useState('');
  const [enquete, setEnquete] = useState('');
  const [voteEn, setVoteEn] = useState('');
  const [autor, setAutor] = useState('');

  const [Uword, setUword] = useState("en");


  const [auxiliar, setAux] = useState(0);


  useEffect(() => {
    Busca();
    select_idioma();
    let a = localStorage.getItem('tema');
    if (a) {
      setTheme(a)
    }
  }, [props])

  useEffect(() => {
    if (votado) {
      changeVoto();
    }
  }, [votado])

  useEffect(() => {
    if (props.publi) {

      if (props.publi.texto) {
        setTexto(props.publi.texto);
      }
      if (props.publi.infos_link) {
        setLink(props.publi.infos_link[0]);
      }
      if (props.publi.infos_user) {
        setAutor(props.publi.infos_user[0]);
      }
      if (props.publi.enquete) {
        setEnquete(props.publi.enquete[0]);
        changeVoto();
      }
    }
  }, [props.publi])

  useEffect(() => {
    if (curtindo) {
      Busca();
      setCurtindo(false);
    }
  }, [curtindo])

  useEffect(() => {
    if (curtidas != undefined) {
      let keys = Object.keys(curtidas).length;
      for (let i = 0; i < keys; i++) {
        if (curtidas[i].coment == 0 && curtidas[i].id_user == id) {
          setCurtido(true);
          return;
        }
      }
    }
    setCurtido(false);
  }, [curtidas]);

  useEffect(() => {
    if (abreComent) {
      setAbrir(true)
    } else {
      setAbrir(false);
    }
  }, [abreComent]);

  useEffect(() => {
    if (auxiliar < 2) {
      Busca();
    }
  }, [auxiliar]);

  useEffect(() => {
    if (link.imagem) {
      setSemImg(false);
    } else {
      setSemImg(true);
    }
  }, [link.imagem])

  const changeVoto = async () => {
    if (enquete.id !== undefined) {
      const resposta = await api.enviar(enquete.id);
      if (resposta.ok) {
        setVoteEn(resposta.informacoes);
      }
    }

  }


  const gera_enquete = () => {
    const list = [];
    let en = JSON.parse(enquete.quest);



    for (let i = 0; i < Object.keys(en).length; i++) {
      if (votado) {
        if (voteEn && voteEn[0]) {
          var votados = JSON.parse(voteEn);
          var total = votados[0] + votados[1] + votados[2] + votados[3];

        } else {
          return [];
        }

        if (en[i] && en[i] != undefined) {
          let a = <span key={i} className='selectBox vote'><div className='vote' style={{ width: `${votados[i] / total * 100}%` }}><span className='votes'><p>{en[i]}</p><p>{`${Math.round(votados[i] / total * 100)}%`}</p></span></div></span>

          list.push(a);
        }

      } else {

        if (en[i] && en[i] != undefined) {
          let a = <span key={i} className='selectBox' onClick={() => { votar(i); changeVoto(); }}>{en[i]}</span>

          list.push(a);
        }
      }


    }

    return list;
  }




  const Busca = async () => {
    setAux(auxiliar + 1);

    if (enquete && enquete != undefined && enquete.id) {
      const respost = await SearchVote.enviar(enquete.id);
      if (respost.informacoes) {
        setVotado(true);
      }
    }

    if (props.publi.id) {
      const resposta = await curtiram.enviar(id, props.publi.id, 'publi');
      if (resposta.ok) {
        setCurtidas(resposta.informacoes);
      }
    }

  }

  const curtir = async () => {
    const resposta = await curtida.enviar(props.publi.id, 'publi', 0);
    if (resposta.ok) {
      Busca();
    }
  }

  const votar = async (key) => {
    const resposta = await vote.enviar(enquete.id, key);
    if (resposta.ok) {
      Busca();
    }
  }

  const fechar_dell = (e) => {
    e.stopPropagation();
    setDeletar(false);
  }

  const dell_Publi = async () => {
    const resposta = await dell.enviar(props.publi.id);
    if (resposta.ok) {
      window.location.reload();
    } else {
      setDeletar(false);
    }
  }

  const select_idioma = () => {
    let idi = localStorage.getItem('idioma');
    if (!idi || (idi != "pt" && idi != "en" && idi != "es")) {
      idi = "en";
    }
    let word = words[idi];
    setUword(word);
  }

  const temLink = Boolean(link && link.id);
  const temEnquete = Boolean(enquete && enquete.quest);
  const meu = Boolean(autor && String(id) === String(autor.id));
  const perfilLink = autor && !meu ? `/IHM/Busca/user?id=${encodeURIComponent(JSON.stringify(autor.id))}` : '/IHM/perfil';

  return (
    <article className='postCard'>
      <div className={`postCard__inner ${temLink ? 'hasBook' : ''}`}>
        {temLink ? (
          <Link className='postCard__book' to={`/Ler/?id=${encodeURIComponent(JSON.stringify(link.id))}`} aria-label={link.nome}>
            {semIMG
              ? <span className='postCard__noCover'>{link.nome}</span>
              : <img src={capaUrl(link.imagem)} alt='' loading='lazy' />}
          </Link>
        ) : null}

        <div className='postCard__main'>
          <header className='postCard__head'>
            <Link className='postCard__author' to={perfilLink}>
              <img src={autor && autor.fotoPerfil ? perfilUrl(autor.fotoPerfil) : noF} alt='' onError={(e) => { e.target.src = noF; }} />
              <span>{`@${autor ? autor.nome : '...'}`}</span>
            </Link>

            {meu && !deletar ? (
              <button type='button' className='postCard__iconBtn' aria-label={Uword.dell} title={Uword.dell} onClick={() => setDeletar(true)}>
                <Trash2 aria-hidden='true' />
              </button>
            ) : null}

            {meu && deletar ? (
              <span className='postCard__confirm' role='group' aria-label={Uword.confirmar}>
                <span>{Uword.confirmar}</span>
                <button type='button' className='postCard__pill ghost' onClick={(e) => fechar_dell(e)}>{Uword.cancelar}</button>
                <button type='button' className='postCard__pill danger' onClick={() => dell_Publi()}>{Uword.dell}</button>
              </span>
            ) : null}
          </header>

          {texto ? <p className={`postCard__text ${!temLink && !temEnquete ? 'big' : ''}`}>{texto}</p> : null}

          {temEnquete ? (
            <div className='postCard__poll'>
              <span className='postCard__pollTitle'>{enquete.titulo}</span>
              <div className='postCard__options'>{gera_enquete()}</div>
            </div>
          ) : null}
        </div>
      </div>

      <footer className='postCard__actions'>
        <button type='button' className={`postCard__action ${abreComent ? 'on' : ''}`} aria-expanded={abreComent} aria-label={Uword.comentarios} title={Uword.comentarios} onClick={() => { setAbreComent(!abreComent) }}>
          <MessageCircle aria-hidden='true' />
        </button>
        <button type='button' className={`postCard__action like ${curtido ? 'on' : ''}`} aria-pressed={curtido} aria-label={Uword.curtir} title={Uword.curtir} onClick={() => { CurtiPlay(); curtir(); setCurtido(!curtido) }}>
          <Heart aria-hidden='true' />
        </button>
      </footer>

      {abrir ? (
        <div className='postCard__comments'>
          <Comentarios setCurtindo={setCurtindo} curtidas={curtidas} idLivro={props.publi.id} tipo={'publi'} cor={'#087F97'} setOpenRes={setOpenRes} openRes={openRes} />
        </div>
      ) : null}
    </article>
  );
}
