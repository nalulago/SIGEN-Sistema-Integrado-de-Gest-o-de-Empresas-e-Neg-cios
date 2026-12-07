<?php

return [
    // Dados da conexão com o banco de dados.
    'db' => [
        'host'    => '127.0.0.1',
        'porta'   => 3306,
        'nome'    => 'sigen',
        'usuario' => 'root',
        'senha'   => '',          // no XAMPP padrão, o root não tem senha
        'charset' => 'utf8mb4',
    ],

    // Configurações das fotos dos produtos.
    'upload' => [
        'imagem_max_bytes' => 2097152,   // 2 MB
        'imagem_max_lado'  => 5000,      // largura e altura máximas em pixels
    ],

    'app' => [
        'fuso'  => 'America/Sao_Paulo',
        'debug' => false,         // true exibe os erros durante o desenvolvimento
    ],
];