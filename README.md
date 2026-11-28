# Controle de Malotes

Aplicação web/PWA em PHP, HTML, CSS e JavaScript para registrar o recebimento de malotes, validar o ID da ótica, capturar fotos e consultar o histórico.

## Componentes

- Interface responsiva e instalável como PWA.
- Consulta do nome da ótica via Firebird.
- Registro e consulta de recebimentos em Microsoft Access.
- Registro de tentativas com resultado de sucesso ou falha.

## Configuração local

1. Use um ambiente PHP com `pdo_odbc` e drivers ODBC compatíveis com seus bancos.
2. Copie `config.example.php` para `includes/config.php` e preencha caminhos e credenciais apenas no ambiente local.
3. Configure o banco Access e as pastas `fotos` e `logs` com permissão de escrita para o processo PHP.
4. Configure seu servidor para executar PHP e ajuste `manifest.json` se a aplicação não estiver na raiz do domínio.

O banco Access, fotos, logs e configurações locais **não fazem parte deste repositório**. Este código-fonte não é uma demonstração hospedada: o backend depende de PHP, ODBC, Access e Firebird.
