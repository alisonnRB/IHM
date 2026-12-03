import React, { useEffect, useRef, useState } from 'react';
import { Camera, X, Check, ImagePlus, Undo2 } from 'lucide-react';
import '../../../bookForm/bookForm.css';
import './edicao.css';

import api from '../../../../backend/controler/api_edição';
import { getIdioma } from '../../../../backend/session';
import { iniciais } from '../../../../utils/iniciais';
import words from './edicao.json';

const MAX_MB = 5;
const TIPOS = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const NOME_OK = /^[\p{L}\p{N} ._-]{2,45}$/u;

/** Diálogo para trocar o nome e a foto de perfil. */
export default function Edit({ user = '', ft = '', fecharEdicao }) {
    const Uword = words[getIdioma()] || words.en;

    const [nome, setNome] = useState(user);
    const [file, setFile] = useState(null);
    const [preview, setPreview] = useState(ft);
    const [erro, setErro] = useState('');
    const [salvando, setSalvando] = useState(false);
    const [arrastando, setArrastando] = useState(false);

    const inputFoto = useRef(null);
    const inputNome = useRef(null);

    const fechar = () => { if (!salvando) fecharEdicao(false); };

    useEffect(() => {
        inputNome.current?.focus();
        const esc = (e) => { if (e.key === 'Escape') fechar(); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [salvando]);

    // Libera a URL temporária da prévia
    useEffect(() => () => { if (preview && preview.startsWith('blob:')) URL.revokeObjectURL(preview); }, [preview]);

    const escolherArquivo = (f) => {
        if (!f) return;
        if (!TIPOS.includes(f.type)) { setErro(Uword.tipo); return; }
        if (f.size > MAX_MB * 1024 * 1024) { setErro(Uword.tamanho); return; }
        setErro('');
        setFile(f);
        setPreview(URL.createObjectURL(f));
    };

    const desfazerFoto = () => {
        setFile(null);
        setPreview(ft);
        if (inputFoto.current) inputFoto.current.value = '';
    };

    const nomeLimpo = nome.trim().replace(/\s+/g, ' ');
    const nomeMudou = nomeLimpo !== '' && nomeLimpo !== user;
    const nomeValido = !nomeMudou || NOME_OK.test(nomeLimpo);
    const mudou = nomeMudou || Boolean(file);

    const salvar = async (e) => {
        e.preventDefault();
        if (!mudou || salvando) return;
        if (!nomeValido) { setErro(Uword.nomeInvalido); return; }

        setSalvando(true);
        setErro('');
        const form = new FormData();
        if (file) form.append('image', file);
        const r = await api.enviar(form, nomeMudou ? nomeLimpo : '');
        setSalvando(false);

        if (r.ok) {
            fecharEdicao(true);
        } else {
            setErro(typeof r.informacoes === 'string' && r.informacoes ? r.informacoes : Uword.erro);
        }
    };

    return (
        <div className='dialogBackdrop' onMouseDown={(e) => { if (e.target === e.currentTarget) fechar(); }}>
            <form className='dialog profileEdit' role='dialog' aria-modal='true' aria-labelledby='profileEditTitle' onSubmit={salvar}>
                <header className='profileEdit__head'>
                    <h2 id='profileEditTitle'>{Uword.titulo}</h2>
                    <button type='button' className='iconBtn' aria-label={Uword.fechar} onClick={fechar}><X aria-hidden='true' /></button>
                </header>

                <div
                    className={`profileEdit__photo ${arrastando ? 'drag' : ''}`}
                    onDragOver={(e) => { e.preventDefault(); setArrastando(true); }}
                    onDragLeave={() => setArrastando(false)}
                    onDrop={(e) => { e.preventDefault(); setArrastando(false); escolherArquivo(e.dataTransfer.files?.[0]); }}
                >
                    <button type='button' className='profileEdit__avatar' onClick={() => inputFoto.current?.click()} aria-label={Uword.trocarFoto}>
                        {preview
                            ? <img src={preview} alt='' />
                            : <span className='profileEdit__initials'>{iniciais(nomeLimpo || user)}</span>}
                        <span className='profileEdit__cam' aria-hidden='true'><Camera /></span>
                    </button>

                    <div className='profileEdit__photoText'>
                        <strong>{Uword.foto}</strong>
                        <small>{Uword.dica}</small>
                        <div className='profileEdit__photoBtns'>
                            <button type='button' className='btn soft sm' onClick={() => inputFoto.current?.click()}>
                                <ImagePlus aria-hidden='true' />{file || ft ? Uword.trocar : Uword.enviarFoto}
                            </button>
                            {file ? (
                                <button type='button' className='btn ghost sm' onClick={desfazerFoto}>
                                    <Undo2 aria-hidden='true' />{Uword.desfazer}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <input
                        ref={inputFoto}
                        type='file'
                        accept={TIPOS.join(',')}
                        className='sr-only'
                        tabIndex={-1}
                        aria-hidden='true'
                        onChange={(e) => escolherArquivo(e.target.files?.[0])}
                    />
                </div>

                <label className='profileEdit__field'>
                    <span className='profileEdit__label'>{Uword.nome}</span>
                    <input
                        ref={inputNome}
                        type='text'
                        name='newName'
                        value={nome}
                        maxLength={45}
                        autoComplete='name'
                        className={nomeValido ? '' : 'invalid'}
                        aria-invalid={!nomeValido}
                        onChange={(e) => { setNome(e.target.value); setErro(''); }}
                    />
                    <span className='profileEdit__hint'>
                        <span>{nomeValido ? Uword.nomeDica : Uword.nomeInvalido}</span>
                        <span>{nome.length}/45</span>
                    </span>
                </label>

                {erro ? <p className='profileEdit__error' role='alert'>{erro}</p> : null}

                <div className='dialog__actions'>
                    <button type='button' className='btn ghost' onClick={fechar} disabled={salvando}>{Uword.cancelar}</button>
                    <button type='submit' className='btn primary' disabled={!mudou || !nomeValido || salvando}>
                        <Check aria-hidden='true' />{salvando ? Uword.salvando : Uword.salvar}
                    </button>
                </div>
            </form>
        </div>
    );
}
