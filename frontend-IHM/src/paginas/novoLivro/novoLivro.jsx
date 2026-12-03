import React, { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";

import api from '../../backend/controler/api_newLivro';
import {
    BookTopBar, CoverPicker, FormSection, GenrePicker, RatingPicker,
    selecaoDe, useBookWords,
} from '../../components/bookForm/bookForm.jsx';

/** Criação de livro: capa, título, classificação e gêneros. Depois segue para a escrita. */
export default function NovoLivro() {
    const navigate = useNavigate();
    const Uword = useBookWords();

    const [nome, setNome] = useState('');
    const [classificacao, setClassificacao] = useState('livre');
    const [generos, setGeneros] = useState(new Set());
    const [file, setFile] = useState(null);
    const [preview, setPreview] = useState('');
    const [enviando, setEnviando] = useState(false);
    const [erro, setErro] = useState('');
    const [erroNome, setErroNome] = useState(false);

    // Libera a URL temporária da prévia
    useEffect(() => () => { if (preview.startsWith('blob:')) URL.revokeObjectURL(preview); }, [preview]);

    const enviar = async (event) => {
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
        const resposta = await api.enviar(formData, nome.trim(), selecaoDe(generos), classificacao);
        setEnviando(false);

        if (resposta.ok) {
            navigate(`/IHM/perfil/MeusLivros/escreva?id=${encodeURIComponent(JSON.stringify(resposta.informacoes))}`, { replace: true });
        } else {
            setErro(typeof resposta.informacoes === 'string' && resposta.informacoes ? resposta.informacoes : Uword.erro);
        }
    };

    return (
        <div className="bookPage">
            <BookTopBar title={Uword.novoLivro} subtitle={Uword.proximoPasso} onBack={() => navigate(-1)} backLabel={Uword.voltar}>
                <button type="button" className="btn ghost hideMobile" onClick={() => navigate(-1)}>{Uword.cancelar}</button>
                <button type="submit" form="novoLivroForm" className="btn primary" disabled={enviando}>
                    {enviando ? Uword.criando : Uword.criar}
                </button>
            </BookTopBar>

            <form id="novoLivroForm" className="bookForm" onSubmit={enviar} noValidate>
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
                                autoFocus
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
                </div>
            </form>
        </div>
    );
}
