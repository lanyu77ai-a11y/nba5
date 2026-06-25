<?php
define('STATICS_DOMAIN', 'http://10.21.111.83:8800/statics/');

return array(
    //登录渠道相关参数配置
    'PLATFORM_PARAM_CONF'=>array(
        //大事体育
        'DSTY' =>array(
            'game'=>'ttnba_cm',
            'pwdkey'=>'4h3e4hz6',
            'gamekey'=>'TYCM3135NE9617FM85Z31',
            'clientkey'=>'DK9S9SDZHZMKFPMM',
        ),
    ),
    //发布版本 1=开发 10=测试 15=正式
    'PUBLISH_VERSION' => 1,
    'TOKEN_EXPIRE' => 86400 * 7,
    'DAEMON' => array(
        'services' => array(
            'sync_mysql'  => 2,
            'queue_log' => 4,
            'queue_tracer' => 4,
            'queue_timer' => 1,
            'queue_statistic' => 6,
            'queue_reload' => 2,
            'queue_season' => 4,
            'queue_season_statistic' => 1,
            'queue_fight' => 4,
            'queue_flag' => 6,
            'queue_player' => 1,
            'queue_socket' => 1,
            'queue_boss' => 1, //支持多个队列进行匹配
            'queue_fantasy' => 1, //范特西
            'queue_subscription' => 1, //订阅玩家推送
            'sync_cross_mysql' => 1,    //只有IS_CROSS_SERVER=true(只有1个大区存在)的区才能执行同步逻辑
            'queue_match_score' => 1, //更新比赛比分
            'queue_merge' => 1, //合服脚本
            'queue_simulate' => 1, //模拟对战
        ),
    ),

    //针对天众体育平台的签名key
    'APP_INFO' => array(
        'game_id' => 15,
        'private_key' =>'CzatRtRtSk77GXF5LbR3Re3bf7TwGrIp',     //平台请求游戏签名密钥
        'day_stat_key' => 'DfmwriRPH0Syapz3MUGSlPDXvjCE7p97',   //NBA虎扑1日统计密钥
        'api' => array(
            'domain' => 'http://10.21.111.83:8711', //平台api域名
            'private_key' => 'gMmn0Mr2oA3JBEkOU5NenfgYqUywkFGe',    //游戏请求平台签名密钥
        ),
        'gm' => array(
            'private_key' => 'GM9D59B1E1AAC9B90F421EEE4C7D89B062', //GM和游戏通信密钥
        ),
        'game_to_game_private_key' => 'GAMETOMAGE6AE56B3EAD2CEDE12E5616',//游戏请求游戏密钥
    ),
    //三方请求
    'THIRD_INFO' => array(
        'game_id' => 22,
        'hupu'  => array(
            'private_key' =>'HUPUD89D2719A18F94B11E10E2545FD6',     //虎扑请求游戏密钥（更换需通知虎扑）
        )
    ),
    //跨服服
    'CENTER_CONFIG' => array(
        'server_id' => 22001,
        'game_id' => 22,
        'app_key' => 'WXQtJYteAd82HjLV5bZqE35RtSfCX9',  //跨服访问游戏服密钥
        'url' => 'http://10.103.241.153:8092/',
        'private_key' => 'GAkkwpHTBnRtdNvwvjGSisBysQvJCDMV',    //游戏服访问跨服密钥
    ),

    //数据源
    'DATA_SOURCE' => array(
        "SCHEDULE" => "http://10.21.112.12:999/Api/schedule", // 赛程
        "MEMBER" => "http://10.21.112.12:999/Api/member",  // 球员
        "LIVE" => "http://10.21.112.12:999/Api/live",  // 赛况
        "MEMBER_RANK" => "http://10.21.112.12:999/Api/memberRank",  // 球员排名
        "ROTO" => "http://10.21.112.12:999/Api/roto",   // 球员roto信息
        "INJURY" => "http://10.21.112.12:999/Api/injury",   // 球员伤病
    ),

    // 道具图片配置
    'ITEM' => array(
        'IMG_URL' => STATICS_DOMAIN . 'upload/img/item/',
    ),
    // 邮件、公告配置在超文本里的图片
    "HYPER" => array(
        "IMG_URL" => STATICS_DOMAIN . "upload/img/hyper/",
    ),
    // 球员头像图片
    "HEAD" => array(
        "IMG_URL" => STATICS_DOMAIN . "upload/img/head/",
    ),
    "LIN_KING" => array(
        'game_id' => 'mzlyx',
        'subscription_url' => 'https://payh5crown.chiji-h5.com/index.php/index/applet/subscription_send',
    ),
);