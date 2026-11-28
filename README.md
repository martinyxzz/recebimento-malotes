# Controle de Malotes

Aplicação web responsiva e instalável como PWA para registrar o recebimento de malotes, validar o ID da ótica, capturar fotos e consultar o histórico. Os registros são armazenados em Microsoft Access, e o nome da ótica é consultado no Firebird.

## Recursos

- Cadastro de recebimentos com validação do ID da ótica e busca automática do nome.
- Captura ou seleção de foto do malote pelo celular ou computador, com pré-visualização.
- Armazenamento da foto com nome baseado no ID da ótica e na data.
- Consulta do histórico por período, ID ou nome da ótica, com acesso à foto.
- Registro de tentativas de cadastro com resultado de sucesso ou falha e limpeza automática de logs antigos.
- Interface responsiva e configuração de instalação como PWA.

## Tecnologias

- PHP, HTML5, CSS3 e JavaScript sem framework.
- PDO ODBC (`pdo_odbc`) para conexão com os bancos.
- Microsoft Access (`RecebimentoMalote.mdb`) para os registros.
- Firebird para consulta do cadastro e do nome das óticas.
- Web App Manifest para instalação da aplicação no celular.

## Estrutura do projeto

```text
.
├── config-malotes-teste.php  # Exemplo de configuração; não publicar credenciais reais
└── malotes/                  # Raiz da aplicação web
    ├── index.html
    ├── cadastro-malote.html
    ├── consulta-malotes.php
    ├── buscar-otica.php
    ├── registrar-malote.php
    ├── css/
    │   └── style.css
    ├── js/
    │   └── cadastro-malote.js
    ├── includes/
    │   ├── conexao.php
    │   └── log.php
    ├── database/
    │   └── RecebimentoMalote.mdb
    ├── fotos/                # Criar e conceder permissão de escrita ao PHP
    ├── logs/                 # Criada automaticamente para os registros de log
    ├── manifest.json
    └── web.config
```

## Configuração local

1. Use um ambiente Windows com IIS e PHP 7.4 ou superior, habilite a extensão `pdo_odbc` e instale os drivers ODBC compatíveis com a arquitetura do PHP e com os bancos Access e Firebird.
2. Crie o arquivo de configuração em `C:\PASTA_DO_SEU_SERVIDOR_WEB\crm\includes\config-malotes.php`, local definido em `includes/conexao.php`. Use `config-malotes-teste.php` como referência e ajuste os caminhos e os dados de conexão para o seu ambiente:

   ```php
   <?php
   return [
       'access' => [
           'arquivo' => 'C:\\caminho\\para\\RecebimentoMalote.mdb',
           'drivers' => [
               'Microsoft Access Driver (*.mdb, *.accdb)',
               'Microsoft Access Driver (*.mdb)',
           ],

	//CRIE SEU BANCO NO FIREBIRD CONFORME OS NOMES DAS RESPECTIVAS TABELAS PRESENTES EM consulta-malotes.php

       ],
       'firebird' => [
           'driver'  => 'Firebird/InterBase(r) driver',
           'dbname'  => 'CAMINHO_DO_BANCO',
           'usuario' => 'SEU_USUARIO',
           'senha'   => 'SUA_SENHA',
       ],
   ];
   ```

3. Confira se o banco Access contém a tabela `Malotes` com os campos `ID`, `IdOtica`, `NomeOtica`, `DataHoraRecebimento` e `FotoMalote`. Ajuste `access.arquivo` para apontar ao banco correto.
4. Crie a pasta `fotos` na raiz da aplicação e conceda ao usuário do processo PHP/IIS permissão para gravar nela. Conceda também permissão de escrita em `logs`; essa pasta é criada automaticamente quando necessário.
5. Configure o IIS para executar PHP e garanta que o servidor possa acessar o banco Firebird e o arquivo Access. O Firebird é consultado para validar a ótica; os dados de cadastro são usados em modo somente leitura.
6. Publique a aplicação em HTTPS e, se ela não estiver na raiz `/malotes/`, ajuste `start_url` e `scope` em `manifest.json`. A logo configurada no manifesto e nas páginas deve estar disponível em `/imagens/SUA_IMAGEM.png`.

> **Segurança:** não publique credenciais, arquivos de configuração reais, bancos com dados de produção, fotos ou logs no GitHub. O arquivo `config-malotes-teste.php` contém valores de exemplo que devem ser revisados; armazene as credenciais reais fora da pasta pública e do repositório. Como os dados e as fotos podem ser confidenciais, restrinja o acesso à aplicação e às pastas de dados.

## Executar localmente

Configure o IIS com suporte a PHP, ajuste o arquivo de configuração e as permissões das pastas e acesse a aplicação pelo servidor web. A busca da ótica, o registro e a consulta dependem do acesso ao Firebird e ao banco Access configurados.
