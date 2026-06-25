<?php

/**
 * 错误代码数字定义(1000以下为系统公用错误码)
 */
class Constant_Status
{
    const SERVER_IS_BUSY         = -99;    //当前服务器人数已达上限，请稍后再来
    const PARAM_ERROR            = -100;   //参数错误
    const PARAM_TYPE_ERROR       = -101;   //参数类型错误
    const CONFIG_ERROR           = -102;   //配置错误
    const PLAYER_LOCKED          = -103;//操作过快，请稍后再试
    const NETWORK_ERROR          = -104;//网络错误，请刷新尝试
    const ILLEGAL_REQUEST        = -105; // 非法请求
    const PLAYER_FREEZE          = -106; // 账号被冻结
    const SERVER_IS_STOP         = -107; // 维护中
    const PLAYER_EXPIRE          = -108; // 玩家数据即将过期，需要重新登录
    const MUST_REFRESH           = -109; // 数据已更新，刷新重试
    const COOPERATE_SIGN_ERROR   = -112;//加密串错误
    const NEED_REFRESH           = -114;// 数据已更新，请刷新重试
    const DATA_EXCEPTION         = -115;//数据异常
    const GUEST_ERROR            = -116;//游客无法执行此操作，请先绑定正式账号
    const DATA_EXPIRE            = -117;//数据已过期
    const FORBIDDEN_CHARACTER    = -118;//包含禁用字符
    const FORBIDDEN_ACTION       = -119;//无法执行此操作
    const FUNCTION_CLOSED        = -120;//功能未开放
    const EXCHANGE_REDUCE_LOCKED = -121;//资源扣除失败
    const FUNCTION_PROVISIONAL_CLOSED = -122;//功能暂时关闭
    const SERVER_MERGING         = -123;//合服维护中
    const TZPT_EXCEPTION         = -124;//请求异常，请重试
    const TZPT_CHECK_IDCARD_WAITING = -125;//实名认证结果查询中，请稍后重试
    const TZPT_CHECK_IDCARD_DIFF  = -126;//该身份号码与游戏实名认证号码不符，请重试
    const TZPT_CHECK_IDCARD_ERROR  = -127;//实名认证错误，请稍后重试
    const EXCHANGE_REDUCE_ITEM_LOCKED = -128;//道具扣除失败

    const THIRD_RESOURCE_NOT_ENOUGH = -199;  //第三方资源不足

    const RESOURCE_CASG_NOT_ENOUGH    = -201;//英雄币不足
    const RESOURCE_DIAMOND_NOT_ENOUGH = -202;//钻石不足
    const RESOURCE_CARD_TICKET_NOT_ENOUGH = -203;//球星点券不足
    const COMMON_RESOURCE_NOT_ENOUGH = -299;//(通用)资源不足

    const PLAYER_SPEAK_BANNED = -300;//已被禁言
    const PLAYER_SPEAK_FAST   = -301;//发言频率过快

    const CARD_NUM_MAX                      = -625;//卡牌数量已达上限
    const ERROR_REDEEM_CONTENT              = -650;   //兑换码不存在，请重新输入
    const REDEEM_CONTENT_ALREADY_TOKEN      = -651;   //兑换码已被使用
    const REDEEM_TOP_OF_USE_TIMES           = -652;   //该兑换码已达到使用上限
    const REDEEM_OUT_OF_USE_TIMES           = -653;   //领取次数超限制
    const REDEEM_CANNOT_USE                 = -654;   //该兑换码无法使用(渠道不合法)
    const EXCHANGE_ITEM_EXPIRED             = -655;   // 兑换道具过期
    const REDEEM_CONTENT_USE_ONLY_NEW_COMER = -656;   //该兑换码仅限新手玩家使用
    const REDEEM_CONTENT_USE_LIMIT_LEVEL    = -657;   //该兑换码仅限一定等级玩家使用
    const REDEEM_CONTENT_USE_LIMIT_FROM     = -658;   //该兑换码仅限指定来源玩家使用
    const REDEEM_CONTENT_USE_LIMIT_VIP_LEVEL    = -659;   //该兑换码仅限一定VIP玩家使用

    const PLAYER_NAME_UNIQUE = -701;//玩家昵称重复
    const PLAYER_NAME_SAME   = -702;//玩家昵称未发生改变
    const PLAYER_NAME_LENGTH = -703;//长度 2-8 的 中文 英文 数字 和 -
    const PLAYER_CHANGE_ACCOUNT_LENGTH = -704;//长度 6-20 的 英文 数字
    const PLAYER_CHANGE_PWD_LENGTH = -705;//长度 6-12 不能包含空格

    const USER_ACCOUNT_NULL  = -1101; //用户名不能为空
    const VERIFY_CODE_ERROR  = -1102; //验证码错误
    const VERIFY_CODE_EXPIRE = -1103; //验证码过期

    const PLATFORM_CHECK_TOKEN_FAIL          = -1200;//渠道信息验证失败
    const PLATFORM_PARAM_ILLEGAL             = -1201;//渠道参数不合法
    const PLATFORM_PLAYER_LIST_EMPTY         = -1202;//玩家列表为空
    const PLATFORM_PLATFORM_NOT_EXISTS       = -1203;//查无此平台
    const PLATFORM_TOKEN_REPLACEMENT         = -1204;//TOKEN无效，被踢下线
    const PLATFORM_TOKEN_EMPTY               = -1205;//TOKEN为空，被踢下线
    const PLATFORM_ERROR_SIGN                = -1206;//加密串错误
    const PLATFORM_PLAYER_NOT_EXISTS         = -1207;//用户不存在
    const BIND_DSTY_OFFICAL_ACCOUNT_FAIL     = -1212;//绑定账号失败,请重新再试
    const PLATFORM_SMS_NOT_EXISTS            = -1225;//请先获取短信验证码
    const PLATFORM_SMS_ERROE                 = -1226;//验证码不正确或已过期
    const BIND_MOBILE_USER_IS_BIND           = -1229;//当前用户已经绑定过手机号
    const BIND_MOBILE_IS_EXIST               = -1244;//手机号已经被绑定
    const BIND_MOBILE_NO                     = -1245;//该账号无需绑定手机号
    const BIND_ACCOUNT_SMS_SEND_ERROR        = -1249;//短信发送失败
    const BIND_ACCOUNT_SMS_SEND_DAY_LIMIT    = -1250;//每天短信达上限
    const BIND_ACCOUNT_SMS_SEND_OFTEN        = -1260;//短信频繁，请稍后再试
    const BIND_ACCOUNT_SMS_SEND_HOUR_LIMIT   = -1261;//每天短信达上限
    const BIND_ACCOUNT_SMS_SEND_MINUTE_LIMIT = -1262;//每天短信达上限
    const BIND_ACCOUNT_REGISTERED            = -1263;//该手机号码已注册
    const BIND_MOBILE_CHANNEL_NO             = -1264;//渠道不支持绑定手机号
    const ROLE_HAS_CANCEL                    = -1265;//账号已注销

    //范特西
    const FANTASY_ROOM_FULL_OF_PLAYERS          = -1300;//房间人数已满
    const FANTASY_ROOM_OUT_OF_DATE              = -1301;//不是房间开放时间(未开放或者已截止)
    const FANTASY_ROOM_CLOSED                   = -1302;//房间已关闭
    const FANTASY_ROOM_NOT_EXISTS               = -1303;//房间不存在
    const FANTASY_ROOM_OUT_OF_PLAYER_TOP        = -1304;//超过单个玩家参与上限
    const FANTASY_ROOM_CREATE_MATCH_FAIL        = -1306;//下注失败
    const FANTASY_ROOM_TEAM_NOT_EXISTS          = -1307;//查无此阵容
    const FANTASY_ROOM_FULL_CANNOT_QUIT         = -1308;//房间人数已满，不能退出
    const FANTASY_ROOM_TEAM_CLOSED              = -1309;//阵容已关闭
    const FANTASY_ROOM_SOON_FULL_OF             = -1311;//超过房间投注上限
    const FANTASY_ROOM_PLAYER_IS_NOT_NOVICE     = -1333; // 此房间是新手房（进入房间的玩家非新手）
    const FANTASY_ROOM_EMPTY                    = -1400;//没有可以参与的房间
    const FANTASY_TEAM_MEMBER_NOT_ENOUGH        = -1403;//阵容球员不足
    const FANTASY_TEAM_MEMBER_POSITION_NULL     = -1404;//位置上没有球员
    const FANTASY_TEAM_MEMBER_NOT_EXISTS        = -1405;//球员不存在
    const FANTASY_TEAM_MEMBER_POSITION_ERROR    = -1406;//球员位置错误
    const FANTASY_TEAM_MEMBER_SALARY_MAX        = -1407;//球员工资已超过上限
    const FANTASY_TEAM_MEMBER_SAME_TEAM_NUM_MAX = -1408;//同球队球员超过上限
    const FANTASY_TEAM_MEMBER_MATCH_STARTED     = -1409;//球员已经开始比赛
    const FANTASY_TEAM_NOT_EXISTS               = -1410;//阵容不存在
    const FANTASY_TEAM_EDIT_HAS_EXISTS          = -1411;//阵容已存在
    const FANTASY_TEAM_MEMBER_REPEATED          = -1416;//球员重复


    const REWARD_NOT_EXISTS = -1502;//奖励不存在
    const REWARD_HAS_DRAW   = -1504;//奖励已领取
    const REWARD_CONDITION_NUM_NOT_ENOUGH   = -1505;//不满足领奖条件
    const REWARD_MUST_BE_CHECK   = -1506;//请先选择终极奖励

    // 商城相关
    const SHOP_NOT_EXISTS               = -1701;//商品不存在或者已下架
    const SHOP_OUT_OF_LIMIT             = -1702;//已达个人限购数量上限
    const SHOP_SELL_OUT                 = -1709;//商品已售罄
    const SHOP_OUT_OF_DATE              = -1710;//限时商品已下架
    const SHOP_CONDITION_NUM_NOT_ENOUGH = -1711;//购买条件未达成

    //月卡
    const MONTH_CARD_NOT_BUY      = -1801;   //还没购买过月卡
    const MONTH_CARD_HAS_EXPIRE   = -1802;   //月卡已经过期
    const MONTH_CARD_RECEIVED     = -1803;   //已经领取过月卡奖励
    const MONTH_CARD_NOT_EXIST    = -1804;   //月卡不存在
    const MONTH_CARD_ONLY_BUY_ONE = -1805; //活动月卡只能购买一次
    const MONTH_CARD_BUY_LIMIT    = -1806; //已达最大购买次数
    const MONTH_CARD_NOT_EXPIRE   = -1807; //月卡未过期,不可续费

    //转盘
    const WHEEL_CLOSE = -1901;//转盘已关闭
    const WHEEL_NOT_EXIST = -1902;  // 抽奖不存在
    const WHEEL_OUT_OF_LIMIT = -1903;//已达本期抽奖上限
    const WHEEL_RECEIVE_NUM_NO = -1904;//转盘次数不足
    const WHEEL_FAIL = -1905;  // 抽奖失败

    //球馆
    const STADIUM_BUILD_ING                = -2000;//建造中
    const STADIUM_BUILD_END                = -2001;//已完成建造
    const STADIUM_BUILD_MAX                = -2002;//已达最大等级
    const STADIUM_BUILD_EX_TIME            = -2003;//已达建造队列上限
    const STADIUM_BUILD_UN                 = -2004;//未开始建造
    const STADIUM_BUILD_LEVEL_LIMIT        = -2005;//%s等级达到%s级可建造
    const STADIUM_BUILD_PLAYER_LEVEL_LIMIT = -2006;//玩家等级未达到
    const STADIUM_BUILD_UNCANCEL           = -2007;//没有建造中的建设
    const STADIUM_SIGING_LIMIT             = -2008;//不满足签约条件
    const STADIUM_BUILD_MASCOT_UN          = -2009;//吉祥物不存在
    const STADIUM_BUILD_MASCOT_LOCK        = -2010;//吉祥物未解锁
    const STADIUM_BUILD_ADVERTISER         = -2011;//广告不存在
    const STADIUM_BUILD_MASCOT_UNCHANGE    = -2012;//未更换吉祥物
    const STADIUM_SEASON_UN                = -2013;//未加入赛季
    const STADIUM_BUILD_NUM_LIMIT          = -2014;//%s个数达到%s个可签约
    const STADIUM_SEASON_LIMIT             = -2015;//未达到指定段位
    const STADIUM_ADVERSITER_PRICE         = -2016;//无法生成广告商报价
    const STADIUM_ADVERSITER_NOT_EXIST     = -2017;//广告商不存在
    const STADIUM_MATERIAL_PROGRESS_LACK   = -2018;//材料升级进度不足
    const STADIUM_FACILITIES_NOT_EXIST     = -2019;//设施不存在
    const STADIUM_RESOURCE_LEVEL_MAX       = -2020;//经验已满
    const STADIUM_MATERIAL_LACK            = -2021;//材料不足
    const STADIUM_FLOOR_NO                 = -2022;//地板不存在
    const STADIUM_FLOOR_RESOURCE           = -2023;//非资源类型地板不能购买
    const STADIUM_FLOOR_EXIST              = -2024;//已获得过该地板
    const STADIUM_FLOOR_ERROR              = -2025;//获得地板失败
    const STADIUM_FLOOR_UN                 = -2026;//未获得该地板
    const STADIUM_SHOP_FUND_PRICE_LESS     = -2027;//资金不足
    const STADIUM_SHOP_GOODS_NO_PERMISSION = -2028;//无法购买该商品
    const STADIUM_SHOP_COUNTER_NOT_UNLOCK  = -2029;//柜台未解锁
    const STADIUM_SHOP_COUNTER_NOT_UNLOCK_NUM = -2030;//解锁的柜台数量不足
    const STADIUM_SHOP_GOODS_STOCK_EXIST   = -2031;//每周只能进货一次
    const STADIUM_SHOP_NOT_LEVEL_UP        = -2032;//不满足升级条件
    const STADIUM_SHOP_LEAVE_MAX           = -2033;//超出库存上限
    const STADIUM_SHOP_NOT_EXIST           = -2034;//商品不存在
    const STADIUM_SHOP_EXISTS_STOCK        = -2035;//该商品已上架
    const STADIUM_SHOP_NOT_TIME            = -2036;//不在上架时间
    const STADIUM_FLOOR_ACHIEVEMENT_NOT_EXIST = -2037;//地板成就不存在
    const STADIUM_FLOOR_ACHIEVEMENT_RECEIVED  = -2038;//地板成就已领取
    const STADIUM_RECRUIT_END              = -2039;//招聘不存在或已结束
    const STADIUM_RECRUIT_NOT_END          = -2040;//招聘未结束
    const STADIUM_RECRUIT_PEOPLE_NOT_EXIST  = -2041;//应聘人员不存在
    const STADIUM_RECRUIT_PEOPLE_SIGNEND   = -2042;//应聘人员已签约
    const STADIUM_RECRUITING               = -2043;//正在招聘中
    const STADIUM_RECRUIT_PEOPLE_NOT_SIGN  = -2044;//签约人员不存在
    const STADIUM_RECRUIT_OLD_PERIOD_EXIT  = -2045;//存在上一期应聘人员
    const STADIUM_RECRUIT_SIGN_POSITION_LESS = -2046;//职位数量不足
    const STADIUM_RECRUIT_PEOPLE_NOT_RESIGN  = -2047;//在职人员不存在
    const STADIUM_RECRUIT_PEOPLE_EXPIREING     = -2048;//在职中无法续约
    const STADIUM_RECRUIT_PEOPLE_NOT_EXPIRED_PROMOTION = -2049;//离职人员无法升职
    const STADIUM_RECRUIT_SELF_PEOPLE_NOT_PROMOTION = -2050;//当前人员已是最高职位
    const STADIUM_RECRUIT_PEOPLE_CANDIDATE_EXIST = -2051;//候选人已存在
    const STADIUM_RECRUIT_SIGN_CANDIDATE_LESS = -2052;//候选职位数量不足
    const STADIUM_RECRUIT_PEOPLE_CANDIDATE_NOT_EXIST = -2053;//候选人不存在
    const STADIUM_RECRUIT_PEOPLE_SIGN_NOT_DISMISS = -2054;//正式员工无法解聘
    const STADIUM_EVENT_NOT_EXIST = -2055;//事件不存在
    const STADIUM_EVENT_REWARDED = -2056;//事件奖励已领取
    const STADIUM_RECRUIT_APPLICATION_PEOPLE_NOT_EXIST = -2057;//暂无应聘人员
    const STADIUM_UNLOCK_WHERE =                 -2058;//未达到解锁条件

    const ACTIVITY_NOT_REWARD          = -4001;  //奖励不存在
    const ACTIVITY_NOT_ENOUGH          = -4002;  //不满足领奖条件
    const ACTIVITY_REWARD_NOT_BEGIN    = -4003;  //领奖时间错误(未开始或已结束)
    const ACTIVITY_REWARD_RECEIVED     = -4004;  //已领取该奖励
    const ACTIVITY_NOT_BEGIN           = -4005;  //活动未开始
    const ACTIVITY_HAS_END             = -4006;  //活动已结束
    const ACTIVITY_HAS_JOIN            = -4007;  //活动已参与
    const ACTIVITY_NOT_EXIST           = -4008; // 活动不存在
    const ACTIVITY_CONFIG_ERROR        = -4009; //活动配置错误
    const ACTIVITY_ACTIVE_ENOUGH       = -4010; //活跃度不足
    const ACTIVITY_REWARD_NOT_FINISH   = -4011; //目标未达成
    const ACTIVITY_FUND_BUY_ONLY_ONCE   = -4012; //基金已购买
    const STAGE_CHALLENGE_BUY_TIMES    = -4013; // 已达到购买上限
    const STAGE_CHALLENGE_BUY_DAY_TIME = -4014; // 今日已达到购买上限
    const ACTIVITY_GIFT_BUYED_CANNOT_ONEKEY   = -4015; //部分礼包已购买，无法一键购买
    const ACTIVITY_IS_LOCK             = -4016; //活动未解锁
    const ACTIVITY_IS_UNLOCK           = -4017; //活动已解锁
    const ACTIVITY_SIGN_DAY_ERROR       = -4018;//请先完成前一天的签到
    const ACTIVITY_SIGN_DAY_SHORT       = -4019;//签到天数不足
    const ACTIVITY_SHOOTING_TRAINING_MAX_TIMES = -4020;//投篮次数大于当前等级次数
    const ACTIVITY_SIGN_REPEAT = -4021;//不能重复签到
    const ACTIVITY_SCORE_SHORT    = -4022;//体力不足
    const ACTIVITY_SHOOTING_TRAINING_LESS_TIMES = -4023;//投篮次数不足
    const ACTIVITY_BUSINESS_BUYED = -4024;//今日已投资
    const ACTIVITY_BUY_RISH_FAILED = -4025;//购买失败，请重试
    const ACTIVITY_BUSINESS_REWARD_NOT_BEGIN = -4026;//未到领奖开始时间
    const ACTIVITY_CHEQUER_PASS = -4027;//本轮已集结完毕
    const ACTIVITY_CHEQUER_FAIL = -4028;//集结失败 请重试
    const ACTIVITY_CHEQUER_NOT_PASS = -4029;//上一轮未通关
    const ACTIVITY_CHEQUER_MAX = -4030;//已全部集结完毕
    const ACTIVITY_BUSINESS_BUY_END = -4031;//投资已结束
    const ACTIVITY_ROUND_END             = -4032;  //本轮已结束
    const ACTIVITY_CHEQUER_EMPTY_REWARD = -4033;//请先选择本轮奖励
    //开启次数不足
    const ACTIVITY_OPEN_NUM_LESS = -4037;//开启次数不足
    const ACTIVITY_OPEN_FAIL = -4038;//开启失败
    const ACTIVITY_RESET_EMPTY = -4039;//无需重置

    //许愿卡包活动
    const WISH_CARD_SHOP_NUM_LIMIT = -4042;//许愿次数已达上限


    const CARD_SHOP_NOT_START                    = -4251;  // 卡包未开始
    const CARD_SHOP_END                          = -4252;  // 卡包已结束
    const CARD_SHOP_CLOSE                        = -4253;  // 卡包已关闭
    const CARD_SHOP_NOT_EXIST                    = -4254;  // 卡包不存在
    const CARD_SHOP_NO_MORE                      = -4256;  // 抽卡次数已耗尽
    const CARD_SHOP_FAILURE                      = -4257;  // 抽卡失败
    const CARD_SHOP_REMAIN_FREE_COUNT_NOT_ENOUGH = -4258;  // 免费抽卡次数不足
    const CARD_SHOP_REWARD_HUNDRED_VIP_NOT_ENOUGH = -4259;  //vip权限不足

    // 关卡相关
    const STAGE_FIGHT_PRE_ERROR           = -4619; //关卡前置条件未达成
    const STAGE_LINEUP_EMPTY              = -4620; //关卡阵容为空
    const STAGE_REWARD_HAS_GIAN           = -4621; //关卡任务奖励已领取
    const STAGE_CONDITION_NUM_NOT_ENOUGH  = -4622; //领取任务奖励条件未达成
    const STAGE_FAST_TRAIN_NUM_NOT_ENOUGH = -4623; //快速训练次数不足
    const STAGE_ON_HOOK_STAGE_NOT_ENOUGH  = -4624; //未通关可挂机的关卡
    const STAGE_CHAPTER_IS_NOT_SAME       = -4625; //非当前章节不可查看
    const STAGE_IS_NOT_SAME               = -4626; //非当前关卡不可查看
    const STAGE_HAS_FIGHT                 = -4627; //当前关卡已战斗过

    const STAGE_TRAIN_MUST_FREE                  = -4629; //征程训练赛有免费次数
    const STAGE_TRAIN_FREE_NUM_NOT_ENOUGH        = -4630; //征程训练赛免费次数不足
    const STAGE_TRAIN_ROLLING_VIP_NOT_ENOUGH     = -4631; //未达到碾压所需VIP等级
    const STAGE_TRAIN_ROLLING_NO                 = -4632; //不可碾压
    const STAGE_TRAIN_ROLLING_ABILITY_NOT_ENOUGH = -4633; //战力未达标
    const STAGE_TRAIN_FIGHT_IS_NOT_FINISH        = -4634; //当前等级关卡未全部通关
    const STAGE_TRAIN_UPGRADE_ATTR_NOT_ENOUGH    = -4635; //十维属性未达标
    const STAGE_TRAIN_ENERGY_BUY_NUM_NOT_ENOUGH  = -4636; //可购买次数不足
    const STAGE_TRAIN_UPGRADE_LEVEL_MAX          = -4637; //已达最高等级
    const STAGE_TRAIN_SWEEP_LEVEL_NOT_ENOUGH     = -4638; //训练赛等级未达到
    const STAGE_TRAIN_FIGHT_NUM_NOT_ENOUGH       = -4639; //挑战次数不足


    //卡牌
    const CARD_NOT_EXISTS                   = -8000;//卡牌不存在
    const PLAYER_CARD_NOT_EXISTS            = -8001; //用户卡牌不存在
    const PLAYER_CARD_TYPE_NOT_IDENTICAL    = -8002;//卡牌类型不一致
    const PLAYER_CARD_ILLEGAL               = -8003;//无效的用户卡牌
    const PLAYER_CARD_STAR_ERROR            = -8004;//卡牌升星失败，超过最大升星级别
    const PLAYER_CARD_IS_PLAYING            = -8005;//卡牌使用中
    const CARD_PERIOD_LEAGUE_FULL           = -8006;//本期可建联盟达上限
    const PLAYER_CARD_FACTOR_IS_EXIST       = -8007;//已有的天赋不能重复添加
    const PLAYER_CARD_IS_LOCK               = -8008; //锁定的卡牌不能转化
    const PLAYER_CARD_STAR_CARDS_NOT_ENOUGH = -8009;//卡牌升星材料数不足
    const PLAYER_CARD_TASK_EMPTY            = -8010;//没有可领取的任务奖励
    const PLAYER_CARD_TASK_TOP              = -8011;//任务奖励已全部领完
    const PLAYER_CARD_STAR_IS_LOCK          = -8012; //锁定的卡牌不能升星
    const PLAYER_CARD_MAX_LEVEL             = -8013; //卡牌已达最大等级
    const PLAYER_CARD_POINTS_SHORT          = -8014; //卡牌可分配点数不足
    const PLAYER_CARD_DIST_POINTS_EMPTY     = -8015; //无需重置卡牌点数
    const PLAYER_CARD_LEVEL_EXP_SHORT       = -8017; //经验不足
    const PLAYER_CARD_IS_STAR               = -8018; //已升星的卡牌不能转化
    const PLAYER_CARD_IS_UPGRADE            = -8019; //已升级的卡牌不能转化
    const PLAYER_CARD_LEVEL_STAR_ERROR      = -8020; //卡牌星级不符
    const PLAYER_CARD_LEVEL_EMPTY           = -8021; //零级卡牌 无法传授等级
    const PLAYER_CARD_POINTS_LIMIT          = -8022; //此属性已分配点数达上限
    const PLAYER_CARD_POINTS_SAME           = -8023; //卡牌分配点数没有变化
    const PLAYER_CARD_INHERIT_ABILITY_LIMIT = -8024; //只能继承高战力卡牌
    const PLAYER_CARD_INHERIT_ONCE          = -8025; //单张卡牌只能继承一次
    const PLAYER_CARD_NOT_OWN               = -8026;//无法合成没有获得过的卡牌
    const PLAYER_CARD_LEVEL_LOW             = -8027; //无法传授低等级卡牌
    const PLAYER_CARD_HAS_SKILL             = -8028; //卡牌有装备的技能
    const PLAYER_CARD_STAR_OVER_FLOW        = -8029;//卡牌星级不符
    const PLAYER_CARD_MAX_LEVEL_LIMIT       = -8030; //超过卡牌最大等级
    const PLAYER_CARD_MEMEBR_DIFF           = -8031;//卡牌球员不一致
    const PLAYER_CARD_INHERIT_QUALITY_ERROR = -8032; //卡牌品质不符
    const PLAYER_CARD_FURTHER               = -8033; //已进修的卡牌不能转化
    const PLAYER_CARD_HAS_BADGE             = -8034; //卡牌已装备徽章无法操作


    const LINEUP_CARD_POSITION_DIFF            = -8101;  // 卡牌位置不一致
    const LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID  = -8102;  // 同一个球员不能出现在一套阵容中
    const LINEUP_CARD_STARTERS_EMPTY           = -8103;  // 主力不允许为空
    const LINEUP_CARD_POS_EMPTY                = -8104;  // 阵容不完整
    const LINEUP_TYPE_ERROR                    = -8111;  // 阵容类型错误
    const LINEUP_EMPTY_POS_SET_MATCH_TIME      = -8150;  // 空位置不允许设置上场时间
    const LINEUP_STARTERS_MATCH_TIME_LOW       = -8151;  // 首发球员上场时间不能低于24分钟
    const LINEUP_BENCH_PALYERS_MATCH_TIME_HIGH = -8152;  // 替补球员上场时间不能高于24分钟
    const LINEUP_MATCH_TIME_ERROR              = -8153;  // 出场时间有剩余
    const LINEUP_MATCH_TIME_POS_EMPTY_TIME     = -8154;  // 出场时间最低为1分钟
    const LINEUP_ACTIVITY_DIFF                 = -8155;  // 活动阵容异常
    const LINEUP_MIN_ABILITY_LIMIT             = -8156;  // 不满足阵容最低战力
    const LINEUP_IS_INVALID                    = -8157;  // 阵容已失效

    const LINEUP_CARD_ALREADY_LINEUP = -8204;  // 卡牌已上阵
    const LINEUP_POS_ERROR           = -8205;  // 阵容位置有误
    const LINEUP_MAX_LIMIT           = -8206;  // 阵容数达上限
    const LINEUP_NOT_EXIST           = -8207;  // 阵容不存在
    const LINEUP_NOT_FULL            = -8208;  // 阵容不完整
    const LINEUP_NOT_TACTICS         = -8209;  // 请设置战术
    const LINEUP_NUM_ERROR           = -8210;  // 阵容数量错误

    //活跃系统
    const ACTIVE_TASK_PROGRESS_LESS = -8301;//请先完成任务
    const ACTIVE_TASK_IS_FINISHED   = -8302;//任务已完成
    const ACTIVE_ONLY_BUY_ONE       = -8303;//不能重复购买

    const LINEUP_TACTICS_USEING            = -8401;  // 战术已使用
    const LINEUP_TACTICS_MAX_LEVEL         = -8402;  // 战术已达最大等级
    const LINEUP_TACTICS_EXP_SHORT         = -8403;  // 战术经验不足
    const LINEUP_TACTICS_RESET_LEVEL_SHORT = -8404;  // 重置战术等级不足
    const LINEUP_TACTICS_EXP_ITEM_SHORT    = -8405;  // 战术经验道具不足
    const LINEUP_TACTICS_EXP_MAX           = -8406;  // 战术经验已满
    const TACTICS_EXP_ITEM_EMPTY           = -8407;//没有可以使用的战术经验
    const TACTICS_STYLE_USEING             = -8408;//战术风格已使用
    const TACTICS_UNLOCKED                 = -8409;//战术已解锁
    const TACTICS_LOCKED                   = -8410;//战术未解锁

    const ACHIEVEMENT_LEVEL_NOT_ENOUGH         = -8501; //成就等级未达到领奖要求
    const ACHIEVEMENT_LEVEL_REWARD_HAS_GIAN    = -8502; //成就等级奖励已领取
    const ACHIEVEMENT_REWARD_HAS_GIAN          = -8503; //成就奖励已领取
    const ACHIEVEMENT_CONDITION_NUM_NOT_ENOUGH = -8504; //领取成就奖励条件未达成

    const PVE_MATCH_NOT_FINISH         = -8601; //挑战赛已匹配
    const PEV_MATCH_NUM_LIMIT          = -8602; //今日挑战次数已达上限
    const PEV_MATCH_FAIL               = -8603;//匹配失败，请重试
    const PEV_MATCH_FINISH             = -8604;//本次匹配已结束，请重新匹配
    const PEV_MATCH_PERIOD_FINISH      = -8605;//本周匹配已截止
    const PEV_MATCH_NO_NEED_RESET      = -8606;//今日挑战次数未用完
    const PEV_MATCH_RESET_LIMIT        = -8607;//今日重置次数已达上限
    const PEV_MATCH_POINTS_SHORT       = -8608;//挑战积分不足
    const PEV_MATCH_POINTS_REWARDED    = -8609;//奖励已领取
    const PVE_MATCH_NOT_JOIN           = -8610; //挑战次数不足
    const PVE_MATCH_DAILY_REWARDED     = -8611; //奖励已领取
    const PVE_MATCH_FIGHT_ERROR        = -8612; //挑战失败，请重试
    const PEV_MATCH_BUY_NUM_LIMIT      = -8613; //今日购买挑战次数已达上限
    const LADDER_CANNOT_CHALLENGE_SELF = -8620; //不能挑战自己

    const CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH = -8701; //VIP等级不够
    const CP_CARD_VIP_REWARD_LEVEL_RECEIVED   = -8702; //VIP等级奖励已领取
    const CP_CARD_VIP_REWARD_BOSS_RECEIVED    = -8703; //今日VIP Boss挑战币已领取
    const CP_CARD_VIP_DAILY_REWARD_RECEIVED   = -8704; //VIP每日奖励已领取
    const CP_CARD_VIP_REWARD_GIFT_BUYED       = -8705; //VIP礼包已购买

    const CP_CARD_NATION_NOT_EXISTS = -8801;//本届大赛尚未生成
    const CP_CARD_NATION_COUNTRY_NOT_END = -8802;//县大赛尚未结束
    const CP_CARD_NATION_DRAW_END = -8803;//抽签已截止
    const CP_CARD_NATION_NOT_IN_FINAL = -8804;//未进入全国大赛
    const CP_CARD_NATION_DRAWED = -8805;//抽签已完成
    const CP_CARD_NATION_DRAW_FAIL = -8806;//抽签失败,请重试
    const CP_CARD_NATION_NOT_JOIN = -8807;//未获得本届参赛资格
    const CP_CARD_NATION_DRAW_FINISH = -8808;//抽签已结束
    const CP_CARD_NATION_COUNTRY_FINISHED = -8809;//县大赛已经结束
    const CP_CARD_NATION_COUNTRY_MATCH_NOT_BEGIN = -8810;//全国大赛尚未开始
    const CP_CARD_NATION_REWARD = -8811;//奖励已领取
    const CP_CARD_NATION_NOT_FINISH = -8812;//比赛未结束
    const CP_CARD_NATION_DRAW_NOT_START = -8813;//抽签未开始
    const CP_CARD_NATION_ODDS_END = -8814;//竞猜已截止
    const CP_CARD_NATION_ODDS_NOT_START = -8815;//竞猜未开始
    const CP_CARD_NATION_ODDS_MAX = -8816;//竞猜数量达上限
    const CP_CARD_NATION_CANNOT_ODDS = -8817;//您仍在本届赛事中 无法参与竞猜
    const CP_CARD_NATION_PLAYER_EMPTY = -8818;//获取玩家信息失败
    const CP_CARD_NATION_CAREER_SHORT = -8819;//不满足领奖条件
    const CP_CARD_NATION_CAREER_RECEIVE = -8820;//奖励已领取
    const CP_CARD_NATION_CAREER_RECEIVE_ALL = -8821;//没有可领取的奖励



    const MESSAGE_REWARD_EXPIRE = -8901;//奖励已过期
    const MESSAGE_REWARD_EMPTY  = -8902;//没有可以领取的奖励
    const MESSAGE_DELETE_EMPTY  = -8903;//没有可以删除的邮件

    //战斗
    const FIGHT_FAIL  = -9000;//战斗失败,请稍后重试

    //联盟-您离开联盟时间不足
    const SOCIETY_CREATE_TIME_CD                = -9101;//您离开联盟不足X小时，XX：XX后才能创建
    const SOCIETY_HAS_JOIN_CANNOT_CREATE        = -9102;//您已加入联盟,无法创建
    const SOCIETY_UNDER_MIN_LEVEL_CANNOT_CREATE = -9103;//球队等级不足
    const SOCIETY_USER_FULL                     = -9104;//联盟人数已满
    const SOCIETY_APPLY_ALREADY                 = -9105;//您的申请已提交, 请等待联盟批准
    const SOCIETY_NOT_JOIN_IN                   = -9106;//还未加入该联盟
    const SOCIETY_NAME_IS_EXISTS                = -9107;//联盟名称重复
    const SOCIETY_JOIN_TIME_CD                  = -9108;//您离开联盟不足X小时，XX：XX后才能加入
    const SOCIETY_APPLY_NUM_LIMIT               = -9109;//该联盟申请加入数量已达上限, 请稍候再试
    const SOCIETY_PLAYER_NOT_LEADER             = -9110;//不是联盟盟主, 无法进行次操作
    const SOCIETY_DEAL_APPLY_JOIN_TIME_CD       = -9111;//玩家离开联盟不足X小时，XX：XX后才能加入
    const SOCIETY_PLAYER_LEADER_CANNOT_QUIT     = -9112;//盟主无法退出, 请先移交职务
    const SOCIETY_WITHOUT_APPLY_INFO            = -9114;//查无申请记录
    const SOCIETY_APPLY_IS_EXPIRE               = -9115;//申请已过期
    const SOCIETY_NOT_EXISTS_OR_DISMISS         = -9116;//联盟不存在或者已经解散
    const SOCIETY_NAME_ERROR                    = -9117;//联盟名称不合法
    const SOCIETY_UPDATE_EMPTY                  = -9118;//没有内容修改
    const SOCIETY_HAS_JOIN_CANNOT_APPLY         = -9119;//您已加入联盟，不能再申请加入
    const SOCIETY_PLAYER_APPLY_NUM_LIMIT        = -9120;//您的申请数量已达上限
    const SOCIETY_DAY_CREATE_ONCE               = -9121;//每天只可交换一次联盟,明天再创建吧
    const SOCIETY_PLAYER_HAS_JOIN_CANNOT_JOIN   = -9122;//玩家已加入其他联盟
    const SOCIETY_SUB_LEADER_TWO_POS            = -9153;//设置副盟主名额不足
    const SOCIETY_QUIT_DAY_LIMIT                = -9156;//加入联盟失败!
    const SOCIETY_IS_SUB_LEADER                 = -9157;//已是副盟主
    const SOCIETY_LEADER_IS_NOT_CHANGE          = -9158;//盟主未改变
    const SOCIETY_APPLY_NOT_EXISTS              = -9160;//未申请加入该联盟
    const SOCIETY_NAME_NOT_CHANGE               = -9161;//名称未改变
    const SOCIETY_INHERIT_LEADER_ERROR          = -9162;//不符合继承要求
    const SOCIETY_INHERIT_ALREADY_APPLY         = -9163;//已申请继承
    const SOCIETY_SIGN_LIMIT_NUM                = -9170;//签到已达每日上限
    const SOCIETY_SIGN_TASK_REWARD_HAS_GIAN     = -9171; //签到任务奖励已领取
    const SOCIETY_SIGN_TASK_NUM_NOT_ENOUGH      = -9172; //领取签到任务奖励条件未达成
    const SOCIETY_PURCHASE_NOT_EXIST            = -9180;//联盟采购未刷新，请稍后重试
    const SOCIETY_PURCHASE_ALREADY_BARGAIN      = -9181;//今日已砍价
    const SOCIETY_PURCHASE_BARGAIN_NOT_START    = -9182;//砍价未开始
    const SOCIETY_PURCHASE_BARGAIN_IS_END       = -9183;//砍价已结束
    const SOCIETY_PURCHASE_MAX_NUM              = -9184;//砍价人数已超上限
    const SOCIETY_PURCHASE_BUY_NOT_START        = -9185;//未到购买开始时间
    const SOCIETY_PURCHASE_BUY_IS_END           = -9186;//购买时间已结束
    const SOCIETY_PURCHASE_ALREADY_BUY          = -9187;//今日已购买
    const SOCIETY_RECHARGE_REWARD_HAS_GIAN      = -9188; //充值奖励已领取
    const SOCIETY_RECHARGE_NUM_NOT_ENOUGH       = -9189; //充值奖励条件未达成
    const SOCIETY_SPEAK_MESSAGE_LENGTH_LIMIT    = -9190; //聊天内容过长
    const SOCIETY_SPEAK_MESSAGE_EMPTY           = -9191; //聊天内容为空
    const SOCIETY_FORGE_TIME_NOT_START          = -9200;//打造未开始
    const SOCIETY_FORGE_TIME_IS_OVER            = -9201;//打造已结束
    const SOCIETY_FORGE_PART_LEVEL_IS_HIGH      = -9202;//部件等级高于奖杯等级
    const SOCIETY_FORGE_PART_LEVEL_IS_MAX       = -9204;//部件等级已达顶级
    const SOCIETY_FORGE_CUP_REWARD_IS_EMPTY     = -9205;//联盟奖杯奖励已领完
    const SOCIETY_FORGE_CUP_REWARD_NO_IS_GAIN   = -9206;//该位置奖励已被领取
    const SOCIETY_FORGE_CUP_REWARD_TIME_OUT     = -9207;//非领奖时间内不可领奖
    const SOCIETY_FORGE_FIRST_NOT_SAME          = -9208;//首次打造所在联盟和当前联盟不一致
    const SOCIETY_FORGE_CUP_REWARD_NOT_ENOUGH   = -9209;//今日联盟打造度不足%s，无法获得展示奖励
    const SOCIETY_RED_PACKET_NUM_NOT_ENOUGH     = -9210;//红包已被领完
    const SOCIETY_RED_PACKET_HAS_GAIN           = -9211;//已领取过该红包

    //背包
    const BAG_MAX_LIMIT_UES_NUM = -40001;//超过单次使用上限
    const ITEM_NOT_ENOUGH       = -200;//道具数量不足
    const ITEM_EXPIRE       = -201;//道具已过期
    const ITEM_NO_EXPIRE       = -40002;//只能回收或丢弃过期道具

    //联赛
    const SEASON_HAS_JOIN = -3001;  //已经加入赛季
    const SEASON_NOT_JOIN = -3002;  //还没有加入赛季
    const SEASON_CANNOT_GIFT = -3003;  //无法对次日及之后的比赛进行送礼
    const SEASON_GIFT_FINISHED = -3004;  //活动已结束,无法执行该操作
    const SEASON_FULL = -3005;  //本赛季人数已满
    const SEASON_AUCTION_SUCCESS = -3006;  //已完成竞拍
    const SEASON_AUCTION_SELF = -3007;  //不能连续参与竞拍
    const SEASON_AUCTION_TIMEOUT = -3008;  //已过竞拍时间
    const SEASON_AUCTION_PRICE_FRESH = -3009;  //竞拍价格有变动
    const SEASON_ALLSTAR_LINEUP_NOT_EXISTS = -3010;  //阵容还未生成
    const SEASON_CANNOT_SEND_GIFT = -3011;  //该类型比赛不支持送礼物

    //好友
    const FRIEND_PLAYER_NOT_EXISTS        = -9301;//好友昵称不存在
    const FRIEND_PLAYER_APPLIED           = -9302;//24小时内请不要重复申请
    const FRIEND_PLAYER_NOT_APPLY         = -9303;//还没有申请过加入好友
    const FRIEND_PLAYER_HAS_FRIEND        = -9304;//好友已添加
    const FRIEND_PLAYER_APPLY_HAS_MAX     = -9305;//对方好友申请已达上限
    const FRIEND_PLAYER_LIMIT             = -9306;//自己好友已达上限
    const FRIEND_PLAYER_OTHER_LIMIT       = -9307;//对方好友已达上限
    const FRIEND_PLAYER_FIGHT_LIMIT       = -9308;//自己已达今日最大挑战次数
    const FRIEND_PLAYER_OTHER_FIGHT_LIMIT = -9309;//对方已达今日最大挑战次数
    const FRIEND_PLAYER_APPLY_NULL        = -9310;//暂无好友申请
    const FRIEND_PLAYER_CANT_SELF         = -9311;//不能邀请自己
    const FRIEND_PLAYER_ACCEPT_FAIL       = -9312;//添加好友失败
    const FRIEND_PLAYER_NOT_FRIEND        = -9313;//不是您的好友
    const FRIEND_PLAYER_IS_GUEST          = -9314;//对方不允许添加好友
    const FRIEND_PLAYER_CANCEL_FIGHT      = -9315;//对方已取消切磋
    const FRIEND_PLAYER_NOT_IN_SERVER = -9316;//只能添加本服玩家

    //球队皮肤
    const TEAM_SKIN_ALREADY_HAS        = -9400;//已拥有此皮肤
    const TEAM_SKIN_TIME_NOT_START     = -9401;//皮肤未开始售卖
    const TEAM_SKIN_TIME_IS_OVER       = -9402;//皮肤售卖已结束
    const TEAM_SKIN_NOT_HAS            = -9403;//未拥有此皮肤
    const TEAM_SKIN_IS_USED            = -9404;//皮肤使用中
    const TEAM_SKIN_NOT_ALLOW_BUY      = -9405;//皮肤不允许购买

    #首充
    const ACTIVITY_FIRST_PAY_ONE = -9500; //已购买过首充
    const ACTIVITY_NOT_BUY       = -9501; //未购买首充
    const ACTIVITY_PRE_NOT_BUY   = -9502; //前置首充礼包未购买

    const CP_CARD_PEV_BOSS_NOT_START               = -9601;//Boss赛尚未开始
    const CP_CARD_PEV_BOSS_FINISHED                = -9602;//Boss赛已结束
    const CP_CARD_PEV_BOSS_REFREAH_FAIL            = -9603;//Boss刷新中,请稍候
    const CP_CARD_PEV_BOSS_DEAD                    = -9604;//Boss已死
    const CP_CARD_PEV_BOSS_WAIT_ONLINE             = -9605;//上一次击杀尚未结束
    const CP_CARD_PEV_BOSS_FREE                    = -9606;//无需冷却
    const CP_CARD_PEV_BOSS_COOLING                 = -9607;//冷却中
    const CP_CARD_PEV_BOSS_WAIT_FREAH              = -9608;//Boss刷新中,请稍候
    const CP_CARD_PEV_BOSS_NOT_SHOW_HOUR           = -9609;//当前Boss未开启,请稍候
    const CP_CARD_PEV_BOSS_DAILY_BUY_CHALLENGE_TOP = -9610;//今日购买量已达上限
    const CP_CARD_PEV_BOSS_FRESH                   = -9611;//Boss已刷新, 请重新挑战
    const CP_CARD_PEV_BOSS_STATE_IS_CLOSE          = -9612;  //功能已经关闭
    const CP_CARD_PEV_BOSS_AUTO_NOT_COOL           = -9613;  //自动挑战Boss中,无法手动冷却
    const CP_CARD_PEV_BOSS_NOT_AUTO_LIST           = -9614;  //正在手动挑战中
    const CP_CARD_PEV_BOSS_AUTOING                 = -9615;  //当前自动挑战中
    const CP_CARD_PEV_BOSS_BUY_CHALLNGE_LIMIT      = -9616;  //超过单次购买挑战券上限
    const CP_CARD_PEV_BOSS_LEVEL_LIMIT             = -9617;  //等级不足，未解锁该boss
    const CP_CARD_PEV_BOSS_VIP_LIMIT               = -9618;  //等级不足，未解锁该boss
    const CP_CARD_PEV_BOSS_LOCK                    = -9619;  //未解锁该boss
    const CP_CARD_PEV_BOSS_KILL_DAY_LIMIT          = -9620;  //今日击退该boss次数达上限
    const CP_CARD_PEV_BOSS_ENERGY_SHORT            = -9621;  //精力值不足
    const CP_CARD_PEV_BOSS_GUID_FAIL               = -9622;  //邀请明星指导失败，请重试
    const CP_CARD_PEV_BOSS_AUTO_VIP_LIMIT          = -9623;  //等级不足
    const CP_CARD_PEV_BOSS_END                     = -9624;  //boss已离开
    const CP_CARD_PEV_BOSS_BUY_CHALLENGE_TOP        = -9625;//购买数量量已达上限
    const CP_CARD_PEV_BOSS_FRESH_FAIL               = -9626;//刷新BOSS失败
    const COACH_ABILITY_SHORT                      = -9627;//教练组战力低于BOSS教练组，无法挑战


    //卡册
    const CARD_BOOK_MEMBER_REWARD_HAS_GIAN        = -9700; //奖励已领取
    const CARD_BOOK_MEMBER_NOT_ENOUGH             = -9701; //未获得该卡牌
    const CARD_BOOK_LEVEL_NOT_ENOUGH              = -9702; //等级未达标
    const CARD_BOOK_LEVEL_REWARD_HAS_GIAN         = -9703; //奖励已领取
    const CARD_BOOK_TASK_REWARD_HAS_GIAN          = -9704; //任务奖励已领取
    const CARD_BOOK_TASK_REWARD_NOT_ENOUGH        = -9705; //任务奖励条件未达成

    const LINEUP_BUFF_NOT_EXIST                   = -9800; //暂无状态可操作

    const SOCIETY_GVG_ALREADY_JOIN_TEAM           = -9900;  //已经加入小队
    const SOCIETY_GVG_NOT_PERIOD                  = -9951;  //联盟对抗本期未开始
    const SOCIETY_GVG_NOT_TEAM_TIME               = -9952;  //联盟对抗已过组队时间
    const SOCIETY_HAS_MAX_TEAM                    = -9953;  //已达联盟小队创建上限
    const SOCIETY_GVG_HAS_JOIN_SAME_TEAM          = -9954;  //已经申请加入该小队
    const SOCIETY_GVG_CANT_OTHER_SOCIETY          = -9955;  //不是自己所在的联盟
    const SOCIETY_GVG_JOIN_MAX_TEAM               = -9956;  //申请小队的数量不能超过3个
    const SOCIETY_GVG_TEAM_LOCKED                 = -9957;  //小队操作失败,请稍后再试
    const SOCIETY_GVG_NOT_TEAM                    = -9958;  //还没有加入任何小队
    const SOCIETY_GVG_NOT_TEAM_LEADER             = -9959;  //权限不足,只有队长才能操作
    const SOCIETY_GVG_TEAM_MAX_MEMBER             = -9960;  //小队已经满员
    const SOCIETY_GVG_IN_TEAM                     = -9961;  //已加入联盟对抗小队,无法被踢出
    const SOCIETY_GVG_MAX_SHARE_TIMES             = -9962;  //今日已分享
    const SOCIETY_GVG_CANT_MORALE                 = -9963;  //非比赛期间,无法增加士气
    const SOCIETY_GVG_MORALE_MAX_LEVEL            = -9964;  //公会士气已达最大等级
    const SOCIETY_GVG_TEAM_NOT_EXIST              = -9965;  //小队已经解散

    //称号
    const TITLE_PURCHASED                         = -10001; //此称号已购买
    const TITLE_NOT_EXIST                         = -10002; //当前称号不存在
    const TITLE_LOCK                              = -10003; //已解锁格子数量不足(称号上阵的格子数不够)
    const TITLE_UN_BATTLE                         = -10004; //填充数量不满足
    const TITLE_OCCUPIED                          = -10005; //当前格子已被占用
    const TITLE_NOT_BUY                           = -10006;//此称号未购买

    //租借
    const PLAYER_CARDS_IS_LEASEING                 = -10101; //卡牌已出租
    const PLAYER_CARDS_LEASE_MAX                   = -10102; //卡牌租借数量已满
    const PLAYER_CARDS_ABILITY_LIMIT               = -10103; //卡牌战力不足
    const PLAYER_CARDS_LEASE_DIFF_SOCIETY          = -10104; //联盟不一致 无法交易
    const PLAYER_CARDS_LEASE_MAX_PRICE             = -10105; //当前已经是最高价
    const PLAYER_CARDS_LEASE_MAX_NUM               = -10106; //租借卡牌数量达上限
    const PLAYER_CARDS_QUALITY_LIMIT               = -10107; //卡牌品质不符
    const PLAYER_CARDS_VIP_LIMIT                   = -10108; //vip等级不足，无法竞价
    const PLAYER_CARDS_LEASEING_LINEUP             = -10109; //租借卡牌不能上阵
    const PLAYER_CARDS_LEASEING_END                = -10110; //竞价已结束

    //赛季闯关
    const SEASON_STAGE_IS_LOCKED               = -10151; //本章节未解锁
    const SEASON_STAGE_IS_JOINED               = -10152; //本章节已开启
    const SEASON_STAGE_NOT_JOIN                = -10153; //本章节未开启
    const SEASON_STAGE_SCHEDULE_NOT_END        = -10154; //常规赛未结束
    const SEASON_STAGE_NO_SCHEDULE             = -10155; //暂无赛程
    const SEASON_STAGE_SCHEDULE_END            = -10156; //常规赛已结束
    const SEASON_STAGE_ACHIEVE_SHORT           = -10157;//成就未完成
    const SEASON_STAGE_ACHIEVE_REWARDED        = -10158;//奖励已领取
    const SEASON_STAGE_IS_PASS                    = -10159; //赛季已通关
    const SEASON_STAGE_IS_END                     = -10160; //赛季已结束

    const UNIFORM_THEME_NOT_EXISTS                = -10170; //主题不存在
    const UNIFORM_THEME_NOT_START                = -10171; //主题未开始
    const UNIFORM_THEME_END                       = -10172; //主题已结束
    const UNIFORM_THEME_NUM_MAX                  = -10173; //开启次数达上限
    const UNIFORM_THEME_DRAW_FAILURE             = -10174;  // 开启失败
    const UNIFORM_STAR_MAX                       = -10175;  // 已达最大星级
    const UNIFORM_PIECE_SHORT                       = -10176;  //碎片数量不足
    const UNIFORM_SEASON_NOT_EXISTS                = -10177; //赛季不存在
    const UNIFORM_SHORT                          = -10178; //不满足领奖条件



    const NEED_PLATINA_LEVEL = -15000;//段位未达到进入名人堂商城


    //技能
    const CARD_SKILL_NOT_EXISTS        = -15001;//技能不存在
    const CARD_SKILL_IS_NOT_SELF       = -15002;//非当前用户技能
    const CARD_SKILL_ADVANCE_IS_MAX    = -15003;//已达进阶最高等级
    const CARD_SKILL_EQUIP_EMPTY       = -15004;//该卡牌未装备技能
    const CARD_SKILL_HAS_EQUIP         = -15005;//该技能已被装备
    const CARD_SKILL_BAR_ERROR         = -15006;//技能栏不匹配
    const CARD_SKILL_CARD_POS_IS_ERROR = -15007;//卡牌位置不符合装备
    const CARD_SKILL_EQUIP_DATA_EMPTY  = -15008;//要装备的技能为空
    const CARD_SKILL_BAR_NO_ERROR      = -15009;//技能栏号错误
    const CARD_SKILL_INTENSIFY_IS_MAX  = -15010;//已达强化最高等级


    //头像框
    const HEAD_FRAME_IS_USE = -15100;//头像框正在使用中
    const HEAD_FRAME_NO_HAVE = -15101;//头像框暂未获得

    //爬塔
    const TOWER_CURR_NOT_FINISH      = -15703; //请先完成前置关卡
    const TOWER_ALL_PASS             = -15704; //已全部通关
    const TOWER_NOT_ONE_PASS         = -15705; //暂无通关关卡，无需重置
    const TOWER_RESET_FAIL           = -15706; //重置失败
    const TOWER_CHALLENGE_TIMES_LEFT = -15707; //生命值未使用完，无需购买
    const TOWER_CHALLENGE_CANNOT_BUY = -15708; //无法购买生命值
    const TOWER_NOT_PASS_FLOOR       = -15709; //尚未通过本层
    const TOWER_FLOOR_BUFF_SELECTED  = -15710; //不能重复领取本层buff
    const TOWER_STAR_SHORT           = -15711; //星数不足
    const TOWER_CHALLENGE_ERROR      = -15712; //挑战失败 请重试
    const TOWER_SPOLIS_EMPTY         = -15713; //本层没有战利品
    const TOWER_DETAIL_EMPTY         = -15714; //查无挑战信息
    const TOWER_SWEEP_ALREADY        = -15715; //已经扫荡完毕
    const TOWER_BUFF_IS_SELECTED     = -15716; //不能重复选择
    const TOWER_FAIL_NUM_MAX         = -15717; //失败次数超出上限
    const TOWER_NOT_HAS_SWEPT        = -15718; //暂无可扫荡关卡
    const TOWER_RESET_NUM_MAX        = -15719; //重置次数已达上限
    const TOWER_STATE_NOT_EXIST      = -15720;//关卡不存在
    const TOWER_FLOOR_BUFF_NOT       = -15721;//不是本层BUFF
    const TOWER_FLOOR_SWEPT_REWARD_NOT_EXIST = -15722;//扫荡奖励不存在
    const TOWER_FLOOR_PRE_SWEPT      = -15723;//无法战斗，请先扫荡


    //天赋
    const FACTOR_STAR_LESS           = -15800; //星数不足
    const FACTOR_MASTER_UNLOCK_PRE_FLOOR           = -15801; //请先点亮上一层天赋

    //分享
    const SHARE_CHANNEL              = -15900;//非同一渠道
    const SHARE_USER                 = -15901;//同账号不能参与
    const SHARE_USED                 = -15902;//玩家已被邀请
    const SHARE_UNDEFINED_TYPE       = -15903;//未定义的类型
    const SHARE_UN_CODE              = -15904;//邀请码不存在
    const SHARE_BIND_EXIST           = -15905;//已存在绑定关系
    const SHARE_SERVER_EXIETS        = -15906;//其他服已存在相同绑定账号
    const SHARE_MUTUAL_BIND          = -15907;//不能相互绑定

    //每日累计充值
    const DAY_PAY_GEAR_NOT_ENOUGH    = -16001;//任务未达成

    //连锁礼包
    const ACTIVITY_GIFT_CHAIN_BUY_ONLY_ONCE = -16101;//只能购买一次
    const ACTIVITY_GIFT_CHAIN_LOCK = -16102; // 连锁礼包未解锁

    const ACTIVITY_MONOPOLY_LEVEL_MAX = -16201;//房子已达最大等级

    const ACTIVITY_GIFT_TIME_LIMIT_HAS_BUY = -16301;//只能购买一次
    const ACTIVITY_GIFT_TIME_LIMIT_BUY_LIMIT = -16302;//购买数量达上限


    //广告
    const AD_WATCH_NUM_LIMIT = -16401;//观看次数超限
    const WATCH_AD_TICKET_NOT_ENOUGH = -16402;//观影券不足
    const WATCH_AD_COOLING = -16403;//观影冷却中
    const AD_NOT_WATCH     = -16404;//未观看广告

    const NAME_MATCH_BID_NOT_START = -16501;//竞价未开启
    const NAME_MATCH_BID_END = -16502;//竞价已结束
    const NAME_MATCH_LAST_BID_SELF = -16503;//当前竞价人为本人
    const NAME_MATCH_LAST_BID_FINAL = -16504;//当前竞价已达最高价
    const NAME_MATCH_EXISTS = -16505;//冠名比赛已添加
    const NAME_MATCH_MATCH_ERROR = -16506;//比赛不存在
    const NAME_MATCH_POS_EMOPTY = -16507;//查无冠名位
    const SUBSCRIBE_MATCH_EXISTS = -16508;//比赛已订阅
    const SUBSCRIBE_MATCH_MAX = -16509;//今日订阅比赛数量已满
    const SHARE_MATCH_MAX = -16510;//今日分享比赛数量已达上限
    const SHARE_MATCH_CD = -16511; //分享比赛频繁，请稍后再试
    const SHARE_CODE_ERROR = -16512; //分享码错误或已过期

    const  SKIN_IS_HAVE = -16601;//已拥有该皮肤
    const  SKIN_NO_HAVE = -16602;//未拥有该皮肤
    const  SKIN_INVALID = -16603;//皮肤已过期
    const  SKIN_IS_SET  = -16604;//皮肤已装备

    //球队保卫战
    const TEAM_DEFENSE_TICKET_IS_ENOUGH                 = -17100; //体力充足
    const TEAM_DEFENSE_TICKET_NOT_ENOUGH                = -17201; //体力不足
    const TEAM_DEFENSE_CARD_MAX_LEVEL                   = -17302; //卡牌已达最大等级
    const TEAM_DEFENSE_UPGRADE_CARD_NOT_ENOUGH          = -17403; //升级所需技巧书不足
    const TEAM_DEFENSE_OPEN_BOX_COOLING                 = -17504; //宝箱冷却中
    const TEAM_DEFENSE_TEAM_IS_DIFF                     = -17605; //使用球队不符，无法上阵
    const TEAM_DEFENSE_OPEN_BOX_COOLING_END             = -17506; //宝箱冷却时间已结束
    const TEAM_DEFENSE_BUY_CHALLENGE_NUM_MAX             = -17507; //购买次数已达上限

    //活动关卡
    const ACTIVITY_STAGE_CHALLENGE_TIMES_NOT_ENOUGH    = -18001; //挑战次数不足
    const ACTIVITY_STAGE_NOT_CLEARANCE                 = -18002; //未通关不可扫荡
    const ACTIVITY_STAGE_REWARD_HAS_GIAN               = -18003; //任务奖励已领取
    const ACTIVITY_STAGE_CONDITION_NUM_NOT_ENOUGH      = -18004; //领取奖励条件未达成

    //圣诞大战
    const ACTIVITY_CHRISTMAS_VOTE_IS_END = -19001;//投票时间已截止

    //扭蛋活动
    const ACTIVITY_GACHAPON_NOT_DRAW = -19100;//无法抽取扭蛋
    const ACTIVITY_GACHAPON_REWARD_NOT = -19101;//没有可领取的奖励
    //招财进宝活动
    const ACTIVITY_AMASS_FORTUNES_BUY_NUM_EXIT = -19200;//购买挡位不存在
    const ACTIVITY_AMASS_FORTUNES_BUY_EXISTS   = -19201;//招财进宝的该挡位已购买过
    const ACTIVITY_AMASS_FORTUNES_BUY_END      = -19202;//剩余次数不足
    //盲盒
    const ACTIVITY_BLIND_BOX_NOT_EXIST         = -19301;//盲盒不存在
    const ACTIVITY_BLIND_BOX_DETAIL_NOT_LEAVE  = -19302;//盲盒已被抽完
    const ACTIVITY_BLIND_BOX_NUM_LESS          = -19303;// 盲盒内奖品不足
    const ACTIVITY_BLIND_BOX_REWARDED          = -19304;//奖励已领取
    const ACTIVITY_BLIND_BOX_REWARD_NOT_ENOUGH = -19305;//任务未达成

    //年度颁奖典礼
    const ANNUAL_AWARDS_VOTE_NOT_START                      = -19401; //投票时间未开始
    const ANNUAL_AWARDS_VOTE_END                            = -19402; //投票时间已截止
    const ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL               = -19403; //不好意思，你的备选名额未满，无法投票
    const ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST             = -19404; //所选卡牌不可重复
    const ANNUAL_AWARDS_VOTE_CARD_POSITION_ERROR            = -19405; //卡牌位置不正确

    const ACTIVITY_MINING_DIAMONDS_SCORE_LESS = -19501; //购买条件未达成
    const ACTIVITY_MINING_DIAMONDS_BUY_MAX_TIMES = -19502; //已达购买上限

    //星球抱团
    const STAR_HUDDLE_DEDUCTION_NUM_NOT_ENOUGH = -19600; //抵扣次数不足
    const STAR_HUDDLE_IS_NOT_OPEN = -19601; //请先开启


    //联合特训
    const ACTIVITY_UNION_TRAIN_NOT_GEN = -19700; //奖品数据有误
    const ACTIVITY_UNION_TRAIN_REWARD_NUM_ERROR = -19701; //转盘次数有误
    const ACTIVITY_UNION_TRAIN_RESET_ERROR = -19702; //转盘不需要重置

    //砸金蛋
    const ACTIVITY_EGG_REWARD_NOT_EXIST = -19800;//已获得全部奖励，请重置
    const ACTIVITY_EGG_REWARD_TEN_LESS  = -19801;//剩余奖励不足
    const ACTIVITY_EGG_NOT_RESET  = -19802;//您还未参与活动，无法进行重置

    //球迷巴士
    const FAN_BUS_IS_NOT_OPEN              = -19900; //请先开启游戏
    const FAN_BUS_PLATFORM_EXTRA_IS_MAX    = -19901; //站台数量已达上限
    const FAN_BUS_DEPART_IS_MAX            = -19902; //直接发车次数已达上限
    const FAN_BUS_DEPART_OVER              = -19903; //游戏已结束
    const FAN_BUS_DEDUCTION_NUM_NOT_ENOUGH = -19904; //抵扣次数不足

    const COACH_HEAD_COACH_NOT_EXIST = -20001;  //主教练不存在

    const CREATE_LINEUP_FAIL                            = -20101;  //创建阵容失败
    const DEADLINE_LEAGUE_CLOSE                         = -20102; //限时联赛未开启
    const DEADLINE_LEAGUE_PERIOD_CLOSE                  = -20103; //限时联赛房间未开启
    const DEADLINE_LEAGUE_JOIN_END_TIME                 = -20104; //报名时间已截止，请重新加入其它房间
    const DEADLINE_LEAGUE_LINEUP_NOT_CREATE             = -20105; //阵容未创建，无法加入房间
    const DEADLINE_LEAGUE_LINEUP_NOT_FULL               = -20106; //阵容不完整，无法加入房间
    const DEADLINE_LEAGUE_IS_JOIN                       = -20107; //已经加入过房间
    const DEADLINE_LINEUP_CARDS_ERROR                   = -20108; //限时联赛阵容卡牌不符
    const DEADLINE_TARGET_SHORT                         = -20109; //不满足领奖条件
    const DEADLINE_TARGET_RECEIVED                      = -20110; //奖励已领取
    const DEADLINE_DISABLE_COACH                        = -20111; //功能未开启(不能上阵教练卡牌)

    //足迹
    const FOOTPRINT_TASK_NOT_ACHIEVE                    = -20500; //未达成该任务
    const FOOTPRINT_TASK_NO_REPORT                      = -20501; //该任务没有战报可保留
    const FOOTPRINT_TASK_REPORT_HAS_RESERVE             = -20502; //战报已经保留
    const FOOTPRINT_TASK_REPORT_IS_EXPIRE_RESERVE       = -20503; //战报已过可保留时间

    const EXPIRE_BUY_TIME = 21000; //该物品已超过购买时间，无法购买

    const BALLOT_NOT_EXIST             = -20603; //票选房间不存在
    const BALLOT_END                   = -20604; //票选已结束
    const BALLOT_CARD_NOT_EXIST        = -20605; //票选卡牌不存在
    const BALLOT_CARD_OLNY             = -20606; //每日只能票选一次
    const BALLOT_RANK_LIST_SETTLEING   = -20607;//榜单结算期不能进行票选

    //竞技场
    const ARENA_OUT_OF_TIME = -21100;//不在时间段
    const ARENA_LINEUP_SAME_TEMPLATE_MEMBER = -21102;//同一个球员不能同时出现在一阵和二阵

    //教练位置解锁
    const COACH_POS_UNLOCK_LEVEL_NOT_ENOUGH = -22000;//球队等级不足
    const COACH_POS_ALREADY_UNLOCK          = -22001;//已解锁过该位置
    const COACH_POS_PREV_NOT_LOCK           = -22002;//请按顺序解锁



    //专精训练
    const CARD_TRAIN_MAX_LEVEL                          = -22301; //训练已达满级
    const CARD_TRAIN_MUST_UPGRADE                       = -22302; //必须先提升上限
    const CARD_TRAIN_NO_SLOT                            = -22303; //训练位不足
    const CARD_TRAIN_MAX_SLOT                           = -22304; //训练位已满，无法开启
    const CARD_TRAIN_HAS_FINISH                         = -22305; //训练已完成，无法关闭
    const CARD_TRAIN_NOT_FINISH                         = -22306; //卡牌专精训练中，无法执行该操作
    const CARD_OPTIONAL_REWARD_EMPTY                    = -22307; //请先选择奖励
    const CARD_OPTIONAL_REWARD_ERROR                    = -22308; //奖励不合法
    const CARD_TRAIN_POINT_LESS                         = -22309; //训练点数不足，请先重置

     const CARD_STORE_MEMBER_NUM_SHORT                         = -22321; //数量不足
    const CARD_STORE_MEMBER_NUM_REWARD                         = -22322; //已领奖

    const APPLY_LOGOFF_EXISTS                         = -22351; //注销账号已申请

    //翻牌
    const FLOP_MUST_REOPEN                  = -22352;//请重新开启翻牌
    const FLOP_SELECT_CARD_LIMIT            = -22353;//最多可选择3张卡牌
    const FLOP_SELECT_CARD_POS_EXIST        = -22354;//卡牌位置不可重复选择
    const FLOP_SELECT_CARD_ERROR            = -22355;//只可选择相邻位置的卡牌
    const FLOP_SELECT_CARD_UNFINISHED       = -22356;//翻牌未全部完成
    const FLOP_JOIN_MAX_NUM                 = -22357;//翻牌次数已达上限

    const LADDER_RESOURCE_LESS                = -22904;//资源不足

    const TEAM_TRAIN_SECRET_IS_KILLED        = -23304;//已被击杀
    const TEAM_TRAIN_SECRET_IS_NOT_PUSH      = -23305;//无法击杀
    const TEAM_TRAIN_SECRET_POWER_LESS       = -23306;//体力不足
    const TEAM_TRAIN_SECRET_UN_BUY_VIP       = -23307;//购买特权后可使用一路向前
    const TEAM_TRAIN_SECRET_ONKEY_LIMIT      = -23308;//训练度不足
    const TEAM_TRAIN_SECRET_NOT_TRIAL_CONDITION = -23309;//试用已结束
    const TEAM_TRAIN_SECRET_BIG_REWARD_NOT_KILL = -23310;//操作过快稍后领取
    const TEAM_TRAIN_SECRET_EMPTY = -23311;//操作过快稍后重试
    const TEAM_TRAIN_SECRET_SPACE_NOT_KILL      = -23210;//无法移动到该区域


    const COACH_ABSENT  = -24103;  //教练缺席

    //许愿宝箱
    const WISH_CHEST_HAS_SELECT_REWARD                    = -24320;//已经选择过奖励
    const WISH_CHEST_NOT_SELECT_REWARD                    = -24321;//未选择过奖励
    const WISH_CHEST_GUESS_LIMIT_NUM                      = -24322;//抽宝箱次数已达上限

    const BOSS_MOOD_NOT_EXIST                     = -25102;//BOSS不存在

    const ACTIVITY_THREE_POINT_POS_EXIST = -25201;//位置已抽取
    const ACTIVITY_THREE_POINT_GUESS_MAX = -25202;//已抽最大次数

    const LAST_DUNK_NOT_FINISH = -25301;//上一次灌篮尚未结束
    const DUNK_SELECT_MEMBER_FINISH = -25302;//已经选择过球员
    const DUNK_IS_FINISHED = -25303;//本次灌篮已结束
    const DUNK_FAILED = -25305;//本次扣篮失败，请重试
    const DUNK_ACHIEVE_NOT_FINISH = -25306;//未完成此成就
    const DUNK_ACHIEVE_IS_RECEIVED = -25307;//奖励已领取
    const DUNK_ROLL_REWARD_FAIL = -25308;//本次扣篮奖励发送失败，请重试
    const DUNK_REWSRD_SCORE_TIMES_LIMIT = -25309;//兑换次数已达上限！
    const DUNK_UNSELECT_MEMBER = -25310;//请先选择球员！
    const DUNK_NOT_START = -25311;//尚未参与比赛

    //卡牌球员特训
    const CP_PLAYER_CARD_TRAINING_CLOSED                        = -25400;//球员特训已关闭
    const CP_PLAYER_CARD_TRAINING_POTENTIAL_STAGE_IS_NOT_MAX    = -25401;//潜力阶段未满
    const CP_PLAYER_CARD_TRAINING_NO_NUM                        = -25402; //今日卡牌提升次数已达上限
    const CP_PLAYER_CARD_TRAINING_LOCK_ALL                      = -25403; //属性全部锁定,无法提升
    const CP_PLAYER_CARD_TRAINING_TEMP_INFO_ERROR               = -25404; //玩家特训信息无效
    const CP_PLAYER_CARD_TRAINING_RECALL_MAX_NUM                = -25405; //回溯数量超过限制
    const CP_PLAYER_CARD_TRAINING_QUALITY_NOT_ENOUGH            = -25406; //球员品质不足，需要巅峰或传奇
    const CP_PLAYER_CARD_TRAINING_SCORE_NOT_ENOUGH              = -25407; //球员评分不足105
    const CP_PLAYER_CARD_TRAINING_CANT_CONSUME                  = -25408; //潜能训练中的卡牌不能被消耗

    const GREAT_DISCOUNTS_SEQUENCE_BUY                          = -25501;//前一个奖励未领取

    //发红包
    const RED_PACKET_SEND_DAY_MAX_NUM           = -26500; //今日发红包次数已达上限
    const RED_PACKET_SEND_NUM_ERROR             = -26501; //发红包个数错误
    const RED_PACKET_SEND_AMOUNT_ERROR          = -26502; //发红包金额错误
    const RED_PACKET_SEND_ERROR                 = -26503; //发红包异常
    const RED_PACKET_ROB_OVER                   = -26504; //红包已抢完
    const RED_PACKET_NOT_EXIST                  = -26505; //红包不存在
    const RED_PACKET_ROB_DAY_MAX_NUM            = -26506; //今日抢红包次数已达上限
    const RED_PACKET_HAS_ROB                    = -26507; //已抢过该红包


    //球星生涯
    const STAR_CAREER_MISSION_MISS       = -26700;//未达到晋级条件
    const STAR_CAREER_NO_FIND_MEMBER     = -26701;  //未找到球星
    const STAR_CAREER_MUST_UPGRADE       = -26702;  //必须先升级,才能执行该操作
    const STAR_CAREER_TIMES_NOT_ENOUGH   = -26703;  //今日挑战次数不足
    const STAR_CAREER_MAX_LEVEL          = -26704;  //已达最大等级
    const STAR_CAREER_CHALLENGE_HAS_NUM  = -26705; //有剩余次数未使用

    //球星对对碰
    const STAR_MATCH_NO_WISH  = -26800;//未许愿
    const STAR_MATCH_STARTING = -26801;//未结算无法许愿
    const STAR_MATCH_ERROR    = -26802;//抽包异常
    const STAR_MATCH_DATA_ERROR = -26803;//无法消除
    const STAR_MATCH_NOT_FINISH_DATA = -26804;//暂无结算数据
    const STAR_MATCH_NOT_EMPTY_POS   = -26805;//数据异常,请刷新后重试
    const STAR_MATCH_INIT_ERROR      = -26806;//抽包异常,请刷新后重试

    //血战到底
    const BATTLE_STAR_NUM_NOT_ENOUGH = -26900;//未达到领取星级奖励条件
    const BATTLE_STAR_ALREADY_GAIN = -26901;//已经领取过星级奖励
    const BATTLE_BARRIER_NOT_EXISTS = -26902;//关卡不存在
    const BATTLE_BARRIER_NO_VIEW_PERMISSION = -26903;//无权查看此关卡
    const BATTLE_POWER_NOT_ENOUGH = -26904;//当前阵容球员体力不足
    const BATTLE_BARRIER_LINEUP_ID_NOT_EXISTS = -26905;//阵容获取失败
    const BATTLE_BARRIER_RESET_NO_NUM = -26906;//重置次数不足
    const BATTLE_BARRIER_RECOVER_MAX = -26907;//本轮体力恢复次数已达上限
    const BATTLE_RESET_NOT_FIGHT = -26908;//还未进行挑战,无法重置
    const BATTLE_RESET_NOT_GAIN_STAR_REWARD = -26909;//星数奖励未领取,请领取后重置

    //巅峰竞技场
    const PINNACLE_SPORTS_NOT_OPEN = -27000;//巅峰竞技场未开始
    const PINNACLE_SPORTS_FIGHT_NOT_EXIST = -27001;//战斗对象不存在
    const PINNACLE_SPORTS_FIGHT_NOT_LINEUP = -27002;//阵容不存在
    const PINNACLE_SPORTS_FIGHTED = -27003;//不能重复挑战
    const PINNACLE_SPORTS_3V3_LINEUP_ERROR = -27004;//存在已上阵的球员
    const PINNACLE_MATCH_NOT_JOIN           = -27005; //不满足领奖条件
    const PINNACLE_MATCH_POINTS_NOT           = -27006; //积分不足
    const PINNACLE_SPORTS_FIGHT_NUM_LESS           = -27007; //挑战次数不足
    const PINNACLE_SPORTS_RECEIVE_TIME           = -27008; //结算期无法战斗
    const PINNACLE_SPORTS_LINEUP_LIMIT_COND      = -27009;//存在不满足阵容条件的卡牌

    //徽章
    const BADGE_COMPOSITE_ID_DIFF               = -29000; //需要指定的徽章进行合成
    const BADGE_EXP_IS_MAX                      = -29001; //徽章经验值已满，请先升级
    const TEAM_BADGE_MAX_LEVEL                  = -29002; //徽章已达最大等级
    const BADGE_EMPTY                           = -29004; //暂无徽章
    const BADGE_EXCEPTION                       = -29005; //徽章异常

    //模拟对战
    const SIMULATE_FIGHTING                     = -28000; //存在未结束的房间
    const SIMULATE_ROOM_NOT_EXIST               = -28001; //房间不存在
    const SIMULATE_ROOM_FULL                    = -28002; //房间已满请选择其他房间
    const SIMULATE_REPEAT_JOIN_ROOM             = -28003; //已在房间中
    const SIMULATE_ROOM_REFRESH_NOT_NUM         = -28004; //刷新次数不足
    const SIMULATE_ROOM_FINISHED                = -28005; //房间已结算
    const SIMULATE_ROOM_CONFIRMED               = -28006; //房间已就绪无法修改
    const SIMULATE_ROOM_PEOPLE_FULL             = -28007; //房间人数已满
    const SIMULATE_ROOM_LINEUP_NO_ROOM          = -28008; //房间不存在
    const SIMULATE_ROOM_MATEEND                 = -28009; //已匹配到玩家无法取消
    const SIMULATE_ROOM_MATEING                 = -28010; //房间匹配中
    const SIMULATE_SHARED                       = -28011; //不满足挑战邀请
    const SIMULATE_SHARE_STREAK_NUM_LESS        = -28012; //不满足挑战邀请

    //新版扭蛋
    const NEW_GACHAPON_RECEIVE_NUM_NO = -28100;//扭蛋次数不足

    /************特性卡*****/
    const CARD_FEATURE_POS_NOT_EXIST         = -28200;//卡槽不存在
    const CARD_FEATURE_POS_IS_EXIST_CARD     = -28201;//特性已存在
    const CARD_FEATURE_NOT_EXIST             = -28202;//特性不存在
    const CARD_FEATURE_ATTR_LEVEL_MAX        = -28203;//已达到最大等级
    const CARD_FEATURE_POS_ERROR             = -28204; //卡牌位置不正确
    const CARD_FEATURE_LEVEL_ERROR           = -28205;//存在已培养的卡牌
    const CARD_FEATURE_NUM_ERROR             = -28206;//存在已培养的卡牌
    const CARD_FEATURE_SLOT_LEVEL_EXIST      = -28207;//不满足重置条件
    const CARD_FEATURE_STAGE_LEVEL_UP        = -28208;//特性卡牌数量不足
    const CARD_NOT_FEATURE                   = -28209;//该卡牌不是特性卡牌
    const CARD_IS_FEATURE                    = -28210;//特性卡不能当作材料
    const CARD_FEATURE_PIECE_TO_CARD         = -28211;//不能合成特性卡
    const CARD_FEATURE_EXIST                 = -28212;//存在特性无法销毁
    const CARD_FEATURE_POS_QUALITY_ERROR     = -28213;//卡槽品质不匹配
    const CARD_FEATURE_NOT_TRADE             = -28214;//特性卡不能回收
    const CARD_FEATURE_QUALITY_NOT_ENOUGH    = -28215;//特性卡品质不符合
    const CARD_FEATURE_BAG_NOT_EXIST         = -28216;//特性道具不存在


    const CARD_MASTERY_LEVEL_DIFF            = -28300;//等级差不能高于5级
    const CARD_MASTERY_LEVEL_NULL            = -28301;//没有等级需要重置

    const CARD_NEW_TRAING_UNSET              = -28401;//存在特训等级
    const CARD_NEW_TRAING_SCORE_DIFF         = -28402;//卡牌评分不一致
    const CARD_NEW_TRAING_SCORE_CARD_LESS    = -28403;//卡牌数量不足
    const CARD_NEW_TRAING_SCORE_ITEM_ERROR   = -28404;//评分道具分数错误
    const CARD_NEW_TRAING_NOT_RESET          = -28405;//无法重置
    const CARD_NEW_TRAING_LEVEL_UP_ERROR     = -28406;//缺少特训升级材料
    

    //BOSS
    const BOSS_PERSONAL_FIGHT_NUM_LESS            = -22401;//挑战次数不足，提升VIP可增加次数
}