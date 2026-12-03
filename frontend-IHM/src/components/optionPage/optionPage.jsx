import React from 'react';
import './optionPage.css';
import { NavLink } from 'react-router-dom';

import { useState, useEffect, useRef } from 'react';
import { UserRound, Users, BookOpen, MessagesSquare, Newspaper, Settings } from 'lucide-react';

import api from '../../backend/controler/api_AllMSG';
import { getIdioma } from '../../backend/session';

import audioSrc from '../../sounds/notificacao.mp3';
import { tocar } from '../../utils/som';

const LABELS = {
  pt: { perfil: 'Perfil', busca: 'Pessoas', livros: 'Livros', chat: 'Chat', feed: 'Feed', config: 'Ajustes' },
  en: { perfil: 'Profile', busca: 'People', livros: 'Books', chat: 'Chat', feed: 'Feed', config: 'Settings' },
  es: { perfil: 'Perfil', busca: 'Personas', livros: 'Libros', chat: 'Chat', feed: 'Feed', config: 'Ajustes' },
};

const ITENS = [
  { key: 'perfil', to: '/IHM/perfil', Icon: UserRound },
  { key: 'busca', to: '/IHM/Busca', Icon: Users },
  { key: 'livros', to: '/IHM/Livros', Icon: BookOpen },
  { key: 'chat', to: '/IHM/Chat', Icon: MessagesSquare },
  { key: 'feed', to: '/IHM/Feed', Icon: Newspaper },
  { key: 'config', to: '/IHM/Config', Icon: Settings },
];

function Barraop() {

  const [audio] = useState(() => new Audio(audioSrc));
  const init = useRef(0);
  const [select, setSelect] = useState(false);
  const [num, setNum] = useState(0);
  const labels = LABELS[getIdioma()];

  useEffect(() => {
    if (num > 0 && init.current > 5) {
      tocar(audio);
    }
  }, [num])

  useEffect(() => {
    if (select) {
      return undefined;
    }
    // Contador de mensagens não lidas, atualizado a cada 30 s fora do chat
    const intervalId = setInterval(Busca, 30000);
    return () => clearInterval(intervalId);
  }, [select]);

  useEffect(() => {
    if (select) {
      setNum(0);
    } else {
      Busca();
    }
  }, [select]);

  const Busca = async () => {
    const resposta = await api.enviar();
    if (resposta.ok) {
      setNum(resposta.informacoes.Num > 99 ? '99+' : resposta.informacoes.Num);
    }
    init.current += 1;
  }

  return (
    <nav id='barra' aria-label='Navegação principal'>
      {ITENS.map(({ key, to, Icon }) => (
        <NavLink
          key={key}
          to={to}
          end={key !== 'perfil' && key !== 'busca'}
          className={({ isActive }) => `optionP${isActive ? ' ativo' : ''}`}
          onClick={() => { setSelect(key === 'chat') }}
          aria-label={labels[key]}
          title={labels[key]}
        >
          <span className='optionIcon'>
            <Icon aria-hidden='true' strokeWidth={1.9} />
            {key === 'chat' && num != 0 ? <span className='msg-new'>{num}</span> : null}
          </span>
          <span className='optionLabel'>{labels[key]}</span>
        </NavLink>
      ))}
    </nav>
  );
}

export default Barraop;
