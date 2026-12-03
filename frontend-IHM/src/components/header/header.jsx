import React from 'react';
import './header.css';

import logo from '../../imgs/logo-mark.png';
import logoD from '../../imgs/logo-mark-dark.png';

function Header() {
    const theme = localStorage.getItem('tema') === 'dark' ? 'dark' : 'light';

    return (
        <header className='appHeader'>
            <img id='logoH' src={theme === 'dark' ? logoD : logo} alt='IHM' />
        </header>
    );
}

export default Header;
