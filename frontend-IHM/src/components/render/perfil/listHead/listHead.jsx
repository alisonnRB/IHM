import React from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import '../../../bookForm/bookForm.css';
import './listHead.css';

/** Cabeçalho das listas do perfil (Meus livros / Meus favoritos). */
export default function ListHead({ icon: Icon, title, subtitle, backLabel, children }) {
    const navigate = useNavigate();

    return (
        <header className='listHead'>
            <button type='button' className='iconBtn' aria-label={backLabel} title={backLabel} onClick={() => navigate('/IHM/perfil')}>
                <ArrowLeft aria-hidden='true' />
            </button>
            <div className='listHead__text'>
                <h1>{Icon ? <Icon aria-hidden='true' /> : null}{title}</h1>
                {subtitle ? <p>{subtitle}</p> : null}
            </div>
            {children ? <div className='listHead__actions'>{children}</div> : null}
        </header>
    );
}
