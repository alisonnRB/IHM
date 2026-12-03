import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Settings, Sun, Moon, Languages, Check, Volume2, VolumeX, KeyRound, LogOut,
  Trash2, ChevronRight, Palette, ShieldCheck, TriangleAlert, UserRound,
} from 'lucide-react';
import './option.css';

import Avatar from '../../avatar/avatar.jsx';
import api from '../../../backend/controler/api_info';
import { getIdioma } from '../../../backend/session';
import { changePassword, getProfile, logout } from '../../../auth/oidc';
import { perfilUrl } from '../../../config';
import { definirSons, sonsAtivos } from '../../../utils/som';

import Warning from './warning/warning.jsx';
import words from './option.json';

const IDIOMAS = [
  ['pt', 'Português', 'PT'],
  ['en', 'English', 'EN'],
  ['es', 'Español', 'ES'],
];

/** Miniatura da interface no tema (só decoração). */
function Preview({ tema }) {
  return (
    <span className={`themePreview ${tema}`} aria-hidden='true'>
      <span className='themePreview__bar' />
      <span className='themePreview__side' />
      <span className='themePreview__card'>
        <span className='themePreview__line w60' />
        <span className='themePreview__line w40' />
        <span className='themePreview__btn' />
      </span>
    </span>
  );
}

export default function Option() {
  const idioma = getIdioma();
  const Uword = words[idioma] || words.en;
  const tema = localStorage.getItem('tema') === 'dark' ? 'dark' : 'light';

  const [sons, setSons] = useState(sonsAtivos);
  const [excluir, setExcluir] = useState(false);
  const [saindo, setSaindo] = useState(false);
  const [conta, setConta] = useState(null);
  const [email, setEmail] = useState('');

  useEffect(() => {
    let vivo = true;
    api.enviar('i').then((r) => { if (vivo && r.ok) setConta(r.informacoes); });
    getProfile().then((p) => { if (vivo && p?.email) setEmail(p.email); }).catch(() => {});
    return () => { vivo = false; };
  }, []);

  // Tema e idioma são lidos por vários componentes na montagem: recarregar aplica em tudo
  const mudarTema = (novo) => {
    if (novo === tema) return;
    localStorage.setItem('tema', novo);
    window.location.reload();
  };

  const mudarIdioma = (novo) => {
    if (novo === idioma) return;
    localStorage.setItem('idioma', novo);
    window.location.reload();
  };

  const alternarSons = () => {
    definirSons(!sons);
    setSons(!sons);
  };

  const sair = async () => {
    setSaindo(true);
    try { await logout(); } finally { setSaindo(false); }
  };

  const nome = conta?.nome || '';

  return (
    <div className='settingsPage'>
      <header className='settingsHead'>
        <span className='settingsHead__icon' aria-hidden='true'><Settings /></span>
        <div>
          <h1>{Uword.title}</h1>
          <p>{Uword.subtitulo}</p>
        </div>
      </header>

      {/* Conta */}
      <Link to='/IHM/perfil' className='settingsAccount'>
        {conta ? (
          <Avatar src={conta.fotoPerfil ? perfilUrl(conta.fotoPerfil) : ''} nome={nome} size={56} />
        ) : (
          <span className='settingsAccount__skeleton' aria-hidden='true' />
        )}
        <span className='settingsAccount__text'>
          <strong>{nome || ' '}</strong>
          <small>{email || Uword.verPerfil}</small>
        </span>
        <span className='settingsAccount__go'>
          <UserRound aria-hidden='true' />
          <span className='settingsAccount__goText'>{Uword.verPerfil}</span>
          <ChevronRight aria-hidden='true' />
        </span>
      </Link>

      {/* Aparência */}
      <section className='settingsCard' aria-labelledby='set-aparencia'>
        <h2 id='set-aparencia'><Palette aria-hidden='true' />{Uword.aparencia}</h2>

        <div className='settingsBlock'>
          <div className='settingsBlock__label'>
            <strong>{Uword.tema}</strong>
            <small>{Uword.temaDesc}</small>
          </div>
          <div className='themeChoice' role='radiogroup' aria-label={Uword.tema}>
            {[['light', Sun, Uword.claro], ['dark', Moon, Uword.escuro]].map(([valor, Icone, rotulo]) => (
              <button
                key={valor}
                type='button'
                role='radio'
                aria-checked={tema === valor}
                className={`themeOption ${tema === valor ? 'on' : ''}`}
                onClick={() => mudarTema(valor)}
              >
                <Preview tema={valor} />
                <span className='themeOption__name'>
                  <Icone aria-hidden='true' />{rotulo}
                  {tema === valor ? <Check className='themeOption__check' aria-hidden='true' /> : null}
                </span>
              </button>
            ))}
          </div>
        </div>

        <div className='settingsBlock'>
          <div className='settingsBlock__label'>
            <strong><Languages aria-hidden='true' />{Uword.idioma}</strong>
            <small>{Uword.idiomaDesc}</small>
          </div>
          <div className='langChoice' role='radiogroup' aria-label={Uword.idioma}>
            {IDIOMAS.map(([valor, nomeIdioma, sigla]) => (
              <button
                key={valor}
                type='button'
                role='radio'
                aria-checked={idioma === valor}
                lang={valor}
                className={`langOption ${idioma === valor ? 'on' : ''}`}
                onClick={() => mudarIdioma(valor)}
              >
                <span className='langOption__tag' aria-hidden='true'>{sigla}</span>
                <span className='langOption__name'>{nomeIdioma}</span>
                {idioma === valor ? <Check className='langOption__check' aria-hidden='true' /> : null}
              </button>
            ))}
          </div>
        </div>

        <div className='settingsRow'>
          <span className='settingsRow__icon' aria-hidden='true'>{sons ? <Volume2 /> : <VolumeX />}</span>
          <span className='settingsRow__text'>
            <strong id='set-sons'>{Uword.sons}</strong>
            <small>{Uword.sonsDesc}</small>
          </span>
          <button
            type='button'
            role='switch'
            aria-checked={sons}
            aria-labelledby='set-sons'
            className={`settingsSwitch ${sons ? 'on' : ''}`}
            onClick={alternarSons}
          >
            <span />
          </button>
        </div>
      </section>

      {/* Conta e segurança */}
      <section className='settingsCard' aria-labelledby='set-conta'>
        <h2 id='set-conta'><ShieldCheck aria-hidden='true' />{Uword.contaSeguranca}</h2>

        <button type='button' className='settingsRow action' onClick={() => changePassword()}>
          <span className='settingsRow__icon' aria-hidden='true'><KeyRound /></span>
          <span className='settingsRow__text'>
            <strong>{Uword.alterar}</strong>
            <small>{Uword.alterarDesc}</small>
          </span>
          <ChevronRight className='settingsRow__chevron' aria-hidden='true' />
        </button>

        <button type='button' className='settingsRow action' onClick={sair} disabled={saindo}>
          <span className='settingsRow__icon' aria-hidden='true'><LogOut /></span>
          <span className='settingsRow__text'>
            <strong>{Uword.sair}</strong>
            <small>{Uword.sairDesc}</small>
          </span>
          <ChevronRight className='settingsRow__chevron' aria-hidden='true' />
        </button>
      </section>

      {/* Zona de perigo */}
      <section className='settingsCard danger' aria-labelledby='set-perigo'>
        <h2 id='set-perigo'><TriangleAlert aria-hidden='true' />{Uword.perigo}</h2>
        <div className='settingsRow'>
          <span className='settingsRow__icon' aria-hidden='true'><Trash2 /></span>
          <span className='settingsRow__text'>
            <strong>{Uword.excluirTitulo}</strong>
            <small>{Uword.excluirDesc}</small>
          </span>
          <button type='button' className='settingsDanger' onClick={() => setExcluir(true)}>{Uword.excluir}</button>
        </div>
      </section>

      {excluir ? <Warning setAbre={setExcluir} /> : null}
    </div>
  );
}
