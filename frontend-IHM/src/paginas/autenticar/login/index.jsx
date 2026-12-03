import React, { useState } from 'react';
import { ShieldCheck, ArrowRight } from 'lucide-react';
import './index.css';

import { login } from '../../../auth/oidc';
import { GOOGLE_LOGIN } from '../../../config';
import words from './login.json';

const idiomaAtual = () => {
  const idi = localStorage.getItem('idioma');
  return ['pt', 'en', 'es'].includes(idi) ? idi : 'pt';
};

/**
 * Login e cadastro acontecem no provedor OpenID Connect (Keycloak):
 * a aplicação nunca recebe nem armazena a senha do usuário.
 */
export default function Login({ cadastro = false }) {
  const [erro, setErro] = useState('');
  const [indo, setIndo] = useState(false);
  const Uword = words[idiomaAtual()];

  const entrar = async (opcoes) => {
    setErro('');
    setIndo(true);
    try {
      await login({ returnTo: '/IHM/perfil', ...opcoes });
    } catch {
      setErro(Uword.erro);
      setIndo(false);
    }
  };

  return (
    <div className="authForm" key={cadastro ? 'cad' : 'log'}>
      <p className="authForm__info">
        <ShieldCheck aria-hidden="true" />
        <span>{cadastro ? Uword.infoCadastro : Uword.infoLogin}</span>
      </p>

      <button type="button" className="authBtn primary" disabled={indo} onClick={() => entrar({ register: cadastro })}>
        <span>{cadastro ? Uword.cadastrar : Uword.entrar}</span>
        <ArrowRight aria-hidden="true" />
      </button>

      {GOOGLE_LOGIN ? (
        <button type="button" className="authBtn ghost" disabled={indo} onClick={() => entrar({ idp: 'google' })}>
          {Uword.google}
        </button>
      ) : null}

      {erro ? <p className="authForm__error" role="alert">{erro}</p> : null}
    </div>
  );
}
