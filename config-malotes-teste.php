<?php
// C:\inetpub\wwwroot\crm\includes\config-malotes.php
// Credenciais do sistema de malotes. Não conter lógica, apenas dados.

return [
    'access' => [
        'arquivo' => 'C:\\inetpub\\wwwroot\\malotesteste\\database\\RecebimentoMaloteTeste.mdb',
        // Tenta na ordem: o primeiro é o driver de 64 bits (se instalado), o segundo é o de 32 bits.
        'drivers' => [
            'Microsoft Access Driver (*.mdb, *.accdb)',
            'Microsoft Access Driver (*.mdb)',
        ],
    ],
    'firebird' => [
        'driver'  => 'Firebird/InterBase(r) driver',
        'dbname'  => 'CAMINHO_DO_BANCO',
        'usuario' => 'SEU_USUARIO',
        'senha'   => 'SUA_SENHA',
    ],
];