<?php

/**
 * 发货礼包类型常量类
 */
class Constant_GiftBagType
{
    const DAILY_LOGIN               = 1;
    const WEEKEND_WELFARE           = 2;
    const DAILY_VERSION_UPDATE      = 3;
    const GAME_CIRCLE_ACTIVE_TASK   = 4;
    const DAILY_ONLINE_5_MIN        = 6;
    const GAME_CIRCLE_CREATION_TASK = 8;
    const PAID_USER_GIFT            = 9;
    const GAME_CIRCLE_DAILY_DRAW    = 11;
    const PAID_USER_RECALL_GIFT     = 13;
    const GAME_CIRCLE_COMMENT_DRAW  = 14;
    const GIFT_ITEM_TO_FRIEND       = 18;
    const GIFT_ITEM_TASK_REWARD     = 19;
    const ARENA_COMPONENT           = 20;
    const AD_NEW_REGISTER_GIFT      = 21;
    const GAME_CIRCLE_DAILY_SIGN_IN = 22;
    const PC_EXCLUSIVE_GIFT         = 23;

    private static $descriptions = [
        self::DAILY_LOGIN               => '每日登录礼包',
        self::WEEKEND_WELFARE           => '周末福利日礼包',
        self::DAILY_VERSION_UPDATE      => '日常版本更新活动',
        self::GAME_CIRCLE_ACTIVE_TASK   => '游戏圈活跃任务',
        self::DAILY_ONLINE_5_MIN        => '每日在线5分钟礼包',
        self::GAME_CIRCLE_CREATION_TASK => '游戏圈创作任务',
        self::PAID_USER_GIFT            => '付费用户礼包',
        self::GAME_CIRCLE_DAILY_DRAW    => '游戏圈每日抽奖',
        self::PAID_USER_RECALL_GIFT     => '付费用户召回礼包',
        self::GAME_CIRCLE_COMMENT_DRAW  => '游戏圈评论抽奖',
        self::GIFT_ITEM_TO_FRIEND       => '给朋友送道具',
        self::GIFT_ITEM_TASK_REWARD     => '送道具任务奖励',
        self::ARENA_COMPONENT           => '擂台赛组件',
        self::AD_NEW_REGISTER_GIFT      => '广告新注册礼包',
        self::GAME_CIRCLE_DAILY_SIGN_IN => '游戏圈每日签到礼包',
        self::PC_EXCLUSIVE_GIFT         => 'PC专属礼包',
    ];

    /**
     * 获取礼包类型的中文描述
     */
    public static function description($value): string
    {
        return self::$descriptions[$value] ?? '未知类型';
    }

    /**
     * 判断是否为每日礼包
     */
    public static function isDailyGift($giftType): bool
    {
        $giftTypeValue = (int)$giftType;
        return in_array($giftTypeValue, [
            self::DAILY_LOGIN,
            self::DAILY_ONLINE_5_MIN,
            self::GAME_CIRCLE_DAILY_DRAW,
            self::GAME_CIRCLE_DAILY_SIGN_IN,
        ], true);
    }

    /**
     * 将常量转换为键值对数组（常用于前端下拉框渲染）
     */
    public static function toArray(): array
    {
        return self::$descriptions;
    }
}