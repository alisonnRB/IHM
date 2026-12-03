import React, { useEffect, useRef, useState } from "react";
import { Link } from "react-router-dom";
import { Plus, BookPlus, SquarePen } from "lucide-react";
import './btFloat.css';

import { getIdioma } from '../../backend/session';
import words from './btFloat.json';

/** Botão flutuante de criação (speed dial): novo livro ou nova publicação. */
export default function FloatBt() {
    const [aberto, setAberto] = useState(false);
    const ref = useRef(null);
    const Uword = words[getIdioma()];

    // Fecha ao clicar fora ou apertar Esc
    useEffect(() => {
        if (!aberto) return undefined;
        const fora = (e) => { if (ref.current && !ref.current.contains(e.target)) setAberto(false); };
        const esc = (e) => { if (e.key === 'Escape') setAberto(false); };
        document.addEventListener('pointerdown', fora);
        document.addEventListener('keydown', esc);
        return () => {
            document.removeEventListener('pointerdown', fora);
            document.removeEventListener('keydown', esc);
        };
    }, [aberto]);

    return (
        <div className={`fab ${aberto ? 'show' : ''}`} ref={ref}>
            <ul className="fabMenu" aria-hidden={!aberto}>
                <li>
                    <Link to='/novo-livro' className="fabItem" tabIndex={aberto ? 0 : -1}>
                        <span className="fabLabel">{Uword.op1}</span>
                        <span className="fabMini"><BookPlus aria-hidden="true" /></span>
                    </Link>
                </li>
                <li>
                    <Link to='/novaPubli' className="fabItem" tabIndex={aberto ? 0 : -1}>
                        <span className="fabLabel">{Uword.op2}</span>
                        <span className="fabMini"><SquarePen aria-hidden="true" /></span>
                    </Link>
                </li>
            </ul>
            <button type="button" className="main" aria-label={Uword.abrir} aria-expanded={aberto} onClick={() => setAberto(!aberto)}>
                <Plus aria-hidden="true" />
            </button>
        </div>
    );
}
