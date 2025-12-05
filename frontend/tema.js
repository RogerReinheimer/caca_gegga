// Aplicar tema ao carregar qualquer página
(function() {
    aplicarTema();
    // Observar mudanças no DOM
    observarDOM();
})();

function aplicarTema() {
    const temaEscuro = localStorage.getItem('modoEscuro') === 'true';
    
    if (temaEscuro) {
        document.documentElement.classList.add('tema-escuro');
        // Aguardar renderização e aplicar múltiplas vezes
        setTimeout(forcarTemaEscuro, 100);
        setTimeout(forcarTemaEscuro, 500);
        setTimeout(forcarTemaEscuro, 1000);
        setTimeout(forcarTemaEscuro, 2000);
    } else {
        document.documentElement.classList.remove('tema-escuro');
    }
}

// Função para alternar tema
function alternarTema(ativar) {
    localStorage.setItem('modoEscuro', ativar ? 'true' : 'false');
    
    if (ativar) {
        document.documentElement.classList.add('tema-escuro');
        forcarTemaEscuro();
    } else {
        document.documentElement.classList.remove('tema-escuro');
        removerTemaEscuro();
    }
}

// Forçar tema escuro em elementos inline
function forcarTemaEscuro() {
    // Buscar TODOS os elementos com style
    const todosElementos = document.querySelectorAll('div[style], section[style], article[style]');
    
    todosElementos.forEach(el => {
        const style = el.getAttribute('style');
        
        // Verificar se tem background branco
        if (style && (
            style.includes('background-color: white') ||
            style.includes('background-color:white') ||
            style.includes('background-color: #fff') ||
            style.includes('background-color:#fff') ||
            style.includes('background-color: #FFF') ||
            style.includes('background-color:#FFF') ||
            style.includes('background-color: #ffffff') ||
            style.includes('background-color:#ffffff') ||
            style.includes('background: white') ||
            style.includes('background:white')
        )) {
            // Não mexer em gradientes coloridos
            if (!style.includes('gradient') || style.includes('white')) {
                el.style.setProperty('background-color', '#1e1e1e', 'important');
            }
        }
        
        // Ajustar cores de texto cinza escuro
        if (style && (
            style.includes('color: #666') ||
            style.includes('color: #888') ||
            style.includes('color: #999') ||
            style.includes('color: #333') ||
            style.includes('color: #2c3e50')
        )) {
            el.style.setProperty('color', '#b0b0b0', 'important');
        }
        
        // Ajustar backgrounds cinza claro
        if (style && (
            style.includes('background-color: #f8f8f8') ||
            style.includes('background-color: #f5f5f5') ||
            style.includes('background-color: #fafafa')
        )) {
            el.style.setProperty('background-color', '#2a2a2a', 'important');
        }
    });
}

// Remover tema escuro
function removerTemaEscuro() {
    const todosElementos = document.querySelectorAll('div[style], section[style], article[style]');
    
    todosElementos.forEach(el => {
        const bgColor = el.style.backgroundColor;
        if (bgColor === 'rgb(30, 30, 30)' || bgColor === '#1e1e1e') {
            el.style.backgroundColor = '';
        }
    });
}

// Observar mudanças no DOM para aplicar tema em conteúdo dinâmico
function observarDOM() {
    const observer = new MutationObserver(function(mutations) {
        const temaEscuro = localStorage.getItem('modoEscuro') === 'true';
        if (temaEscuro) {
            forcarTemaEscuro();
        }
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
}
