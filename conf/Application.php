<?php
//time:2023-08-03 17:54
//没有使用ini文件配置方式(php8.1版本后，会无限打开ini文件，导致服务器too many open files)
return [
    'application' => [
        'library' => BUSINESS_PATH,
        'dispatcher' => [
            'catchException' => true,
        ],
        'name_separator' => '_',
    ]
];