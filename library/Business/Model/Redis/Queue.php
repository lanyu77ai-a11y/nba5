<?php
class Model_Redis_Queue extends Model_Redis_Base {
    /**
     * 队列类型-重载玩家
     */
    const TYPE_RELOAD = 1;

    /**
     * 队列类型-联赛
     */
    const TYPE_SEASON = 2;

    /**
     * 队列类型-玩家
     */
    const TYPE_PLAYER = 3;

    /**
     * 统计队列
     */
    const TYPE_STATISTIC = 4;

    /**
     * 定时器
     */
    const TYPE_TIMER = 5;

    /**
     * 红点
     */
    const TYPE_FLAG = 6;

    /**
     * 击杀boss队列
     */
    const TYPE_BOSS = 7;

    /**
     * socket队列
     */
    const TYPE_SOCKET = 8;

    /**
     * fantasy队列
     */
    const TYPE_FANTASY = 9;

    /**
     * 订阅推送
     */
    const TYPE_SUBSCRIPTION = 10;

    /**
     * 战报结果
     */
    const TYPE_FIGHT = 11;

    /**
     * 更新比赛比分
     */
    const TYPE_MATCH_SCORE = 12;

    /**
     * 队列类型-联赛
     */
    const TYPE_SEASON_STATISTIC = 13;

    /**
     * 队列类型-合服
     */
    const TYPE_MERGE = 14;

    /**
     * 模拟对战
     */
    const TYPE_SIMULATE = 15;


    /**
     * 类型对应的服务名称列表
     */
    const TYPE_LIST = [
        self::TYPE_RELOAD => 'queue_reload',
        self::TYPE_SEASON => 'queue_season',
        self::TYPE_PLAYER => 'queue_player',
        self::TYPE_STATISTIC => 'queue_statistic',
        self::TYPE_TIMER => 'queue_timer',
        self::TYPE_FLAG => 'queue_flag',
        self::TYPE_BOSS => 'queue_boss',
        self::TYPE_SOCKET => 'queue_socket',
        self::TYPE_FANTASY => 'queue_fantasy',
        self::TYPE_SUBSCRIPTION => 'queue_subscription',
        self::TYPE_FIGHT => 'queue_fight',
        self::TYPE_MATCH_SCORE => 'queue_match_score',
        self::TYPE_SEASON_STATISTIC => 'queue_season_statistic',
        self::TYPE_MERGE => 'queue_merge',
        self::TYPE_SIMULATE => 'queue_simulate',

    ];

    const CROSS_TYPE_LIST = [
        self::TYPE_FANTASY => 1,
    ];

    /**
     * @param $type
     * @param $pkId
     * @param $func
     * @param array $data
     * @param $link Parent_Redis_Base
     */
    private function _addQueue($type, $pkId, $func, array $data) {
        if (isset(self::CROSS_TYPE_LIST[$type])) {
            $link = $this->crossRedis;
        } else {
            $link = $this->redis;
        }
        $serviceName = self::TYPE_LIST[$type];
        $serviceNum = C('DAEMON.services.'.$serviceName);
        $mod = $pkId % $serviceNum;
        $key = tt_create_rkey([$serviceName.'_list', $mod]);
        $link->rPush($key, json_encode(['func' => $func, 'data' => $data]), true);
    }

    /**
     * 游戏服队列
     * @param $type
     * @param $pkId
     * @param $func
     * @param array $data 函数参数
     */
    public function addQueue($type, $pkId, $func, array $data) {
        $this->_addQueue($type, $pkId, $func, $data);
    }

    /**
     * 跨服队列
     * @param $type
     * @param $pkId
     * @param $func
     * @param array $data
     */
    public function addCrossQueue($type, $pkId, $func, array $data) {
        $this->_addQueue($type, $pkId, $func, $data);
    }

    /**
     * 更新守护进程静态缓存(更新所有)
     */
    public function updateStaticCache() {
        $nowTime = tt_time();
        foreach (self::TYPE_LIST as $type => $serviceName) {
            if (isset(self::CROSS_TYPE_LIST[$type])) {
                $link = $this->crossRedis;
            } else {
                $link = $this->redis;
            }

            $num = C('DAEMON.services.'.$serviceName);

            for ($mod = 0; $mod < $num; $mod++) {
                $key = tt_create_rkey([$serviceName.'_list', $mod]);
                //队列开头插入,保证最高优先级
                $link->rawLPush($key, json_encode(['func' => 'updateStaticCache', 'data' => $nowTime]));
                M('Common_Tracer')->trace(Model_Common_Tracer::UPDATE_QUEUE_STATIC_CACHE_TYPE, 11, $mod, $type, [$num]);
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 更新守护进程静态缓存(更新指定key)
     * @param $keys
     * @param $crossKeys
     * @return bool
     */
    public function updateStaticCacheKey($keys, $crossKeys)
    {
        if (!$keys && !$crossKeys) {
            return false;
        }
        foreach (self::TYPE_LIST as $type => $serviceName) {
            if (isset(self::CROSS_TYPE_LIST[$type])) {
                $link = $this->crossRedis;
            } else {
                $link = $this->redis;
            }
            $num = C('DAEMON.services.'.$serviceName);

            for ($mod = 0; $mod < $num; $mod++) {
                $key = tt_create_rkey([$serviceName.'_list', $mod]);
                //队列开头插入,保证最高优先级
                $link->rawLPush($key, json_encode(['func' => 'updateStaticCacheKey', 'data' => [$keys, $crossKeys]]));
                M('Common_Tracer')->trace(Model_Common_Tracer::UPDATE_QUEUE_STATIC_CACHE_TYPE, 21, $mod, $type, [$num]);
            }
        }
        Redis()->commitMulti();
        return true;
    }
}