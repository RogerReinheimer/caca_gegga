import os
import re

# Diretório onde estão os arquivos HTML
pasta_frontend = 'frontend'

# Linhas antigas para remover
linhas_antigas = [
    '<link rel="stylesheet" href="tema-escuro.css">',
    '<script src="tema.js"></script>',
    '<!-- Tema Escuro -->'
]

# Lista de arquivos HTML
arquivos = [
    'UserConfiguracoes.html',
    'UserHome.html',
    'UserProvas.html',
    'UserProvaDetalhe.html',
    'UserDicas.html',
    'UserEnviarFoto.html',
    'AdmHome.html',
    'AdmCriarEquipe.html',
    'AdmCriarProva.html',
    'AdmDicas.html',
    'AdmVerificacao.html',
    'AdmProgresso.html',
    'AdmConfiguracoes.html',
    'AdmLocalizacao.html',
    'Login.html'
]

def limpar_duplicatas(caminho_arquivo):
    try:
        with open(caminho_arquivo, 'r', encoding='utf-8') as f:
            conteudo = f.read()
        
        conteudo_original = conteudo
        modificado = False
        
        # Remover comentário <!-- Tema Escuro -->
        if '<!-- Tema Escuro -->' in conteudo:
            conteudo = conteudo.replace('<!-- Tema Escuro -->', '')
            modificado = True
        
        # Remover linha antiga do tema-escuro.css
        padrao_antigo = r'\s*<link rel="stylesheet" href="tema-escuro\.css">\s*\n?'
        if re.search(padrao_antigo, conteudo):
            conteudo = re.sub(padrao_antigo, '', conteudo)
            modificado = True
        
        # Remover duplicatas de temas.css (manter apenas uma)
        ocorrencias_temas = conteudo.count('href="temas.css"')
        if ocorrencias_temas > 1:
            # Remover todas exceto a primeira
            partes = conteudo.split('<link rel="stylesheet" href="temas.css">')
            conteudo = partes[0] + '<link rel="stylesheet" href="temas.css">' + ''.join(partes[1:]).replace('<link rel="stylesheet" href="temas.css">', '', ocorrencias_temas - 1)
            modificado = True
        
        # Remover duplicatas de tema.js (manter apenas uma)
        ocorrencias_js = conteudo.count('src="tema.js"')
        if ocorrencias_js > 1:
            partes = conteudo.split('<script src="tema.js"></script>')
            conteudo = partes[0] + '<script src="tema.js"></script>' + ''.join(partes[1:]).replace('<script src="tema.js"></script>', '', ocorrencias_js - 1)
            modificado = True
        
        if modificado:
            # Salvar arquivo modificado
            with open(caminho_arquivo, 'w', encoding='utf-8') as f:
                f.write(conteudo)
            
            print(f'✅ {os.path.basename(caminho_arquivo)} - Duplicatas removidas')
            return True
        else:
            print(f'⚪ {os.path.basename(caminho_arquivo)} - Sem duplicatas')
            return False
        
    except Exception as e:
        print(f'❌ {os.path.basename(caminho_arquivo)} - Erro: {str(e)}')
        return False

# Executar para todos os arquivos
print('=' * 50)
print('Limpando duplicatas de temas...')
print('=' * 50)

sucesso = 0
sem_mudanca = 0

for arquivo in arquivos:
    caminho = os.path.join(pasta_frontend, arquivo)
    
    if not os.path.exists(caminho):
        print(f'⚠️  {arquivo} - Arquivo não encontrado')
        continue
    
    if limpar_duplicatas(caminho):
        sucesso += 1
    else:
        sem_mudanca += 1

print('=' * 50)
print(f'✅ {sucesso} arquivos corrigidos')
print(f'⚪ {sem_mudanca} arquivos sem alterações')
print('=' * 50)
print('\nAgora você pode DELETAR o arquivo tema-escuro.css')
