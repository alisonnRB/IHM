import React, { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { Camera, Pencil, Plus, Tags } from 'lucide-react';
import './perfil.css';

import Edicao from './edicao/edicao.jsx';
import apiGender from '../../../backend/controler/api_gender';
import FloatBt from '../../BtFloat/btFloat.jsx';

import apiCapa from "../../../backend/controler/api_meusLivros";
import api from '../../../backend/controler/api_info';
import MeusFav from '../../../backend/controler/api_meusFavoritos';
import { getIdioma } from '../../../backend/session';

import { medalhaDe } from '../../../utils/medalha';

import words from './perfil.json';

import Caixa_livros from './caixa_livros/caixa_livros.jsx';
import Caixa_publi from './caixa_publi/caixa_publi.jsx';
import { perfilUrl } from '../../../config';
import { iniciais } from '../../../utils/iniciais';

function lerJson(valor, padrao) {
  if (Array.isArray(valor) || typeof valor === 'number') return valor;
  try { return JSON.parse(valor); } catch { return padrao; }
}

//? componente que comporta o perfil
function Perfil() {
  const Uword = words[getIdioma()] || words.en;
  const theme = localStorage.getItem('tema') || 'light';

  const [infos, setInfos] = useState(null);
  const [generos, setGeneros] = useState([]);
  const [livro, setLivro] = useState([]);
  const [livroF, setLivroF] = useState([]);
  const [edita, setEdita] = useState(false);
  const [select, setSelect] = useState(false);
  const [fotoErro, setFotoErro] = useState(false);

  const buscarInfos = useCallback(async () => {
    const r = await api.enviar('i');
    if (r.ok) {
      setInfos(r.informacoes);
      setFotoErro(false);
    }
  }, []);

  useEffect(() => {
    (async () => {
      const [g, capas, favs] = await Promise.all([apiGender.enviar(), apiCapa.enviar('i', 0), MeusFav.enviar('i', 0)]);
      if (g.ok) setGeneros(g.informacoes);
      if (capas.ok) setLivro(capas.informacoes);
      if (favs.ok) setLivroF(favs.informacoes);
    })();
    buscarInfos();
  }, [buscarInfos]);

  const nome = infos?.nome || '';
  const foto = infos?.fotoPerfil && !fotoErro ? perfilUrl(infos.fotoPerfil) : '';
  const seguidores = Number(lerJson(infos?.seguidores, 0)) || 0;
  const [medalha, seguidoresTxt] = medalhaDe(seguidores);
  const favoritos = (lerJson(infos?.genero, []) || [])
    .map((g) => generos[parseInt(g, 10) + 1])
    .filter(Boolean);

  const fecharEdicao = (salvou) => {
    setEdita(false);
    if (salvou === true) buscarInfos();
  };

  return (
    <div className='perfilpagep'>
      <span id='titlePerfil' className={theme === 'light' ? '' : 'dark'}>{Uword.title}</span>

      <section className='profileCard' aria-label={Uword.title}>
        <div className='profileCard__banner' aria-hidden='true' />

        <div className='profileCard__main'>
          <button type='button' className='profileAvatar' onClick={() => setEdita(true)} aria-label={Uword.trocarFoto} title={Uword.trocarFoto}>
            {foto
              ? <img src={foto} alt='' onError={() => setFotoErro(true)} />
              : <span className='profileAvatar__initials'>{iniciais(nome)}</span>}
            <span className='profileAvatar__badge' aria-hidden='true'><Camera /></span>
          </button>

          <div className='profileCard__who'>
            <h1 className='profileCard__name'>{nome || ' '}</h1>
            <p className='profileCard__stats'>
              <img src={medalha} alt='' />
              <b>{seguidoresTxt}</b>
              <span>{seguidores === 1 ? Uword.seguidor : Uword.seguidores}</span>
            </p>
          </div>

          <button type='button' className='pillAction' onClick={() => setEdita(true)}>
            <Pencil aria-hidden='true' />{Uword.editarPerfil}
          </button>
        </div>

        <div className='profileCard__genres'>
          <div className='sectionHead'>
            <h2><Tags aria-hidden='true' />{Uword.genero}</h2>
            <Link to='/IHM/perfil/gender' className='pillAction sm'>
              <Pencil aria-hidden='true' />{Uword.editar}
            </Link>
          </div>
          {favoritos.length ? (
            <ul className='genreChips'>
              {favoritos.map((g) => <li key={g} className='genreChip'>{String(g).toLowerCase()}</li>)}
            </ul>
          ) : (
            <Link to='/IHM/perfil/gender' className='genreEmpty'>
              <Plus aria-hidden='true' />{Uword.semGeneros}
            </Link>
          )}
        </div>
      </section>

      {edita && infos ? <Edicao fecharEdicao={fecharEdicao} user={nome} ft={foto} /> : null}

      <span className='btPB'>
        <p onClick={() => { setSelect(false) }} className={`btL ${!select ? 'sets' : ''}`}>{Uword.livros}</p>
        <p onClick={() => { setSelect(true) }} className={`btL ${select ? 'sets' : ''}`}>{Uword.publi}</p>
      </span>

      {!select
        ? <Caixa_livros Uword={Uword} theme={theme} livro={livro} livroF={livroF} />
        : <Caixa_publi Uword={Uword} />}

      <FloatBt />
    </div>
  );
}

export default Perfil;
