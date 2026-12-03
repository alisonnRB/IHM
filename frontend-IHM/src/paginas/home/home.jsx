import React, { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { useInView } from 'react-intersection-observer';
import { BookOpen, Users, MessagesSquare, Newspaper, ArrowRight, Heart, Sparkles, Check } from 'lucide-react';
import './home.css';

import Header from './header/header.jsx';

import pc from '../../imgs/pc-check.png';
import tablet from '../../imgs/tablet.png';
import cell from '../../imgs/cell.png';

const FEATURES = [
  { icon: BookOpen, title: 'Descubra a arte', text: 'Amadores da criação literária se encontram para desenvolver e descobrir novas histórias, capítulo por capítulo.' },
  { icon: Users, title: 'Construa vínculos', text: 'Siga autores que te inspiram, favorite livros e deixe sua marca na comunidade.' },
  { icon: MessagesSquare, title: 'Converse com amigos', text: 'Use o chat para discutir livros, trocar ideias e falar com quem divide a mesma paixão.' },
  { icon: Newspaper, title: 'Faça publicações', text: 'Compartilhe opiniões no feed com enquetes e livros anexados. Curta e comente à vontade.' },
];

const BOOKS = [
  { title: 'A Cidade Sob as Marés', author: 'Marina Duarte', from: '#0B4F5C', to: '#1A8C99' },
  { title: 'Crônicas de Ônibus', author: 'Ana Clara Souza', from: '#F7C25A', to: '#F29A3A', dark: true },
  { title: 'O Silêncio da Rua Augusta', author: 'Lucas Almeida', from: '#141B33', to: '#2D3A63' },
];

const DEVICES = [
  { src: pc, alt: 'O IHM em um notebook' },
  { src: tablet, alt: 'O IHM em um tablet' },
  { src: cell, alt: 'O IHM em um celular' },
];

/** Revela o bloco quando ele entra na tela (uma vez). */
function Reveal({ as: Tag = 'div', className = '', delay = 0, children, ...rest }) {
  const { ref, inView } = useInView({ triggerOnce: true, threshold: 0.18 });
  return (
    <Tag ref={ref} className={`reveal ${inView ? 'in' : ''} ${className}`} style={{ '--delay': `${delay}ms` }} {...rest}>
      {children}
    </Tag>
  );
}

function Home() {
  const [device, setDevice] = useState(0);
  const heroRef = useRef(null);

  // A landing é sempre clara: o fundo da página (inclusive ao "esticar" no celular) acompanha
  useEffect(() => {
    const html = document.documentElement;
    const antes = html.style.backgroundColor;
    html.style.backgroundColor = '#F4F8F9';
    document.body.classList.add('landingBody');
    return () => {
      html.style.backgroundColor = antes;
      document.body.classList.remove('landingBody');
    };
  }, []);

  // Carrossel de dispositivos
  useEffect(() => {
    const t = setInterval(() => setDevice((d) => (d + 1) % DEVICES.length), 4200);
    return () => clearInterval(t);
  }, []);

  // Parallax leve dos livros acompanhando o cursor (desligado com "reduzir movimento")
  useEffect(() => {
    const el = heroRef.current;
    if (!el || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined;
    let frame = 0;
    const mover = (e) => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const r = el.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        el.style.setProperty('--px', x.toFixed(3));
        el.style.setProperty('--py', y.toFixed(3));
      });
    };
    el.addEventListener('pointermove', mover);
    return () => { el.removeEventListener('pointermove', mover); cancelAnimationFrame(frame); };
  }, []);

  return (
    <div className="landing">
      <div className="landing__blobs" aria-hidden="true">
        <span /><span /><span />
      </div>

      <Header />

      <main>
        <section className="hero" ref={heroRef}>
          <div className="hero__copy">
            <span className="eyebrow stagger" style={{ '--i': 0 }}><Sparkles aria-hidden="true" />Rede social literária</span>
            <h1 className="stagger" style={{ '--i': 1 }}>
              Leia, escreva e <span className="grad">interaja</span> com quem ama histórias.
            </h1>
            <p className="stagger" style={{ '--i': 2 }}>
              Publique seus livros capítulo a capítulo, descubra novos autores e converse com leitores
              de todos os gêneros — tudo em um só lugar.
            </p>
            <div className="hero__cta stagger" style={{ '--i': 3 }}>
              <Link to="/login?cadView=1" className="lbtn primary">
                Criar conta grátis <ArrowRight aria-hidden="true" />
              </Link>
              <Link to="/login?cadView=0" className="lbtn ghost">Já tenho conta</Link>
            </div>
          </div>

          <div className="hero__art" aria-hidden="true">
            <div className="hero__glow" />
            {BOOKS.map((b, i) => (
              <div key={b.title} className={`bookMock b${i}`} style={{ '--from': b.from, '--to': b.to }}>
                <div className={`bookMock__cover ${b.dark ? 'darkText' : ''}`}>
                  <strong>{b.title}</strong>
                  <span className="bookMock__line" />
                  <small>{b.author}</small>
                </div>
              </div>
            ))}
            <div className="floatCard like">
              <Heart aria-hidden="true" /><span className="txt"><b>346</b> leituras</span>
            </div>
            <div className="floatCard post">
              <span className="avatar">CR</span>
              <span className="txt">Capítulo novo no ar! Quem aí já desconfiava? 🌊</span>
            </div>
          </div>
        </section>

        <section className="features">
          <Reveal as="header" className="section__head">
            <h2>A comunidade mais inspiradora</h2>
            <p>O IHM conecta criadores e leitores de variados gêneros textuais.</p>
          </Reveal>

          <div className="features__grid">
            {FEATURES.map(({ icon: Icon, title, text }, i) => (
              <Reveal key={title} className="featureCard" delay={i * 90}>
                <span className="featureCard__icon"><Icon aria-hidden="true" /></span>
                <h3>{title}</h3>
                <p>{text}</p>
              </Reveal>
            ))}
          </div>
        </section>

        <section className="devices">
          <Reveal className="devices__stage">
            {DEVICES.map((d, i) => (
              <img key={d.alt} src={d.src} alt={d.alt} className={i === device ? 'on' : ''} loading="lazy" />
            ))}
          </Reveal>

          <Reveal className="devices__copy" delay={120}>
            <h2>Em qualquer tela</h2>
            <p>A plataforma se adapta a notebooks, tablets e celulares sem prejudicar sua experiência.</p>
            <ul>
              <li><Check aria-hidden="true" />Leitura confortável, com modo escuro</li>
              <li><Check aria-hidden="true" />Editor completo para escrever onde estiver</li>
              <li><Check aria-hidden="true" />Chat e notificações em tempo real</li>
            </ul>
            <div className="devices__dots" role="tablist" aria-label="Dispositivos">
              {DEVICES.map((d, i) => (
                <button
                  key={d.alt}
                  type="button"
                  role="tab"
                  aria-selected={i === device}
                  aria-label={d.alt}
                  className={i === device ? 'on' : ''}
                  onClick={() => setDevice(i)}
                />
              ))}
            </div>
          </Reveal>
        </section>

        <Reveal as="section" className="ctaBand">
          <h2>Sua próxima história começa aqui.</h2>
          <p>Crie sua conta em poucos segundos e entre para a comunidade.</p>
          <Link to="/login?cadView=1" className="lbtn light">
            Junte-se a nós <ArrowRight aria-hidden="true" />
          </Link>
        </Reveal>
      </main>

      <footer className="landing__footer">
        IHM · Leia, escreva, interaja
      </footer>
    </div>
  );
}

export default Home;
