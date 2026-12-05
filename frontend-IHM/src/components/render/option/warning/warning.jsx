import React, { useEffect, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { TriangleAlert } from 'lucide-react';
import './warning.css';

import api from '../../../../backend/controler/api_DellConta';
import { clearLocalSession } from '../../../../auth/oidc';
import { getIdioma } from '../../../../backend/session';

import words from './warning.json';

/** Confirmação para excluir a conta. */
export default function Warning({ setAbre }) {
    const Uword = words[getIdioma()] || words.en;
    const navigate = useNavigate();
    const [message, setMessage] = useState('');
    const [enviando, setEnviando] = useState(false);
    const [senha, setSenha] = useState('');
    const cancelarRef = useRef(null);

    const fechar = () => { if (!enviando) setAbre(false); };

    // Foco inicial no "Cancelar" só ao abrir (não a cada render, para não tirar o foco da senha)
    useEffect(() => { cancelarRef.current?.focus(); }, []);

    useEffect(() => {
        const esc = (e) => { if (e.key === 'Escape') fechar(); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }); // eslint-disable-line react-hooks/exhaustive-deps

    const Dell = async (e) => {
        e.preventDefault();
        setEnviando(true);
        setMessage('');
        const resposta = await api.enviar(senha);
        if (resposta.ok) {
            await clearLocalSession();
            navigate('/');
            return;
        }
        setMessage(typeof resposta.informacoes === 'string' ? resposta.informacoes : Uword.erro);
        setEnviando(false);
    };

    return (
        <div className='boxWarning' onMouseDown={(e) => { if (e.target === e.currentTarget) fechar(); }}>
            <div className='warning' role='alertdialog' aria-modal='true' aria-labelledby='warnTitle' aria-describedby='warnText'>
                <span className='warning__icon' aria-hidden='true'><TriangleAlert /></span>
                <h2 id='warnTitle'>{Uword.titulo}</h2>
                <p id='warnText'>{Uword.confirmar}</p>
                <form className='warning__form' onSubmit={Dell}>
                    <label className='warning__senha'>
                        <span>{Uword.senha}</span>
                        <input type='password' autoComplete='current-password' required maxLength={72}
                            value={senha} onChange={(e) => setSenha(e.target.value)} />
                    </label>
                    {message ? <p className='warning__msg' role='alert'>{message}</p> : null}
                    <div className='warningBts'>
                        <button type='button' ref={cancelarRef} className='Wbt canc' onClick={fechar} disabled={enviando}>{Uword.cancelar}</button>
                        <button type='submit' className='Wbt dell' disabled={enviando || !senha}>{enviando ? Uword.excluindo : Uword.excluir}</button>
                    </div>
                </form>
            </div>
        </div>
    );
}
