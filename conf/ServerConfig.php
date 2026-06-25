<?php
return array(
    //redis的配置文件
    'REDIS' => array(
        //主数据库(只写)
        'MASTER' => array(
            'host' => '10.21.111.83',
            'port' => 63791,
            'database' => 5,//表示使用第一个database
        ),
        //从数据库(只读)
        'SLAVES' => array(
            array(
                'host' => '10.21.111.83',
                'port' => 63791,
                'database' => 5,//表示使用第一个database
            ),
        ),
        //长久保留数据(不能被清除)
        'SOLID' => array(
            //主数据库(只写)
            'MASTER' => array(
                'host' => '10.21.111.83',
                'port' => 63791,
                'database' => 6,//表示使用第一个database
            ),
            //从数据库(只读)
            'SLAVES' => array(
                array(
                    'host' => '10.21.111.83',
                    'port' => 63791,
                    'database' => 6,//表示使用第一个database
                ),
            ),
        ),
        //队列数据库(写+读)
        'QUEUE' => array(
            'host' => '10.21.111.83',
            'port' => 63791,
            'database' => 5,//表示使用第一个database
        ),
        'QUEUE_NODES' => array(
            array(
                'host' => '10.21.111.83',
                'port' => 63791,
                'database' => 5,//表示使用第一个database
            ),
            array(
                'host' => '10.21.111.83',
                'port' => 63791,
                'database' => 5,//表示使用第一个database
            ),
        ),
        //临时数据库
        'TMP' => array(
            'host' => '10.21.111.83',
            'port' => 63791,
            'database' => 5,//表示使用第一个database
        ),
        //跨服数据
        'CROSS' => array(
            //一定要带上此配置，标记是跨服，程序会根据此配置做MYSQL同步逻辑
            'IS_CROSS' => true,
            //主数据库(只写)
            'MASTER' => array(
                'host' => '10.21.111.83',
                'port' => 63792,
                'database' => 10,//表示使用第一个database
            ),
            //从数据库(只读)
            'SLAVES' => array(
                array(
                    'host' => '10.21.111.83',
                    'port' => 63792,
                    'database' => 10,//表示使用第一个database
                ),
            ),
            //队列数据库(写+读)
            'QUEUE' => array(
                'host' => '10.21.111.83',
                'port' => 63792,
                'database' => 10,//表示使用第一个database
            ),
        ),
    ),
    //mysql配置
    'MYSQL' => array(
        'DEFAULT' => array(
            'id' => 0,
            'type' => 'mysql',
            'host' => '10.21.111.13',
            'dbname' => '5nba_game',
            'user' => 'admin',
            'password' => '123456',
            'dsn'      =>  '',
            'port' => 3306,
            'charset'  =>  'utf8mb4',
        ),
        'STATIC' => array(
            'id' => 1,
            'type' => 'mysql',
            'host' => '10.21.111.13',
            'dbname' => '5nba_static',
            'user' => 'admin',
            'password' => '123456',
            'dsn'      =>  '',
            'port' => 3306,
            'charset'  =>  'utf8mb4',
        ),
        'LOG' => array(
            'id' => 2,
            'type' => 'mysql',
            'host' => '10.21.111.13',
            'dbname' => '5nba_log',
            'user' => 'admin',
            'password' => '123456',
            'dsn'      =>  '',
            'port' => 3306,
            'charset'  =>  'utf8mb4',
        ),
        'CROSS' => array(
            'id' => 3,
            'type' => 'mysql',
            'host' => '10.21.111.13',
            'dbname' => '5nba_cross',
            'user' => 'admin',
            'password' => '123456',
            'dsn'      =>  '',
            'port' => 3306,
            'charset'  =>  'utf8mb4',
        ),
        'STATIC_CROSS' => array(
            'id' => 3,
            'type' => 'mysql',
            'host' => '10.21.111.13',
            'dbname' => '5nba_cross_static',
            'user' => 'admin',
            'password' => '123456',
            'dsn'      =>  '',
            'port' => 3306,
            'charset'  =>  'utf8mb4',
        ),
    ),
    //静态数据redis配置
    'STATIC_REDIS' => array(
        //redis过期时间
        'expire' => 86400 * 30,
        //主数据库(只写)
        'MASTER' => array(
            'host'       => '10.21.111.83',
            'port'       => 63791,
            'database'   => 4,//表示使用第一个database
        ),
        //从数据库(只读)
        'SLAVES' => array(
            array(
                'host'       => '10.21.111.83',
                'port'       => 63791,
                'database'   => 4,//表示使用第一个database

            ),
            array(
                'host'       => '10.21.111.83',
                'port'       => 63791,
                'database'   => 4,//表示使用第一个database
            ),
        ),
    ),

    //针对天众体育平台的签名key
    'APP_INFO' => array(
        'server_id' => '22001',
        'server_name' => 'NBA5',
    ),
    'DEBUG_LOG' => '/tmp/nba5_debug.log', //调试使用,线上无需配置
    'PHP_EXEC' => '/usr/local/php/bin/php',
    'PHP_CLI' => '/opt/htdocs/nba5game/webroot/cli/index.php',
    'DAEMON' => array(
        'services' => array(
            'queue_statistic' => 1,
        ),
    ),
    'WS' => array(
        'url' => 'ws://10.21.111.83:9704',  //websocket服务器地址
        'private_key' => '9D5ZOLFNIF0YR1R91TI04T7O8ESCRQCB',   //websocket玩家登录验证私钥(和golang的gateway.private_key保持一致)
    ),
    'API_URL' => 'http://10.21.111.83:9703/api', //api服务器地址(内部http服务)
    'RPC_HOST' => '10.21.111.83:9705',           //RPC配置(战斗服务器+端口)
    'SYNC_DB_DEBUG' => true,
    'IS_CROSS_SERVER' => true,		      //跨服主逻辑服务器(有些操作只能在1个服执行)
    'DSTY_UCENTER' => 'http://10.21.111.11:522',
);
