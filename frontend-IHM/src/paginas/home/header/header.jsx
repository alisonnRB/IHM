import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import './header.css';

import logo from '../../../imgs/logo-mark.png';

export default function Head() {
  const [rolou, setRolou] = useState(false);

  // A barra ganha fundo e sombra depois que a página começa a rolar
  useEffect(() => {
    const atualizar = () => setRolou(window.scrollY > 8);
    atualizar();
    window.addEventListener('scroll', atualizar, { passive: true });
    return () => window.removeEventListener('scroll', atualizar);
  }, []);

  return (
    <header className={`landingNav ${rolou ? 'scrolled' : ''}`}>
      <Link to="/" className="landingNav__brand" aria-label="IHM — início">
        <img src={logo} alt="" />
        <span>IHM</span>
      </Link>
      <nav className="landingNav__actions">
        <Link to="/login?cadView=0" className="lbtn ghost sm">Entrar</Link>
        <Link to="/login?cadView=1" className="lbtn primary sm">Criar conta</Link>
      </nav>
    </header>
  );
}
