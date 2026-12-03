import React, { useEffect, useState } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { X } from 'lucide-react';
import './index.css';

import logo from '../../imgs/logo-mark.png';
import LoginForm from './login/index.jsx';
import words from './login/login.json';

const idiomaAtual = () => {
    const idi = localStorage.getItem('idioma');
    return ['pt', 'en', 'es'].includes(idi) ? idi : 'pt';
};

export default function Login() {
    const [cadastro, setCadastro] = useState(false);
    const navigate = useNavigate();
    const location = useLocation();
    const Uword = words[idiomaAtual()];

    useEffect(() => {
        setCadastro(new URLSearchParams(location.search).get('cadView') === '1');
    }, [location]);

    const voltar = () => {
        if (window.history.length > 1) navigate(-1);
        else navigate('/');
    };

    return (
        <main className="authPage">
            <section className="authCard" aria-labelledby="authTitle">
                <button type="button" className="authCard__close" aria-label={Uword.fechar} title={Uword.fechar} onClick={voltar}>
                    <X aria-hidden="true" />
                </button>

                <div className="authCard__brand">
                    <img src={logo} alt="" />
                    <span>IHM</span>
                </div>

                <h1 id="authTitle" className="authCard__title">{cadastro ? Uword.tituloCadastro : Uword.tituloLogin}</h1>
                <p className="authCard__subtitle">{Uword.slogan}</p>

                <div className={`authTabs ${cadastro ? 'second' : ''}`} role="tablist" aria-label={Uword.modo}>
                    <span className="authTabs__thumb" aria-hidden="true" />
                    <button type="button" role="tab" aria-selected={!cadastro} className={!cadastro ? 'on' : ''} onClick={() => setCadastro(false)}>
                        {Uword.abaLogin}
                    </button>
                    <button type="button" role="tab" aria-selected={cadastro} className={cadastro ? 'on' : ''} onClick={() => setCadastro(true)}>
                        {Uword.abaCadastro}
                    </button>
                </div>

                <LoginForm cadastro={cadastro} />
            </section>
        </main>
    );
}
