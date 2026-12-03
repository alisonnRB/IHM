import React, { useEffect, useRef, useState } from 'react';
import { ArrowLeft, ImagePlus, X, Plus, Check } from 'lucide-react';
import './bookForm.css';

import apiGeneros from '../../backend/controler/api_gender';
import { getIdioma } from '../../backend/session';
import words from './bookForm.json';

import logo from '../../imgs/logo-mark.png';
import logoD from '../../imgs/logo-mark-dark.png';

/** Textos das telas de livro no idioma escolhido. */
export const useBookWords = () => words[getIdioma()];

/** Classificação indicativa (valores aceitos pela API) com as cores oficiais. */
export const RATINGS = [
    { value: 'livre', label: 'L', color: '#0C9447' },
    { value: 'dez', label: '10', color: '#0F7DC2' },
    { value: 'doze', label: '12', color: '#E5B80B' },
    { value: 'quatorze', label: '14', color: '#E67824' },
    { value: 'dezeseis', label: '16', color: '#DB2827' },
    { value: 'dezoito', label: '18', color: '#1D1815' },
];

export const ratingOf = (value) => RATINGS.find((r) => r.value === value) || RATINGS[0];

/** Selo de classificação (quadrado colorido com a idade). */
export function RatingBadge({ value, size = 'md' }) {
    const r = ratingOf(value);
    return <span className={`ratingBadge ${size}`} style={{ backgroundColor: r.color }}>{r.label}</span>;
}

/**
 * Barra superior das telas de livro: voltar, logo, título e ações.
 * Segue o mesmo tom do cabeçalho do app (identidade teal).
 */
export function BookTopBar({ title, subtitle, onBack, backLabel, children }) {
    const dark = localStorage.getItem('tema') === 'dark';
    return (
        <header className='bookTopBar'>
            <div className='bookTopBar__start'>
                <button type='button' className='iconBtn' onClick={onBack} aria-label={backLabel} title={backLabel}>
                    <ArrowLeft aria-hidden='true' />
                </button>
                <img className='bookTopBar__logo' src={dark ? logoD : logo} alt='IHM' />
                <div className='bookTopBar__titles'>
                    <span className='bookTopBar__title'>{title}</span>
                    {subtitle ? <span className='bookTopBar__subtitle'>{subtitle}</span> : null}
                </div>
            </div>
            <div className='bookTopBar__actions'>{children}</div>
        </header>
    );
}

/** Seção com título em cartão. */
export function FormSection({ title, hint, children, className = '' }) {
    return (
        <section className={`formSection ${className}`}>
            {title ? (
                <div className='formSection__head'>
                    <h2>{title}</h2>
                    {hint ? <p>{hint}</p> : null}
                </div>
            ) : null}
            {children}
        </section>
    );
}

/** Capa: área 2:3 clicável com prévia; o arquivo vai para o pai. */
export function CoverPicker({ preview, onFile, rating, Uword, fallbackTitle }) {
    const inputRef = useRef(null);

    const escolher = (event) => {
        const file = event.target.files && event.target.files[0];
        if (file) {
            onFile(file, URL.createObjectURL(file));
        }
    };

    return (
        <div className='coverPicker'>
            <button type='button' className={`coverPicker__frame ${preview ? 'has' : ''}`} onClick={() => inputRef.current?.click()}>
                {preview ? (
                    <img src={preview} alt='' />
                ) : (
                    <span className='coverPicker__empty'>
                        {fallbackTitle ? <span className='coverPicker__title'>{fallbackTitle}</span> : null}
                        <ImagePlus aria-hidden='true' />
                        <span>{Uword.capaEnviar}</span>
                    </span>
                )}
                <span className='coverPicker__rating'><RatingBadge value={rating} size='sm' /></span>
                {preview ? <span className='coverPicker__change'><ImagePlus aria-hidden='true' />{Uword.capaTrocar}</span> : null}
            </button>
            <input ref={inputRef} type='file' accept='image/jpeg,image/png,image/webp,image/gif' hidden onChange={escolher} />
            <p className='fieldHint center'>{Uword.capaDica}</p>
        </div>
    );
}

/** Classificação indicativa como grupo de opções (radio). */
export function RatingPicker({ value, onChange, label }) {
    return (
        <div className='ratingPicker' role='radiogroup' aria-label={label}>
            {RATINGS.map((r) => (
                <button
                    key={r.value}
                    type='button'
                    role='radio'
                    aria-checked={value === r.value}
                    className={`ratingPicker__opt ${value === r.value ? 'on' : ''}`}
                    style={{ '--rating': r.color }}
                    onClick={() => onChange(r.value)}
                >
                    {r.label}
                </button>
            ))}
        </div>
    );
}

/**
 * Gêneros em chips (até "max"). "selected" é um Set de ids (base 1, como a API).
 */
export function GenrePicker({ selected, onChange, max = 3, Uword }) {
    const [generos, setGeneros] = useState({});
    const [aviso, setAviso] = useState(false);

    useEffect(() => {
        let vivo = true;
        apiGeneros.enviar().then((r) => { if (vivo && r.ok) setGeneros(r.informacoes || {}); });
        return () => { vivo = false; };
    }, []);

    const alternar = (id) => {
        const novo = new Set(selected);
        if (novo.has(id)) {
            novo.delete(id);
        } else if (novo.size >= max) {
            setAviso(true);
            return;
        } else {
            novo.add(id);
        }
        setAviso(false);
        onChange(novo);
    };

    const cheio = selected.size >= max;
    const lista = Object.entries(generos);

    return (
        <div className='genrePicker'>
            <div className='genrePicker__chips' role='group'>
                {lista.length === 0
                    ? Array.from({ length: 12 }, (_, k) => <span key={k} className='chip skeleton' aria-hidden='true' />)
                    : lista.map(([id, nome], k) => {
                        const n = Number(id);
                        const on = selected.has(n);
                        return (
                            <button
                                key={id}
                                type='button'
                                aria-pressed={on}
                                className={`chip ${on ? 'on' : ''} ${!on && cheio ? 'dim' : ''}`}
                                onClick={() => alternar(n)}
                                style={{ '--k': k }}
                            >
                                <span className='chip__check' aria-hidden='true'><Check /></span>
                                <span className='chip__name'>{String(nome).toLowerCase()}</span>
                            </button>
                        );
                    })}
            </div>
            <p className={`fieldHint ${aviso ? 'warn' : ''}`}>
                {aviso ? Uword.generosLimite : `${Uword.generosDica} · ${selected.size}/${max}`}
            </p>
        </div>
    );
}

/** Lista de tags (até 10), com campo para adicionar. */
export function TagsInput({ tags, onChange, max = 10, Uword }) {
    const [texto, setTexto] = useState('');

    const adicionar = () => {
        const t = texto.trim().slice(0, 30);
        if (!t || tags.length >= max || tags.some((x) => x.toLowerCase() === t.toLowerCase())) {
            setTexto('');
            return;
        }
        onChange([...tags, t]);
        setTexto('');
    };

    return (
        <div className='tagsInput'>
            <div className='tagsInput__field'>
                <input
                    type='text'
                    value={texto}
                    maxLength={30}
                    placeholder={Uword.tagsPlaceholder}
                    disabled={tags.length >= max}
                    onChange={(e) => setTexto(e.target.value)}
                    onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); adicionar(); } }}
                />
                <button type='button' className='btn soft sm' onClick={adicionar} disabled={!texto.trim() || tags.length >= max}>
                    <Plus aria-hidden='true' />{Uword.tagsAdicionar}
                </button>
            </div>
            {tags.length ? (
                <div className='tagsInput__list'>
                    {tags.map((t) => (
                        <span key={t} className='tag'>
                            #{t}
                            <button type='button' aria-label={`${Uword.tagsRemover} ${t}`} onClick={() => onChange(tags.filter((x) => x !== t))}>
                                <X aria-hidden='true' />
                            </button>
                        </span>
                    ))}
                </div>
            ) : null}
            <p className='fieldHint'>{`${Uword.tagsDica} · ${tags.length}/${max}`}</p>
        </div>
    );
}

/** Linha com interruptor (switch acessível). */
export function SwitchRow({ label, hint, checked, onChange, disabled }) {
    return (
        <label className={`switchRow ${disabled ? 'disabled' : ''}`}>
            <span className='switchRow__text'>
                <span className='switchRow__label'>{label}</span>
                {hint ? <span className='switchRow__hint'>{hint}</span> : null}
            </span>
            <input type='checkbox' role='switch' checked={checked} disabled={disabled} onChange={(e) => onChange(e.target.checked)} />
            <span className='switch' aria-hidden='true' />
        </label>
    );
}

/** Diálogo de confirmação (modal). */
export function ConfirmDialog({ open, title, text, confirmLabel, cancelLabel, danger, onConfirm, onCancel }) {
    const confirmRef = useRef(null);

    useEffect(() => {
        if (!open) return undefined;
        confirmRef.current?.focus();
        const esc = (e) => { if (e.key === 'Escape') onCancel(); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, [open, onCancel]);

    if (!open) return null;
    return (
        <div className='dialogBackdrop' onClick={onCancel}>
            <div className='dialog' role='alertdialog' aria-modal='true' aria-labelledby='dialogTitle' onClick={(e) => e.stopPropagation()}>
                <h2 id='dialogTitle'>{title}</h2>
                <p>{text}</p>
                <div className='dialog__actions'>
                    <button type='button' className='btn ghost' onClick={onCancel}>{cancelLabel}</button>
                    <button type='button' ref={confirmRef} className={`btn ${danger ? 'danger' : 'primary'}`} onClick={onConfirm}>{confirmLabel}</button>
                </div>
            </div>
        </div>
    );
}

/** Converte o JSON de gêneros vindo da API ("[11, 8]") em Set de ids. */
export const parseGeneros = (valor) => {
    try {
        const lista = typeof valor === 'string' ? JSON.parse(valor) : valor;
        return new Set((Array.isArray(lista) ? lista : []).map(Number).filter((n) => n > 0));
    } catch {
        return new Set();
    }
};

/** Formato que a API espera para gêneros: {"11": true, "8": true}. */
export const selecaoDe = (set) => Object.fromEntries([...set].map((id) => [String(id), true]));
