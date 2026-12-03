import React, { useEffect, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { Trash2 } from "lucide-react";

import apiBook from '../../backend/controler/api_InfosLivro';
import api from '../../backend/controler/api_UpdateLivro';
import apiDell from '../../backend/controler/api_dellLivro';
import { capaUrl } from '../../config';
import {
    BookTopBar, ConfirmDialog, CoverPicker, FormSection, GenrePicker, RatingPicker,
    SwitchRow, TagsInput, parseGeneros, selecaoDe, useBookWords,
} from '../../components/bookForm/bookForm.jsx';

const CORES = ['#087F97', '#13505C', '#2E6F95', '#5B2A86', '#6A9C89', '#B08968', '#D98F8F', '#E63946', '#F7A440', '#1E2B24'];
const COR_PADRAO = '#087F97';

const tagsDe = (valor) => {
    try {
        const obj = typeof valor === 'string' ? JSON.parse(valor) : valor;
        return Object.values(obj || {}).filter((t) => typeof t === 'string' && t.trim() !== '');
    } catch {
        return [];
    }
};

/** Edição dos dados do livro (o texto fica na tela de escrita). */
export default function EditarLivro() {
    const navigate = useNavigate();
    const location = useLocation();
    const Uword = useBookWords();
    const idLivro = new URLSearchParams(location.search).get('id');

    const [carregado, setCarregado] = useState(false);
    const [nome, setNome] = useState('');
    const [classificacao, setClassificacao] = useState('livre');
    const [generos, setGeneros] = useState(new Set());
    const [tags, setTags] = useState([]);
    const [cor, setCor] = useState(COR_PADRAO);
    const [publico, setPublico] = useState(false);
    const [finalizado, setFinalizado] = useState(false);
    const [file, setFile] = useState(null);
    const [preview, setPreview] = useState('');

    const [enviando, setEnviando] = useState(false);
    const [erro, setErro] = useState('');
    const [erroNome, setErroNome] = useState(false);
    const [confirmar, setConfirmar] = useState(false);

    useEffect(() => {
        let vivo = true;
        apiBook.enviar(idLivro).then((r) => {
            if (!vivo || !r.ok || !r.informacoes) return;
            const info = r.informacoes;
            setNome(info.nome ?? '');
            setClassificacao(info.classificacao || 'livre');
            setGeneros(parseGeneros(info.genero));
            setTags(tagsDe(info.tags));
            setCor(info.tema || COR_PADRAO);
            setPublico(Number(info.publico) === 1);
            setFinalizado(Number(info.finalizado) === 1);
            setPreview(info.imagem ? capaUrl(info.imagem) : '');
            setCarregado(true);
        });
        return () => { vivo = false; };
    }, [idLivro]);

    const salvar = async (event) => {
        event.preventDefault();
        if (!nome.trim()) {
            setErroNome(true);
            return;
        }
        setEnviando(true);
        setErro('');

        const formData = new FormData();
        if (file) {
            formData.append('image', file);
        }
        // A API guarda as tags em 10 posições: {"0": "...", ..., "9": ""}
        const tagsObj = Object.fromEntries(Array.from({ length: 10 }, (_, i) => [String(i), tags[i] || '']));
        const resposta = await api.enviar(idLivro, formData, nome.trim(), selecaoDe(generos), classificacao, publico, finalizado, cor, tagsObj);
        setEnviando(false);

        if (resposta.ok) {
            navigate(-1);
        } else {
            setErro(typeof resposta.informacoes === 'string' && resposta.informacoes ? resposta.informacoes : Uword.erro);
        }
    };

    const excluir = async () => {
        setConfirmar(false);
        const resposta = await apiDell.enviar(idLivro);
        if (resposta.ok) {
            navigate('/IHM/perfil/MeusLivros', { replace: true });
        } else {
            setErro(typeof resposta.informacoes === 'string' && resposta.informacoes ? resposta.informacoes : Uword.erro);
        }
    };

    return (
        <div className="bookPage">
            <BookTopBar title={Uword.editarLivro} subtitle={nome} onBack={() => navigate(-1)} backLabel={Uword.voltar}>
                <button type="button" className="btn ghost hideMobile" onClick={() => navigate(-1)}>{Uword.cancelar}</button>
                <button type="submit" form="editarLivroForm" className="btn primary" disabled={enviando || !carregado}>
                    {enviando ? Uword.salvando : Uword.salvar}
                </button>
            </BookTopBar>

            <form id="editarLivroForm" className="bookForm" onSubmit={salvar} noValidate>
                <aside className="bookForm__aside">
                    <CoverPicker
                        preview={preview}
                        rating={classificacao}
                        fallbackTitle={nome.trim()}
                        Uword={Uword}
                        onFile={(f, url) => { setFile(f); setPreview(url); }}
                    />
                </aside>

                <div className="bookForm__main">
                    {erro ? <div className="formError" role="alert">{erro}</div> : null}

                    <FormSection title={Uword.sobre}>
                        <div className="field">
                            <label htmlFor="livroNome">{Uword.titulo}</label>
                            <input
                                id="livroNome"
                                className="textInput title"
                                type="text"
                                maxLength={50}
                                placeholder={Uword.tituloPlaceholder}
                                value={nome}
                                aria-invalid={erroNome}
                                onChange={(e) => { setNome(e.target.value); setErroNome(false); }}
                            />
                            {erroNome ? <span className="fieldError">{Uword.tituloObrigatorio}</span> : null}
                        </div>

                        <div className="field">
                            <span className="fieldLabel">{Uword.classificacao}</span>
                            <RatingPicker value={classificacao} onChange={setClassificacao} label={Uword.classificacao} />
                        </div>
                    </FormSection>

                    <FormSection title={Uword.generos}>
                        <GenrePicker selected={generos} onChange={setGeneros} Uword={Uword} />
                    </FormSection>

                    <FormSection title={Uword.tags}>
                        <TagsInput tags={tags} onChange={setTags} Uword={Uword} />
                    </FormSection>

                    <FormSection title={Uword.tema} hint={Uword.temaDica}>
                        <div className="swatches" role="radiogroup" aria-label={Uword.tema}>
                            {CORES.map((c) => (
                                <button
                                    key={c}
                                    type="button"
                                    role="radio"
                                    aria-checked={cor.toLowerCase() === c.toLowerCase()}
                                    aria-label={c}
                                    className={`swatch ${cor.toLowerCase() === c.toLowerCase() ? 'on' : ''}`}
                                    style={{ backgroundColor: c }}
                                    onClick={() => setCor(c)}
                                />
                            ))}
                            <label className="swatchCustom">
                                <input type="color" value={cor} onChange={(e) => setCor(e.target.value)} />
                                {cor.toUpperCase()}
                            </label>
                        </div>
                    </FormSection>

                    <FormSection title={Uword.visibilidade}>
                        <SwitchRow label={Uword.publico} hint={Uword.publicoDica} checked={publico} onChange={setPublico} />
                        <SwitchRow label={Uword.finalizado} hint={Uword.finalizadoDica} checked={finalizado} onChange={setFinalizado} />
                    </FormSection>

                    <FormSection title={Uword.perigo} className="danger">
                        <div className="dangerRow">
                            <p>{Uword.excluirDica}</p>
                            <button type="button" className="btn dangerGhost" onClick={() => setConfirmar(true)}>
                                <Trash2 aria-hidden="true" />{Uword.excluir}
                            </button>
                        </div>
                    </FormSection>
                </div>
            </form>

            <ConfirmDialog
                open={confirmar}
                danger
                title={Uword.excluirTitulo}
                text={Uword.excluirTexto}
                confirmLabel={Uword.excluirConfirmar}
                cancelLabel={Uword.cancelar}
                onConfirm={excluir}
                onCancel={() => setConfirmar(false)}
            />
        </div>
    );
}
