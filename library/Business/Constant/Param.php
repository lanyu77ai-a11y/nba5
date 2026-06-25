<?php

/**
 * 参数配置
 */
class Constant_Param
{
    /***********************************************系统常量************************************************************/
    // 资源类型
    const RESOURCE_TYPE_CASH               = -2; //英雄币, 只能充值获得,GM也不能发(不要用0，策划数据配错可能也是0，负数从表里就没办法配)
    const RESOURCE_TYPE_FEE                = -1; //内部货币(不要用0，策划数据配错可能也是0，-1从表里就没办法配)
    const RESOURCE_TYPE_GLAMOUR            = 1;  // vip经验(不叫魅力值了)
    const RESOURCE_TYPE_DIAMOND            = 2;  // 钻石
    const RESOURCE_TYPE_GOLD               = 3;  // 金币
    const RESOURCE_TYPE_SCOUT              = 4;  // 球探币
    const RESOURCE_TYPE_STAR               = 5;  // 升星券
    const RESOURCE_TYPE_UPGRADE            = 6;  // 升级券
    const RESOURCE_TYPE_POTENTIAL          = 7;  // 潜力币
    const RESOURCE_TYPE_POINT              = 8;  // 点券
    const RESOURCE_TYPE_WORK               = 9;  // 职业币
    const RESOURCE_TYPE_ADMISSION          = 10; // 门票（星币）
    const RESOURCE_TYPE_FLOWER             = 11; // 红花数量(送礼物获得)
    const RESOURCE_TYPE_FANTASY            = 12; // 范特西币
    const RESOURCE_TYPE_EXP                = 15; //升级经验
    const RESOURCE_TYPE_BREAK              = 16; //突破币
    const RESOURCE_TYPE_AGREEMENT          = 17; //合同
    const RESOURCE_TYPE_CHALLENGE          = 18; //挑战币
    const RESOURCE_TYPE_TOWER_TICKET       = 19; //巅峰币
    const RESOURCE_TYPE_BOSS_TICKET        = 20; //boss挑战券
    const RESOURCE_TYPE_HONOR              = 21; //荣誉币
    const RESOURCE_TYPE_BOSS_GOLD          = 22;//世界boss传奇金币(boss商店消耗)
    const RESOURCE_TYPE_BOSS_PERSONAL_GOLD = 23;//个人boss传奇金币
    const RESOURCE_TYPE_WHEEL_TICKET       = 24;//转盘券
    const RESOURCE_TYPE_FACTOR_TICKET      = 25;//天赋币
    const RESOURCE_TYPE_SOCIETY_CONTRIBUTE = 26;//联盟贡献度
    const RESOURCE_TYPE_INDULGENCE         = 27;//特惠币
    const RESOURCE_TYPE_TREASURE_TICKET    = 31;//寻宝券(九宫格)
    const RESOURCE_TYPE_MONOPOLY_TICKET    = 32;//行动券(强手棋活动)
    const RESOURCE_TYPE_REBAR              = 33;//钢筋(球馆)
    CONST RESOURCE_TYPE_DRAWING            = 34;//图纸(球馆)
    const RESOURCE_TYPE_CEMENT             = 35;//矿才(球馆)
    const RESOURCE_TYPE_ACTIVITY_BOSS_TICKET = 36;//军团挑战券(挑战活动boss所需消耗的资源)
    const RESOURCE_TYPE_ACTIVITY_BOSS_GOLD   = 37;//传奇明星币(挑战活动boss获得的资源，可以通过活动商店兑换其他资源或者道具)
    const RESOURCE_TYPE_ACTIVITY_GACHEPON    = 38;//扭蛋币
    const RESOURCE_TYPE_NATION_TICKET        = 39;//全国大赛兑换券
    const RESOURCE_TYPE_STAGE_TRAIN_ENERGY   = 40;//征程训练赛精力
    const RESOURCE_TYPE_AREA_TICKET   = 41;//全国大赛赛区币
    const RESOURCE_TYPE_STAGE_TRAIN_CAPITAL   = 42;//征程资金
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK1   = 43;//PG/SG进阶手册+1
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK2   = 44;//PG/SG进阶手册+2
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK3   = 45;//PG/SG进阶手册+3
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK4   = 46;//SF/PF进阶手册+1
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK5   = 47;//SF/PF进阶手册+2
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK6   = 48;//SF/PF进阶手册+3
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK7   = 49;//C/PF进阶手册+1
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK8   = 50;//C/PF进阶手册+2
    const RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK9   = 51;//C/PF进阶手册+3
    const RESOURCE_TYPE_CHEQUER_TICKET   = 52;//球员集结活动集结券
    const RESOURCE_TYPE_WHEEL_SKILL_TICKET   = 53;//技能转盘券
    const RESOURCE_TYPE_WHEEL_STADIUM_TICKET   = 54;//球馆转盘券
    const RESOURCE_TYPE_FORGE_TICKET   = 55;//打造券
    const RESOURCE_TYPE_UNION_TRAIN_TICKET   = 56;//联合特训券
    const RESOURCE_TYPE_STAR_PUZZLE_TICKET   = 57;//球星拼图
    const RESOURCE_TYPE_COURT_CHEQUER_TICKET   = 58;//球场集结券
    const RESOURCE_TYPE_COACH_FURTHER_TICKET   = 59;//进修币
    const RESOURCE_TYPE_MERRY_TICKET           = 60;//狂欢券
    const RESOURCE_TYPE_LITH                   = 61;//水泥
    const RESOURCE_TYPE_WOOD                   = 62;//木材
    const RESOURCE_TYPE_SOCIETY_KEY            = 63;//联盟钥匙
    const RESOURCE_TYPE_SOCIETY_TICKET         = 65;//联盟币
    const RESOURCE_TYPE_PUMPING_TICKET         = 66;//欧气券
    const RESOURCE_TYPE_COACH_CHEQUER_TICKET   = 67;//教练集结活动集结券
    const RESOURCE_TYPE_POWER                  = 68;//赛季闯关体力
    const RESOURCE_TYPE_FAMOUS_TICKET          = 71;//名人堂-巨星券
    const RESOURCE_TYPE_SUPER_FAMOUS_TICKET    = 72;//名人堂-名宿券
    const RESOURCE_MEMBER_TRIAL_TICKET         = 73;//球星币
    const RESOURCE_TRAIN_TICKET                = 74;//训练币
    const RESOURCE_FLOP_TICKET                 = 76;//翻牌券
    const RESOURCE_STORE_GOLD                  = 78;//底蕴金币
    const RESOURCE_STORE_SILVER                = 79;//底蕴银币
    const RESOURCE_THREE_POINT_TICKET          = 85;//三分大赛资源
    const RESOURCE_SHOOT_TICKET                = 86;//扣篮大赛资源
    const RESOURCE_TRAINING_TICKET             = 87;//专精币
    const RESOURCE_CAREER_TICKET               = 88;//生涯券
    const RESOURCE_BATTLE_RECOVER_TICKET       = 89;//血战体力恢复券
    const RESOURCE_BATTLE_RESET_TICKET         = 90;//血战重置券
    const RESOURCE_BATTLE_TICKET               = 91;//血战币
    const RESOURCE_TYPE_COACH_FAMOUS_TICKET          = 92;//教练名人堂-巨星券
    const RESOURCE_TYPE_COACH_SUPER_FAMOUS_TICKET    = 93;//教练名人堂-名宿券

    const RESOURCE_TYPE_COACH_BADGE_TICKET = 95;//徽章结晶
    const RESOURCE_TYPE_HONOR_CHEQUER_TICKET = 96;//荣耀集结券

    const RESOURCE_TYPE_CARD_TICKET = 97;//球星点券
    
    
    const FIGHT_MATCH_LIVE_SPACE           = 2;//比赛直播事件间隔(秒)
    const ACTIVITY_LEAD_TIME               = 3600*2; //活动提前加载时间(秒)

    /*********************************************HASHIDS**************************************************************/
    const HASHIDS_PLAYER_KEY        = '553e1ff67';                                  //用户id加密key
    const HASHIDS_PLAYER_LEN        = 6;                                            //用户id加密后的长度
    const HASHIDS_PLAYER_ALPHABET   = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';         //用户id加密使用的字母数字

    /*********************************************道具类型**************************************************************/
    const ITEM_TYPE_TREASURE             = 5;//宝箱(手动开)
    const ITEM_TYPE_TREASURE_AUTO        = 6;//宝箱(自动开)
    const ITEM_TYPE_CARD_SHOP            = 10; //卡包道具类型
    const ITEM_TYPE_CARD                 = 11;//卡牌道具类型
    const ITEM_TYPE_CARD_SKIN            = 13;//皮肤道具类型
    const ITEM_TYPE_CARD_SKILL           = 14;//卡牌技能
    const ITEM_TYPE_LIMIT_TREASURE       = 16;// 限量宝箱
    const ITEM_TYPE_GIFT                 = 17;// 礼物
    const ITEM_TYPE_COACH_CARD           = 18;// 教练卡道具类型
    const ITEM_TYPE_EXCHANGE             = 21;// 货币道具
    const ITEM_TYPE_TACTICS_EXP          = 22;// 战术经验道具
    const ITEM_TYPE_HEAD_FRAME           = 23;// 头像框道具
    const ITEM_TYPE_LEVEL_EXP            = 25;// 球员卡牌等级经验道具
    const ITEM_TYPE_TITLE                = 26;//称号道具类型
    const ITEM_TYPE_BOSS_PERSONAL_ENERGY = 27;//个人boss精力值道具类型
    const ITEM_TYPE_STAGE_ON_HOOK        = 28;//征程挂机奖励
    const ITEM_TYPE_TEAM_SKIN            = 29;//球队皮肤
    const ITEM_TYPE_STADIUM              = 30;//球馆建设资源道具
    const ITEM_TYPE_STADIUM_FLOOR        = 31;//球馆地板道具
    const ITEM_TYPE_COLLECT_FONT         = 33;//集字功能道具
    const ITEM_TYPE_FANTASY_KING         = 34;//范特西之王
    const ITEM_TYPE_STADIUM_BASE         = 35;//球馆球迷基数增量
    const ITEM_TYPE_STADIUM_PRICE        = 36;//球馆票价增量
    const ITEM_TYPE_STADIUM_AD_PRICE     = 37;//球馆广告费用增量
    const ITEM_TYPE_STADIUM_TV_PRICE     = 38;//球馆转播费用增量
    const ITEM_TYPE_SOCIETY_BOSS_BUFF    = 39;//公会BOSS挑战buff
    const ITEM_TYPE_COACH_CARD_SHOP      = 40; //教练卡包道具类型
    const ITEM_TYPE_COACH_LEVEL_EXP      = 41;// 教练卡牌等级经验道具
    const ITEM_TYPE_STADIUM_BUFF         = 42;//球馆buff
    const ITEM_TYPE_COACH_BOSS_PERSONAL_ENERGY = 43;//教练个人boss精力值道具类型

    const ITEM_TYPE_CARD_TRAIN_SPEED = 48;//球员专精训练加速道具

    const ITEM_TYPE_COACH_BADGE           = 59;// 教练徽章道具类型
    const ITEM_TYPE_COACH_BADGE_SHOP      = 60; //教练徽章卡包道具类型
    const ITEM_TYPE_BADGE_EXP = 62;//教练徽章经验道具
    const ITEM_TYPE_CARD_TRAING           = 63;//卡牌特训道具
    


    const ITEM_TYPE_PACKAGE              = 90;// 道具自选类型

    /*********************************************道具子类型**************************************************************/
    const ITEM_SUB_TYPE_GUESS_CARD_TICKET           = 2101;//招募券
    const ITEM_SUB_TYPE_MONOPOLY_TICKET           = 2104;//强手券
    const ITEM_SUB_TYPE_TEAM_DEFENSE_START_TICKET = 2106;//主力提升券
    const ITEM_SUB_TYPE_TEAM_DEFENSE_BENCH_TICKET = 2107;//替补提升券
    const ITEM_SUB_TYPE_TEAM_DEFENSE              = 7005;//活动宝箱
    const ITEM_SUB_TYPE_STAGE_TRAIN_BOX           = 7006;//征程训练包
    const ITEM_SUB_TYPE_RANDOM_CARD               = 7007;//随机卡牌/徽章
    const ITEM_SUBTYPE_BATCH_RESOURCE             = 2100;//活动资源
    const ITEM_SUBTYPE_GACHAPON_SCORE             = 2120;//扭蛋积分
    const ITEM_SUBTYPE_BLINDBOX                   = 2023;//盲盒券
    const ITEM_SUB_TYPE_NEW_YEAR_TICKET           = 2124;//新春币
    const ITEM_SUB_TYPE_INVEST_TICKET             = 2126;//风险投资计划书
    const ITEM_SUBTYPE_DOLL                       = 2129;//抓抓乐券
    const ITEM_SUBTYPE_EGG                        = 2130;//碎碎乐券
    const ITEM_SUBTYPE_DOLL_SCORE                 = 2131;//娃娃机积分
    const ITEM_SUBTYPE_WHEEL_TICKET               = 2136;//转盘道具券
    const ITEM_SUBTYPE_AREAN_POPULAR_TICKET       = 2150;//混服竞技场热门挑战币
    const ITEM_SUBTYPE_UNIFORM_TICKET             = 2168;//球衣招募券
    const ITEM_SUBTYPE_STAGE_POWER                = 2180;//征程体力恢复
    const ITEM_SUBTYPE_SIMULATE_TICKET            = 2211;//模拟战挑战券


    const ITEM_SUB_TYPE_SKILL_PACKAGE             = 8001;//技能自选包
    const ITEM_SUB_TYPE_RESOURCE_PACKAGE          = 8002;//资源自选包
    const ITEM_SUB_TYPE_COACH_CARD_PACKAGE        = 8003;//教练卡自选包
    const ITEM_SUB_TYPE_COACH_BADGE_PACKAGE        = 8004;//教练徽章自选包

    const ITEM_SUB_TYPE_SOCIETY_BOSS_BUFF          = 3901;//公会BOSS挑战buff-战力buff
    const ITEM_SUB_TYPE_SOCIETY_BOSS_BASIC_SCORE   = 3902;//公会BOSS挑战buff-人气值增加固定值
    const ITEM_SUB_TYPE_SOCIETY_BOSS_PERCENT_SCORE = 3903;//公会BOSS挑战buff-人气值增加百分比
    const ITEM_SUB_TYPE_SOCIETY_BOSS_ALLY          = 3904;//公会BOSS挑战buff-镜像盟友出战
    const ITEM_SUB_TYPE_LADDER_CHALLENGE_TICKET    = 1561;//天梯挑战券
    const ITEM_SUB_TYPE_LADDER_SCORE_TICKET        = 1562;//天梯积分

    /*********************************************道具id**************************************************************/
    const ITEM_ID_RECOMMEND_TEAM    = 1;//阵容推荐道具id
    const ITEM_ID_STAKE_EXTRA       = 2;//额外下注消耗道具ID
    const ITEM_ID_COACH_PLATINUM_TICKET = 89;//教练铂金券
    const ITEM_TYPE_WISH_TICKET = 91;//许愿券
    const ITEM_ID_ELITE_TICKET      = 97;//精英招募券
    const ITEM_ID_ACE_TICKET        = 98;//王牌招募券
    const ITEM_ID_SUPER_STAR_TICKET = 99;//巨星招募券,铂金招募券
    const ITEM_TYPE_STAR_TICKET = 104;//星芒券
    const ITEM_ID_FANTASY_TICKET    = 119;//范特西门票
    const ITEM_ID_TRAIN_ACCELERATE  = 200;//训练加速道具

    /*********************************************奖励类型************************************************************/
    //100以下是资源奖励，100=道具 101=卡牌 102=碎片 (卡包只能使用道具，要配置免费次数和最大次数，过期时间等)
    const AWARD_TYPE_ITEM          = 100; //道具
    const AWARD_TYPE_CARD          = 101; //球员卡牌
    const AWARD_TYPE_COACH_CARD    = 103; //教练卡牌
    const AWARD_TYPE_UNIFORM_PIECE    = 107; //球衣碎片
    const AWARD_TYPE_COACH_BADGE          = 108; //徽章卡牌
    const AWARD_TYPE_COACH_BADGE_PIECE         = 109; //徽章碎片


    /*********************************************参数常量id************************************************************/
    const SOLID_PARAMETER_WHITE_LIST              = 9;   //白名单列表
    const SOLID_PARAMETER_NOTICE_STOP             = 10;  // 停服公告id
    const SOLID_PARAMETER_SKIN                    = 13;  // 皮肤
    const SOLID_PARAMETER_DAY_BUFF                = 14;  // 每日buff
    const SOLID_PARAMETER_SEASON                  = 15;  // 赛季配置
    const SOLID_PARAMETER_DAY_BUFF_WEIGHT         = 16;  // 每日buff权重
    const SOLID_PARAMETER_NEW_HAND                = 17;  // 新手7日类型
    const SOLID_PARAMETER_SEASON_ALLSTAR          = 18;  // 赛季全明星
    const SOLID_PARAMETER_NEW_SERVER_DATE         = 19;  // 新服日期
    const SOLID_PARAMETER_LOGOFF                  = 20;  // 注销账号配置
    const SOLID_PARAMETER_DEFAULT_FRAME           = 401;  // 默认头像框
    const SOLID_PARAMETER_STAGE                   = 408; // 关卡配置
    const SOLID_PARAMETER_STAGE_TRAIN             = 409; // 关卡训练配置
    const SOLID_PARAMETER_CARD_LIMIT_CONFIG       = 606; // 玩家默认最大拥有卡牌数
    const SOLID_PARAMETER_STADIUM_REV_BUILDING    = 607; //球馆加速建设扣资源系数
    const SOLID_PARAMETER_RESET_CARD_POINTS       = 608; //卡牌点数重置消耗资源
    const SOLID_PARAMETER_PVE_MATCH_PARAM         = 609; // 积分赛配置
    const SOLID_PARAMETER_BOSS_PARAM              = 610; //世界Boss配置
    const SOLID_PARAMETER_BOSS_PERSONAL_PARAM     = 611; //个人Boss配置
    const SOLID_PARAMETER_BOSS_SOCIETY_PARAM       = 612; //公会Boss配置
    const SOLID_PARAMETER_COACH_BOSS_PERSONAL_PARAM = 613; //教练个人Boss配置
    const SOLID_PARAMETER_CARD_LIMIT_ADD          = 620; //卡库扩容增量
    const SOLID_PARAMETER_SOCIETY                 = 621;//联盟参数配置
    const SOLID_PARAMETER_CHAT                    = 622;//聊天配置
    const SOLID_PARAMETER_CARD                    = 625; //卡牌配置
    const SOLID_PARAMETER_FRIEND_CONFIG           = 626; // 好友配置
    const SOLID_PARAMETER_ACTIVE_SYSTEM_CONFIG    = 627; // 活跃系统
    const SOLID_PARAMETER_FIRST_PURCHASE_ACTIVITY = 628;//首充赠送活动
    const SOLID_PARAMETER_STADIUM_BUY_RATE        = 630; //球馆商品购买率
    const SOLID_PARAMETER_TACTICS_RESET           = 631; //战术重置配置
    const SOLID_PARAMETER_BIND_MOBILE             = 632; //绑定手机号发放邮件
    const SOLID_PARAMETER_LEVEL_INTERHIT          = 633; //等级传承花费配置
    const SOLID_PARAMETER_TOWER                   = 634; //爬塔配置
    const SOLID_PARAMETER_DEFAULT_TACTICS         = 635; //初始阵容默认战术id
    const SOLID_PARAMETER_STAR_CAREER             = 641;// 球星生涯配置
    const SOLID_PARAMETER_BATTLE                  = 646;// 血战到底配置
    const SOLID_PARAMETER_SUPPER_SUPER_FAMOUS     = 660; //名宿殿堂配置
    const SOLID_PARAMETER_SKILL                   = 687; //技能配置
    const SOLID_PARAMETER_ACTIVITY_GIFT           = 688; //活动配置(每日&&每周&&每月礼包重置时间)
    const SOLID_PARAMETER_FIGHT_PROTECT           = 689; //战斗战力差保护机制
    const SOLID_PARAMETER_FIGHT_SCORE_PROTECT     = 690; //战斗分差保护机制
    const SOLID_PARAMETER_DUNK_NPC_CONF = 692;// 灌篮大赛NPC配置
    const SOLID_PARAMETER_ADVERTISING             = 695;// 广告
    const SOLID_PARAMETER_ONCE_REWARD             = 696;//小游戏一次性奖励(分享、订阅等)
    const SOLID_PARAMETER_SUBSCRIPTION            = 697;//订阅渠道
    const SOLID_PARAMETER_CHRISTMAS               = 710;// 圣诞节活动配置
    const SOLID_PARAMETER_CHANGE_NAME_COST_NUM    = 720;//更换昵称消耗资源
    const SOLID_PARAMETER_RED_PACKET              = 730; //发红包
    const SOLID_PARAMETER_TEAM_DEFENSE_CONFIG     = 739;  //球队保卫配置
    const SOLID_PARAMETER_BG_MUSIC                = 740;//背景音乐开关配置
    const SOLID_PARAMETER_DRAW_ANIMATION          = 741;//抽包动画开关配置
    const SOLID_PARAMETER_GAME_MUSIC              = 742;//背景音效开关配置
    const SOLID_PARAMETER_TRAINING = 743;// 卡牌球员特训
    const SOLID_PARAMETER_DIAMOND_RATIO           = 746;// 钻石对其他资源的兑换比例
    const SOLID_PARAMETER_DESIGNATION             = 747;// 称号6个位置配置
    const SOLID_PARAMETER_LIVE_MATCH              = 748;//比赛过程动画开关配置
    const SOLID_PARAMETER_ACTIVITY_MONOPOLY       = 752; //强手棋活动价格
    const SOLID_PARAMETER_VIP_CUSTOM_SERVICE      = 753; //VIP客服渠道奖励配置
    const SOLID_PARAMETER_ACTIVITY_BOSS_PARAM     = 754; //活动Boss配置
    const SOLID_PARAMETER_SEASON_NAME_PARAM       = 755; //赛季冠名比赛配置
    const SOLID_PARAMETER_SEAON_PERIOD            = 757; //赛季联盟数量配置
    const SOLID_PARAMETER_ALL_STAR                = 758; //全明星活动配置
    const SOLID_PARAMETER_BAG_SORT                = 760; //背包sort重写时间
    const SOLID_PARAMETER_ANNUAL_AWARDS           = 761; //年度颁奖典礼
    const SOLID_PARAMETER_SOCIETY_FORGE           = 762;//联盟打造参数配置
    const SOLID_PARAMETER_STAR_HUDDLE             = 763;//球星抱团参数配置
    const SOLID_PARAMETER_UNION_TRAIN             = 764;//联合特训参数配置
    const SOLID_PARAMETER_COACH_CARD_LIMIT_ADD    = 765; //教练卡库扩容增量
    const SOLID_PARAMETER_FAN_BUS                 = 766;//球迷巴士参数配置
    const SOLID_PARAMETER_SOCIETY_GVG             = 767;//公会战首次开启的批次号
    const SOLID_PARAMETER_CARD_SHOP_COST_DIAMOND  = 768;//招募卡牌钻石抵扣加活动积分道具列表
    const SOLID_PARAMETER_FOOTPRINT               = 769;//足迹配置
    const SOLID_PARAMETER_ARENA                   = 770;//竞技场配置
    const SOLID_PARAMETER_SOCIETY_RED_PACKET      = 771;//联盟红包配置
    const SOLID_PARAMETER_WISH_CARD_SHOP          = 772;//许愿卡包配置
    const SOLID_PARAMETER_CARD_LEASE              = 773;//卡牌租借配置
    const SOLID_PARAMETER_CARD_LEASE_MESSAGE       = 774;//卡牌租借邮件配置
    const SOLID_PARAMETER_SEASON_STAGE            = 775;//赛季闯关配置
    const SOLID_PARAMETER_SEASON_STAGE_SCORE      = 776;//赛季闯关战斗分数配置
    const SOLID_PARAMETER_DIANXIN_ORDER              = 782; //电信订单发奖励
    const SOLID_PARAMETER_PROFICIENT_TRAIN           = 785; //专精训练
    const SOLID_PARAMETER_COACH_FURTHER_RESET        = 793;// 教练进修全部重置配置
    const SOLID_PARAMETER_TEAM_TRAIN_SECRET          = 794;//球队密训
    const SOLID_PARAMETER_ACTIVITY_TEAM_TRAIN_SECRET = 799;//活动密训
    const SOLID_PARAMETER_BOSS_MOOD2                  = 800;//人气boss配置
    const SOLID_PARAMETER_CARD_SHOP_REWARD_RESET      = 805;//招募奖励重置配置
    const SOLID_PARAMETER_PINNACLES_SPORTS              = 810;//巅峰竞技场配置
    const SOLID_PARAMETER_COACH_SUPPER_SUPER_FAMOUS      = 811; //教练名宿殿堂配置
    const SOLID_PARAMETER_PASSPORT_COMMON               = 812; //功能通行证配置
    const SOLID_PARAMETER_CHANGE_ACCOUNT                = 813;//切账号渠道配置
    const SOLID_PARAMETER_LINKING_DOUYIN_SUBSCRIPTION   = 816;//零境抖音场景配置
    const SOLID_PARAMETER_LINKING_WX_GAME_GIFT_IDS      = 817; //零境微信游戏圈指定奖励id列表
    const SOLID_PARAMETER_LINKING_WX_MESSAGE            = 818;//零境微信游戏圈奖励邮件
    const SOLID_PARAMETER_FUND_OPEN_TIME            = 820;//基金/月卡，条件玩家开放时间
    const SOLID_PARAMETER_FEATURE                       = 821;//特性卡配置
    const SOLID_PARAMETER_LADDER                        = 822;//天梯赛配置
    //新版配置
    const SOLID_PARAMETER_CARD_ABILITY                  = 900;//卡牌能力配置
    const SOLID_PARAMETER_SEASON_LINEUP                 = 901;//赛季阵容配置(默认阵容)
    const SOLID_PARAMETER_RESET                         = 902;//重置消耗配置
    const SOLID_PARAMETER_RADAR                         = 903;//雷达图
    const SOLID_PARAMETER_JOURNEY                     = 904;//新版征程主配置

    /*****************************************************活动类型***************************************************/
    const ACTIVITY_TYPE_NEW_COMER         = 1; //新手7日活动
    const ACTIVITY_TYPE_CARD_SHOP         = 2; //卡包活动
    const ACTIVITY_TYPE_ASSESS            = 3; //新手考核
    const ACTIVITY_TYPE_MAIN_TASK         = 4; //主线任务
    const ACTIVITY_TYPE_TRIGGER_GIFT      = 9; //触发式包活动
    const ACTIVITY_TYPE_REGULAR_GIFT      = 10;//普通礼包活动(每日+每周+每月)
    const ACTIVITY_TYPE_HOLIDAY_GIFT      = 11;//节日礼包活动
    const ACTIVITY_TYPE_WX_SHARE          = 13;//微信分享
    const ACTIVITY_TYPE_CODE_SHARE        = 14;//邀请码分享
    const ACTIVITY_TYPE_NEW_SHOP          = 15; // 新手商城
    const ACTIVITY_TYPE_DAY_PAY_SUM       = 16;//每日累计充值
    const ACTIVITY_TYPE_ELITE_SCOUT       = 17;//球探精英活动
    const ACTIVITY_TYPE_GIFT_CHAIN        = 18;//连锁礼包
    const ACTIVITY_TYPE_GIFT_TIME_LIMIT   = 19;//限时礼包
    const ACTIVITY_TYPE_JIU_GONG_GE       = 20;//九宫格活动
    const ACTIVITY_STAGE                  = 21;//闯关活动
    const ACTIVITY_FLOP                   = 24; // 翻牌活动
    const ACTIVITY_DUNK = 29;//扣篮大赛
    const ACTIVITY_TYPE_FUND              = 30; //基金
    const ACTIVITY_TYPE_MOMENT            = 32; //巨星时刻
    const ACTIVITY_CHRISTMAS              = 35; // 圣诞大战活动
    const ACTIVITY_TYPE_MONTH_SIGN        = 38; // 月签到
    const ACTIVITY_TYPE_WHEEL             = 39; //转盘
    const ACTIVITY_TYPE_FIRST_PAY         = 40; //首充礼包
    const ACTIVITY_TYPE_TEAM_INSPIRE      = 41; //球队激励活动
    const ACTIVITY_TYPE_SHOP              = 42; // 活动商城
    const ACTIVITY_TYPE_BOSS              = 43; // 活动BOSS
    const ACTIVITY_RED_PACKET             = 46; //发红包活动
    const ACTIVITY_GATHER                 = 48; //收集活动
    const ACTIVITY_TYPE_TEAM_DEFENSE      = 55; // 球队保卫战活动
    const ACTIVITY_NEW_HAND               = 60; //新手7+14日活动
    const ACTIVITY_NEW_HAND_SEVEN         = 61; //新手7日活动
    const ACTIVITY_NEW_HAND_FOURTEEN      = 62; //新手14日活动
    const ACTIVITY_WISH_CHEST = 66; // 许愿宝箱
    const ACTIVITY_MASCOT_GIFT            = 68; //吉祥好物活动
    const ACTIVITY_AUSPICIOUS_STAR        = 69; //吉星高照
    const ACTIVITY_ALL_STAR               = 73; // 全明星
    const ACTIVITY_TYPE_MONOPOLY          = 77;//强手棋活动
    const ACTIVITY_TYPE_MONTH_CARD        = 78; //活动月卡
    const ACTIVITY_TYPE_DOUBLE_DAY        = 79; //双旦活动
    const ACTIVITY_RECHARGE_DAY           = 80; //累积充值天数活动
    const ACTIVITY_GACHAPON               = 81; //扭蛋机活动
    const ACTIVITY_COLLECT_FONT           = 82; //集字活动
    const ACTIVITY_NEW_YEAR               = 83; //新年集合活动
    const ACTIVITY_AMASS_FORTUNES         = 84; //招财进宝
    const ACTIVITY_BLIND_BOX              = 85; //盲盒活动
    const ACTIVITY_STAGE_PASSPORT         = 86; //征程通行证活动
    const ACTIVITY_SHOOTING_TRAINING      = 87; //投篮训练营活动
    const ACTIVITY_INVEST                 = 88; //商业&&风险投资活动
    const ACTIVITY_CHEQUER                = 89; //球员集结活动
    const ACTIVITY_CONSUME_RESOURCE_SCORE = 90; //消耗/获得资源道具累积积分活动
    const ACTIVITY_MINING_DIAMONDS        = 91; //钻石开采活动
    const ACTIVITY_ANNUAL_AWARDS_PARENT   = 92;//最佳阵容评选父活动(年度颁奖典礼)
    const ACTIVITY_TYPE_TRAIN             = 93;//训练营活动(其实就是转盘)
    const ACTIVITY_ANNUAL_AWARDS          = 94;//最佳阵容评选(年度颁奖典礼)
    const ACTIVITY_LOOP_ACCRUE            = 95;//循环累积活动(分组一完成才能看见分组二)
    const ACTIVITY_POKER                  = 96;//扑克牌活动
    const ACTIVITY_GUESS_CARD             = 97;//限定招募
    const ACTIVITY_UNION_TRAIN            = 98;//联合训练
    const ACTIVITY_PASSPORT               = 99;//活动通行证
    const ACTIVITY_DOLL_EGG               = 100;//娃娃机（抓抓乐+砸金蛋）
    const ACTIVITY_DOLL                   = 101;//抓抓乐
    const ACTIVITY_EGG                    = 102;//砸金蛋
    const ACTIVITY_UNION_TRAIN_PARENT     = 103;//联合训练父活动
    const ACTIVITY_TYPE_WHEEL_COLLECTION  = 104;//转盘合辑
    const ACTIVITY_TYPE_UNION_CHRISTMAS   = 105;//圣诞大战合辑
    const ACTIVITY_TYPE_TREASURE          = 106;//宝藏活动
    const ACTIVITY_TYPE_TREASURE_COLLECTION   = 107;//宝藏活动合辑
    const ACTIVITY_TYPE_BIG_THREE         = 108;//传奇3V3
    const ACTIVITY_TYPE_MERGE_SERVER      = 109;//合服活动
    const ACTIVITY_TYPE_TAOBAO_CEILING    = 110;//淘宝2楼登录活动
    const ACTIVITY_TYPE_PUMPING           = 113;//欧气十连抽
    const ACTIVITY_TYPE_FIRST_PAY_GIFT    = 114;//首充礼包活动
    const ACTIVITY_TYPE_OPTIONAL_GIFT     = 115;//自选礼包活动
    const ACTIVITY_TYPE_STAGE_COLLECTION  = 116;//活动闯关活动合辑

    const ACTIVITY_TYPE_RESOURCE_GIFT     = 123;//资源不足礼包
    const ACTIVITY_TYPE_TEAM_TRAIN_SECRET     = 124;//活动密训
    const ACTIVITY_PASSPORT_COMMON            = 125;//活动通行证(活动通用)
    const ACTIVITY_THREE_POINT            = 126;//三分大赛
    const ACTIVITY_TYPE_FUND_UNION  = 127;//基金合集
    const ACTIVITY_NEW_HAND_NINETEEN               = 128; //新手90日活动
    const ACTIVITY_TYPE_ARM_BANDIT = 129;//心想事成活动
    const ACTIVITY_TYPE_STAR_MATCH = 130;//球星对对碰
    const ACTIVITY_TYPE_PINNACLE_PASSPORT = 131;//巅峰竞技场父活动
    const ACTIVITY_CHEQUER2                = 132; //球员集结活动2(样式不一样)
    const ACTIVITY_TYPE_NEW_GACHAPON               = 133; //扭蛋机活动新版
    const ACTIVITY_TYPE_SPRINT                    = 134; //达人冲刺活动
    const ACTIVITY_TYPE_COURT_TREASURE                  = 135; //球场宝藏（换皮互动）
    const ACTIVITY_PERSONAL_BOSS_STAGE                  = 136; 
    const ACTIVITY_PERSONAL_BOSS_TIMES                  = 137; 


    //不在活动列表展示的活动类型
    const NO_SHOW_ACTIVITY_TYPE_LIST = array(
        self::ACTIVITY_RECHARGE_DAY,
        self::ACTIVITY_TYPE_TAOBAO_CEILING,
        self::ACTIVITY_TYPE_OPTIONAL_GIFT,
    );



    /*****************************************************活动详情类型***************************************************/
    //累计充值活动(refer=0)
    const ACTIVITY_TOTAL_PAY = 1001;

    //单次充值活动(refer=0)
    const ACTIVITY_ONE_PAY = 1002;

    //累计单日充值次数(refer=0)
    const ACTIVITY_DAY_RECHARGE_TIMES = 1003;

    //货币获得活动(refer=货币类型)
    const ACTIVITY_RESOURCE_OBTAIN = 1004;

    //货币消费活动(refer=货币类型)
    const ACTIVITY_RESOURCE_COST = 1005;

    //月卡购买活动(refer=月卡id)
    const ACTIVITY_MONTH_CARD_BUY = 1006;

    //卡牌获得活动(refer=卡牌id)
    const ACTIVITY_CARD_OBTAIN = 1007;

    //指定卡包消耗资源数量(refer=卡包id)
    const ACTIVITY_SPECIFIC_CARD_SHOP = 1008;

    //指定卡包抽取累计次数(refer=卡包id)
    const ACTIVITY_SPECIFIC_CARD_SHOP_TIMES = 1009;

    //累计登录(refer=0)
    const ACTIVITY_LOGIN = 1010;

    //首充
    const ACTIVITY_FIRST_PAY = 1011;

    //Boss挑战次数(refer=0)
    const ACTIVITY_FIGHT_BOSS_TIMES = 1012;

    //抽取卡包指定品质卡牌(refer=卡包品质)
    const ACTIVITY_SPECIFIC_CARD_SHOP_QUALITY = 1013;

    //赛胜利次数(常规赛 附加赛 季中赛 季后赛)
    const ACTIVITY_SEASON_WIN_TIMES = 1014;

    //添加好友
    const ACTIVITY_ADD_FRIEND = 1015;

    //卡牌升星(refer=指定星数)
    const ACTIVITY_CARD_SET_STAR = 1016;

    //更换球员(refer=0)
    const ACTIVITY_CHANGE_LINEUP = 1017;

    //不限卡包抽取累计次数(refer=0)
    const ACTIVITY_NO_SPECIFIC_CARD_SHOP_TIMES = 1018;

    //月卡购买活动,不限月卡(refer=0)
    const ACTIVITY_NO_SPECIFIC_MONTH_CARD_BUY = 1019;

    //vip等级（refer=等级 refer_contain=1）
    const ACTIVITY_VIP_LEVEL = 1020;

    //段位触发礼包(refer=段位 refer_contain=1)
    const ACTIVITY_TRIGGER_PLAYER_SEASON_LEVEL = 1021;

    //段位（refer=段位 refer_contain=1）
    const ACTIVITY_PLAYER_SEASON_LEVEL = 1022;

    //专职到指定阶段(refer=阶段 refer_contain=1)
    const ACTIVITY_MEMBER_FULL_TIME = 1023;

    //玩家战力(refer=阵容类型 refer_contain=1)
    const ACTIVITY_PLAYER_ABILITY = 1024;

    //赛季胜场次数（refer=0）
    const ACTIVITY_PLAYER_MATCH = 1025;

    //玩家指定关卡(refer=关卡id)
    const ACTIVITY_STAGE_REFER = 1026;

    //个人Boss挑战次数(refer=0)
    const ACTIVITY_FIGHT_PERSONAL_BOSS_TIMES = 1028;

    //获得星级品质卡(refer=星级|品质 ,例 1星铂金:1|301 refer_contain=0或1)
    const ACTIVITY_STAR_CARD_QUALITY_TIMES = 1029;

    //挑战赛（积分赛）挑战次数(refer=0)
    const ACTIVITY_FIGHT_PVE_TIMES = 1030;

    //道具消耗次数(refer=道具id)
    const ACTIVITY_ITEM_COST_TIMES = 1031;

    //好友切磋
    const ACTIVITY_FRIEND_FIGHT = 1032;

    //满星闯关
    const ACTIVITY_STAGE_TOP_STAR = 1033;

    //闯关挑战次数(refer=0)
    const ACTIVITY_STAGE_FIGHT_TIMES = 1034;

    //达到指定等级卡牌数量(refer=0)
    const ACTIVITY_CARD_LEVEL = 1035;

    //阵容指定战术更换次数(refer=战术类型[1=进攻 2=防守],refer2=战术id)
    const ACTIVITY_USE_TACTICS_REFER = 1036;

    //爬塔通关层数(refer=层数 refer_contain=1)
    const ACTIVITY_TOWER_PASS_TIMES = 1037;

    //巅峰之路通关关卡(refer=关卡id refer_contain=1)
    const ACTIVITY_TOWER_PASS_STAGE = 11037;

    //联赛报名(refer=联赛类型)
    const ACTIVITY_SEASON_JOIN_TIMES = 1038;

    //回收卡牌品质次数(refer=卡牌最低品质 refer_contain=1)
    const ACTIVITY_CARD_TRADE = 1039;



    //阵容战术更换次数(refer=0)
    const ACTIVITY_USE_TACTICS_TIMES = 1041;

    //战术升到指定等级(refer=最低等级,refer_contain=1)
    const ACTIVITY_TACTICS_UPGRADE_REFER = 1042;

    //指定战术风格类型切换到指定风格(refer=战术风格类型[1=进攻风格 2=防守风格 3=前场篮板 4=后场篮板],refer2=风格id)
    const ACTIVITY_TACTICS_STYLE_REFER = 1043;

    //战术风格更换次数(refer=0)
    const ACTIVITY_TACTICS_STYLE_TIMES = 1044;

    //积分赛胜利挑战次数(refer=0)
    const ACTIVITY_FIGHT_PVE_WIN_TIMES = 1045;

    //指定世界BOSS挑战次数(refer=boss_id)
    const ACTIVITY_FIGHT_BOSS_REFER = 1046;

    //指定个人BOSS挑战次数(refer=boss_id)
    const ACTIVITY_FIGHT_PERSONAL_BOSS_REFER = 1047;

    //击杀个人BOSS次数(refer=0)
    const ACTIVITY_FIGHT_PERSONAL_BOSS_KILL_TIMES = 1048;

    //击杀指定个人BOSS次数(refer=boss_id)
    const ACTIVITY_FIGHT_PERSONAL_BOSS_KILL_REFER = 1049;

    //指定球馆区域建设指定等级(refer=球馆区域,refer2=最低等级要求,refer_contain2=1)
    const ACTIVITY_STADIUM_LEVEL_REFER = 1050;

    //球馆建设指定等级(refer=最低等级要求,refer_contain=1)
    const ACTIVITY_NO_STADIUM_LEVEL_REFER = 1051;

    //领取挂机奖励次数(refer=0)
    const ACTIVITY_STAGE_HOOK_REWARD_TIMES = 1052;

    //升级到指定等级(refer=最低等级,refer_contain=1)
    const ACTIVITY_PLAYER_LEVEL = 1053;

    //指定商店类型购买次数(refer=商店类型)
    const ACTIVITY_SHOP_TYPE_BUY_TIMES = 1054;

    //商店购买次数(refer=0)
    const ACTIVITY_NO_SHOP_TYPE_BUY_TIMES = 1055;

    //指定新手引导id(refer=新手引导id)
    const ACTIVITY_FINISH_GUIDE_REFER = 1056;

    //完成课程(refer=0)
    const ACTIVITY_FINISH_COURSE_TIMES = 1057;

    //分享-邀请有礼-分享次数（refer=0）
    const ACTIVITY_WX_SHARE_NUM = 1058;
    //分享-邀请有礼-邀请人数（refer=0）
    const ACTIVITY_WX_SHARE_INVITE_NUM = 1059;
    //分享-被邀请玩家的等级（refer=等级 refer_contain=1 num=人数）
    const ACTIVITY_WX_SHARE_LEVEL = 1060;
    //分享-被邀请玩家的充值（refer=人数 refer_contain=1 num=金额）
    const ACTIVITY_SHARE_PAY = 1061;
    //分享-输入邀请码(refer=0)
    const ACTIVITY_SHARE_NUM = 1062;
    //专精加点次数(refer=0)
    const ACTIVITY_DIST_POINTS = 1063;

    //挑战赛（积分赛）最大连胜次数(refer=0)
    const ACTIVITY_FIGHT_PVE_MAX_STREAK_WIN_TIMES = 1064;

    //重置爬塔(refer=0)
    const ACTIVITY_TOWER_RESET = 1065;

    //爬塔通关困难模式(refer=0)
    const ACTIVITY_TOWER_WIN_MAX_TYPE = 1066;

    //爬塔通关次数(refer=0)
    const ACTIVITY_TOWER_WIN_TIMES = 1067;



    //征程快速训练次数(refer=0)
    const ACTIVITY_STAGE_FAST_REWARD_TIMES = 1069;

    //天赋随机次数(refer=0)
    const ACTIVITY_FACTOR_TIMES = 1070;

    //卡牌升级(refer=0)
    const ACTIVITY_CARD_UPGRADE_LEVEL_TIMES = 1071;

    //购买球队皮肤（封面人物）(refer=0)
    const ACTIVITY_BUY_TEAM_SKIN_TIMES = 1072;

    //爬塔挑战次数(refer=0)
    const ACTIVITY_TOWER_TIMES = 1073;

    //购买特惠礼包(refer=0)
    const ACTIVITY_BUY_GIFT = 1074;

    //回收卡获得资源数量(refer=0)
    const ACTIVITY_CARD_TRADE_RESOURCE_NUM = 1075;

    //boss邀请明星指导次数(refer=0)
    const ACTIVITY_BOSS_GUIDE_STAR_TIMES = 1076;

    //指定天赋类型随机次数(refer1=培养方式 1=普通，2=高级，3=vip培养, refer2=层数，refer_contain=0|1，refer_contain2=0|1)
    const ACTIVITY_FACTOR_TYPE_TIMES = 1077;

    //查看联盟列表(refer=0)
    const ACTIVITY_JOIN_SOCIETY_TIMES = 1078;

    //重播战斗
    const ACTIVITY_REPLAY_FIGHT = 1079;

    //世界杯BOSS做伤害活动
    const ACTIVITY_FIGHT_BOSS_SCORE = 1080;

    //个人BOSS做精力消耗
    const ACTIVITY_FIGHT_PERSONAL_BOSS_ENERGY = 1081;

    //累计充值天次数
    const ACTIVITY_RECHARGE_DAY_TIMES = 1082;

    //赛季阵容所有卡牌等级之和
    const ACTIVITY_SEASON_LINEUP_CARD_LEVEL_TOTAL = 1083;
    //赛季阵容所有卡牌天赋属性之和
    const ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL = 1084;
    //赛季阵容所有卡牌点数之和
    const ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL = 1085;
    //球馆建设成功次数
    const ACTIVITY_STADIUM_BUILD_NUM = 1086;
    //扭蛋集卡次数(refer=扭蛋ID refer_contain=0)已废弃未埋点
    const ACTIVITY_GACHAPON_NUM = 1087;

    //玩家最大战术等级(refer=战术等级 refer_contain=1)
    const ACTIVITY_PLAYER_TACTICS_MAX = 1088;

    //获得品质卡(根据card_id去重，数据源来自图鉴)(refer=品质)
    const ACTIVITY_CARD_QUALITY_TIMES = 1089;

    //开启任意技能包
    const ACTIVITY_OPEN_SKILL_PACK = 1090;

    //获得技能(refer=品质  refer_contain=0/1)
    const ACTIVITY_GAIN_SKILL = 1091;

    //娃娃机次数(refer=父活动ID,活动ID不方便GM操作(多开)  refer_contain=0)
    const ACTIVITY_DOLL_NUM = 1092;

    //获得指定品质卡(refer=品质)没有包含关系，只有获得卡牌或者碎片才算，退卡或碎片合成的都不算
    const ACTIVITY_CARD_QUALITY_CARDS = 1093;

    //指定教练卡包消耗资源数量(refer=卡包id)
    const ACTIVITY_SPECIFIC_COACH_CARD_SHOP = 1094;

    //指定教练卡包抽取累计次数(refer=卡包id)
    const ACTIVITY_SPECIFIC_COACH_CARD_SHOP_TIMES = 1095;

    //抽取教练卡包指定品质卡牌(refer=卡包品质)
    const ACTIVITY_SPECIFIC_COACH_CARD_SHOP_QUALITY = 1096;
    //不限教练卡包抽取累计次数(refer=0)
    const ACTIVITY_NO_SPECIFIC_COACH_CARD_SHOP_TIMES = 1097;
    //教练卡牌获得活动(refer=卡牌id)
    const ACTIVITY_COACH_CARD_OBTAIN = 1098;
    //回收教练卡牌品质次数(refer=卡牌最低品质 refer_contain=1)
    const ACTIVITY_COACH_CARD_TRADE = 1099;
    //获得教练指定品质卡(refer=品质)没有包含关系，只有获得卡牌或者碎片才算，退卡或碎片合成的都不算
    const ACTIVITY_COACH_CARD_QUALITY_CARDS = 1100;
    //获得教练品质卡(根据card_id去重，数据源来自图鉴)(refer=品质)
    const ACTIVITY_COACH_CARD_QUALITY_TIMES = 1101;
    //道具获得次数(refer=道具id)
    const ACTIVITY_ITEM_ADD_TIMES = 1102;

    //达到指定等级教练卡牌数量(refer=等级)
    const ACTIVITY_COACH_CARD_LEVEL = 1103;
    //教练卡牌升级(refer=等级)
    const ACTIVITY_COACH_CARD_UPGRADE_LEVEL_TIMES = 1104;


    //挑战公会BOSS次数
    const ACTIVITY_CHALLENGE_SOCIETY_BOSS = 1106;


    //淘宝二楼登录游戏
    const ACTIVITY_TAOBAO_CEILING_LOGIN = 1108;

    //联合特训转盘次数(refer=指定活动id)
    const ACTIVITY_UNION_TRAIN_TIMES = 1109;

    //联盟签到次数(refer=签到类型)
    const ACTIVITY_SOCIETY_SIGN_TIMES = 1110;

    //球员卡包招募 钻石抵扣招募券 消耗钻石积分++(refer=0)
    const ACTIVITY_ITEM_CARD_SHOP_COST_DIAMOND = 1111;

    //教练卡牌升星(refer=指定星数)
    const ACTIVITY_COACH_CARD_SET_STAR = 1112;

    //教练卡牌升级任意等级(refer=0)
    const ACTIVITY_COACH_CARD_UPGRADE_LEVEL_ARBITRARILY = 1113;

    //教练卡包招募 钻石抵扣招募券 消耗钻石积分++(refer=0)
    const ACTIVITY_ITEM_COACH_CARD_SHOP_COST_DIAMOND = 1114;

    //首次通关指定章节赛季闯关(refer=章节id season_stage表id)
    const ACTIVITY_FIRST_PASS_SEASON_SATGE = 1115;
    const ACTIVITY_FIGHT_PERSONAL_COACH_BOSS_TIMES = 1116;//挑战个人教练boss次数
    const ACTIVITY_FIGHT_SEASON_STAGE_TIMES = 1117;//赛季荣耀挑战次数

    const ACTIVITY_FIGHT_PERSONAL_COACH_BOSS_REFER = 1118;//指定个人教练BOSS挑战次数(refer=boss_id)

    const ACTIVITY_FLOP_TIMES = 1119;//参与翻牌子活动次数
    const ACTIVITY_BOSS_MOOD_FIGHT_TIMES  = 1200;//人气挑战累积X次
    const ACTIVITY_COMMON_PLACE_HOLDER = 1201;//通用占位符
    const ACTIVITY_BATTLE_TIMES = 1202;//血战次数
    const ACTIVITY_BATTLE_RESET_TIMES = 1203;//血战重置次数
    //巅峰竞技场 最大连胜次数(refer=0)
    const ACTIVITY_FIGHT_PINNACLE_MAX_STREAK_WIN_TIMES = 1204;
    //巅峰竞技场 挑战次数(refer=0)
    const ACTIVITY_FIGHT_PINNACLE_TIMES = 1205;
    //巅峰竞技场 胜利挑战次数(refer=0)
    const ACTIVITY_FIGHT_PINNACLE_WIN_TIMES = 1206;
    //指定教练徽章卡包消耗资源数量(refer=卡包id)
    const ACTIVITY_SPECIFIC_COACH_BADGE_SHOP = 1207;

    //指定教练徽章卡包抽取累计次数(refer=卡包id)
    const ACTIVITY_SPECIFIC_COACH_BADGE_SHOP_TIMES = 1208;
    //不限教练徽章卡包抽取累计次数(refer=0)
    const ACTIVITY_NO_SPECIFIC_COACH_BADGE_SHOP_TIMES = 1210;

    //抽取徽章卡包指定品质卡牌(refer=卡包品质)
    const ACTIVITY_SPECIFIC_COACH_BADGE_SHOP_QUALITY = 1211;
    //徽章卡包招募 钻石抵扣招募券 消耗钻石积分++(refer=0)
    const ACTIVITY_ITEM_COACH_BADGE_SHOP_COST_DIAMOND = 1212;
    //教练卡牌获得活动(refer=卡牌id)
    const ACTIVITY_COACH_BADGE_OBTAIN = 1213;
    //累计密训次数
    const TEAM_TRAIN_FIGHT_TIMES  = 1214;




    //活动累加类型(2=比大小覆盖 3=每日仅触发一次累加 4=每次只能累加一次)
    const STATISTICS_ACTIVITY_TYPES = array(
        self::ACTIVITY_LOGIN                           => 3,
        self::ACTIVITY_ONE_PAY                         => 2,
        self::ACTIVITY_FIGHT_PVE_MAX_STREAK_WIN_TIMES  => 2,
        self::ACTIVITY_PLAYER_ABILITY                  => 2,
        self::ACTIVITY_CARD_LEVEL                      => 2,
        self::ACTIVITY_DAY_RECHARGE_TIMES              => 4,
        self::ACTIVITY_WX_SHARE_LEVEL                  => 2,
        self::ACTIVITY_SHARE_PAY                       => 2,
        self::ACTIVITY_RECHARGE_DAY_TIMES              => 3,
        self::ACTIVITY_SEASON_LINEUP_CARD_LEVEL_TOTAL  => 2,//赛季阵容所有卡牌等级之和
        self::ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL => 2,//赛季阵容所有卡牌天赋属性之和
        self::ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL => 2,//赛季阵容所有卡牌点数之和
        self::ACTIVITY_STAR_CARD_QUALITY_TIMES         => 2,//获得星级品质卡(refer=星级|品质 refer_contain=0|1)
        self::ACTIVITY_TACTICS_UPGRADE_REFER           => 2,
        self::ACTIVITY_PLAYER_TACTICS_MAX              => 2,
        self::ACTIVITY_STAGE_REFER                     => 2,
        self::ACTIVITY_PLAYER_LEVEL                    => 2,
    );


    /************************************************SOCKET推送协议类型**************************************************/
    const SOCKET_STATIC_DATA = 1000;        //静态数据
    const SOCKET_PLAYER_DATA = 1001;        //玩家列表动态数据(需指定玩家id)

    /************************************************活跃系统任务类型****************************************************/
    //每日课程
    const ACTIVE_TYPE = 1;
    //赛季课程
    const ACTIVE_SEASON_TYPE = 2;

    /************************************************人民币购买相关******************************************************/
    const DSPC_PAYMENT_NOTIFY_LOCK_KEY = "DSPC_PAYMENT_NOTIFY_LOCK"; // 充值加锁

    /************************************************人民币购买类型******************************************************/

    //不定额充值类型
    //不定额:月卡
    const NON_TYPE_MONTHCARD = 1;
    //限时首充礼包
    const ACTIVITY_TIME_LIMIT = 2;

    //不定额:限时礼包
    const NON_TYPE_ACTIVITY_GIFT = 3;
    //不定额:活动中心(限时礼包)
    const NON_TYPE_ACTIVITY_GIFT_TIME_LIMIT = 4;
    //不定额:连锁礼包
    const NON_TYPE_ACTIVITY_CHAIN = 5;
    //充值
    const EXCHANGE_TO_CREDIT = 6;
    //购买基金
    const EXCHANGE_TO_FUND = 8;
    //触发礼包
    const ACTIVITY_TRIGGER_GIFT = 9;
    //购买活跃系统(特训课程)
    const EXCHANGE_TO_ACTIVE_SYSTEM = 16;
    //购买vip等级奖励
    const VIP_LEVEL_GIFT = 17;

    //购买首充(未使用)
    const EXCHANGE_FIRST_PAY = 18;

    //购买活跃系统(等级)(未使用)
    const EXCHANGE_TO_ACTIVE_SYSTEM_LEVEL = 19;
    //解锁付费月签到活动
    const UNLOCK_PAYMENT_MONTH_SIGN = 20;
    //购买称号
    const EXCHANGE_TO_TITLE = 21;
     //解锁球队激励活动
    const UNLOCK_ACTIVITY_INSPIRE = 22;
    //购买球探精英
    const EXCHANGE_TO_ELITE_SCOUT = 23;
    //购买活动闯关通行证
    const EXCHANGE_TO_ACTIVITY_STAGE_REWARD = 24;
    //购买招财进宝
    const EXCHANGE_TO_ACTIVITY_AMASS_FORTUNES = 25;
    //巅峰之路通行证
    const EXCHANGE_TO_TOWER_PASSPORT = 26;
    //闯关之路通行证
    const EXCHANGE_TO_STAGE_PASSPORT = 27;
    //个人boss通行证
    const EXCHANGE_TO_BOSS_PERSONAL_PASSPORT = 28;
    //boss通行证
    const EXCHANGE_TO_BOSS_PASSPORT = 29;
    //开采矿产活动
    const EXCHANGE_TO_ACTIVITY_MINING_DIAMONDS = 30;

    //活动通行证
    const EXCHANGE_TO_ACTIVITY_PASSPORT = 31;

    //购买英雄币
    const EXCHANGE_TO_CASH = 32;

    //购买首充礼包
    const EXCHANGE_FIRST_PAY_GIFT = 33;

    const EXCHANGE_TO_ACTIVITY_FUND = 34;

    //购买自选礼包
    const NON_TYPE_ACTIVITY_OPTIONAL_GIFT = 35;

    //购买荣誉墙礼包
    const NON_TYPE_CARD_STORE_GIFT    = 36;

    //活动通行证(通用)
    const EXCHANGE_TO_ACTIVITY_PASSPORT_COMMON = 46;
    const NON_TYPE_FUND_UNION    = 47;
    //购买活动闯关通行证
    const EXCHANGE_BATTLE_PASSPORT = 49;//购买血战到底通行证
    //购买功能通行证
    const EXCHANGE_PASSPORT_COMMON = 50;
    //购买活动礼包广告
    const NON_TYPE_ACTIVITY_GIFT_AD = 51;

    /************************************************卡包***************************************************************/
    const CARD_SHOP_TYPE_NORMAL    = 1;// 常规（普通）
    const CARD_SHOP_TYPE_REWARD    = 2;// 奖励
    const CARD_SHOP_TYPE_PROMOTION = 3;// 限时
  

    const COMMON_CARD_TYPE = 0;//球员卡
    const COACH_CARD_TYPE  = 1;//教练卡
    const COACH_BADGE_TYPE  = 2;//教练徽章卡

    /***************************************************球队类型*********************************************************/
    const TEAM_TYPE_COMMON = 1; //常规赛球队类型

    /***************************************************赛季奖励类型******************************************************/
    const SEASON_REWARD_TYPE_SEASON_REWARD = 1;         //赛季奖励
    const SEASON_REWARD_TYPE_DAILY_WIN     = 2;         //赛季奖励-每日胜利
    const SEASON_REWARD_TYPE_DAILY_FAIL    = 3;         //赛季奖励-每日失败
    const SEASON_REWARD_TYPE_WIN_TIMES     = 4;         //赛季奖励-常规赛胜利次数
    const SEASON_REWARD_TYPE_PLAYOFF_ROUND = 5;         //赛季奖励-季后赛轮次
    const SEASON_REWARD_TYPE_MEMBER_HONOR  = 6;         //赛季奖励-球员荣誉
    const SEASON_REWARD_TYPE_ALLSTAR_SQUAD  = 7;        //赛季奖励-全明星候选名单
    const SEASON_REWARD_TYPE_ALLSTAR_LINEUP  = 8;       //赛季奖励-全明星阵容名单
    const SEASON_REWARD_TYPE_ALLSTAR_VOTE  = 9;         //赛季奖励-全明星投票
    const SEASON_REWARD_TYPE_ALLSTAR_NAME  = 10;        //赛季奖励-全明星举办成功(冠名)
    const SEASON_REWARD_TYPE_ALLSTAR_WIN  = 11;         //赛季奖励-分区获得全明星赛胜利
    const SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG     = 12;         //赛季奖励-每日-以弱战力胜强战力获得胜利
    const SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER    = 13;         //赛季奖励-每日-0秒绝杀获得胜利
    const SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME    = 14;         //赛季奖励-每日-加时赛获得胜利


    const SEASON_REWARD_TYPE_MID_SEASON_REWARD      = 101;   //季中赛赛季奖励（num=1小组赛淘汰 2=淘汰赛第一轮 3=半决赛 4=亚军 5=总冠军）
    const SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN   = 102;   //小组赛获得N场胜利
    const SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST = 103;   //小组赛第一名晋级
    const SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN = 104;   //淘汰赛获得N场胜利
    const SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL     = 105;   //季中赛获得不败战绩(小组赛+淘汰赛)


    //游客是否可以充值
    const GUEST_AVAILABLE_PAYMENT = false;

    //points_reward表Type对应玩法定义
    const FRIENDS_SYSTEM_TYPE                      = 1; //好友系统奖励
    const PVE_MATCH_POINTS_TYPE                    = 2; //积分赛积分奖励
    const BOSS_PERIOD_POINTS_TYPE                  = 3; //boss单周积分奖励
    const ACTIVITY_MONOPOLY_POINTS_TYPE            = 4;//强手棋活动进度奖励
    const ACTIVITY_TREASURE_POINTS_TYPE            = 5;//宝藏活动进度奖励
    const ACTIVITY_BIG_THREE_POINTS_TYPE            = 6;//传奇3v3活动进度奖励
    const ACTIVITY_TEAM_DEFENSE_SCORE_TYPE         = 19;    //球队保卫战积分奖励
    const ACTIVITY_TEAM_DEFENSE_OPEN_BOX_NUM_TYPE  = 20;    //球队保卫战开宝箱
    const POINT_REWARD_TYPE_ALL_STAR_EAST          = 21;            //全明星东部阵营奖励
    const POINT_REWARD_TYPE_ALL_STAR_WEST          = 22;            //全明星西部阵营奖励
    const POINT_REWARD_TYPE_ALL_STAR_PERSONAL_EAST = 23;        //全明星东部个人阵营奖励
    const POINT_REWARD_TYPE_ALL_STAR_PERSONAL_WEST = 24;        //全明星西部个人阵营奖励
    const SOCIETY_BOSS_PERIOD_POINTS_TYPE          = 25; //公会boss单周积分奖励
    const POINT_REWARD_TYPE_PUMPING                = 27;//欧气抽成就奖励
    const POINT_REWARD_THREE_POINT                = 28;//三分大赛活动
    const POINT_REWARD_TYPE_PINNACLE                = 29;//巅峰竞技场

    //rank_reward表Type对应玩法定义
    const RANK_REWARD_TYPE_PVE                           = 1; //积分赛排名奖励
    const RANK_REWARD_TYPE_TOWER                         = 2; //爬塔星星数排名奖励
    const RANK_REWARD_ACTIVITY_MOMENT                    = 3; //巨星时刻排行榜
    const RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE           = 4; //活动boss击杀血量排名奖励
    const RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE_EXTRA     = 5; //活动boss击杀血量排名额外奖励
    const RANK_REWARD_TYPE_MATCH_HEAT                    = 6; //赛季比赛热度排行榜奖励
    const RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS            = 7; //圣诞大战活动排行榜奖励 sub_type 是配置的npc_id
    const RANK_REWARD_TYPE_ANNUAL_AWARDS                 = 8; //年度颁奖典礼玩家投票排名 sub_type 是annual_awards_type主键的id
    const RANK_REWARD_RED_PACKET_TYPE                    = 16;//红包排行
    const RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE      = 23;    //球队保卫战积分排行奖励
    const RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM    = 24;    //球队保卫战胜利次数排行奖励
    const RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK = 25;    //球队保卫战等级排行奖励
    const RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL      = 26;    //球队保卫战等级奖励
    const RANK_REWARD_TYPE_ALL_STAR_STAGE1               = 28;//全明星活动第一阶段投票排行榜
    const RANK_REWARD_TYPE_ALL_STAR_STAGE2               = 29;//全明星活动第二阶段替补投票排行榜
    const RANK_REWARD_TYPE_ALL_STAR_STAGE3               = 30;//全明星活动第三阶段阵营支持排行榜
    const RANK_REWARD_TYPE_ACTIVITY_SHOOTING_TRAINING    = 31;//投篮训练活动排行
    const RANK_REWARD_TYPE_ACTIVITY_CHEQUER_SCORE        = 32; //球员集结活动积分排行榜
    const RANK_REWARD_TYPE_ACTIVITY_RESOURCE_SCORE       = 33; //资源消耗累积积分活动积分排行榜
    const RANK_REWARD_TYPE_SOCIETY_BOSS_PERIOD_SCORE     = 34; //公会BOSS每个公会单周积分榜单
    const RANK_REWARD_TYPE_STAR_HUDDLE                   = 35; //球星抱团积分榜单
    const RANK_REWARD_TYPE_ACTIVITY_POKER                = 36; //扑克牌投票活动单轮榜单
    const RANK_REWARD_TYPE_UNION_TRAIN                   = 37; //联合特训
    const RANK_REWARD_TYPE_GATHER_MEMBER                 = 38; //集卡活动球员
    const RANK_REWARD_TYPE_GATHER_COACH                  = 39; //集卡活动教练
    const RANK_REWARD_TYPE_FAN_BUS                       = 40; //球迷巴士积分榜单
    const RANK_REWARD_TYPE_ACTIVITY_TREASURE             = 41; //宝藏活动-骰子榜单
    const RANK_REWARD_TYPE_ACTIVITY_BIG_THREE            = 42; //传奇3V3活动榜单
    const RANK_REWARD_TYPE_SOCIETY_GVG                   = 44;//公会战 sub_type 是1公会榜 2是小队榜
    const RANK_REWARD_TYPE_SOCIETY_GVG_OUT               = 45;//公会战淘汰赛
    const RANK_REWARD_TYPE_ACTIVITY_PUMPING_KING         = 46;//欧气抽欧皇榜单
    const RANK_REWARD_TYPE_ACTIVITY_PUMPING              = 47;//欧气抽厄运榜单
    const RANK_REWARD_TYPE_ACTIVITY_PUMPING_NUM          = 48;//欧气总欧气榜单
    const RANK_REWARD_TYPE_ACTIVITY_BIG_THREE_TOTAL      = 50; //传奇3V3活动总榜单
    const RANK_REWARD_TYPE_ARENA      = 51; //跨服竞技场排行榜
    const RANK_REWARD_TYPE_ACTIVITY_FLOP_SCORE            = 63; //翻牌子活动排行榜
    const RANK_REWARD_TYPE_ACTIVITY_TEAM_TRAIN            = 66;//活动密训排行榜奖励
    const RANK_REWARD_TYPE_BOSS_MOOD                 = [1=>67,2=>68,3=>69,4=>70,5=>71,6=>72,7=>73]; //人气boss排行榜,每天1个
    const RANK_REWARD_TYPE_PINNACLE_SPORTS  = 75;//巅峰竞技场
    const RANK_REWARD_TYPE_SIMULATE = 76;//模拟赛
    const RANK_REWARD_TYPE_ACTIVITY_SPRINT = 77; //达人冲刺活动排名奖励
    const RANK_REWARD_TYPE_LADDER_DAY = 78; //天梯赛每日奖励
    const RANK_REWARD_TYPE_LADDER_SEASON = 79; //天梯赛赛季奖励
    const RANK_REWARD_TYPE_LADDER_HISTORY = 80; //天梯赛历史榜单奖励
    const RANK_REWARD_TYPE_TEAM_TRAIN = 81; //密训绑定

    /***************************************************区服-渠道限制******************************************************/
    /**
     * 区服类型
     */
    const SERVER_RELATION_MESSAGE_TYPE          = 1;//邮件
    const SERVER_RELATION_LOGIN_NOTICE_TYPE     = 2;//登录公告
    const SERVER_RELATION_ACTIVITY_TIME_LIMIT   = 3;//限时公告
    const SERVER_RELATION_ACTIVITY_TRIGGER_GIFT = 4;//触发式礼包
    const SERVER_RELATION_PARAMETER             = 5;//参数
    const SERVER_RELATION_ACTIVITY              = 6;//活动
    const SERVER_RELATION_CARD_SHOP             = 7;//卡包
    const SERVER_RELATION_COACH_CARD_SHOP       = 8;//教练卡包
    const SERVER_RELATION_COACH_BADGE_SHOP       = 9;//徽章卡包


    /***************************************************礼包******************************************************/


    /***************************************************比赛战报过期时间******************************************************/
    const FIGHT_REPORT_EXPIRE_SECONDS = 86400 * 7; //(战斗时间开始 保存7天)


    /***************************************************商城类型******************************************************/
    const SHOP_TYPE_PVE_MATCH = 51; //积分挑战赛商城
    const SHOP_TYPE_STADIUM   = 54;//球馆商店
    const SHOP_TYPE_HONOR     = 55;//荣誉商城
    const SHOP_TYPE_SOCIETY_GVG = 58;//公会商城
    const SHOP_TYPE_ACTIVITY  = 61;//活动商城
    const SHOP_TYPE_NATION    = 64;//全国大赛商店
    const SHOP_TYPE_STORE    =  67;//球员荣誉商店
    const SHOP_TYPE_PINNACLE  = 70;//巅峰竞技场
    const SHOP_TYPE_LADDER  = 71;//天梯赛商店
    const SHOP_TYPE_FEATURE  = 72;//特性商店

    /***************************************************邮件ID******************************************************/
    const MESSAGE_ROOM_DISSOLVE_ID       = 2;//范特西房间关闭邮件
    const MESSAGE_SOCIETY_REMOVE_PLAYER  = 1134;//会长将某个玩家踢出联盟
    const MESSAGE_SOCIETY_DISMISS        = 1135;//解散联盟
    const MESSAGE_SOCIETY_PLAYER_JOIN_IN = 1136;//玩家加入联盟成功
    const MESSAGE_SOCIETY_CREATE         = 1137;//创建成功
    const MESSAGE_SOCIETY_INHERIT_HINT   = 1138;//盟主继承
    const MESSAGE_STADIUM_SHOP           = 151;//球馆商店退款
    const MESSAGE_CARD_SHOP_FINISH_REWARD = 960;//卡包结束发放奖励

    /***************************************************卡牌品质******************************************************/
    const CARD_QUALITY_IRON = 100;//铁卡
    const CARD_QUALITY_SHINE = 601;//闪耀蓝卡
    const CARD_SHOW_QUALITY_GOLD_POKER = 304;//黄金扑克卡
    const CARD_SHOW_QUALITY_PLATINUM_POKER = 409;//铂金扑克卡
    const CARD_QUALITY_PEAK = 501;//巅峰卡

    const COACH_CARD_SHOW_QUALITY_GOLD_POKER = 10304;//教练黄金扑克卡
    const COACH_CARD_SHOW_QUALITY_PLATINUM_POKER = 10409;//教练铂金扑克卡

    /***************************************************聊天类型******************************************************/
    const CHAT_MESSAGE_TYPE_TEXT                        = 1;   //聊天-文本
    const CHAT_MESSAGE_TYPE_EMOJI                       = 2;   //聊天-表情
    const CHAT_MESSAGE_TYPE_GIFT                        = 3;   //聊天-礼物
    const CHAT_MESSAGE_TYPE_MATCH_SHARE                 = 101; //聊天-比赛分享
    const CHAT_MESSAGE_TYPE_GVG_TEAM_SHARE              = 102; //聊天-联盟对抗小队分享

    /***************************************************礼物类型******************************************************/
    const GIFT_TYPE_COMMON                              = 1;    //常规礼物类型
    const GIFT_TYPE_VIP                                 = 2;    //VIP礼物类型

    const DELAY_FINISH_TIME = 3600;//房间结算延迟时间(秒)


    /***************************************************跨服参数表ID******************************************************/
    const CROSS_SOLID_ARENA = 3;//竞技场


    /***************************************************NPC类型*****************************************************/
    const NPC_TYPE_BATTLE = 11;//血战到底

    const ACTIVITY_TIME_LIMIT_TYPE_CARD = 1; //限时礼包 球员礼包类型

    const ACTIVITY_TIME_LIMIT_TYPE_RESOURCE = 2;//限时礼包 资源礼包类型

    const SOLID_PARAMETER_BOSS_PERSONAL              = 786;//个人boss扫荡消耗
}



