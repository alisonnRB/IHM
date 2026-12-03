import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, Check, Tags } from 'lucide-react';
import '../../bookForm/bookForm.css';
import './gender.css';

import apiEdit from '../../../backend/controler/api_GenderEdit';
import apiInfo from '../../../backend/controler/api_info';
import { getIdioma } from '../../../backend/session';
import Seleciona from '../../seleçãoGenero/seleciona';

import words from './gender.json';

const LIMITE = 7;

function lerGeneros(valor) {
    if (Array.isArray(valor)) return valor;
    try {
        const v = JSON.parse(valor);
        return Array.isArray(v) ? v : [];
    } catch {
        return [];
    }
}

/** Escolha dos gêneros favoritos do usuário logado. */
export default function Gender() {
    const navigate = useNavigate();
    const Uword = words[getIdioma()] || words.en;

    const [iniciais, setIniciais] = useState(null);
    const [selecao, setSelecao] = useState({});
    const [conta, setConta] = useState(0);
    const [salvando, setSalvando] = useState(false);
    const [estado, setEstado] = useState(''); // '' | 'ok' | 'erro'

    // Busca a seleção atual direto da API (os dados do layout podem estar desatualizados)
    useEffect(() => {
        apiInfo.enviar('i').then((r) => {
            setIniciais(r.ok ? lerGeneros(r.informacoes?.genero) : []);
        });
    }, []);

    const voltar = () => navigate('/IHM/perfil');

    const salvar = async (e) => {
        e.preventDefault();
        if (salvando) return;
        setSalvando(true);
        setEstado('');
        const r = await apiEdit.enviar(selecao);
        setSalvando(false);
        if (r.ok) {
            setEstado('ok');
            setTimeout(voltar, 650);
        } else {
            setEstado('erro');
        }
    };

    return (
        <form className='genderPage' onSubmit={salvar}>
            <header className='genderPage__head'>
                <button type='button' className='iconBtn' aria-label={Uword.voltar} title={Uword.voltar} onClick={voltar}>
                    <ArrowLeft aria-hidden='true' />
                </button>
                <div className='genderPage__title'>
                    <h1><Tags aria-hidden='true' />{Uword.generos}</h1>
                    <p>{Uword.subtitulo.replace('{n}', LIMITE)}</p>
                </div>
                <span className={`genderPage__count ${conta >= LIMITE ? 'full' : ''}`} aria-live='polite'>
                    <b>{conta}</b>/{LIMITE}
                </span>
            </header>

            <div className='genderPage__meter' aria-hidden='true'>
                <span style={{ width: `${(conta / LIMITE) * 100}%` }} />
            </div>

            <Seleciona Limit={LIMITE} generos={iniciais} setSelecao={setSelecao} setConta={setConta} />

            <footer className='genderPage__foot'>
                <p className={`genderPage__msg ${estado}`} role='status'>
                    {estado === 'ok' ? Uword.salvo : estado === 'erro' ? Uword.erro : conta >= LIMITE ? Uword.limite : ''}
                </p>
                <div className='genderPage__actions'>
                    <button type='button' className='btn ghost' onClick={voltar} disabled={salvando}>{Uword.cancelar}</button>
                    <button type='submit' className='btn primary' disabled={salvando || iniciais === null}>
                        <Check aria-hidden='true' />{salvando ? Uword.salvando : Uword.salvar}
                    </button>
                </div>
            </footer>
        </form>
    );
}
