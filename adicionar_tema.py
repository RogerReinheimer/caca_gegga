import os
import re

# Diretório onde estão os arquivos HTML
pasta_frontend = 'frontend'

# Linhas para adicionar
linhas_tema = '''    <link rel="stylesheet" href="temas.css">
    <script src="tema.js"></script>
'''

# Lista de arquivos HTML
arquivos = [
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

def adicionar_tema_html(caminho_arquivo):
    try:
        with open(caminho_arquivo, 'r', encoding='utf-8') as f:
            conteudo = f.read()
        
        # Verificar se já foi adicionado
        if 'temas.css' in conteudo:
            print(f'⚠️  {os.path.basename(caminho_arquivo)} - Já possui o tema')
            return False
        
        # Encontrar onde está o Font Awesome
        padrao_fontawesome = r'(<link rel="stylesheet" href="https://cdnjs\.cloudflare\.com/ajax/libs/font-awesome/[^"]+">)'
        
        if re.search(padrao_fontawesome, conteudo):
            # Adicionar depois do Font Awesome
            novo_conteudo = re.sub(
                padrao_fontawesome,
                r'\1\n' + linhas_tema,
                conteudo
            )
        else:
            # Se não encontrar Font Awesome, adicionar antes do <style>
            padrao_style = r'(\s*<style>)'
            if re.search(padrao_style, conteudo):
                novo_conteudo = re.sub(
                    padrao_style,
                    '\n' + linhas_tema + r'\1',
                    conteudo
                )
            else:
                print(f'❌ {os.path.basename(caminho_arquivo)} - Não encontrou local para inserir')
                return False
        
        # Salvar arquivo modificado
        with open(caminho_arquivo, 'w', encoding='utf-8') as f:
            f.write(novo_conteudo)
        
        print(f'✅ {os.path.basename(caminho_arquivo)} - Tema adicionado com sucesso')
        return True
        
    except Exception as e:
        print(f'❌ {os.path.basename(caminho_arquivo)} - Erro: {str(e)}')
        return False

# Executar para todos os arquivos
print('=' * 50)
print('Adicionando tema em todos os arquivos HTML...')
print('=' * 50)

sucesso = 0
falhas = 0

for arquivo in arquivos:
    caminho = os.path.join(pasta_frontend, arquivo)
    
    if not os.path.exists(caminho):
        print(f'⚠️  {arquivo} - Arquivo não encontrado')
        falhas += 1
        continue
    
    if adicionar_tema_html(caminho):
        sucesso += 1
    else:
        falhas += 1

print('=' * 50)
print(f'✅ Concluído! {sucesso} arquivos atualizados')
if falhas > 0:
    print(f'⚠️  {falhas} arquivos não foram modificados')
print('=' * 50)
