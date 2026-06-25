<?php
/**
 * hash配置
 */

class Constant_HashMap
{
    /**
     * 货币说明
     * @var array
     */
    public static $resourceDes = array(
        Constant_Param::RESOURCE_TYPE_CASH                 => "cash",
        Constant_Param::RESOURCE_TYPE_FEE                  => "fee",
        Constant_Param::RESOURCE_TYPE_GLAMOUR              => "glamour",
        Constant_Param::RESOURCE_TYPE_DIAMOND              => "diamond",
        Constant_Param::RESOURCE_TYPE_GOLD                 => "gold",
        Constant_Param::RESOURCE_TYPE_SCOUT                => "scout",
        Constant_Param::RESOURCE_TYPE_STAR                 => "star",
        Constant_Param::RESOURCE_TYPE_UPGRADE              => "upgrade",
        Constant_Param::RESOURCE_TYPE_POINT                => "point",
        Constant_Param::RESOURCE_TYPE_WORK                 => "work",
        Constant_Param::RESOURCE_TYPE_ADMISSION            => "admission",
        Constant_Param::RESOURCE_TYPE_FLOWER               => "flower",
        Constant_Param::RESOURCE_TYPE_FANTASY              => "fantasy",
        Constant_Param::RESOURCE_TYPE_EXP                  => "exp",
        Constant_Param::RESOURCE_TYPE_BREAK                => "break",
        Constant_Param::RESOURCE_TYPE_AGREEMENT            => "agreement",
        Constant_Param::RESOURCE_TYPE_CHALLENGE            => "challenge",
        Constant_Param::RESOURCE_TYPE_TOWER_TICKET         => "tower_ticket",
        Constant_Param::RESOURCE_TYPE_BOSS_TICKET          => "boss_ticket",
        Constant_Param::RESOURCE_TYPE_HONOR                => "honor",
        Constant_Param::RESOURCE_TYPE_BOSS_GOLD            => "boss_gold",
        Constant_Param::RESOURCE_TYPE_BOSS_PERSONAL_GOLD   => "boss_personal_gold",
        Constant_Param::RESOURCE_TYPE_WHEEL_TICKET         => "wheel_ticket",
        Constant_Param::RESOURCE_TYPE_FACTOR_TICKET        => "factor_ticket",
        Constant_Param::RESOURCE_TYPE_SOCIETY_CONTRIBUTE   => "society_contribute",
        Constant_Param::RESOURCE_TYPE_INDULGENCE           => "indulgence",
        Constant_Param::RESOURCE_TYPE_TREASURE_TICKET      => 'treasure_ticket',
        Constant_Param::RESOURCE_TYPE_MONOPOLY_TICKET      => 'monopoly_ticket',
        Constant_Param::RESOURCE_TYPE_REBAR                => 'rebar',
        Constant_Param::RESOURCE_TYPE_DRAWING              => 'drawing',
        Constant_Param::RESOURCE_TYPE_CEMENT               => 'cement',
        Constant_Param::RESOURCE_TYPE_LITH                 => 'lith',
        Constant_Param::RESOURCE_TYPE_WOOD                 => 'wood',
        Constant_Param::RESOURCE_TYPE_ACTIVITY_BOSS_TICKET => 'activity_boss_ticket',
        Constant_Param::RESOURCE_TYPE_ACTIVITY_BOSS_GOLD   => 'activity_boss_gold',
        Constant_Param::RESOURCE_TYPE_ACTIVITY_GACHEPON    => 'activity_gachepon',
        Constant_Param::RESOURCE_TYPE_NATION_TICKET        => 'nation_ticket',
        Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_ENERGY   => 'stage_train_energy',
        Constant_Param::RESOURCE_TYPE_AREA_TICKET          => 'area_ticket',
        Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_CAPITAL  => 'stage_train_capital',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK1  => 'skill_advance_handbook1',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK2  => 'skill_advance_handbook2',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK3  => 'skill_advance_handbook3',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK4  => 'skill_advance_handbook4',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK5  => 'skill_advance_handbook5',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK6  => 'skill_advance_handbook6',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK7  => 'skill_advance_handbook7',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK8  => 'skill_advance_handbook8',
        Constant_Param::RESOURCE_TYPE_SKILL_ADVANCE_HANDBOOK9  => 'skill_advance_handbook9',
        Constant_Param::RESOURCE_TYPE_CHEQUER_TICKET           => 'chequer_ticket',
        Constant_Param::RESOURCE_TYPE_WHEEL_SKILL_TICKET       => 'wheel_skill_ticket',
        Constant_Param::RESOURCE_TYPE_WHEEL_STADIUM_TICKET     => 'wheel_stadium_ticket',
        Constant_Param::RESOURCE_TYPE_FORGE_TICKET             => 'forge_ticket',
        Constant_Param::RESOURCE_TYPE_UNION_TRAIN_TICKET       => 'union_train_ticket',
        Constant_Param::RESOURCE_TYPE_STAR_PUZZLE_TICKET       => 'star_puzzle_ticket',
        Constant_Param::RESOURCE_TYPE_COURT_CHEQUER_TICKET     => 'court_chequer_ticket',
        Constant_Param::RESOURCE_TYPE_COACH_FURTHER_TICKET     => 'coach_further_ticket',
        Constant_Param::RESOURCE_TYPE_MERRY_TICKET             => 'merry_ticket',
        Constant_Param::RESOURCE_TYPE_SOCIETY_KEY            => "society_key",        // 63
        Constant_Param::RESOURCE_TYPE_SOCIETY_TICKET         => "society_ticket",       // 65
        Constant_Param::RESOURCE_TYPE_PUMPING_TICKET         => "pumping_ticket",       // 66
        Constant_Param::RESOURCE_TYPE_COACH_CHEQUER_TICKET   => "coach_chequer_ticket", // 67
        Constant_Param::RESOURCE_TYPE_POWER                  => "power",               // 68
        Constant_Param::RESOURCE_TYPE_FAMOUS_TICKET           => "famous_ticket",        // 71
        Constant_Param::RESOURCE_TYPE_SUPER_FAMOUS_TICKET    => "super_famous_ticket",  // 72
        Constant_Param::RESOURCE_TRAIN_TICKET                => "train_ticket",         // 74
        Constant_Param::RESOURCE_FLOP_TICKET                 => "flop_ticket",          // 76
        Constant_Param::RESOURCE_STORE_GOLD                   => "store_gold",          // 78
        Constant_Param::RESOURCE_STORE_SILVER                 => "store_silver",        // 79
        Constant_Param::RESOURCE_THREE_POINT_TICKET           => "three_point_ticket",   // 85
        Constant_Param::RESOURCE_SHOOT_TICKET                => "shoot_ticket",         // 86
        Constant_Param::RESOURCE_TRAINING_TICKET             => "training_ticket",      // 87
        Constant_Param::RESOURCE_CAREER_TICKET               => "star_career_ticket",   // 88
        Constant_Param::RESOURCE_BATTLE_RECOVER_TICKET       => "battle_recover_ticket", // 89
        Constant_Param::RESOURCE_BATTLE_RESET_TICKET         => "battle_reset_ticket",   // 90
        Constant_Param::RESOURCE_BATTLE_TICKET               => "battle_ticket",         // 91
        Constant_Param::RESOURCE_TYPE_COACH_FAMOUS_TICKET    => "coach_famous_ticket",  // 92
        Constant_Param::RESOURCE_TYPE_COACH_SUPER_FAMOUS_TICKET => "coach_super_famous_ticket", // 93
        Constant_Param::RESOURCE_TYPE_COACH_BADGE_TICKET     => "coach_badge_ticket",   // 95
        Constant_Param::RESOURCE_TYPE_HONOR_CHEQUER_TICKET   => "honor_chequer_ticket", // 96
        Constant_Param::RESOURCE_TYPE_CARD_TICKET            => "card_ticket",           // 97
    );

    /**
     * 消耗活动剔除行为列表(必须全小写)
     * * 代表该control下所有action都无效; 指定action,则把该action当数组的key
     * @var array
     */

    public static $activityReduceResourceSources = array(
        //金币消费
        3 => array(

        ),
        //钻石消费
        2 =>array(
            'season' => array(
                'namebid'                           => 1,  //冠名竞价
                'allstarauction'                    => 1,  //赛季全明星-竞价
            ),
            'stadium' => array(
                'building'                          => 1,
            ),
            //'fantasy' => '*',    //范特西所有消耗
            'lease' => array(
                'bid'                           => 1,  //联盟球员市场卡牌竞价
            ),
            'cards' => array(
                'starttrain'              => 1,  //球员专精训练
            ),
        ),
        74 => array(
            'cards' => array(
                'starttrain'              => 1,  //球员专精训练
            ),
        ),
        17 => array(
            'cards' => array(
                'starttrain'              => 1,  //球员专精训练
            ),
        ),

        //道具消耗
        100 => array(
            Constant_Param::ITEM_ID_FANTASY_TICKET => array(
                'fantasy' => '*',    //范特西所有消耗
            ),
        ),
    );

    /**
     * 获得活动剔除行为列表(必须全小写)
     * 同上
     * @var array
     */
    public static $activityRaiseResourceSources = array(

    );

    /**
     * 卡牌基础属性
     * @var string[]
     */
    public static $cardFightAttrs = array(
        'three_points', 'two_points', 'assists', 'rebounds', 'steals',
        'blocks', 'two_points_accuracy', 'three_points_accuracy', 'cp_defense', 'pass',
    );

    /**
     * 卡牌进攻属性
     * @var string[]
     */
    public static $cardFightAttackAttrs = array(
        'three_points', 'two_points', 'two_points_accuracy', 'three_points_accuracy', 'assists',
    );

    /**
     * 卡牌防守属性
     * @var string[]
     */
    public static $cardFightDefenseAttrs = array(
        'rebounds', 'steals', 'blocks', 'cp_defense', 'pass'
    );

    /**
     * 位置关系
     * @var int[]
     */
    public static $cardPositionRelationship = array(
        1 => 10,
        2 => 10,
        3 => 20,
        4 => 20,
        5 => 30
    );

    /**
     * 背包列表不显示的道具类型
     * @var array
     */
    public static $bagHideItemType = array(
        //Constant_Param::ITEM_TYPE_TACTICS_EXP,
        //Constant_Param::ITEM_TYPE_LEVEL_EXP
    );

    /**
     * 背包列表不显示的道具子类型
     * @var array
     */
    public static $bagHideItemSubType = array(
        Constant_Param::ITEM_SUB_TYPE_MONOPOLY_TICKET,
        Constant_Param::ITEM_SUB_TYPE_TEAM_DEFENSE,
        Constant_Param::ITEM_SUBTYPE_GACHAPON_SCORE,
        Constant_Param::ITEM_SUBTYPE_BLINDBOX,
        Constant_Param::ITEM_SUBTYPE_DOLL,
        Constant_Param::ITEM_SUBTYPE_EGG,
        Constant_Param::ITEM_SUBTYPE_DOLL_SCORE,
    );

    // 礼包购买活动类型
    public static $giftActivityTypeList = array(
        Constant_Param::ACTIVITY_TYPE_REGULAR_GIFT,
        Constant_Param::ACTIVITY_TYPE_HOLIDAY_GIFT,
        Constant_Param::ACTIVITY_NEW_HAND_SEVEN,
        Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN,
        Constant_Param::ACTIVITY_POKER,
        Constant_Param::ACTIVITY_DOLL_EGG,
        Constant_Param::ACTIVITY_TYPE_PUMPING,
        Constant_Param::ACTIVITY_TYPE_RESOURCE_GIFT,
    );

    /**
     * 只能单开的活动类型(同时期只能有1个活动存在)
     * @var int[]
     */
    public static $oneActivityTypeList = array(
        Constant_Param::ACTIVITY_TYPE_NEW_COMER            => 1,
        Constant_Param::ACTIVITY_TYPE_MAIN_TASK            => 1,
        Constant_Param::ACTIVITY_TYPE_FUND                 => 1,
        Constant_Param::ACTIVITY_TYPE_FIRST_PAY            => 1,
        Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT          => 1,
        Constant_Param::ACTIVITY_TYPE_DOUBLE_DAY           => 1,
        Constant_Param::ACTIVITY_NEW_YEAR                  => 1,
        Constant_Param::ACTIVITY_NEW_HAND                  => 1,
        Constant_Param::ACTIVITY_STAGE_PASSPORT            => 1,
        Constant_Param::ACTIVITY_TYPE_WX_SHARE             => 1,
        Constant_Param::ACTIVITY_TYPE_CODE_SHARE           => 1,
        Constant_Param::ACTIVITY_SHOOTING_TRAINING         => 1,
        Constant_Param::ACTIVITY_MINING_DIAMONDS           => 1,
        Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING       => 1,
        Constant_Param::ACTIVITY_TYPE_MERGE_SERVER         => 1,
        Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT       => 1,
        Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT        => 1,
	    Constant_Param::ACTIVITY_TYPE_FUND_UNION           => 1,
        Constant_Param::ACTIVITY_RED_PACKET                => 1,
        Constant_Param::ACTIVITY_NEW_HAND_NINETEEN         => 1,
    );

    //球员生涯阶段达成条件类型 (1比赛场次 2获胜场次 3篮板 4抢断 5三分 6两分 7得分 8盖帽 9助攻)
    public static $starCareerMissionType = array(
        1 => "game_total_num",
        2 => "game_win_num",
        3 => "total_rebounds",
        4 => "total_steals",
        5 => "total_three_points_num",
        6 => "total_two_points_num",
        7 => "total_points",
        8 => "total_blocks",
        9 => "total_assists",
    );
}
