import React, { lazy, Suspense, useState, useEffect } from 'react';
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom';
import PrivateRoute from './privateRoute.jsx';

// Cada página vira um chunk separado (o editor de texto só carrega onde é usado)
const Home = lazy(() => import('./paginas/home/home.jsx'));
const Login = lazy(() => import('./paginas/autenticar/index.jsx'));
const Homepage = lazy(() => import('./paginas/homepage/homePage.jsx'));
const NovoLivro = lazy(() => import('./paginas/novoLivro/novoLivro.jsx'));
const Escrever = lazy(() => import('./paginas/escrever/escrever.jsx'));
const Edicao = lazy(() => import('./paginas/edicao/edicao.jsx'));
const Ler = lazy(() => import('./paginas/ler/ler.jsx'));
const Publi = lazy(() => import('./paginas/novaPubli/novaPubli.jsx'));
const Callback = lazy(() => import('./paginas/callback/callback.jsx'));
import './App.css';
import './styles/theme.css';

const themes = {
   dark: {
      // Tokens do visual atualizado (veja styles/theme.css)
      '--surface': '#14212A',
      '--surface-2': '#1A2B35',
      '--text': '#E7F1F3',
      '--muted': '#93A9AF',
      '--line': 'rgba(183, 207, 211, 0.12)',
      '--brand-600': '#3FA9B8',
      '--brand-700': '#2B8C9B',
      '--brand-soft': 'rgba(63, 169, 184, 0.16)',
      '--nav-icon': '#8FA9AE',
      '--nav-hover': 'rgba(183, 207, 211, 0.08)',
      '--nav-active': '#7FD3DF',
      '--nav-active-bg': 'rgba(63, 169, 184, 0.16)',
      '--tab-bg': '#0B2328',
      '--danger': '#F0525C',
      '--card-shadow': '0 1px 2px rgba(0, 0, 0, 0.3), 0 8px 24px rgba(0, 0, 0, 0.25)',
      '--header-bg': '#0B2328',
      '--background': '#0F1A20',
      '--caixa-name': '#FFFFFF',
      '--barra': '#0B151A',
      '--genero': '#00414A',
      '--letra-p': '#000000',
      '--letra-g': '#FFFFFF',
      '--letra': '#FFFFFF',
      '--caixafeed': '#14212A',
      '--enquetevazio': '#FFFFFF',
      '--chat-bg': '#0F1A20',
      '--shadow-contato': '#00647E',
      '--info-contato': '#00414A',
      '--balao-envia-msg': '#FFFFFF',
      '--envia-msg': '#000000',
      '--barra-busca': '#14212A',
      '--balão-filtro': '#1B2532',
      '--selecionar-filtro': '#01181B',
      '--escreve-book-bg': '#051012',
      '--deleta-cap': '#000000',
      '--genero-edita-livro': '#00414A',
      '--card-edita-livro': '#000000',
      '--config-edita': '#FFFFFF',
      '--header-edita-livro': '#06333C',
      '--header-edita-livro1': '#5C848A',
      '--fracao-edit-livro': '#7EA7AB',
      '--tags-bg': '#00414A',
      '--botao-tag': '#05323C',
      '--botao-publi': '#1E7F96',
      '--publi-enquete': '#010F10',
      '--publi-enquete1': '#000000',
      '--box-publi-livro': '#031C22',
      '--botão-config': '#023440',
      '--sair-conta': '#05323C',
      '--exclui-conta': '#FF3131',
      '--exclui-conta-hover': '#e94949',
      '--slideCor1': '#13505C',
      '--slideCor2': '#0c4550',
      '--slideCor3': '#00414A',
      '--hover-barra': '#215358',
      '--shadow-search': 'transparent',
      '--shadow-select': 'transparent',
      '--shadow-feed': "transparent",
      '--shadow-card': '#2e313677',
      '--card-livro': '#1A2B35',
      '--fundo-barra-cap': '#0B151A',
      '--apagar-cap': '#fff',
      '--borda': '#fff',
      '--header-publi': '#0B2328',
      '--fundo-msg': '#000000',
      '--FY': '#13505C',
      '--letra-FY': '#fff',
      '--filtro': '#00000069',
      '--dell-publi': '#02181B',
   },
   light: {
      '--header-bg': '#B7CFD3',
      '--surface': '#FFFFFF',
      '--surface-2': '#F3F8F9',
      '--text': '#10262B',
      '--muted': '#5E767C',
      '--line': 'rgba(19, 80, 92, 0.12)',
      '--brand-600': '#0B6E7D',
      '--brand-700': '#13505C',
      '--brand-soft': 'rgba(11, 110, 125, 0.10)',
      '--nav-icon': '#4F6F76',
      '--nav-hover': 'rgba(11, 110, 125, 0.07)',
      '--nav-active': '#0B6E7D',
      '--nav-active-bg': 'rgba(11, 110, 125, 0.12)',
      '--tab-bg': '#B7CFD3',
      '--danger': '#E5484D',
      '--card-shadow': '0 1px 2px rgba(16, 38, 43, 0.06), 0 8px 24px rgba(16, 38, 43, 0.07)',
      '--background': '#FFFFFF',
      '--caixa-name': '#000000',
      '--barra': '#F6FAFB',
      '--genero': '#74ABBB',
      '--letra-p': '#FFFFFF',
      '--letra-g': '#3392a6',
      '--letra': '#000000',
      '--caixafeed': '#FFFFFF',
      '--enquetevazio': '#000000',
      '--chat-bg': '#EEF4F5',
      '--shadow-contato': '#3CDBB4',
      '--info-contato': '#5CA5B2',
      '--balao-envia-msg': '#022F39',
      '--envia-msg': '#FFFFFF',
      '--barra-busca': '#FFFFFF',
      '--balão-filtro': '#F0F8FF',
      '--selecionar-filtro': '#CFFBFF',
      '--escreve-book-bg': '#FFFFFF',
      '--deleta-cap': '#F5F5F5',
      '--genero-edita-livro': '#087F97',
      '--card-edita-livro': '#BACFD1',
      '--header-edita-livro': '#688DED',
      '--header-edita-livro1': '#BACFD1',
      '--fracao-edit-livro': '#BACFD1',
      '--tags-bg': '#087F97',
      '--botao-tag': '#688DED',
      '--botao-publi': '#00647E',
      '--publi-enquete': '#CDFFD8',
      '--publi-enquete1': '#CCD7ED',
      '--box-publi-livro': '#FFFFFF',
      '--botão-config': '#EBECF0',
      '--sair-conta': '#5CA5B2',
      '--exclui-conta': '#E5484D',
      '--exclui-conta-hover': '#ff7070c4',
      '--slideCor1': '#BACFD2',
      '--slideCor2': '#7eaeb8',
      '--slideCor3': '#13505C',
      '--hover-barra': '#85B2B7',
      '--shadow-search': '#BACFD2',
      '--shadow-select': '#BACFD2',
      '--shadow-card': '#2e313677',
      '--card-livro': '#FFFFFF',
      '--shadow-feed': "#d0e0e9c8",
      '--fundo-barra-cap': "#F5F5F5",
      '--apagar-cap': '#087F97',
      '--borda': '#7EA7AB',
      '--header-publi': '#B8CED3',
      '--fundo-msg': '#98BEC1',
      '--FY': '#5CA5B2',
      '--letra-FY': '#5CA5B2',
      '--filtro': '#ffffff98',
      '--dell-publi': '#0000',
   },
};

function App() {
   const [theme, setTheme] = useState('no');


   const toggleTheme = () => {
      const tema = localStorage.getItem('tema');
      setTheme(tema);
   };

   const applyTheme = () => {

      const selectedTheme = themes[theme];
      if (!selectedTheme) {
         return;
      }

      Object.entries(selectedTheme).forEach(([property, value]) => {
         document.documentElement.style.setProperty(property, value);
      });
      // Permite ao CSS ajustar detalhes por tema: [data-theme='dark'] ...
      document.documentElement.dataset.theme = theme;
   };

   useEffect(() => {
      toggleTheme();
   }, []); // Chama toggleTheme uma vez quando o componente é montado

   useEffect(() => {
      if (theme && theme !== 'no') {
         applyTheme();
      }
   }, [theme]);

   return (
      <Router>
         <Suspense fallback={null}>
         <Routes>
            <Route path='*' element={<Home />} />
            <Route path="/login" element={<Login />} />
            <Route path="/callback" element={<Callback />} />
            <Route path="/IHM/perfil/MeusLivros/escreva/editar/" element={<PrivateRoute><Edicao /></PrivateRoute>} />
            <Route path="/Ler/" element={<PrivateRoute><Ler /></PrivateRoute>} />
            <Route path="/IHM/*" element={<PrivateRoute><Homepage /></PrivateRoute>} />
            <Route path="/novo-livro" element={<PrivateRoute><NovoLivro /></PrivateRoute>} />
            <Route path="/novaPubli" element={<PrivateRoute><Publi /></PrivateRoute>} />
            <Route path="/IHM/Perfil/MeusLivros/escreva/" element={<PrivateRoute><Escrever /></PrivateRoute>} />
         </Routes>
         </Suspense>
      </Router>
   );
}

export default App;
