import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Sparkles, ArrowRight } from 'lucide-react';
import './index.css';

import { signIn, signUp } from '../../../auth/oidc';
import words from './login.json';

/** Conta de demonstração criada pelo seed (dados fictícios, recriados a cada reinício). */
const DEMO = { email: 'marina@demo.ihm', senha: 'ihmdemo123' };

const idiomaAtual = () => {
  const idi = localStorage.getItem('idioma');
  return ['pt', 'en', 'es'].includes(idi) ? idi : 'pt';
};

/**
 * Login e cadastro por e-mail e senha na própria API (deploy de demonstração).
 * A senha vai só no corpo da requisição HTTPS; a API guarda apenas o hash (bcrypt).
 */
export default function Login({ cadastro = false }) {
  const navigate = useNavigate();
  const Uword = words[idiomaAtual()];
  const [nome, setNome] = useState('');
  const [email, setEmail] = useState('');
  const [senha, setSenha] = useState('');
  const [erro, setErro] = useState('');
  const [indo, setIndo] = useState(false);

  const entrar = async (acao) => {
    setErro('');
    setIndo(true);
    try {
      navigate(await acao(), { replace: true });
    } catch (e) {
      setErro(e.message === 'conexao' ? Uword.erro : e.message);
      setIndo(false);
    }
  };

  const enviar = (e) => {
    e.preventDefault();
    entrar(() => (cadastro ? signUp(nome.trim(), email.trim(), senha) : signIn(email.trim(), senha)));
  };

  return (
    <form className="authForm" key={cadastro ? 'cad' : 'log'} onSubmit={enviar}>
      {cadastro ? (
        <label className="authField">
          <span>{Uword.nome}</span>
          <input
            type="text" autoComplete="name" required minLength={2} maxLength={80}
            value={nome} onChange={(e) => setNome(e.target.value)}
          />
        </label>
      ) : null}

      <label className="authField">
        <span>{Uword.email}</span>
        <input
          type="email" autoComplete="email" required maxLength={191}
          value={email} onChange={(e) => setEmail(e.target.value)}
        />
      </label>

      <label className="authField">
        <span>{Uword.senha}</span>
        <input
          type="password" autoComplete={cadastro ? 'new-password' : 'current-password'}
          required minLength={8} maxLength={72}
          value={senha} onChange={(e) => setSenha(e.target.value)}
        />
        {cadastro ? <small>{Uword.senhaDica}</small> : null}
      </label>

      <button type="submit" className="authBtn primary" disabled={indo}>
        <span>{indo ? Uword.aguarde : cadastro ? Uword.cadastrar : Uword.entrar}</span>
        <ArrowRight aria-hidden="true" />
      </button>

      {erro ? <p className="authForm__error" role="alert">{erro}</p> : null}

      {!cadastro ? (
        <div className="authForm__info">
          <Sparkles aria-hidden="true" />
          <span className="authForm__demo">
            {Uword.demoInfo}<br />
            <strong>{DEMO.email}</strong> · <strong>{DEMO.senha}</strong>
          </span>
        </div>
      ) : null}

      {!cadastro ? (
        <button type="button" className="authBtn ghost" disabled={indo} onClick={() => entrar(() => signIn(DEMO.email, DEMO.senha))}>
          {Uword.demo}
        </button>
      ) : null}
    </form>
  );
}
