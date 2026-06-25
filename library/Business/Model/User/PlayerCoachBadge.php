<?php

/**
 * Created by PhpStorm.
 * User: zhaodongsheng
 * Date: 2021/3/30
 * Time: 13:35
 * 玩家徽章
 */
class Model_User_PlayerCoachBadge extends Model_User_Base
{
    /**
     * 卡的徽章槽位
     */
    const BADGE_NUM = 6;

    //品质对应前端图片目录
    const QUALITY_IMG_DIR = [
        1 => 'white',
        2 => 'green',
        3 => 'blue',
        4 => 'purple',
        5 => 'yellow',
        6 => 'red',
        7 => 'black',
        8 => 'legend',
    ];

    //playerBadge表字段
    const TABLE_FIELD = [
        'id',
        'player_id',
        'badge_id',
        'last_badge_id',
        'level',
        'exp',
        'additional_buffs',
        'swallow_id',
        'swallow_time',
        'swallow_type',
        'sell_time',
        'player_coach_id',
        'bind_time',
        'state',
        'create_time',
        'is_lock',
    ];

    //特殊属性（指定的徽章品质才有）
    const SPECIAL_SUIT_QUALITY = [
        5,
        6,
        7,
        8,
    ];

    public $playerBadgeId;
    public $playerBadgeInfo = [];

    public $badgeId;
    public $badgeInfo = [];

    private $redPoint;

    private $period;

    private $redis;
    /** @var Model_Redis_PlayerCoachBadge  */

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('PlayerCoachBadge');
    }

    /**
     * buildDao
     * @return Parent_Dao_Base|Parent_Dao_Common
     */
    function buildDao()
    {
        return Dao("Game_PlayerBadge");
    }

    /**
     * getBadgeInfoByIdAndLevel
     *
     * @param $badgeId
     * @param $level
     *
     * @return mixed
     */
    private function getBadgeInfoByIdAndLevel($badgeId, $level = 0)
    {
        $badgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
        //徽章品质
        $badgeInfo['quality'] = Static_Data::getCoachBadgeQualityInfo($badgeInfo['quality_id']);

        //玩家徽章等级
        $badgeInfo['level'] = Static_Data::getCoachBadgeLevelInfo($badgeInfo['quality_id'], $badgeInfo['position'], $level);

        return $badgeInfo;
    }

    /**
     * 批量添加玩家徽章
     *
     * @param $badgeId
     * @param $num
     *
     * @return array
     */
    public function batchAdd($badgeId, $num, $attr = array())
    {
        $result = [];
        for ($i = 1; $i <= $num; $i++) {
            $result[] = $this->add($badgeId, $attr);
        }
        return $result;
    }

    /**
     * 添加玩家徽章
     *
     * @param $badgeId int 徽章id
     *
     * @return array|bool
     */
    private function add($badgeId, $attr = array())
    {
        if ( !$badgeId ) {
            return false;
        }
        if (strpos($badgeId, "|") !== false) {
            $badgeArr = explode('|', $badgeId);
            $badgeId = $badgeArr['0'];
            //获取当前徽章初始化最多有几个副属性，超过数量直接报错
            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
            if(empty($staticBadgeInfo)){
                return false;
            }

            $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($staticBadgeInfo['quality_id']);
            if(empty($staticBadgeQualityInfo) || empty($staticBadgeQualityInfo['max_init_attr_num']) || count($badgeArr) - 1 > $staticBadgeQualityInfo['max_init_attr_num']) {
                return false;
            }
            unset($badgeArr['0']);
            $attr = $badgeArr;
        } else {
            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
            if(empty($staticBadgeInfo)){
                return false;
            }
        }

        $newPlayerBadgeId = $this->redis->getNewCreateId();
//        $this->setPlayerBadgeId($newPlayerBadgeId);

        //初始化详情
        $playerBadgeInfo = $this->initInfo($newPlayerBadgeId, $badgeId);

        //设置玩家徽章副属性加成
        $playerBadgeInfo = $this->setAdditionalBuff($playerBadgeInfo, $attr);

        //设置总属性加成
//        $playerBadgeInfo = $this->setBuffCount($playerBadgeInfo);

        //保存玩家徽章相关信息
//        $this->save($playerBadgeInfo['id'], $playerBadgeInfo);
        $this->redis->setPlayerCoachBadgeInfo($playerBadgeInfo['id'], $playerBadgeInfo, $this->playerExpireTime);

        //保存到玩家徽章列表
        $this->redis->addPlayerCoachBadgeList($this->uid, $playerBadgeInfo['id'], $badgeId, $this->playerExpireTime);
//        $this->saveAllList($playerBadgeInfo);

        //卡牌获取日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_COACH_BADGE, $this->uid, 1, $badgeId, [$playerBadgeInfo['id']]);
        //红点
//        $this->redPoint[$playerBadgeInfo['position']][$this->playerBadgeId] = $playerBadgeInfo['quality_id'];

        //添加到新获得徽章列表
//        $this->redis->sAdd(tt_create_rkey([self::NEW_PLAYER_BADGE_LIST_KEY, $this->uid]), $this->playerBadgeId);

        return $playerBadgeInfo;
    }

    public function getCoachBadgeList() {
        $result = array();
        $playerCoachBadeList = $this->redis->getPlayerCoachBadgeList($this->uid);
        $playerCoachBadgeIds = array_keys($playerCoachBadeList);
        if($playerCoachBadgeIds) {
            $playerCoachBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($playerCoachBadgeIds);
            foreach ($playerCoachBadgeIds as $k => $playerCoachBadgeId) {
                if (empty($playerCoachBadgeInfos[$k])) {
                    continue;
                }

                if($playerCoachBadgeInfos[$k]['state'] != 1) {
                    continue;
                }

                $result[$playerCoachBadgeId] = $playerCoachBadgeInfos[$k];
            }
        }

        return $result;
    }

    /**
     * 初始化玩家徽章内容
     * @return array
     */
    private function initInfo($newPlayerBadgeId, $badgeId)
    {
        $time = tt_time();
        $playerBadgeInfo = [
            //mysql表中数据
            'id' => $newPlayerBadgeId,
            'player_id' => $this->uid,
            'badge_id' => $badgeId,
            'level' => 0,
            'exp' => 0,
            'additional_buffs' => '',
            'swallow_id' => 0,
            'swallow_time' => 0,
            'player_coach_id' => 0,
            'bind_time' => 0,
            'state' => 1,
            'create_time' => $time,
            'is_lock' => 0,
        ];

        return $playerBadgeInfo;
    }

    /**
     * 初始化徽章静态数据
     * @param $badgeInfo
     * @return array
     */
    private function initBadgeStaticData($badgeInfo)
    {
        $playerBadgeInfo = [
            "three_points" => 0,
            "two_points" => 0,
            "assists" => 0,
            "rebounds" => 0,
            "steals" => 0,
            "blocks" => 0,
            'buff_id_list' => [$badgeInfo['level']['buff_id']],//buff_id列表
            'is_same_additional_buff_type' => 0,//是否有两个类型相同的副属性
            'additional_buff_type' => [],//副属性类型
            'additional_buff_info' => [],//副属性详情
        ];

        return $playerBadgeInfo;
    }

    /**
     * 设置徽章副属性
     * @param array $playerBadgeInfo
     * @param array $attr
     * @return mixed
     */
    private function setAdditionalBuff($playerBadgeInfo, $attr = array(), $additionalBuff = 0)
    {
        //获取徽章信息
        $badgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
        //徽章品质
        $badgeInfo['quality'] = Static_Data::getCoachBadgeQualityInfo($badgeInfo['quality_id']);

        //玩家徽章等级
        $badgeInfo['level'] = Static_Data::getCoachBadgeLevelInfo( $badgeInfo['quality_id'], $badgeInfo['position'], $playerBadgeInfo['level']);

        //副属性数量
        $additionalNum = $isSameAdditionalBuffType = 0;
        //玩家徽章副属性id数组
        $additionalBuffs = $playerBadgeInfo['additional_buffs'] ? explode('|', $playerBadgeInfo['additional_buffs']) : [];
        //副属性类型数组
        $additionalBuffType = [];
        //副属性累加
        if (!empty($additionalBuffs)) {
            foreach ($additionalBuffs as $_id) {
                $additionalBuffInfo = Static_Data::getBadgeAdditionalBuffById($_id);
                if (in_array($additionalBuffInfo['type'], $additionalBuffType)) {
                    $isSameAdditionalBuffType = 1;
                }

                //副属性类型数组
                $additionalBuffType[] = $additionalBuffInfo['type'];
            }
        }

        //升级
        if ( $playerBadgeInfo['level'] > 0 || !empty($additionalBuff)) {
            if ( count($additionalBuffs) < $badgeInfo['quality']['max_total_attr_num'] ) {
                //随机获得新副属性还是升级已有副属性各50%概率
                $additionalNum = mt_rand(0, 1);
            }
            //初始获得
        } elseif ( !$playerBadgeInfo['level'] && !empty($badgeInfo['quality']['attr_num'])) {
            //根据权重随机副属性数量
            $attrNum = $badgeInfo['quality']['attr_num'];
            if(empty($attr)) {
                $additionalNum = tt_random_by_weight(json_decode($attrNum, true));
            } else {
                //GM后台指定徽章副属性
                if(count($attr) > $badgeInfo['quality']['max_init_attr_num']) {
                    E(Constant_Status::PARAM_ERROR);
                }
                foreach ($attr as $type) {
                    //获取副属性buff
                    $additionalBuff = Static_Data::getBadgeAdditionalBuff($badgeInfo['quality_id'], 1, $type);

                    $additionalBuffs[] = $additionalBuff['id'];

                    if ( !$isSameAdditionalBuffType && in_array($type, $additionalBuffType) ) {
                        $isSameAdditionalBuffType = 1;
                    }
                    $additionalBuffType[] = $type;
                }
                //设置副属性类型
//                $playerBadgeInfo['additional_buff_type'] = $additionalBuffType;
                //设置是否有相同类型副属性
//                $playerBadgeInfo['is_same_additional_buff_type'] = $isSameAdditionalBuffType;
            }

        }

        if(empty($attr)) {
            //随机副属性buff类型
            if ( $additionalNum ) {
                //副属性随机权重
                $weight = Static_Data::getBadgeAdditionalBuffWeight();

                for ( $i = 1; $i <= $additionalNum; $i++ ) {
                    //是否有相同的副属性(副属性可重复，最多出现两个重复属性，且重复属性只会有一对)
                    if ( $isSameAdditionalBuffType ) {
                        foreach ( $additionalBuffType as $_type ) {
                            if ( isset($weight[$_type]) ) {
                                unset($weight[$_type]);
                            }
                        }
                    }
                    //随机副属性类型
                    $type = tt_random_by_weight($weight);

                    if ( !$isSameAdditionalBuffType && in_array($type, $additionalBuffType) ) {
                        $isSameAdditionalBuffType = 1;
                    }

                    $additionalBuffType[] = $type;

                    //获取副属性buff
                    $additionalBuff = Static_Data::getBadgeAdditionalBuff($badgeInfo['quality_id'], 1, $type);

                    $additionalBuffs[] = $additionalBuff['id'];
                }
            } elseif ( $additionalBuffs ) {
                //随机升级副属性
                $_index = array_rand($additionalBuffs);
                $_additionalBuffId = $additionalBuffs[$_index];
                $_additionalBuffInfo = Static_Data::getBadgeAdditionalBuffById($_additionalBuffId);
                $_nextLevelAdditionalBuffInfo = Static_Data::getBadgeAdditionalBuff($badgeInfo['quality_id'], $_additionalBuffInfo['level'] + 1, $_additionalBuffInfo['type']);
                if ( $_nextLevelAdditionalBuffInfo ) {
                    $additionalBuffs[$_index] = $_nextLevelAdditionalBuffInfo['id'];
                }
            }
        }

        //初始副属性或升级副属性日志
        M('Common_Tracer')->trace(Model_Common_Tracer::BADGE_LEVEL_BUFF_LOG , $playerBadgeInfo['player_id'], $playerBadgeInfo['level'] , $playerBadgeInfo['id'] , $additionalBuffs);

        //设置副属性buff_id
        $playerBadgeInfo['additional_buffs'] = implode('|', $additionalBuffs);

        return $playerBadgeInfo;
    }

    /**
     * 计算玩家徽章属性加成
     *
     * @param array $playerBadgeInfo
     *
     * @return mixed
     */
    private function setBuffCount($playerBadgeInfo)
    {
//        $_buffTextToField = array_flip(Constant_HashMap::$nbaParameter);

        //属性加成先清零再重新计算
        $playerBadgeInfo['three_points'] = 0;
        $playerBadgeInfo['two_points'] = 0;
        $playerBadgeInfo['assists'] = 0;
        $playerBadgeInfo['rebounds'] = 0;
        $playerBadgeInfo['steals'] = 0;
        $playerBadgeInfo['blocks'] = 0;
        $isSameAdditionalBuffType = 0;

        //主属性累加
        if ( $playerBadgeInfo['buff_info'] ) {
            foreach ( $playerBadgeInfo['buff_info'] as $_buff ) {
                $_field = $_buffTextToField[$_buff['key']];
                $playerBadgeInfo[$_field] += intval($_buff['value']);
            }
        }

        //副属性累加
        if ( !$playerBadgeInfo['additional_buff_info'] && $playerBadgeInfo['additional_buffs'] ) {
            $buffIds = explode('|', $playerBadgeInfo['additional_buffs']);
            foreach ( $buffIds as $_id ) {
                $_additionalBuffInfo = Static_Data::getBadgeAdditionalBuffById($_id);
                //设置副属性类型
                $playerBadgeInfo['additional_buff_type'][] = $_additionalBuffInfo['type'];
                //buff_id 列表
                $playerBadgeInfo['buff_id_list'][] = $_additionalBuffInfo['buff_id'];

                if ( in_array($_additionalBuffInfo['type'], $playerBadgeInfo['additional_buff_type']) ) {
                    $isSameAdditionalBuffType = 1;
                }
            }
        }

        //设置是否有相同类型副属性
        $playerBadgeInfo['is_same_additional_buff_type'] = $isSameAdditionalBuffType;

        return $playerBadgeInfo;
    }

    /**
     * 保存玩家徽章
     *
     * @param $id
     * @param $playerBadgeInfo
     *
     * @return bool
     */
    /*private function save($id, $playerBadgeInfo) {
        //字段值是数组的转换成json
        foreach ( $playerBadgeInfo as $_k => $_item ) {
            if ( !in_array($_k, self::TABLE_FIELD) ) {
                unset($playerBadgeInfo[$_k]);
                continue;
            }
            if ( is_array($_item) ) {
                $playerBadgeInfo[$_k] = json_encode($_item);
            }
        }

        //保存到玩家徽章
        $playerBadgeKey = tt_create_rkey([$this->tableName, $id]);
        $this->redis->hMSet($playerBadgeKey, $playerBadgeInfo);
        if(isset($playerBadgeInfo['state']) && empty($playerBadgeInfo['state'])) {
            $this->redis->delete($playerBadgeKey);
        }

        return true;
    }*/

    /**
     * 保存玩家徽章列表
     *
     * @param $playerBadgeInfo
     *
     * @return bool
     */
//    private function saveAllList($playerBadgeInfo, $isComposite = 0) {
//        $uid = $this->uid;
//
//        //玩家徽章总列表
//        $rank = ($playerBadgeInfo['level'] * 1000) + ($playerBadgeInfo['quality_id'] * 100) + $playerBadgeInfo['suit_id'];
//        $id = $playerBadgeInfo['id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_LIST_KEY, $uid]);
//        $this->redis->zAdd($key, $rank, $id);
//
//        //玩家徽章位置列表
//        $position = $playerBadgeInfo['position'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LIST_KEY, $uid, $position]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章套装列表
//        $suitId = $playerBadgeInfo['suit_id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_LIST_KEY, $uid, $suitId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章品质列表
//        $qualityId = $playerBadgeInfo['quality_id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_QUALITY_LIST_KEY, $uid, $qualityId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章位置:套装列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_LIST_KEY, $uid, $position, $suitId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章位置:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_QUALITY_LIST_KEY, $uid, $position, $qualityId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章套装:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_QUALITY_LIST_KEY, $uid, $suitId, $qualityId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        //玩家徽章位置:套装:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_QUALITY_LIST_KEY, $uid, $position, $suitId, $qualityId]);
//        $this->redis->zAdd($key, $rank, $id);
//        $this->redis->persist($key);
//
//        if(!empty($isComposite) && !empty($playerBadgeInfo['last_badge_id'])) {
//            //删除原徽章品质列表
//            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['last_badge_id']);
//            $key = tt_create_rkey([static::PLAYER_BADGE_QUALITY_LIST_KEY, $uid, $staticBadgeInfo['quality_id']]);
//            $this->redis->zRem($key, $id);
//            //删除原徽章位置:品质列表
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_QUALITY_LIST_KEY, $uid, $position, $staticBadgeInfo['quality_id']]);
//            $this->redis->zRem($key, $id);
//            //删除原徽章套装:品质列表
//            $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_QUALITY_LIST_KEY, $uid, $suitId, $staticBadgeInfo['quality_id']]);
//            $this->redis->zRem($key, $id);
//            //删除原徽章位置:套装:品质列表
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_QUALITY_LIST_KEY, $uid, $position, $suitId, $staticBadgeInfo['quality_id']]);
//            $this->redis->zRem($key, $id);
//        }
//
//        $this->levelQualityList($playerBadgeInfo);
//
//        return true;
//    }

    /**
     * 从玩家徽章列表中移除
     *
     * @param $playerBadgeInfo
     *
     * @return bool
     */
//    private function removeAllList($playerBadgeInfo) {
//        $uid = $this->uid;
//        //玩家徽章总列表
//        $id = $playerBadgeInfo['id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_LIST_KEY, $uid]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章位置列表
//        $position = $playerBadgeInfo['position'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LIST_KEY, $uid, $position]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章套装列表
//        $suitId = $playerBadgeInfo['suit_id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_LIST_KEY, $uid, $suitId]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章品质列表
//        $qualityId = $playerBadgeInfo['quality_id'];
//        $key = tt_create_rkey([static::PLAYER_BADGE_QUALITY_LIST_KEY, $uid, $qualityId]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章位置:套装列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_LIST_KEY, $uid, $position, $suitId]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章位置:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_QUALITY_LIST_KEY, $uid, $position, $qualityId]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章套装:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_QUALITY_LIST_KEY, $uid, $suitId, $qualityId]);
//        $this->redis->zRem($key, $id);
//
//        //玩家徽章位置:套装:品质列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_QUALITY_LIST_KEY, $uid, $position, $suitId, $qualityId]);
//        $this->redis->zRem($key, $id);
//
//        $this->remLevelQualityList($playerBadgeInfo);
//
//        return true;
//    }

    /**
     * 一键穿戴列表
     *
     * @param $playerBadgeInfo
     *
     * @return bool
     */
//    private function levelQualityList($playerBadgeInfo)
//    {
//        if ( $playerBadgeInfo['player_coach_id'] ) {
//            return false;
//        }
//
//        //玩家徽章位置列表
//        $id = $playerBadgeInfo['id'];
//        $position = $playerBadgeInfo['position'];
//        $level = $playerBadgeInfo['level'];
//        $qualityId = $playerBadgeInfo['quality_id'];
//        $score = $qualityId . $level;
//        //等级品质排名列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LEVEL_QUALITY_LIST_KEY, $this->uid, $position]);
//        $this->redis->zAdd($key, $score, $id);
//        //已装备徽章列表
//        $key = tt_create_rkey([static::PLAYER_EQUIP_BADGE_LIST_KEY, $this->uid]);
//        $this->redis->zRem($key, $id);
//
//        return true;
//    }

    /**
     * RemLevelQualityList
     *
     * @param $playerBadgeInfo
     *
     * @return bool
     */
//    private function remLevelQualityList($playerBadgeInfo)
//    {
//        if ( !$playerBadgeInfo['player_coach_id'] && $playerBadgeInfo['state'] ) {
//            return false;
//        }
//
//        $id = $playerBadgeInfo['id'];
//        $position = $playerBadgeInfo['position'];
//
//        //等级品质排名列表
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LEVEL_QUALITY_LIST_KEY, $this->uid, $position]);
//        $this->redis->zRem($key, $id);
//
//
//
//        if ( $playerBadgeInfo['state'] ) {
//            //已装备徽章列表
//            $key = tt_create_rkey([static::PLAYER_EQUIP_BADGE_LIST_KEY, $this->uid]);
//            $this->redis->zAdd($key, $id, $id);
//            //卡牌装备的徽章列表
//            $key = tt_create_rkey([static::PLAYER_CARD_BADGE_LIST_KEY, $this->uid, $playerBadgeInfo['player_coach_id']]);
//            $this->redis->zAdd($key, $position, $id);
//        }
//
//        return true;
//    }

    /**
     * 查找一条玩家徽章
     *
     * @param $id
     * @param array $fields
     * @param bool $loadInfo
     * @param bool $loadBuffCount
     *
     * @return array|bool|int|string
     */
//    public function findById($id, $fields = [], $loadInfo = false, $loadBuffCount = false)
//    {
//        if ( $id <= 0 ) {
//            return [];
//        }
//
//        $playerBadgeInfo = $this->redis->getPlayerBadgeInfoById($id);
//
//        //字段值是json的转换成数组
//        foreach ($playerBadgeInfo as $_k => $_item ) {
//            $arr = json_decode($_item, true);
//            $isArr = is_array($arr);
//            $isArr && $result[$_k] = $arr;
//        }
//
//        //从静态数据中初始化徽章详情
//        if ( $loadInfo && isset($result['badge_id']) && $result['badge_id'] && isset($result['level']) ) {
//            $badgeInfo = $this->getBadgeInfoByIdAndLevel($result['badge_id'], $result['level']);
//            $playerBadgeInfo = $this->initBadgeStaticData($badgeInfo);
//
//            //合并数据
//            $result = array_merge($result, $playerBadgeInfo);
//
//            //设置属性数据
//            $loadBuffCount && $result = $this->setBuffCount($result);
//
//            //过滤字段
//            if ( $fields ) {
//                $result = array_filter($result, function ($key) use ($fields) {
//                    return in_array($key, $fields);
//                }, ARRAY_FILTER_USE_KEY);
//            }
//        }
//
//        !isset($result['id']) && $result['id'] = $id;
//
//        return $result;
//    }

    /**
     * 吞噬徽章
     *
     * @param $id int 玩家徽章ID
     * @param $exchangeId array 被吞噬玩家徽章ID
     *
     * @return array|bool|int|mixed|string
     */
    public function swallow(int $id, array $exchangeIds = [], $itemIds = [])
    {
        //玩家锁
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取玩家徽章信息
        $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($id, array('id', 'player_id', 'badge_id', 'level', 'exp', 'additional_buffs', 'state', 'player_coach_id'));
        if ( !$playerBadgeInfo || !$playerBadgeInfo['state'] || $playerBadgeInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($staticBadgeInfo['quality_id']);
        if($playerBadgeInfo['level'] == $staticBadgeQualityInfo['max_level']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exp = 0;
        if(!empty($exchangeIds)) {
            $exchangeList = array_unique($exchangeIds);

            if(in_array($id, $exchangeList)) {
                E(Constant_Status::PARAM_ERROR);
            }

            $time = tt_time();

            $exchange = $notifyList = [];

            //累加吞噬徽章经验和消耗资源
            foreach ($exchangeList as $_exBadgeId) {
                $_exBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($_exBadgeId, [
                    'player_id',
                    'badge_id',
                    'exchange_exp',
                    'cost_type',
                    'cost_num',
                    'position',
                    'suit_id',
                    'quality_id',
                    'level',
                    'player_coach_id',
                    'state',
                    'is_lock',
                ]);

                if(empty($_exBadgeInfo['state']) || $_exBadgeInfo['player_id'] != $this->uid || $_exBadgeInfo['player_coach_id'] || !empty($_exBadgeInfo['is_lock'])) {
                    E(Constant_Status::PARAM_ERROR);
                }

                $staticExchangeBadgeInfo = Static_Data::getCoachBadgeInfo($_exBadgeInfo['badge_id']);
                $staticExchangeBadgeLevelInfo = Static_Data::getCoachBadgeLevelInfo($staticExchangeBadgeInfo['quality_id'], $staticExchangeBadgeInfo['position'], (int)$_exBadgeInfo['level']);
                $staticExchangeBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($staticExchangeBadgeInfo['quality_id']);
                if ($_exBadgeId != $id) {
                    $exp += $staticExchangeBadgeLevelInfo['exchange_exp'];
                    $contType = $staticExchangeBadgeQualityInfo['cost_type'];
                    $contNum = $staticExchangeBadgeQualityInfo['cost_num'];
                    tt_cost_to_exchange(array(array($contType, 0, $contNum)), $exchange);
                    //保存被吞噬徽章状态
                    $updateData['swallow_id'] = $id;
                    $updateData['swallow_time'] = $time;
                    $updateData['state'] = 0;
                    
                    $this->redis->setPlayerCoachBadgeInfo($_exBadgeId, $updateData, $this->playerExpireTime);

                    //从列表中移除
                    $this->redis->remPlayerCoachBadgeList($this->uid, $_exBadgeId, $this->playerExpireTime);
//                $this->removeAllList($_exBadgeInfo);
                    $notifyList[$_exBadgeId] = array(
                        'id' => $_exBadgeId,
                        'state' => 0,
                        'swallow_id' => $id,
                        'swallow_time' => $time,
                    );
                }
            }
        }

        if($itemIds){
            foreach ($itemIds as $useItemId => $itemNum){
                if(!tt_is_int($useItemId) || !tt_is_int($itemNum) || $itemNum <= 0 ){
                    E(Constant_Status::PARAM_ERROR);
                }
                $staticItemInfo = Static_Data::getItemInfo($useItemId);
                //教练卡牌等级经验道具
                if(!$staticItemInfo || $staticItemInfo['type'] != Constant_Param::ITEM_TYPE_BADGE_EXP || empty($staticItemInfo['args'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $useItemId, ['num']);
                if(empty($bagInfo['num'])) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if($bagInfo['num'] < $itemNum){
                    E(Constant_Status::PARAM_ERROR);
                }
                $itemArgs = explode('|',$staticItemInfo['args']);
                //消耗背包道具
                $exp += intval($itemNum * $itemArgs[0]);
                tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $useItemId, $itemNum)), $exchange);
                //使用道具消耗徽章结晶
                $costResourceType = $itemArgs[1];
                $costResourceNum = $itemArgs[2] * $itemNum;
                tt_cost_to_exchange(array(array($costResourceType, 0, $costResourceNum)), $exchange);
            }
        }

        if($exp <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }

        // 徽章结晶不足时触发礼包
        $badgeTicketCostNum = 0;
        if(!empty($exchange)) {
            foreach ($exchange as $exchangeItem) {
                if (!empty($exchangeItem[0]) && $exchangeItem[0] == Constant_Param::RESOURCE_TYPE_COACH_BADGE_TICKET) {
                    $badgeTicketCostNum += (int)$exchangeItem[2];
                }
            }
        }
        if ($badgeTicketCostNum > 0) {
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('coach_badge_ticket'));
            $playerBadgeTicket = (int)($playerInfo['coach_badge_ticket'] ?? 0);
            if ($playerBadgeTicket < $badgeTicketCostNum) {
                M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_COACH_BADGE_TICKET, 0, 0);
            }
        }

        //消耗资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        $currentLevel = (int)$playerBadgeInfo['level'];
        $currentExp = (int)$playerBadgeInfo['exp'];

        $levelInfo = Static_Data::getCoachBadgeLevelInfo($staticBadgeInfo['quality_id'], $staticBadgeInfo['position'], $currentLevel);
        list($upgradeLevel, $upgradeExp) = $this->expToLevel($exp, $currentLevel, $currentExp, $staticBadgeQualityInfo['max_level'], $levelInfo);
        $playerBadgeInfo['level'] = $upgradeLevel;
        $playerBadgeInfo['exp'] = $upgradeExp;
        $playerBadgeInfo = $this->upgradeAdditional($currentLevel, $playerBadgeInfo, $staticBadgeQualityInfo['attr_upgrade_interval']);

        $notifyList[$id] = array(
            'id' => $id,
            'level' => $upgradeLevel,
            'exp' => $upgradeExp,
            'additional_buffs' => $playerBadgeInfo['additional_buffs'],
        );
            //重新统计属性值
//            $playerBadgeInfo = $this->setBuffCount($playerBadgeInfo);

            //更新一键穿戴列表
//            $this->saveAllList($playerBadgeInfo);


            //计算卡牌的徽章属性加成
//            $_info = $this->findById($id, [], true, true);
//            $_position = $_info['position'];
//            $playerBadgeInfoArr[$_position] = $_info;
//            $this->countPlayerCardBadgeBuff($playerBadgeInfo['player_coach_id'], $playerBadgeInfoArr);
//
//            //异步计算卡牌属性加成
//            if ( $playerBadgeInfo['player_coach_id'] ) {
//                $queueKey = tt_create_rkey(['queue_statistic_list', $uid % C('DAEMON.services.queueStatistic')]);
//                $this->redis->rPush($queueKey, json_encode(array(
//                    'func' => 'updatePlayerCardBadgeBuff',
//                    'data' => [$uid, $playerBadgeInfo['player_coach_id']]
//                )));
//            }

            //升级1件徽章
//            M('Common_Tracer')->activity(array(
//                Model_Common_Tracer::ActivityBadge => 1,
//            ), $this->uid, tt_time());

        //更新玩家徽章信息
        $this->redis->setPlayerCoachBadgeInfo($id, $playerBadgeInfo, $this->playerExpireTime);

        //更新玩家卡牌战力
        if(!empty($playerBadgeInfo['player_coach_id'])) {
            M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerBadgeInfo['player_coach_id']));
        }

        //徽章升级日志
        M('Common_Tracer')->trace(Model_Common_Tracer::BADGE_LEVEL_UP, $this->uid, $playerBadgeInfo['level'], $id, array($currentLevel));

        return array(
            'exchange' => $exchangeResult,
            'coach_badge_list' => $notifyList,
        );

    }

    /**
     * 徽章升级副属性
     * @param $currentLevel
     * @param $playerBadgeInfo
     * @param $attrUpgradeInterval
     * @return array|mixed
     */
    private function upgradeAdditional($currentLevel, $playerBadgeInfo, $attrUpgradeInterval) {
        if ($currentLevel < $playerBadgeInfo['level']) {
            //计算副属性升级
            $addiUpNum = 0;
            if ($attrUpgradeInterval) {
                $currentAddiLevel = intval($currentLevel / $attrUpgradeInterval);
                $afterAddiLevel = intval($playerBadgeInfo['level'] / $attrUpgradeInterval);
                $addiUpNum = $afterAddiLevel - $currentAddiLevel;
            }

            if ( $addiUpNum ) {
                for ( $i = 1; $i <= $addiUpNum; $i++ ) {
                    //设置副属性
                    $playerBadgeInfo = $this->setAdditionalBuff($playerBadgeInfo);
                }
            }
        }

        return $playerBadgeInfo;
    }

    /**
     * 徽章加锁功能
     * @param $id 玩家徽章ID
     * @return array|bool|int|string
     */
    public function lockPlayerBadge($id) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($id, array('player_id', 'state', 'is_lock'));
        if(empty($playerBadgeInfo) || $playerBadgeInfo['player_id'] != $this->uid || $playerBadgeInfo['state'] != 1) {
            E(Constant_Status::PARAM_ERROR);
        }
        //根据原来锁定状态取反
        $lockState = !empty($playerBadgeInfo['is_lock']) ? 0 : 1;

        $this->redis->setPlayerCoachBadgeInfo($id, array('is_lock' => $lockState), $this->playerExpireTime);
        $notifyList[$id] = array(
            'id' => $id,
            'is_lock' => $lockState,
        );
        return array(
            'coach_badge_list' => $notifyList,
        );
    }

    /**
     * 玩家徽章升级
     *
     * @param $exp
     *
     * @return mixed
     */
    private function expToLevel($exp, $currentLevel, $currentExp, $maxLevel, $currentLevelInfo)
    {
        $qualityId = $currentLevelInfo['quality_id'];
        $position = $currentLevelInfo['position'];
        $level = $currentLevel;
        $exp = $currentExp + $exp;

        //玩家徽章等级
        $levelInfo = Static_Data::getCoachBadgeLevelInfo($qualityId, $position, $level);

        if ( $levelInfo ) {
            //为0表示已升级到满级
            if ( !$levelInfo['exp'] || $level == $maxLevel ) {
                $currentExp = $currentLevelInfo['level_up_exp'];
            } else {
                //减去当前升级所需经验得到剩余经验
                $surplusExp = $exp - $levelInfo['exp'];
                if ( $surplusExp < 0 ) {
                    $currentLevelInfo['level_up_exp'] = $levelInfo['exp'];
                    $currentExp = $exp;
                } else {
                    //递归调用
                    $currentExp = 0;
                    $currentLevel ++;
                    $currentLevelInfo['level_up_exp'] = $levelInfo['exp'];
                    list($currentLevel, $currentExp) = $this->expToLevel($surplusExp, $currentLevel, $currentExp, $maxLevel, $currentLevelInfo);
                }
            }
        }

        return array($currentLevel, $currentExp);
    }

    /**
     * 获取玩家徽章列表
     *
     * @param int $position
     * @param int $suit
     * @param int $quality
     * @param bool $filterEquip
     * @param int $filterPlayerCardId
     * @param int $page
     * @param int $num
     *
     * @return array
     * @throws Exception
     */
//    public function getList($position = 0, $suit = 0, $quality = 0, $filterEquip = false, $filterPlayerCardId = 0, $page = 0, $num = 30, $filterBadgeId = 0, $type = 0)
//    {
//        $list = $resource = $staticCompositeList = array();;
//        $uid = $this->uid;
//
//        $qualityList = $this->getStaticData($type);
//        if(!empty($type)) {
//            $quality = !empty($quality) ? $quality : current($qualityList['quality'])['id'];
//            $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($quality);
//            if($type == 1) {
//                $cost = $staticBadgeQualityInfo['composite_cost'];
//                $resource["cost"] = $cost; // 玩家精准消耗
//                $resource["rand_cost"] = 0; // 玩家随机消耗
//
//                $info = $this->findById($filterBadgeId, [], true, true);
//                if(empty($info) || $info['player_id'] != $uid) {
//                    return Constant_Status::PARAM_ERROR;
//                }
//                $staticCompositeInfo = Static_Data::getBadgeCompositeInfo($info['badge_id']);
//                if(empty($staticCompositeInfo)) {
//                    return Constant_Status::PARAM_ERROR;
//                }
//
//                $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($info['quality_id']);
//                if(empty($staticBadgeQualityInfo['composite']) || empty($staticBadgeQualityInfo['composite_num'])) {
//                    return Constant_Status::PARAM_ERROR;
//                }
//
//
//                for ($i = 1; $i <= $staticBadgeQualityInfo['composite_num']; $i ++) {
//                    $staticBadgeId = $staticCompositeInfo['pos_' . $i];
//                    if(empty($staticBadgeId)) {
//                        return Constant_Status::PARAM_ERROR;
//                    }
//                    $staticCompositeList[] = $staticBadgeId;
//                }
//            } else {
//                $cost = explode('|', $staticBadgeQualityInfo['replace_cost']);
//                $resource["rand_cost"] = $cost[0]; // 玩家随机消耗
//                $resource["cost"] = $cost[1]; // 玩家精准消耗
//            }
//
//
//
//        }
//
//        //获取玩家资源
//        /** @var Model_User_Player $model */
//        $model = M("User_Player");
//        $playerInfo = $model->getPlayer()->playerInfo;
//        $resource["badge_ticket"] = $playerInfo["badge_ticket"] ?? 0; // 玩家球徽章结晶
//        $resource["credit"] = $playerInfo["credit"] ?? 0; // 玩家金币
//        $resource["cost_type"] = Constant_Param::RESOURCE_BADGE_TICKET; // 玩家金币
//        $ratio = Constant_HashMap::$quickExchangeRes[Constant_Param::RESOURCE_BADGE_TICKET];
//        $resource["ratio"] = $ratio; // 兑换金币比例
//
//        $isLastPage = 0;
//
//        $fields = [
//            'id',
//            'name',
//            'exp',
//            'icon',
//            'level',
//            'badge_id',
//            'player_coach_id',
//            'quality',
//            'quality_id',
//            'quality_img_dir',
//            'position',
//            'exchange_exp',
//            'buff_info',
//            'cost_type',
//            'cost_num',
//            'additional_buff_info',
//            'additional_buffs',
//            'state',
//            'is_lock',
//        ];
//
//        //根据条件判断redis集合key
//        if ( $position && $suit && $quality ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_QUALITY_LIST_KEY, $uid, $position, $suit, $quality]);
//        } elseif ( $position && $suit ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_LIST_KEY, $uid, $position, $suit]);
//        } elseif ( $position && $quality ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_QUALITY_LIST_KEY, $uid, $position, $quality]);
//        } elseif ( $suit && $quality ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_QUALITY_LIST_KEY, $uid, $suit, $quality]);
//        } elseif ( $position ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LIST_KEY, $uid, $position]);
//        } elseif ( $suit ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_SUIT_LIST_KEY, $uid, $suit]);
//        } elseif ( $quality ) {
//            $key = tt_create_rkey([static::PLAYER_BADGE_QUALITY_LIST_KEY, $uid, $quality]);
//        } else {
//            $key = tt_create_rkey([static::PLAYER_BADGE_LIST_KEY, $uid]);
//        }
//
//        $equipList = [];
//        //是否过滤已装备的徽章
//        if ( $filterEquip ) {
//            $equipKey = tt_create_rkey([self::PLAYER_EQUIP_BADGE_LIST_KEY, $this->uid]);
//            $equipList = $this->redis->zRevRange($equipKey, 0, -1);
//        }
//
//        //当前卡牌装备的徽章
//        $filterPlayerCardIdArr = [];
//        if ( $filterPlayerCardId ) {
//            $cardBadgeListKey = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $this->uid, $filterPlayerCardId]);
//            $filterPlayerCardIdArr = $this->redis->zRange($cardBadgeListKey, 0, -1);
//        }
//
//        //徽章id列表
//        $start = $page * $num;
//
//        if($filterEquip || $filterPlayerCardId) {
//            $result = $this->redis->zRevRange($key, 0, -1);
//            $result = array_diff($result, $equipList, $filterPlayerCardIdArr);
////            $result = array_slice($result, $start);
//        } else {
//            $result = $this->redis->zRevRange($key, 0, -1);
//        }
//
//        //新获取的徽章
//        $newBadgeKey = tt_create_rkey([self::NEW_PLAYER_BADGE_LIST_KEY, $this->uid]);
//        $newBadgeIdArr = $this->redis->sMembers($newBadgeKey);
//
//        $count = $pageCount = 0;
//        if(!empty($result)) {
//            foreach ( $result as $pid ) {
//                $_item = $this->findById($pid, $fields, true, true);
//                if(empty($_item['state'])) {
//                    $this->redis->zRem($key, $_item['id']);
//                    continue;
//                }
//
//                $_item['is_new'] = 0;
//                $_item['is_equipped'] = 0;
//
//                if(!empty($filterBadgeId) || !empty($type)) {
//                    //过滤升级卡牌本身 || 升级过滤锁定的徽章
//                    if($_item['id'] == $filterBadgeId || !empty($_item['is_lock']) || !empty($_item['player_coach_id'])) {
//                        continue;
//                    }
//                }
//
//                //合成徽章过滤
//                if(!empty($staticCompositeList)) {
//                    if(!in_array($_item['badge_id'], $staticCompositeList)) {
//                        continue;
//                    }
//                }
//
//                //判断是否是新获得徽章
//                if ( in_array($_item['id'], $newBadgeIdArr) ) {
//                    $_item['is_new'] = 1;
//                    $this->redis->sRem($newBadgeKey, $_item['id']);
//                }
//                //判断是否是已装备徽章
//                if ( $_item['player_coach_id'] ) {
//                    $_item['is_equipped'] = 1;
//                }
//
//                $count++;
//                if($count <= $start) {
//                    continue;
//                }
//                $list[] = $_item;
//                $pageCount ++;
//
//                if($pageCount >= $num + 1) {
//                    break;
//                }
//            }
//        }
//
//        if ( count($list) <= $num ) {
//            $isLastPage = 1;
//        } else {
//            array_pop($list);
//        }
//
//        //玩家总徽章数
//        $key = tt_create_rkey([static::PLAYER_BADGE_LIST_KEY, $uid]);
//        $allList = $this->redis->zCard($key);
//
//        return [
//            'list' => $list,
//            'is_last_page' => $isLastPage,
//            'static_data' => $qualityList,
//            'resource' => $resource,
//            'quality' => $quality,
//            'current_page' => $page,
//            'all_num' => $allList,
//        ];
//
//    }

    /**
     * 装备徽章到卡牌
     *
     * @param array $ids
     * @param int $playerCardId
     * @param bool $addLock
     *
     * @return int|array
     */
    public function equipBadge(array $ids, int $playerCoachId) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $time = tt_time();
        $mainCardInfo = M('User_CoachCards')->checkGetPlayerCard($playerCoachId);

        //判断卡牌是否是自己的
        if ($mainCardInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $deletePlayerBadgeIds = $badgePositionArr = $notifyList = [];
        //玩家卡牌的徽章列表
        $currentPlayerBadgeIds = $bindBadgeIds = $mainCardInfo['player_badge_ids'];

        $playerBadgeIds = array_unique($ids);
        $playerBadgeIds = array_values($playerBadgeIds);
        $playerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($playerBadgeIds, array('player_id', 'badge_id', 'player_coach_id', 'state'));
        foreach ($playerBadgeIds as $index => $playerBadgeId) {
            $playerBadgeInfo = $playerBadgeInfos[$index];
            if(empty($playerBadgeInfo)) {
                E(Constant_Status::BADGE_EMPTY);
            }

            if (empty($playerBadgeInfo['state'])) {
                continue;
            }

            if ($playerBadgeInfo['player_id'] != $this->uid) {
                E(Constant_Status::BADGE_EXCEPTION);
            }

            //徽章静态信息
            $staticCoachBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
            //从徽章原绑定卡牌的徽章列表中删除
            if (!empty($playerBadgeInfo['player_coach_id']) && $playerBadgeInfo['player_coach_id'] != $playerCoachId ) {
                $deletePlayerBadgeIds[$playerBadgeId] = $playerBadgeInfo['player_coach_id'];
                //徽章位置
                $badgePositionArr[$playerBadgeId] = $staticCoachBadgeInfo['position'];
            }

            //卡牌身上之前的徽章
            if(!empty($currentPlayerBadgeIds[$staticCoachBadgeInfo['position']])) {
                $currentPlayerBadgeId = $currentPlayerBadgeIds[$staticCoachBadgeInfo['position']];
                if($currentPlayerBadgeId != $playerBadgeId) {
                    //重置玩家卡牌原位置徽章绑定数据
                    $this->redis->setPlayerCoachBadgeInfo($currentPlayerBadgeId, [
                        'player_coach_id' => 0,
                        'bind_time' => 0,
                    ], $this->playerExpireTime);

                }
            }
            $position = $staticCoachBadgeInfo['position'];
            $bindBadgeIds[$position] = $playerBadgeId;

            //徽章绑定卡牌
            $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, [
                'player_coach_id' => $playerCoachId,
                'bind_time' => $time,
            ], $this->playerExpireTime);

            $notifyList[$playerBadgeId] = array(
                'id' => $playerBadgeId,
                'player_coach_id' => $playerCoachId,
                'bind_time' => $time,
            );
        }

        $playerCoachIds = array($playerCoachId);
        if(!empty($deletePlayerBadgeIds)) {
            foreach ($deletePlayerBadgeIds as $deletePlayerBadgeId => $deletePlayerCoachId) {
                //重置玩家卡牌原位置徽章绑定数据
                $playerDelCoachInfo = Redis('CoachCards')->getPlayerCardsInfo($deletePlayerCoachId, array('player_badge_ids'));
                $deletePos = $badgePositionArr[$deletePlayerBadgeId];
                unset($playerDelCoachInfo['player_badge_ids'][$deletePos]);
                Redis('CoachCards')->setPlayerCardsInfo($deletePlayerCoachId, $playerDelCoachInfo);
                array_push($playerCoachIds, $deletePlayerCoachId);
            }
        }

        
        //计算卡牌的徽章属性加成
//        $this->countPlayerCardBadgeBuff($playerCoachId);

        //更新玩家卡牌绑定的信息
        Redis('CoachCards')->setPlayerCardsInfo($playerCoachId, array('player_badge_ids' => $bindBadgeIds), $this->playerExpireTime);

        //计算被卸下卡牌的徽章属性加成-消息队列执行
//        $queueKey = tt_create_rkey(['queue_statistic_list', $uid % C('DAEMON.services.queueStatistic')]);
//        foreach ( $deletePlayerBadgeIds as $_playerCardId => $_ids ) {
//            $this->redis->rPush($queueKey, json_encode(array(
//                'func' => 'updatePlayerCardBadgeBuff',
//                'data' => [$uid, $_playerCardId, $_ids]
//            )));
//        }
        //更新玩家卡牌战力
        M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, $playerCoachIds);

        return array(
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 从卡牌卸下徽章
     *
     * @param array $ids
     * @param int $playerCardId
     *
     * @return int|array
     */
    public function getOffBadge(array $ids, int $playerCoachId)
    {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //卡牌信息
        $mainCardInfo = M('User_CoachCards')->checkGetPlayerCard($playerCoachId);

        //判断卡牌是否是自己的
        if ($mainCardInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerBadgeIds = array_unique($ids);
        $playerBadgeIds = array_values($playerBadgeIds);
        $playerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($playerBadgeIds, array('player_id', 'badge_id', 'player_coach_id', 'state'));

        //玩家卡牌的徽章列表
        $currentPlayerBadgeIds = $mainCardInfo['player_badge_ids'];
        $notifyList = array();
        foreach ($playerBadgeIds as $index => $playerBadgeId) {
            $playerBadgeInfo = $playerBadgeInfos[$index];
            if (empty($playerBadgeInfo)) {
                continue;
            }

            //更新玩家卡牌徽章绑定数据
            $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, [
                'player_coach_id' => 0,
                'bind_time' => 0,
            ], $this->playerExpireTime);

            $notifyList[$playerBadgeId] = array(
                'id' => $playerBadgeId,
                'player_coach_id' => 0,
                'bind_time' => 0,
            );

            //徽章静态信息
            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
            unset($currentPlayerBadgeIds[$staticBadgeInfo['position']]);

        }

        //更新玩家卡牌绑定的信息
        Redis('CoachCards')->setPlayerCardsInfo($playerCoachId, array('player_badge_ids' => $currentPlayerBadgeIds), $this->playerExpireTime);
        //计算卡牌的徽章属性加成
//        $this->countPlayerCardBadgeBuff($playerCardId, [], $deleteIds, 1);
        //更新玩家卡牌战力
        M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerCoachId));

        return array(
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 计算卡牌徽章属性加成
     *
     * @param $playerCardId
     * @param array $playerBadgeInfoArr
     * @param array $deleteIds
     *
     * @return mixed
     */
    public function countPlayerCardBadgeBuff($playerCoachId, &$buffList, $isTargetCard = 0)
    {
        $suitArr = $allBuffList = $playerBadgeInfoArr = [];
        $offenseAddition = $defenseAddition = 0;
        if ($playerCoachId) {
            $playerCardInfo = Redis('CoachCards')->getPlayerCardsInfo($playerCoachId, array('player_id', 'player_badge_ids'));
            $playerBadgeIds = $playerCardInfo['player_badge_ids'];
            $playerId = $playerCardInfo['player_id'];
            $ids = array_values($playerBadgeIds);

            $fields = [
                'id',
                'name',
                'exp',
                'level',
                'badge_id',
                'player_coach_id',
                'quality',
                'quality_id',
                'position',
                'exchange_exp',
                'buff_info',
                'additional_buff_info',
                'additional_buffs',
                'state',
            ];

            $playerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($ids, $fields);

            //删除位置重复或已删除的徽章id
            foreach ($ids as $idx => $id ) {
                $playerBadgeInfo = $playerBadgeInfos[$idx];
                $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
                $playerBadgeInfoArr += [$staticBadgeInfo['position'] => $staticBadgeInfo];
                $staticBadgeLevelInfo = Static_Data::getCoachBadgeLevelInfo($staticBadgeInfo['quality_id'], $staticBadgeInfo['position'], $playerBadgeInfo['level']);
                //buff_id 列表
                $staticBuffInfo = Static_Data::getBuffInfo($staticBadgeLevelInfo['buff_id']);
                if(!empty($staticBuffInfo) ) {
                    $buffList[] = array('id' => $staticBadgeLevelInfo['buff_id'], 'multiple' => 1);
                }
                $allBuffList[] = array('id' => $staticBadgeLevelInfo['buff_id'], 'multiple' => 1);

                //副属性buff_id 列表
                if(!empty($playerBadgeInfo['additional_buffs'])) {
                    $additionalBuffIds = explode('|', $playerBadgeInfo['additional_buffs']);
                    foreach($additionalBuffIds as $additionalBuffId) {
                        if(empty($additionalBuffId)) continue;
                        $additionalBuffInfo = Static_Data::getBadgeAdditionalBuffById($additionalBuffId);
                        if(!empty($additionalBuffInfo)) {
                            $buffList[] = array('id' => $additionalBuffInfo['buff_id'], 'multiple' => 1);
                            $allBuffList[] = array('id' => $additionalBuffInfo['buff_id'], 'multiple' => 1);
                        }
                    }
                }
            }

            //计算属性加成
            foreach ($playerBadgeInfoArr as $_playerBadgeInfo) {
                //计算套装
                if (isset($suitArr[$_playerBadgeInfo['suit_id'] . '|0'])) {
                    $suitArr[$_playerBadgeInfo['suit_id'] . '|0'] += 1;
                } else {
                    $suitArr[$_playerBadgeInfo['suit_id'] . '|0'] = 1;
                }

                //特殊套装(只有品质为橙色和红色才有)
                if(!empty($_playerBadgeInfo['special_suit_id'])  && in_array($_playerBadgeInfo['quality_id'], self::SPECIAL_SUIT_QUALITY)) {
                    if ( isset($suitArr[$_playerBadgeInfo['special_suit_id'] . '|' . $_playerBadgeInfo['quality_id']]) ) {
                        $suitArr[$_playerBadgeInfo['special_suit_id'] . '|' . $_playerBadgeInfo['quality_id']] += 1;
                    } else {
                        $suitArr[$_playerBadgeInfo['special_suit_id'] . '|' . $_playerBadgeInfo['quality_id']] = 1;
                    }
                }

            }

            //计算套装属性加成
            foreach ($suitArr as $_suitId => $_num) {
                $suitIdAndQuality = explode('|', $_suitId);
                $_buffArr = Static_Data::getBadgeSuitBuffList($suitIdAndQuality[0]);
                foreach ( $_buffArr as $_buff ) {
                    if ( $_buff['num'] <= $_num ) {
                        //buff_id 列表
                        $staticBuffInfo = Static_Data::getBuffInfo($_buff['buff_id']);
                        if(!empty($staticBuffInfo) && $isTargetCard) {
                            $buffList[] = array('id' => $_buff['buff_id'], 'multiple' => 1);
                        }
                        //buff_id 列表
                        $allBuffList[] = array('id' => $_buff['buff_id'], 'multiple' => 1);

                        //战术加成
                        if(!empty($_buff['tactics_addition_num'])) {
                            if($_buff['tactics_type'] == 1) {
                                $offenseAddition = bcadd($offenseAddition, $_buff['tactics_addition_num'], 4);
                            }

                            if($_buff['tactics_type'] == 2) {
                                $defenseAddition = bcadd($defenseAddition, $_buff['tactics_addition_num'], 4);
                            }

                            if($_buff['tactics_type'] == 3) {
                                $offenseAddition = bcadd($offenseAddition, $_buff['tactics_addition_num'], 4);
                                $defenseAddition = bcadd($defenseAddition, $_buff['tactics_addition_num'], 4);
                            }
                        }
                    }
                }
            }
            //更新战术
            $inLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($playerId, $playerCoachId);
            if($inLineupIds){
                $lineupIdList = array_keys($inLineupIds);
                $lineupInfos = Redis('CoachLineup')->getLineupInfos($lineupIdList, array('offense_addition', 'defense_addition'));
                foreach ($lineupIdList as $index => $lineupId){
                    $lineupInfo = $lineupInfos[$index];
                    if(!empty($offenseAddition)) {
                        $lineupInfo['offense_addition'] = bcadd($lineupInfo['offense_addition'], $offenseAddition, 4);
                    }

                    if (!empty($defenseAddition)) {
                        $lineupInfo['defense_addition'] = bcadd($lineupInfo['defense_addition'], $defenseAddition, 4);
                    }
                    Redis('CoachLineup')->setLineupInfo($lineupId, $lineupInfo,$this->playerExpireTime);
                }
            }
        }




        return array($allBuffList, $buffList);
    }

    /**
     * 获取教练徽章套装buff列表（仅套装属性，用于加到球员卡上）
     * @param int $playerCoachId 教练卡ID
     * @return array [buff列表, debuff列表]
     */
    public function getCoachBadgeSuitBuffList($playerCoachId) {
        $buffList = [];
        $debuffList = [];
        if (empty($playerCoachId)) {
            return [$buffList, $debuffList];
        }

        $playerCardInfo = Redis('CoachCards')->getPlayerCardsInfo($playerCoachId, array('player_badge_ids'));
        if (empty($playerCardInfo['player_badge_ids'])) {
            return [$buffList, $debuffList];
        }

        $ids = array_values($playerCardInfo['player_badge_ids']);
        $fields = ['id', 'badge_id', 'level', 'quality_id'];
        $playerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($ids, $fields);

        $suitArr = [];
        foreach ($ids as $idx => $id) {
            $playerBadgeInfo = $playerBadgeInfos[$idx];
            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
            if (empty($staticBadgeInfo)) {
                continue;
            }

            //计算套装数量
            if (isset($suitArr[$staticBadgeInfo['suit_id'] . '|0'])) {
                $suitArr[$staticBadgeInfo['suit_id'] . '|0'] += 1;
            } else {
                $suitArr[$staticBadgeInfo['suit_id'] . '|0'] = 1;
            }

            //特殊套装(只有品质为橙色和红色才有)
            if (!empty($staticBadgeInfo['special_suit_id']) && in_array($staticBadgeInfo['quality_id'], self::SPECIAL_SUIT_QUALITY)) {
                $key = $staticBadgeInfo['special_suit_id'] . '|' . $staticBadgeInfo['quality_id'];
                if (isset($suitArr[$key])) {
                    $suitArr[$key] += 1;
                } else {
                    $suitArr[$key] = 1;
                }
            }
        }

        //获取套装buff，区分buff和debuff
        foreach ($suitArr as $_suitId => $_num) {
            $suitIdAndQuality = explode('|', $_suitId);
            $_buffArr = Static_Data::getBadgeSuitBuffList($suitIdAndQuality[0]);
            foreach ($_buffArr as $_buff) {
                if ($_buff['num'] <= $_num) {
                    $staticBuffInfo = Static_Data::getBuffInfo($_buff['buff_id']);
                    if ($staticBuffInfo && isset($staticBuffInfo['is_debuff']) && $staticBuffInfo['is_debuff']) {
                        //debuff不加入buff_list，而是单独返回用于战前传递给对方
                        $debuffList[] = $_buff['buff_id'];
                    } else {
                        //buff加入buff_list
                        $buffList[] = array('id' => $_buff['buff_id'], 'multiple' => 1);
                    }
                }
            }
        }

        return [$buffList, $debuffList];
    }

    /**
     * 获取卡牌徽章属性加成
     *
     * @param $playerCardId
     *
     * @return array|bool|int|string
     */
//    public function getPlayerCardBadgeBuff($playerCardId)
//    {
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_BUFF_COUNT_KEY, $playerCardId]);
//        $badgeBuffInfo = $this->redis->hGetAll($key);
//        $badgeBuffInfo['suit_buff_info'] = isset($badgeBuffInfo['suit_buff_info']) ? json_decode($badgeBuffInfo['suit_buff_info'], true) : [];
//        $badgeBuffInfo['buff_info'] = isset($badgeBuffInfo['buff_info']) ? json_decode($badgeBuffInfo['buff_info'], true) : [];
//        $badgeBuffInfo['buff_id_list'] = isset($badgeBuffInfo['buff_id_list']) ? json_decode($badgeBuffInfo['buff_id_list'], true) : [];
//
//        return $badgeBuffInfo;
//    }

    /**
     * 更新卡牌徽章属性加成-消息队列使用
     *
     * @param $uid
     * @param $playerCardId
     * @param array $deleteIds
     */
//    public function queueUpdatePlayerCardBadgeBuff($uid, $playerCardId, $deleteIds = [])
//    {
//        $this->setPlayerId($uid);
//        $this->countPlayerCardBadgeBuff($playerCardId, [], $deleteIds);
//        $this->redis->commitMulti();
//    }


    /**
     * 一键穿戴
     * @param int $playerCardId
     * @return int|array
     */
    public function aKeyToWear($playerCoachId, $playerBadgeIds = array())
    {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //判断卡牌是否是自己的
        $playerCoachInfo = M('User_CoachCards')->checkGetPlayerCard($playerCoachId);

        $playerBadgeInfoArr = [];
        $time = tt_time();
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $uid, $playerCardId]);
//        $position = $this->redis->zRange($key, 0, -1, true);
//        $position = $position ?: [];

        $positionIds = $playerCoachInfo['player_badge_ids'];
        $notifyList = $updateCoachCards = array();
        for ( $_pos = 1; $_pos <= self::BADGE_NUM; $_pos++ ) {
            //没传的位置不做处理
            if(empty($playerBadgeIds[$_pos])) {
                continue;
            }
            $playerBadgeId = $playerBadgeIds[$_pos];

            $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($playerBadgeId, array('player_id', 'badge_id'));

            if (empty($playerBadgeInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }

            if ($playerBadgeInfo['player_id'] != $this->uid) {
                E(Constant_Status::PARAM_ERROR);
            }

            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
            if($staticBadgeInfo['position'] != $_pos) {
                E(Constant_Status::PARAM_ERROR);
            }

            if (!empty($positionIds[$_pos])) {
                $oldPlayerBadgeId = $positionIds[$_pos];
                //更新玩家卡牌徽章绑定数据
                $this->redis->setPlayerCoachBadgeInfo($oldPlayerBadgeId, ['player_coach_id' => 0,'bind_time' => 0], $this->playerExpireTime);

                $notifyList[$oldPlayerBadgeId] = array(
                    'id'              => $oldPlayerBadgeId,
                    'player_coach_id'  => 0,
                    'bind_time'    => 0,
                );
            }

            //更新玩家卡牌徽章绑定数据
            $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, [
                'player_coach_id' => $playerCoachId,
                'bind_time' => $time,
            ], $this->playerExpireTime);

            //添加玩家卡牌徽章关系
            $updateCoachCards[$_pos] = $playerBadgeId;

            $notifyList[$playerBadgeId] = array(
                'id'              => $playerBadgeId,
                'player_coach_id'  => $playerCoachId,
                'bind_time'    => $time,
            );
        }

        //删除玩家卡牌徽章关系
        if(!empty($updateCoachCards)) {
            Redis('CoachCards')->setPlayerCardsInfo($playerCoachId, array('player_badge_ids' => $updateCoachCards), $this->playerExpireTime);

            //更新玩家卡牌战力
            M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerCoachId));

        }

//        /** @var Model_Common_Tracer $model */
//        $model = M('Common_Tracer');
//        $model->activity([Model_Common_Tracer::ActivityWareBadge => 1],$this->uid,$time);

        return array(
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 一键卸下
     *
     * @param int $playerCardId
     * @param bool $addLock
     *
     * @return int|array
     */
    public function aKeyToGetOff($playerCoachId, $addLock = false)
    {
        if($addLock) {
            $this->addLock();
            //开关
            if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
                E(Constant_Status::FUNCTION_CLOSED);
            }
        }

        //判断卡牌是否是自己的
        $playerCoachInfo = M('User_CoachCards')->checkGetPlayerCard($playerCoachId);

        $notifyList = [];
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $uid, $playerCardId]);
//        $position = $this->redis->zRange($key, 0, -1, true);
//        $position = $position ?: [];
//        $this->redis->delete($key);

        if(empty($playerCoachInfo['player_badge_ids'])) {
            return true;
        }

        $time = tt_time();
        foreach ($playerCoachInfo['player_badge_ids'] as $_pos => $playerBadgeId) {
            //更新玩家卡牌徽章绑定数据
            $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, ['player_coach_id' => 0,'bind_time' => 0], $this->playerExpireTime);
            $notifyList[$playerBadgeId] = array(
                'id'              => $playerBadgeId,
                'player_coach_id'  => 0,
                'bind_time'    => 0,
            );
        }

        //删除玩家卡牌徽章关系
        Redis('CoachCards')->setPlayerCardsInfo($playerCoachId, array('player_badge_ids' => array()), $this->playerExpireTime);

        //更新玩家卡牌战力
        M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerCoachId));

        return array(
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 卡牌详情
     * @param $playerCardId
     * @return mixed
     */
//    public function getPlayerCardInfo($playerCardId)
//    {
//
//        $result = M('User_PlayerFight')->getPlayerCpCardAttr($playerCardId);
//        if(empty($result)) {
//            return Constant_Status::PARAM_ERROR;
//        }
//        //徽章buff加成
//        $badgeBuffInfo = $this->getPlayerCardBadgeBuff($playerCardId);
//        //徽章名称特殊属性
//        $badgeNameBySuit = Static_Data::getBadgeNameBySpecialSuitList();
//
//        $result['badge_buff_info'] = $badgeBuffInfo;
//        $hasSuitList = $_baselSuitInfoArr = $hasBaseSuitList = array();
//
//        $suitBuffInfo = $result['badge_buff_info']['suit_buff_info'];
//
//        foreach ($suitBuffInfo as $suitInfo) {
//            $hasBaseSuitList[$suitInfo['suit_id']][$suitInfo['num']] = $suitInfo['num'];
//            if(isset($suitInfo['is_special']) && in_array($suitInfo['is_special'], self::SPECIAL_SUIT_QUALITY)) {
//                $hasSuitList[$suitInfo['suit_id']]= $suitInfo['is_special'];
//            }
//        }
//
//        foreach ($hasBaseSuitList as $suitId => $tmp) {
//            $_baselSuitInfoArr[$suitId] = $suitId;
//            if (isset($badgeNameBySuit[$suitId])) {
//                foreach ($badgeNameBySuit[$suitId] as $quality => $specialSuitId) {
//                    if (!isset($_baselSuitInfoArr[$specialSuitId])) {
//                        $hasSuitList[$specialSuitId]= $quality;
//                        $_baselSuitInfoArr[$specialSuitId] = $specialSuitId;
//                    }
//                }
//            }
//        }
//
//        $list = array();
//        foreach ($_baselSuitInfoArr as $suitId) {
//            $suitList = Static_Data::getBadgeSuitBuffList($suitId);
//            foreach ($suitList as $_suitInfo) {
//                $buffInfo = Static_Data::getCpCardBuffById($_suitInfo['buff_id']);
//                $list[] = [
//                    'name' => $_suitInfo['name'],
//                    'suit_id' => $_suitInfo['suit_id'],
//                    'quality_id' => $hasSuitList[$_suitInfo['suit_id']] ?? 0,
//                    'num' => $_suitInfo['num'],
//                    'value' => $buffInfo['name'] ?? '',
//                    'is_have' => (int)isset($hasBaseSuitList[$_suitInfo['suit_id']][$_suitInfo['num']]),
//                    'is_special' => $hasSuitList[$_suitInfo['suit_id']] ?? 0,
//                ];
//            }
//        }
//
//        array_multisort(getColumn($list, 'name'), SORT_ASC, getColumn($list, 'num'), SORT_ASC, getColumn($list, 'is_special'), SORT_ASC, $list);
//        $result['badge_buff_info']['suit_buff_info'] = $list;
//
//        //徽章加成加入pt数据
//        $fieldList = array(
//            'two_points',
//            'three_points',
//            'assists',
//            'rebounds',
//            'steals',
//            'blocks'
//        );
//        //单个徽章加成
//        foreach ($fieldList as $field) {
//            $result['pts']['badge'][$field] = 0;
//            if (isset($badgeBuffInfo[$field])) {
//                $result['pts']['badge'][$field] += $badgeBuffInfo[$field];
//            }
//        }
//
//
//        //徽章套装的属性加成
//        if (!empty($badgeBuffInfo['suit_buff_info'])) {
//            foreach ($badgeBuffInfo['suit_buff_info'] as $suitBuffInfo) {
//                $staticBuffInfo = M('User_PlayerFight')->getStaticCardBuffInfo($suitBuffInfo['buff_id']);
//                if(!empty($staticBuffInfo)) {
//                    if (empty($staticBuffInfo['is_debuff']) || (!empty($staticBuffInfo['is_debuff']) && $staticBuffInfo['target_type'] <= 1)) {
//                        foreach ($fieldList as $attr) {
//                            if (!empty($staticBuffInfo['is_ratio'])) {
//                                $staticBuffInfo[$attr] = (int)($result[$attr . '_pt_total'] * $staticBuffInfo[$attr] / 100);
//                            }
//                            $result['pts']['badge'][$attr] += $staticBuffInfo[$attr];
//                        }
//                    }
//                }
//            }
//        }
//
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $result['player_id'], $playerCardId]);
//        $ids = $this->redis->zRange($key, 0, -1);
//
//        //徽章列表
//        $result['badge_list'] = [];
//        $redPointArr = $this->getRedPoint($playerCardId);
//        foreach ( $ids as $_id ) {
//            $_info = $this->findById($_id, [
//                'name',
//                'exp',
//                'position',
//                'icon',
//                'badge_id',
//                'level',
//                'quality',
//                'player_coach_id',
//                'quality_id',
//                'quality_img_dir',
//                'suit_id',
//                'special_suit_id',
//                'is_lock',
//            ], true);
//
//            if ( !$_info ) {
//                continue;
//            }
//
//            $_info['is_show_red_point'] = 0;
//            if ( in_array($_info['position'], $redPointArr) ) {
//                $_info['is_show_red_point'] = 1;
//                $redPointArr = array_diff($redPointArr, [$_info['position']]);
//            }
//
//            $result['badge_list'][$_info['position']] = $_info;
//        }
//
//        //未装备徽章的位置和红点
//        for ( $i = 1; $i <= 6; $i++ ) {
//            if ( !isset($result['badge_list'][$i]) ) {
//                $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LEVEL_QUALITY_LIST_KEY, $this->uid, $i]);
//                $is_have_badge = $this->redis->exists($key);
//                $result['badge_list'][$i] = [
//                    'is_show_red_point' => in_array($i, $redPointArr) && !empty($is_have_badge) ? 1 : 0,
//                    'position' => $i,
//                    'icon' => "kong_{$i}.png",
//                    "name" => '暂未装备',
//                    "quality_img_dir" => 'kong',
//                    "is_have_badge" => $is_have_badge,
//                ];
//            }
//        }
//
//        $result['badge_list'] = array_values($result['badge_list']);
//
//        return $result;
//    }


    /**
     * 徽章详情
     *
     * @param $id
     *
     * @param $playerCardId
     *
     * @return array|bool|int|string
     */
//    public function getPlayerCardBadgeInfo($id, $playerCardId = 0)
//    {
//        $uid = $this->uid;
//        $playerBadgeInfo = $this->findById($id, [], true, true);
//        if(empty($playerBadgeInfo['state'])) {
//            return Constant_Status::PARAM_ERROR;
//        }
//
//        $currentPlayerBadgeInfo = $playCardSuitBuffInfo = [];
//        $suitCount = 1;
//        $specialSuitCount = 1;
//        if ( $playerCardId ) {
//            //徽章buff加成
//            $badgeBuffInfo = $this->getPlayerCardBadgeBuff($playerCardId);
//            $playCardSuitBuffInfo = $badgeBuffInfo['suit_buff_info'];
//        }
//        //普通套装ID对应特殊套装ID
//        $suitBySpecialList = Static_Data::getBadgeNameBySpecialSuitList();
//        //判断徽章是否装备在当前卡牌,不是则获取当前卡牌相同位置的徽章信息
//        if ( $playerCardId && $playerBadgeInfo['player_coach_id'] != $playerCardId ) {
//            $currentPlayerBadgeInfo = $playerBadgeInfo;
//            $playerBadgeInfo = [];
//            //当前卡牌的所有徽章id
//            $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $uid, $playerCardId]);
//            $ids = $this->redis->zRange($key, 0, -1);
//
//            //获取相同位置的徽章信息和套装数量
//            foreach ( $ids as $_id ) {
//                $_info = $this->findById($_id, ['suit_id', 'special_suit_id', 'badge_id', 'level', 'position'], true);
//                if ( $currentPlayerBadgeInfo['position'] == $_info['position'] ) {
//                    $playerBadgeInfo = $this->findById($_id, [], true, true);
//                } else {
//                    if ( $currentPlayerBadgeInfo['suit_id'] == $_info['suit_id'] ) {
//                        $suitCount += 1;
//                    }
//                    //特殊套装
//                    if (in_array($currentPlayerBadgeInfo['quality_id'], self::SPECIAL_SUIT_QUALITY) && !empty($currentPlayerBadgeInfo['special_suit_id']) && !empty($_info['special_suit_id']) && $currentPlayerBadgeInfo['special_suit_id'] == $_info['special_suit_id']) {
//                        $specialSuitCount += 1;
//                    }
//                }
//            }
//
//            if ( $playerBadgeInfo ) {
//                $suitBuffInfo = $specialSuitBuffInfo = array();
//                //套装加成列表
//                $_suitInfoArr = Static_Data::getBadgeSuitBuffList($currentPlayerBadgeInfo['suit_id']);
//                foreach ( $_suitInfoArr as $_suitInfo ) {
//                    $suitBuffInfo[] = [
//                        'name' => $_suitInfo['name'],
//                        'suit_id' => $_suitInfo['suit_id'],
//                        'num' => $_suitInfo['num'],
//                        'value' => Static_Data::getCpCardBuffById($_suitInfo['buff_id'])['name'],
//                        'is_have' => $suitCount >= $_suitInfo['num'] ? 1 : 0,
//                        'is_special' => 0,
//                    ];
//                }
//                //特殊套装
//                if (in_array($currentPlayerBadgeInfo['quality_id'], self::SPECIAL_SUIT_QUALITY) && !empty($currentPlayerBadgeInfo['special_suit_id'])) {
//                    $_specialSuitInfoArr = Static_Data::getBadgeSuitBuffList($currentPlayerBadgeInfo['special_suit_id']);
//                    foreach ( $_specialSuitInfoArr as $_specialSuitInfo ) {
//                        $specialSuitBuffInfo[] = [
//                            'name' => $_specialSuitInfo['name'],
//                            'suit_id' => $_specialSuitInfo['suit_id'],
//                            'num' => $_specialSuitInfo['num'],
//                            'value' => Static_Data::getCpCardBuffById($_specialSuitInfo['buff_id'])['name'],
//                            'is_have' => $specialSuitCount >= $_specialSuitInfo['num'] ? 1 : 0,
//                            'is_special' => $currentPlayerBadgeInfo['quality_id'],
//                        ];
//                    }
//                } else {
//                    if(!empty($suitBySpecialList[$currentPlayerBadgeInfo['suit_id']])) {
//                        foreach ($suitBySpecialList[$currentPlayerBadgeInfo['suit_id']] as $qualityId => $specialSuitId) {
//                            $_specialSuitInfoArr = Static_Data::getBadgeSuitBuffList($specialSuitId);
//                            foreach ( $_specialSuitInfoArr as $_specialSuitInfo ) {
//                                $specialSuitBuffInfo[] = [
//                                    'name' => $_specialSuitInfo['name'],
//                                    'suit_id' => $_specialSuitInfo['suit_id'],
//                                    'num' => $_specialSuitInfo['num'],
//                                    'value' => Static_Data::getCpCardBuffById($_specialSuitInfo['buff_id'])['name'],
//                                    'is_have' => 0,
//                                    'is_special' => $qualityId,
//                                ];
//                            }
//                        }
//                    }
//                }
//                $currentPlayerBadgeInfo['suit_buff_info'] = array_merge($suitBuffInfo, $specialSuitBuffInfo);
//                array_multisort(getColumn($currentPlayerBadgeInfo['suit_buff_info'], 'num'), SORT_ASC, $currentPlayerBadgeInfo['suit_buff_info']);
//            } else {
//                $playerBadgeInfo = $currentPlayerBadgeInfo;
//                $currentPlayerBadgeInfo = [];
//            }
//        }
//
//        //套装加成列表
//        $suitInfo = Static_Data::getBadgeSuitBuffList($playerBadgeInfo['suit_id']);
//
//        $suitBuffInfoArr = $specialSuitBuffInfoArr = [];
//        foreach ( $suitInfo as $_suit ) {
//            $suitBuffInfo = [
//                'name' => $_suit['name'],
//                'suit_id' => $_suit['suit_id'],
//                'num' => $_suit['num'],
//                'value' => Static_Data::getCpCardBuffById($_suit['buff_id'])['name'] ?? '',
//                'is_have' => 0,
//                'is_special' => 0,
//            ];
//            foreach ( $playCardSuitBuffInfo as $_buff ) {
//                if ( $_buff['suit_id'] == $_suit['suit_id'] && $_buff['num'] == $_suit['num'] ) {
//                    $suitBuffInfo['is_have'] = 1;
//                }
//            }
//            $suitBuffInfoArr[] = $suitBuffInfo;
//        }
//
//        //特殊套装
//        if (in_array($playerBadgeInfo['quality_id'], self::SPECIAL_SUIT_QUALITY) && !empty($playerBadgeInfo['special_suit_id'])) {
//            $specialSuitInfoArr = Static_Data::getBadgeSuitBuffList($playerBadgeInfo['special_suit_id']);
//            foreach ($specialSuitInfoArr as $_specialSuit) {
//                $specialSuitBuffInfo = [
//                    'name' => $_specialSuit['name'],
//                    'suit_id' => $_specialSuit['suit_id'],
//                    'num' => $_specialSuit['num'],
//                    'value' => Static_Data::getCpCardBuffById($_specialSuit['buff_id'])['name'] ?? '',
//                    'is_have' => 0,
//                    'is_special' => $playerBadgeInfo['quality_id'],
//                ];
//                foreach ( $playCardSuitBuffInfo as $_buff ) {
//                    if ( $_buff['suit_id'] == $_specialSuit['suit_id'] && $_buff['num'] == $_specialSuit['num'] ) {
//                        $specialSuitBuffInfo['is_have'] = 1;
//                    }
//                }
//                $specialSuitBuffInfoArr[] = $specialSuitBuffInfo;
//            }
//
//        } else {
//            if(!empty($suitBySpecialList[$playerBadgeInfo['special_suit_id']])) {
//                $_specialSuitInfoArr = Static_Data::getBadgeSuitBuffList($playerBadgeInfo['special_suit_id']);
//                foreach ( $_specialSuitInfoArr as $_specialSuitInfo ) {
//                    $specialSuitBuffInfo = [
//                        'name' => $_specialSuitInfo['name'],
//                        'suit_id' => $_specialSuitInfo['suit_id'],
//                        'num' => $_specialSuitInfo['num'],
//                        'value' => Static_Data::getCpCardBuffById($_specialSuitInfo['buff_id'])['name'],
//                        'is_have' => 0,
//                        'is_special' => $suitBySpecialList[$playerBadgeInfo['special_suit_id']],
//                    ];
//                    $specialSuitBuffInfoArr[] = $specialSuitBuffInfo;
//                }
//            }
//        }
//
//        $playerBadgeInfo['suit_buff_info'] = array_merge($suitBuffInfoArr, $specialSuitBuffInfoArr);
//        array_multisort(getColumn($playerBadgeInfo['suit_buff_info'], 'num'), SORT_ASC, $playerBadgeInfo['suit_buff_info']);
//        if ( !$currentPlayerBadgeInfo ) {
//            $currentPlayerBadgeInfo = $playerBadgeInfo;
//            $playerBadgeInfo = [];
//        }
//
//        //等级列表
//        if ( !$playerCardId ) {
//            $levelList = Static_Data::getCoachBadgeLevelInfoListByQualityIdAndPosition(
//                $currentPlayerBadgeInfo['quality_id'],
//                $currentPlayerBadgeInfo['position']
//            );
//
//            foreach ( $levelList as $_key => $_level ) {
//                $levelList[$_key]['buff_info'] = Static_Data::getCpCardBuffDesc($_level['buff_id']);
//            }
//
//            $currentPlayerBadgeInfo['level_list'] = $levelList;
//        }
//
//
//        return [
//            'current_player_badge_info' => $currentPlayerBadgeInfo,
//            'compare_player_badge_info' => $playerBadgeInfo,
//        ];
//    }

    /**
     * 获取卡牌列表(包括徽章属性加成)
     *
     * @param int $position
     * @param int $offset
     * @param int $limit
     * @param int $excludePlayerCardId
     * @param int $sort
     * @param string $type
     * @return mixed
     */
//    public function getPlayerCardList($position = 0, $offset = 0, $limit = 10, $excludePlayerCardId = 0, $sort = 0, $type = 'reserve')
//    {
//        $list = $res = array();
//        $isLastPage = 0;
//        $systemCachePostfix = Static_Data::getSystemCachePostfix();
//        $tmpKey = tt_create_rkey(array('tmp', 'player_cp_card_list', $this->uid, 0, $type, $systemCachePostfix, 0));
//        $tmpList = $this->redis->zRange($tmpKey, 0, -1);
//        if(!empty($tmpList)) {
//            foreach ($tmpList as $cardInfoStr) {
//                $cardInfo = json_decode($cardInfoStr, true);
//                if(empty($cardInfo['is_have_badge'])) {
//                    continue;
//                }
//                $list[] = $cardInfo;
//            }
//        } else {
//            $cardsMap = M('User_PlayerFight')->getCPCardsList($this->uid);
//            list($cardList, $rankList) = M('User_PlayerCPCardStar')->getViewCardList($cardsMap, $type, $position, 0, $sort);
//            arsort ($rankList);
//            foreach ($rankList as $cardId => $rank) {
//                $cardInfo = $cardList[$cardId];
//                $badgeBuffInfo = $this->getPlayerCardBadgeBuff($cardId);
//                if ( !$badgeBuffInfo['buff_id_list'] || $cardId == $excludePlayerCardId) {
//                    unset($rankList[$cardId]);
//                    continue;
//                }
//                $cardInfo['badge_buff_info'] = $badgeBuffInfo;
//                $list[] = $cardInfo;
//            }
//        }
//
//        //$inArenaCards = M("User_PlayerCPCardLeague")->getInArenaCPCardList();
//
//        //位置过滤
//        foreach ($list as $cardInfo){
//            //过滤发展联盟卡牌
//            //if(!empty($inArenaCards[$cardInfo['id']])) {
//            //    continue;
//            //}
//
//            //主位置
//            $cardPositions = array(
//                $cardInfo['card_info']['position'] => $cardInfo['card_info']['position']
//            );
//
//            //备用位置
//            if(isset($cardInfo['card_info']['pos_options']) && $cardInfo['card_info']['pos_options']) {
//                $cardPositions[$cardInfo['card_info']['pos_options']] = $cardInfo['card_info']['pos_options'];
//            }
//
//            if (strpos($position, ',') !== false){
//                $positionArr = explode(',', $position);
//                //如果两者没有交集则跳出循环
//                $positionIntersect = array_intersect($cardPositions, $positionArr);
//                if (empty($positionIntersect)){
//                    continue;
//                }
//            }else{
//                if ($position > 0 && !isset($cardPositions[$position])) {
//                    continue;
//                }
//            }
//            $res[] = $cardInfo;
//        }
//        $resTotal = count($res);
//        if($resTotal <= ($offset+$limit)) {
//            $isLastPage = 1;
//            //如果数量不足
//            if ($resTotal <= $offset){
//                $res = array();
//            }
//        }
//        if (!empty($res)){
//            $res = array_slice($res, $offset, $limit);
//        }
//
//        return array(
//            'list' => $res,
//            'is_last_page' => $isLastPage,
//            'offset' => $offset + $limit,
//        );
//    }

    /**
     * 交换玩家卡牌的徽章
     *
     * @param $playerCardId int 玩家卡牌id
     * @param $swapWith int 交换的玩家卡牌id
     *
     * @return int|array
     */
    public function swapBadgeByPlayerCardId($playerCoachId, $swapPlayerCoachId)
    {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取玩家卡牌信息
        $playerCoachInfo = M('User_CoachCards')->checkGetPlayerCard($playerCoachId);
        //获取玩家卡牌信息
        $swapPlayerCoachInfo = M('User_CoachCards')->checkGetPlayerCard($swapPlayerCoachId);

        if ($playerCoachInfo['player_id'] != $this->uid || $swapPlayerCoachInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $notifyList = array();
        $time = time();
        //交换卡牌徽章
        foreach (array($playerCoachId => $swapPlayerCoachInfo['player_badge_ids'], $swapPlayerCoachId => $playerCoachInfo['player_badge_ids']) as $id => $playerBadgeIds) {
            //删除玩家卡牌徽章关系
            Redis('CoachCards')->setPlayerCardsInfo($id, array('player_badge_ids' => $playerBadgeIds), $this->playerExpireTime);
            foreach ($playerBadgeIds as $pos => $playerBadgeId) {
                //更新玩家卡牌徽章绑定数据
                $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, ['player_coach_id' => $id,'bind_time' => $time], $this->playerExpireTime);
                $notifyList[$playerBadgeId] = array(
                    'id'              => $playerBadgeId,
                    'player_coach_id'  => $id,
                    'bind_time'    => $time,
                );
            }
        }

        //更新玩家卡牌战力
        M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerCoachId, $swapPlayerCoachId));

        return array(
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 徽章静态数据
     * @return array
     */
//    public function getStaticData($type = 0)
//    {
//        $result = [];
//        $result['position'] = Model_User_PlayerBadge::POSITION;
//        $result['suit'] = Static_Data::getBaseSuitList();
//        $result['quality'] = Static_Data::getBadgeQualityList($type);
//
//        return $result;
//    }

    /**
     * 卸下玩家卡牌徽章触发器
     *
     * @param $playerId
     * @param array $playerCardIds
     */
//    public function triggerGetOffPlayerCardsBadge($playerId, array $playerCardIds)
//    {
//        $queueKey = tt_create_rkey(array('queue_statistic_list', $playerId % C('DAEMON.services.queueStatistic')));
//        $this->redis->rPush($queueKey, json_encode(array(
//            'func' => 'getOffPlayerCardsBadge',
//            'data' => array(
//                'player_id' => $playerId,
//                'player_card_ids' => $playerCardIds,
//            ),
//        )));
//    }

    /**
     * 卸下玩家卡牌上的徽章
     *
     * @param $playerCardIds
     *
     * @return bool
     */
    public function queueGetOffPlayerCardsBadge($playerCardIds)
    {
        foreach ( $playerCardIds as $playerCardId ) {
            $this->aKeyToGetOff($playerCardId);
        }

        $this->redis->commitMulti();

        return true;
    }

    /**
     * 更新玩家战力
     *
     */
    private function setPlayersAbility()
    {
        // 更新玩家的战力(此更新为异步更新)
        M('User_PlayerCPCardRank')->triggerSetPlayersAbility($this->uid);
    }

    /**
     * 组装徽章战报数据
     * @param $playerId
     * @param $playerCardId
     * @return array
     */
    public function getMatchBadgeResult($playerId, $playerCardId) {
        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $playerId, $playerCardId]);
        $ids = $this->redis->zRange($key, 0, -1);
        $resultArr = [];
        foreach ( $ids as $_id ) {
            $_info = $this->findById($_id, [
                'badge_id',
                'level',
                'additional_buffs',
            ]);

            if ( !$_info ) {
                continue;
            }

            $resultArr[] = $_info;
        }

        return $this->_getMatchBadgeData($resultArr);
    }

    /**
     * 组装徽章战报数据
     * @param $resultArr
     * @param false $decode
     * @return array
     */
    private function _getMatchBadgeData($resultArr, $decode = false) {
        $data = [];

        if(!empty($resultArr)) {
            $playerBadgeInfoArr = [];

            //徽章列表
            foreach ($resultArr as $result) {
                if ($decode) {
                    $result = json_decode($result, true);
                }
                //徽章静态数据
                $badgeInfo = $this->getBadgeInfoByIdAndLevel($result['badge_id'], $result['level']);
                $playerBadgeInfo = $this->initBadgeStaticData($badgeInfo);
                //合并数据
                $playerBadgeInfo = array_merge($result, $playerBadgeInfo);
                //计算徽章属性加成
                $playerBadgeInfo = $this->setBuffCount($playerBadgeInfo);

                $playerBadgeInfoArr[$playerBadgeInfo['position']] = $playerBadgeInfo;
            }

            //计算徽章加成
            $badgeBuffInfo = $this->countPlayerCardBadgeBuff(0, $playerBadgeInfoArr);
            $badgeBuffInfo['suit_buff_info'] = isset($badgeBuffInfo['suit_buff_info']) ? json_decode($badgeBuffInfo['suit_buff_info'], true) : [];
            $badgeBuffInfo['buff_info'] = isset($badgeBuffInfo['buff_info']) ? json_decode($badgeBuffInfo['buff_info'], true) : [];
            $badgeBuffInfo['buff_id_list'] = isset($badgeBuffInfo['buff_id_list']) ? json_decode($badgeBuffInfo['buff_id_list'], true) : [];
            $data['badge_buff_info'] = $badgeBuffInfo;
            $data['badge_list'] = $playerBadgeInfoArr;
        }

        return $data;
    }

    /**
     * 卡牌是否穿戴徽章
     *
     * @param $playerCardId
     *
     * @return bool
     */
//    public function isHaveBadge($playerCardId)
//    {
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $this->uid, $playerCardId]);
//
//        return (int)$this->redis->exists($key);
//    }

    /**
     * 获取徽章红点列表
     *
     * @param $playerCardId
     *
     * @return array
     */
//    public function getRedPoint($playerCardId = 0)
//    {
//        $result = array();
//        $uid = $this->uid;
//        $key = tt_create_rkey([self::PLAYER_CARD_BADGE_LIST_KEY, $uid, $playerCardId]);
//
//        $ids = $qualityList = $qualityArr = $levelList = [];
//        $tmpIds = $this->redis->zRange($key, 0, -1, true);
//        foreach ( $tmpIds as $_id => $_pos ) {
//            $ids[$_pos] = $_id;
//        }
//
//        for ( $pt = 1; $pt <= 6; $pt++ ) {
//            //取出新获得徽章
//            $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_LEVEL_QUALITY_LIST_KEY, $this->uid, $pt]);
//            $hasBadgeList = $this->redis->zRevRange($key, 0, 0);
//            if(!empty($hasBadgeList)) {
//                /*foreach ($hasBadgeList as $playerBadgeId) {
//                    $BadgeInfo = $this->findById($playerBadgeId, [
//                        'quality_id',
//                        'position',
//                        'badge_id',
//                        'level',
//                    ], true);
//                    if(!empty($BadgeInfo)) {
//                        $qualityList[$pt] = $BadgeInfo['quality_id'];
//                        $levelList[$BadgeInfo['quality_id']] = $BadgeInfo['level'];
//                    }
//                }*/
//                $BadgeInfo = $this->findById($hasBadgeList[0], [
//                    'quality_id',
//                    'position',
//                    'badge_id',
//                    'level',
//                ], true);
//                if(!empty($BadgeInfo)) {
//                    $qualityList[$pt] = $BadgeInfo['quality_id'];
//                    $levelList[$BadgeInfo['quality_id']] = $BadgeInfo['level'];
//                }
//            }
//        }
//        if ( !$ids && $qualityList ) {
//                return array_keys($qualityList);
//            }
//        foreach ( $qualityList as $pos => $qualityId ) {
//            if(empty($ids[$pos])) {
//                $result[] = $pos;
//                continue;
//            }
//            $_id = $ids[$pos];
//            if(empty($_id)) {
//                continue;
//            }
//            $_info = $this->findById($_id, [
//                'quality_id',
//                'position',
//                'badge_id',
//                'level',
//            ], true);
//            $_info['quality_id'] = $_info['quality_id'] ?? 0;
//            if($qualityId > $_info['quality_id'] || (($_info['quality_id'] == $qualityId) && ($levelList[$qualityId] > $_info['level']))) {
//                $result[] = $pos;
//            }
//        }
//        return $result ?? [];
//    }

    /**
     * 设置卡牌列表徽章红点
     *
     * @param $cardsList
     */
    public function getPlayerCardListRedPoint(&$cardsList)
    {
        $isOpen = M('User_Player')->getFuncSwitchStatus('badge_player');
        if ( !empty($cardsList) ) {
            foreach ( $cardsList as &$value ) {
                $value['is_show_badge_red'] = $isOpen ? ($this->getRedPoint($value['id']) ? 1 : 0) : 0;
            }
        }
    }

    /**
     * 补发品质6的徽章升两级时的副属性
     * @param $playerBadgeInfo
     * @param $num
     * @return array|bool|int|mixed|string
     */
//    public function additionalBadgeBuff($playerBadgeInfo, $num) {
//        $uid = $this->uid;
//        for ( $i = 1; $i <= $num; $i++ ) {
//            //设置副属性
//            $playerBadgeInfo = $this->setAdditionalBuff($playerBadgeInfo);
//        }
//        //重新统计属性值
//        $playerBadgeInfo = $this->setBuffCount($playerBadgeInfo);
//
//        //更新一键穿戴列表
//        $this->saveAllList($playerBadgeInfo);
//
//
//        //计算卡牌的徽章属性加成
//        $_info = $this->findById($playerBadgeInfo['id'], [], true, true);
//        $_position = $_info['position'];
//        $playerBadgeInfoArr[$_position] = $_info;
//        $this->countPlayerCardBadgeBuff($playerBadgeInfo['player_coach_id'], $playerBadgeInfoArr);
//
//        //异步计算卡牌属性加成
//        if ( $playerBadgeInfo['player_coach_id'] ) {
//            $queueKey = tt_create_rkey(['queue_statistic_list', $uid % C('DAEMON.services.queueStatistic')]);
//            $this->redis->rPush($queueKey, json_encode(array(
//                'func' => 'updatePlayerCardBadgeBuff',
//                'data' => [$uid, $playerBadgeInfo['player_coach_id']]
//            )));
//        }
//        $this->save($playerBadgeInfo['id'], $playerBadgeInfo);
//        return $playerBadgeInfo;
//    }

    /**
     * 徽章合成置换预览
     * @param $type 1合成 2置换
     * @param array $playerBadgeIds
     * @return void|array|bool
     */
//    public function replaceBadgeIndex(Array $playerBadgeIds = array(), $isCheck = 0) {
//        if(empty($playerBadgeIds)) {
//            return Constant_Status::PARAM_ERROR;
//        }
//
//        $playerId = $this->uid;
//        $BadgeSuitList = $badgeQualityList = $badgeSuitNum = $badgeQualityNum = array();
//
//        $qualityId = $num = 0;
//        foreach ($playerBadgeIds as $playerBadgeId) {
//            $_info = $this->findById($playerBadgeId, [], true, true);
//            $qualityId = $_info['quality_id'];
//            if(empty($_info)) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            if(empty($_info['state'])) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            if(!empty($_info['player_coach_id'])) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            if($_info['player_id'] != $playerId) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            if (!isset($badgeSuitNum[$_info['suit_id']])) {
//                $badgeSuitNum[$_info['suit_id']]  = 0;
//            }
//
//            if (!isset($badgeQualityNum[$qualityId])) {
//                $badgeQualityNum[$qualityId]  = 0;
//            }
//
//            $num ++;
//            $badgeSuitNum[$_info['suit_id']] ++;
//            $badgeQualityNum[$qualityId] ++;
//            $BadgeSuitList[$_info['suit_id']] = $badgeSuitNum[$_info['suit_id']];
//            $badgeQualityList[$qualityId] = $badgeQualityNum[$qualityId];
//        }
//
//        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($qualityId);
//        if(empty($staticBadgeQualityInfo)) {
//            return Constant_Status::PARAM_ERROR;
//        }
//        if(empty($staticBadgeQualityInfo['replace']) || $badgeQualityList[$qualityId] != $staticBadgeQualityInfo['replace_num'] || $num != $staticBadgeQualityInfo['replace_num']) {
//            return Constant_Status::PARAM_ERROR;
//        }
//        $exchangeQualityId = $qualityId;
//        $costArr = explode('|', $staticBadgeQualityInfo['replace_cost']);
//        $cost = $costArr[$isCheck];
//
//        $exchangeBadgeList = array();
//
//        if(!empty($isCheck)) {
//            $ratio = bcdiv(100, $num, 2);
//            $badgeWeight = array();
//            foreach ($BadgeSuitList as $suitId => $weight) {
//                $weight = round($ratio * $weight);
//                $staticBadgeList = Static_Data::getBadgeBySuitQualityList($suitId, $exchangeQualityId);
//                foreach ($staticBadgeList as $badgeInfo) {
//                    $badgeWeight[$badgeInfo['id']] = $weight;
//                    break;
//                }
//            }
//
//            foreach ($badgeWeight as $badgeId => $weight) {
//                $this->setBadgeId($badgeId);
//                $cardInfo = Static_Data::getCoachBadgeInfo($badgeId);
//                $cardInfo['weight'] = $weight;
//                $cardInfo['name'] = preg_replace( '/\\d+/', '', $cardInfo['name']);
//                $exchangeBadgeList[] = $cardInfo;
//            }
//        }
//
//
//        //获取玩家资源
//        /** @var Model_User_Player $model */
//        $model = M("User_Player");
//        $playerInfo = $model->getPlayer()->playerInfo;
//        $resource["badge_ticket"] = $playerInfo["badge_ticket"] ?? 0; // 玩家徽章结晶
//        $resource["credit"] = $playerInfo["credit"] ?? 0; // 玩家金币
//
//
//        return array(
//            'resource' => $resource,
//            'badge_list' => $exchangeBadgeList,
//            'cost_num' => $cost,
//            'cost_type' => Constant_Param::RESOURCE_BADGE_TICKET,
//            'quality' => $exchangeQualityId,
//        );
//    }

    /**
     * 徽章合成置换
     * @param $type 1合成 2置换
     * @param array $playerBadgeIds
     * @return void|array|bool
     */
    public function replaceBadge(Array $playerBadgeIds = array(), $isCheck = 0) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        if(empty($playerBadgeIds)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //去重
        $playerBadgeIds = array_unique($playerBadgeIds);
        $BadgeSuitList = $badgeQualityList = $badgeSuitNum = $badgeQualityNum = $exchangeBadgeList = array();

        $ids = array_values($playerBadgeIds);
        $playerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($ids, array('player_id', 'badge_id', 'state', 'is_lock', 'player_coach_id', 'level', 'additional_buffs'));
        $qualityId = 0;
        foreach ($ids as $index => $playerBadgeId) {
            $playerBadgeInfo = $playerBadgeInfos[$index];

            if(empty($playerBadgeInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(empty($playerBadgeInfo['state'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(!empty($playerBadgeInfo['is_lock'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(!empty($playerBadgeInfo['player_coach_id'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            if($playerBadgeInfo['player_id'] != $this->uid) {
                E(Constant_Status::PARAM_ERROR);
            }

            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);

            if (!isset($badgeSuitNum[$staticBadgeInfo['suit_id']])) {
                $badgeSuitNum[$staticBadgeInfo['suit_id']]  = 0;
            }

            $qualityId = $staticBadgeInfo['quality_id'];
            if (!isset($badgeQualityNum[$qualityId])) {
                $badgeQualityNum[$qualityId]  = 0;
            }

            $badgeSuitNum[$staticBadgeInfo['suit_id']] ++;
            $badgeQualityNum[$qualityId] ++;
            $BadgeSuitList[$staticBadgeInfo['suit_id']] = $badgeSuitNum[$staticBadgeInfo['suit_id']];
            $badgeQualityList[$qualityId] = $badgeQualityNum[$qualityId];
        }

        if(count($badgeQualityNum) > 2) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($qualityId);
        if(empty($staticBadgeQualityInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($staticBadgeQualityInfo['replace']) || $badgeQualityList[$qualityId] != $staticBadgeQualityInfo['replace_num']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangeQualityId = $qualityId;
        $costArr = explode('|', $staticBadgeQualityInfo['replace_cost']);
        $cost = $costArr[$isCheck];

        $exchange = array();

        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_COACH_BADGE_TICKET, 0, $cost) ), $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);

        if(empty($isCheck)) {
            //徽章基础套装
            $staticBadgeTypeList = Static_Data::getBadgeBaseSuitList();
            //随机类型
            shuffle($staticBadgeTypeList);
            $badgeSuitId = current($staticBadgeTypeList);
        } else {
            //根据权重随机获取徽章类型
            $badgeSuitId = tt_random_by_square_weight($BadgeSuitList);
        }
        //根据徽章类型品质获取徽章列表
        $staticBadgeList = Static_Data::getBadgeBySuitQualityList($badgeSuitId, $exchangeQualityId);
        $badgeWeight = array();
        foreach ($staticBadgeList as $badgeInfo) {
            $badgeWeight[$badgeInfo['id']] = 1;
        }

        $badgeId = tt_random_by_square_weight($badgeWeight);
        $addBadgeInfo = $this->add($badgeId);
        $newPlayerBadgeId = $addBadgeInfo['id'];
        $notifyList[$newPlayerBadgeId] = $addBadgeInfo;
        foreach ($ids as $index => $_exBadgeId) {
            //保存被吞噬徽章状态
            $_exBadgeInfo['swallow_id'] = $newPlayerBadgeId;
            $_exBadgeInfo['swallow_time'] = tt_time();
            //置换吞噬类型
            $_exBadgeInfo['swallow_type'] = 2;
            $_exBadgeInfo['state'] = 0;
            $this->redis->setPlayerCoachBadgeInfo($_exBadgeId, $_exBadgeInfo, $this->playerExpireTime);
            //删除玩家徽章列表
            $this->redis->remPlayerCoachBadgeList($this->uid, $_exBadgeId, $this->playerExpireTime);
            $notifyList[$_exBadgeId] = array(
                'id' => $_exBadgeId,
                'state' => 0,
                'swallow_id' => $newPlayerBadgeId,
                'swallow_time' => tt_time(),
                'swallow_type' => 2,
            );
        }

        return array(
            'exchange' => $exchangeResult,
            'player_coach_badge_list' => $notifyList,
        );
    }

    /**
     * 徽章合成预览
     * @param $playerBadgeId
     * @param $exchangeIds
     * @return array|int
     */
//    public function compositeBadgeIndex($playerBadgeId, $badgeId) {
//        $hasItemNum = 0;
//        $itemInfo = $staticCompositeList = array();
//        if(!empty($playerBadgeId)) {
//            $info = $this->findById($playerBadgeId, [], true, true);
//            $playerId = $this->uid;
//            if(empty($info) || $info['player_id'] != $playerId) {
//                return Constant_Status::PARAM_ERROR;
//            }
//            $staticCompositeInfo = Static_Data::getBadgeCompositeInfo($info['badge_id']);
//        } else {
//            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
//            if(empty($staticBadgeInfo)) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            $staticCompositeInfo = Static_Data::getCompositeNeedBadgeList($staticBadgeInfo['id']);
//            if(empty($staticCompositeInfo)) {
//                return Constant_Status::PARAM_ERROR;
//            }
//
//            $info = Static_Data::getCoachBadgeInfo($staticCompositeInfo['badge_id']);
//            $info['quality_img_dir'] =  self::QUALITY_IMG_DIR[$info['quality_id']];
//            $info['has_num'] = $this->getListForBadgeId($staticCompositeInfo['badge_id'], false);
//            //配置
//            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BADGE, true);
//
//            /** @var Model_User_PlayerBag $playerBagMdl */
//            $playerBagMdl = M("User_PlayerBag");
//            $hasItemNum = $playerBagMdl->getItemNum($config["cost_item_id"]);
//            $itemInfo = Static_Data::getItemInfo($config["cost_item_id"]);
//            $itemInfo = tt_get_item_info($itemInfo);
//        }
//
//        if(empty($staticCompositeInfo)) {
//            return Constant_Status::PARAM_ERROR;
//        }
//
//        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($info['quality_id']);
//        if(empty($staticBadgeQualityInfo['composite']) || empty($staticBadgeQualityInfo['composite_num'])) {
//            return Constant_Status::PARAM_ERROR;
//        }
//
//        for ($i = 1; $i <= $staticBadgeQualityInfo['composite_num']; $i ++) {
//            $staticBadgeId = $staticCompositeInfo['pos_' . $i];
//            if(empty($staticBadgeId)) {
//                return Constant_Status::PARAM_ERROR;
//            }
//            $staticBadgeInfo = Static_Data::getCoachBadgeInfo($staticBadgeId);
//            $staticBadgeInfo['quality_img_dir'] =  self::QUALITY_IMG_DIR[$staticBadgeInfo['quality_id']];
//
//            $staticBadgeInfo['has_num'] = 0;
//            if(!empty($badgeId)) {
//                $staticBadgeInfo['has_num'] = $this->getListForBadgeId($staticBadgeId);
//            }
//            $staticCompositeList[$i] = $staticBadgeInfo;
//        }
//
//        return array(
//            'quality' => $staticBadgeQualityInfo['quality'],
//            'badge_id' => $staticCompositeInfo['composite_badge_id'],
//            'composite_list' => $staticCompositeList,
//            'player_badge_info' => $info,
//            'item_num' => $hasItemNum,
//            'item_info' => $itemInfo,
//        );
//
//    }

    /**
     * 获取徽章数量
     * @param $badgeId
     * @param bool $filter
     * @return int
     */
//    public function getListForBadgeId($badgeId, $filter = true) {
//        $num = 0;
//        $badgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
//        $key = tt_create_rkey([static::PLAYER_BADGE_POSITION_SUIT_QUALITY_LIST_KEY, $this->uid, $badgeInfo['position'], $badgeInfo['suit_id'], $badgeInfo['quality_id']]);
//        $list = $this->redis->zRange($key, 0, -1);
//        if(empty($list)) {
//            return $num;
//        }
//        $fields = [
//            'id',
//            'exp',
//            'level',
//            'badge_id',
//            'player_coach_id',
//            'quality',
//            'quality_id',
//            'position',
//            'exchange_exp',
//            'state',
//            'is_lock',
//        ];
//
//        foreach ( $list as $pid ) {
//            $_item = $this->findById($pid, $fields);
//            if(empty($_item['state'])) {
//                $this->redis->zRem($key, $_item['id']);
//                continue;
//            }
//
//            //过滤升级卡牌本身 || 升级过滤锁定的徽章
//            if(!empty($filter)) {
//                if(!empty($_item['is_lock']) || !empty($_item['player_coach_id'])) {
//                    continue;
//                }
//            }
//            $num ++;
//        }
//
//        return $num;
//    }

    /**
     * 购买指定徽章
     * @param $badgeId
     * @return array|int
     */
    public function buyBadge($badgeId) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $badgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
        if(empty($badgeInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();
        //购买消耗
        if(empty($badgeInfo['buy_cost'])) {
            return Constant_Status::CONFIG_ERROR;
        }

        tt_cost_to_exchange(array($badgeInfo['buy_cost']), $exchange);

        $exchangeResult = M("User_Player")->exchange($exchange);

        $playerBadgeInfo = $this->add($badgeId);

        return array(
            'exchange' => $exchangeResult,
            'player_badge_info' => $playerBadgeInfo,
        );
    }

    /**
     * 徽章合成
     * @param $playerBadgeId
     * @param $exchangeIds
     * @return array|int
     */
    public function compositeBadge($playerBadgeId, $exchangeIds = array()) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($playerBadgeId, array('player_id', 'player_coach_id', 'badge_id', 'is_lock', 'level', 'additional_buffs'));
        if(empty($playerBadgeInfo) || $playerBadgeInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerBadgeInfo['id'] = $playerBadgeId;
        $staticCompositeInfo = Static_Data::getBadgeCompositeInfo($playerBadgeInfo['badge_id']);
        if(empty($staticCompositeInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);

        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($staticBadgeInfo['quality_id']);
        if(empty($staticBadgeQualityInfo['composite']) || empty($staticBadgeQualityInfo['composite_num'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();

        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_COACH_BADGE_TICKET, 0, $staticBadgeQualityInfo['composite_cost']) ), $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);

        $staticCompositeList = array();
        for ($i = 1; $i <= $staticBadgeQualityInfo['composite_num']; $i ++) {
            $staticCompositeList[$staticCompositeInfo['pos_' . $i]] = $staticCompositeInfo['pos_' . $i];
        }

        if(empty($staticCompositeList) || count($staticCompositeList) < $staticBadgeQualityInfo['composite_num']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchangeIds = array_unique($exchangeIds);
        if(count($exchangeIds) < $staticBadgeQualityInfo['composite_num']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangePlayerBadgeIds = array_values($exchangeIds);

        $exchangePlayerBadgeInfos = $this->redis->getPlayerCoachBadgeInfos($exchangePlayerBadgeIds, array('player_id', 'player_coach_id', 'badge_id', 'is_lock'));

        $notifyList = array();
        foreach ($exchangePlayerBadgeIds as $index => $exchangePlayerBadgeId) {
            $exchangePlayerBadgeInfo = $exchangePlayerBadgeInfos[$index];
            if(empty($exchangePlayerBadgeInfo['badge_id']) || $exchangePlayerBadgeInfo['player_id'] != $this->uid || !empty($exchangePlayerBadgeInfo['player_coach_id']) || !empty($_exBadgeInfo['is_lock'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            $position = $index + 1;
            if($staticCompositeInfo['pos_' . $position] != $exchangePlayerBadgeInfo['badge_id']) {
                E(Constant_Status::PARAM_ERROR);
            }

            //保存被吞噬徽章状态
            $_exBadgeInfo['swallow_id'] = $playerBadgeId;
            $_exBadgeInfo['swallow_time'] = tt_time();
            //置换吞噬类型
            $_exBadgeInfo['swallow_type'] = 1;
            $_exBadgeInfo['state'] = 0;
            $this->redis->setPlayerCoachBadgeInfo($exchangePlayerBadgeId, $_exBadgeInfo, $this->playerExpireTime);
            //删除徽章列表
            $this->redis->remPlayerCoachBadgeList($this->uid, $exchangePlayerBadgeId, $this->playerExpireTime);

            $notifyList[$exchangePlayerBadgeId] = array(
                'id' => $exchangePlayerBadgeId,
                'state' => 0,
                'swallow_id' => $playerBadgeId,
                'swallow_time' => tt_time(),
                'swallow_type' => 1,
            );
        }

        //设置副属性
        $updateData['last_badge_id'] = $playerBadgeInfo['badge_id'];
        $playerBadgeInfo['badge_id'] = $updateData['badge_id'] = $staticCompositeInfo['composite_badge_id'];

        //设置玩家徽章副属性加成
        $playerBadgeInfo = $this->setAdditionalBuff($playerBadgeInfo, array(), 1);
        $updateData['additional_buffs'] = $playerBadgeInfo['additional_buffs'];
        //更新合成徽章对应的静态徽章ID
        $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, $updateData, $this->playerExpireTime);
        //更新徽章列表
        $this->redis->addPlayerCoachBadgeList($this->uid, $playerBadgeId, $updateData['badge_id'], $this->playerExpireTime);


        $notifyList[$playerBadgeId] = array(
            'id' => $playerBadgeId,
            'last_badge_id' => $updateData['last_badge_id'],
            'badge_id' => $updateData['badge_id'],
            'additional_buffs' => $updateData['additional_buffs'],
            'exp' => 0,
        );

//        $compositeBadgeInfo = Static_Data::getCoachBadgeInfo($staticCompositeInfo['composite_badge_id']);
//        $playerBadgeInfoArr[$compositeBadgeInfo['position']] = $compositeBadgeInfo;
//        $this->countPlayerCardBadgeBuff($playerBadgeInfo['player_coach_id'], $playerBadgeInfoArr);

        //更新合成徽章对应的静态徽章ID
//        $this->save($playerBadgeId, $info);

        //重新统计属性值
//        $info = $this->setBuffCount($info);

        //更新一键穿戴列表
//        $this->saveAllList($info, 1);

        //徽章合成
//        M('Common_Tracer')->activity(array(
//            Model_Common_Tracer::ActivityTimesBadgeComposite => 1,
//        ), $this->uid, tt_time());

        //异步计算卡牌属性加成
        if ($playerBadgeInfo['player_coach_id'] ) {
            //更新玩家卡牌战力
            M('User_CoachCards')->triggerUpPlayerCardAbility($this->uid, array($playerBadgeInfo['player_coach_id']));
        }

        return array(
            'exchange' => $exchangeResult,
            'player_coach_badge_list' => $notifyList,
        );

    }

    /**
     * 获取静态徽章的套装数据信息
     * @param $badgeId
     * @return array|mixed
     */
//    public function getBadgeStaticSuitInfo($badgeId) {
//        $this->setBadgeId($badgeId);
//        $cardInfo = $this->getBadgeInfo();
//        if($cardInfo){
//            //徽章套装
//            $suitBuffInfo = $specialSuitBuffInfo = array();
//            //套装加成列表
//            $_suitInfoArr = Static_Data::getBadgeSuitBuffList($cardInfo['suit_id']);
//            foreach ( $_suitInfoArr as $_suitInfo ) {
//                $suitBuffInfo[] = [
//                    'name' => $_suitInfo['name'],
//                    'suit_id' => $_suitInfo['suit_id'],
//                    'num' => $_suitInfo['num'],
//                    'value' => Static_Data::getCpCardBuffById($_suitInfo['buff_id'])['name'],
//                    'is_have' => 0,
//                    'is_special' => 0,
//                ];
//            }
//            //特殊套装
//            if (in_array($cardInfo['quality_id'], Model_User_PlayerBadge::SPECIAL_SUIT_QUALITY) && !empty($cardInfo['special_suit_id'])) {
//                $_specialSuitInfoArr = Static_Data::getBadgeSuitBuffList($cardInfo['special_suit_id']);
//                foreach ( $_specialSuitInfoArr as $_specialSuitInfo ) {
//                    $specialSuitBuffInfo[] = [
//                        'name' => $_specialSuitInfo['name'],
//                        'suit_id' => $_specialSuitInfo['suit_id'],
//                        'num' => $_specialSuitInfo['num'],
//                        'value' => Static_Data::getCpCardBuffById($_specialSuitInfo['buff_id'])['name'],
//                        'is_have' => 0,
//                        'is_special' => $cardInfo['quality_id'],
//                    ];
//                }
//            }
//            $cardInfo['suit_buff_info'] = array_merge($suitBuffInfo, $specialSuitBuffInfo);
//            if(!empty($cardInfo['suit_buff_info'])) {
//                array_multisort(getColumn($cardInfo['suit_buff_info'], 'num'), SORT_ASC, $cardInfo['suit_buff_info']);
//            }
//            $cardInfo['buff_info'] = Static_Data::getCpCardBuffDesc($cardInfo['level']['buff_id']);//主属性详情
//            $cardInfo['quality_img_dir'] = Model_User_PlayerBadge::QUALITY_IMG_DIR[$cardInfo['quality_id']];
//            $cardInfo['quality'] = $cardInfo['quality_id'];
//            unset($cardInfo['level']);
//        }
//
//        return $cardInfo;
//    }

    /**
     * 使用徽章道具经验
     * @param $bagId
     * @param $playerBadgeId
     * @param $num
     * @return array|bool|int
     */
    public function useBadgeExpItem($playerBadgeId, $itemId, $num) {
        $this->addLock();
        $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($playerBadgeId, array('player_id', 'badge_id', 'state', 'level', 'exp', 'additional_buffs'));
        if (!$playerBadgeInfo || !$playerBadgeInfo['state'] || $playerBadgeInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if(!$staticItemInfo || $staticItemInfo['type'] != Constant_Param::ITEM_TYPE_BADGE_EXP || empty($staticItemInfo['args'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num']);
        if(empty($bagInfo['num'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $level = (int)$playerBadgeInfo['level'];
        $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
        $qualityId = $staticBadgeInfo['quality_id'];
        $position = $staticBadgeInfo['position'];

        //玩家徽章等级
        $levelInfo = Static_Data::getCoachBadgeLevelInfo($qualityId, $position, $level);
        if($playerBadgeInfo['exp'] >= $levelInfo['exp']) {
            E(Constant_Status::BADGE_EXP_IS_MAX);
        }

        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($qualityId);
        if($playerBadgeInfo['level'] == $staticBadgeQualityInfo['max_level']) {
            E(Constant_Status::TEAM_BADGE_MAX_LEVEL);
        }

        $leftExp = $levelInfo['exp'] - $playerBadgeInfo['exp'];

        //总经验
        $addArgs = bcmul($num, $staticItemInfo['args']);
        $addExp = $addArgs > $leftExp ? $leftExp : $addArgs;

        //升级
        list($currentLevel, $currentExp) = $this->expToLevel($addExp, $level, $playerBadgeInfo['exp'], $staticBadgeQualityInfo['max_level'], $levelInfo);
        $playerBadgeInfo['level'] = $currentLevel;
        $playerBadgeInfo['exp'] = $currentExp;
        $playerBadgeInfo = $this->upgradeAdditional($levelInfo, $playerBadgeInfo, $staticBadgeQualityInfo['attr_upgrade_interval']);

        //更新玩家徽章信息
        $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, $playerBadgeInfo, $this->playerExpireTime);

        $result = array(
            'add_exp' => $addExp,
            'player_badge_info' => $playerBadgeInfo,
        );
        return $result;
    }

    /**
     * 一键使用徽章经验道具
     * @param $lineupId
     * @param $yokeId
     * @return array|bool|int
     */
    public function oneKeyUseBadgeExpItem($playerBadgeId){
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_BADGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $playerBadgeInfo = $this->redis->getPlayerCoachBadgeInfoById($playerBadgeId, array('id', 'player_id', 'badge_id', 'state', 'level', 'exp', 'additional_buffs'));
        if (!$playerBadgeInfo || !$playerBadgeInfo['state'] || $playerBadgeInfo['player_id'] != $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticBadgeInfo = Static_Data::getCoachBadgeInfo($playerBadgeInfo['badge_id']);
        $qualityId = $staticBadgeInfo['quality_id'];
        $position = $staticBadgeInfo['position'];
        $level = $playerBadgeInfo['level'];

        $staticBadgeQualityInfo = Static_Data::getCoachBadgeQualityInfo($qualityId);
        if($playerBadgeInfo['level'] == $staticBadgeQualityInfo['max_level']) {
            E(Constant_Status::TEAM_BADGE_MAX_LEVEL);
        }

        //玩家徽章等级
        $levelInfo = Static_Data::getCoachBadgeLevelInfo($qualityId, $position, $level);

        if($playerBadgeInfo['exp'] >= $levelInfo['exp']) {
            return Constant_Status::BADGE_EXP_IS_MAX;
        }

        $leftExp = $levelInfo['exp'] - $playerBadgeInfo['exp'];

        $addExp = 0;
        $bagNumList = $hasItemList = array();
        $itemList = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_BADGE_EXP);
        foreach($itemList as $itemId) {
            $hasItemList[$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }
        if($hasItemList){
            foreach ($hasItemList as $itemId => $itemNum){
                if(empty($itemNum)) {
                    continue;
                }

                $staticItemInfo = Static_Data::getItemInfo($itemId);

                if(empty($staticItemInfo['args'])) {
                    continue;
                }

                $addExp += bcmul($itemNum, $staticItemInfo['args']);
                $bagNumList[$itemId] = $itemNum;
//                if($addExp >= $leftExp){
//                    $addExp = $leftExp;
//                    break;
//                }
            }
        }
        if(empty($bagNumList)){
            E(Constant_Status::PARAM_ERROR);
        }
        //正序排列
        $exchange = array();
        foreach($bagNumList as $itemId => $num){
            //消耗使用的道具
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $itemId, $num)), $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        //升级
        list($currentLevel, $currentExp) = $this->expToLevel($addExp, $level, $playerBadgeInfo['exp'], $staticBadgeQualityInfo['max_level'], $levelInfo);
        $playerBadgeInfo['level'] = $currentLevel;
        $playerBadgeInfo['exp'] = $currentExp;
        $playerBadgeInfo = $this->upgradeAdditional($levelInfo['level'], $playerBadgeInfo, $staticBadgeQualityInfo['attr_upgrade_interval']);

        //更新玩家徽章信息
        $this->redis->setPlayerCoachBadgeInfo($playerBadgeId, $playerBadgeInfo, $this->playerExpireTime);

        $result = array(
            'add_exp' => $addExp,
            'player_badge_info' => $playerBadgeInfo,
            'exchange' => $exchangeResult,
        );

        return $result;
    }

    /**
     * 增加徽章经验（升级）
     * @param $playerBadgeInfo
     * @param $exp
     * @param $playerId
     * @return array|bool|int|mixed|string
     */
//    private function _addBadgeExp($levelInfo, $level, $exp, $playerId) {
//        $currentLevel = $level;
//        $playerBadgeInfo = $this->expToLevel($exp, $level, $levelInfo);
//
//        if ( $currentLevel < $playerBadgeInfo['level'] ) {
//            //计算副属性升级
//            $addiUpNum = 0;
//            if ( $playerBadgeInfo['attr_upgrade_interval'] ) {
//                $currentAddiLevel = intval($currentLevel / $playerBadgeInfo['attr_upgrade_interval']);
//                $afterAddiLevel = intval($playerBadgeInfo['level'] / $playerBadgeInfo['attr_upgrade_interval']);
//                $addiUpNum = $afterAddiLevel - $currentAddiLevel;
//            }
//
//            if ( $addiUpNum ) {
//                for ( $i = 1; $i <= $addiUpNum; $i++ ) {
//                    //设置副属性
//                    $playerBadgeInfo = $this->setAdditionalBuff($playerBadgeInfo);
//                }
//            }
//
//            //重新统计属性值
////            $playerBadgeInfo = $this->setBuffCount($playerBadgeInfo);
//
//            //更新一键穿戴列表
////            $this->saveAllList($playerBadgeInfo);
//
//
//            //计算卡牌的徽章属性加成
//            $_info = $this->findById($playerBadgeInfo['id'], [], true, true);
//            $_position = $_info['position'];
//            $playerBadgeInfoArr[$_position] = $_info;
//            $this->countPlayerCardBadgeBuff($playerBadgeInfo['player_coach_id'], $playerBadgeInfoArr);
//
//            //异步计算卡牌属性加成
//            if ( $playerBadgeInfo['player_coach_id'] ) {
//                $queueKey = tt_create_rkey(['queue_statistic_list', $playerId % C('DAEMON.services.queueStatistic')]);
//                $this->redis->rPush($queueKey, json_encode(array(
//                    'func' => 'updatePlayerCardBadgeBuff',
//                    'data' => [$playerId, $playerBadgeInfo['player_coach_id']]
//                )));
//            }
//
//            //升级1件徽章
//            M('Common_Tracer')->activity(array(
//                Model_Common_Tracer::ActivityBadge => 1,
//            ), $this->uid, tt_time());
//        }
//
//        $this->save($playerBadgeInfo['id'], $playerBadgeInfo);
//
//        return $playerBadgeInfo;
//    }

    /**
     * 徽章经验道具列表
     */
//    public function getBadgeExpItemList($playerBadgeId) {
//        $lockRes = $this->addLock();
//        if(tt_is_error_code($lockRes)){
//            return $lockRes;
//        }
//
//        $playerId = $this->uid;
//        $this->setPlayerBadgeId($playerBadgeId);
//
//        $playerBadgeInfo = $this->getPlayerBadgeInfo();
//        if ( !$playerBadgeInfo || !$playerBadgeInfo['state'] || $playerBadgeInfo['player_id'] != $playerId ) {
//            return Constant_Status::PARAM_ERROR;
//        }
//
//
//        if($playerBadgeInfo['level'] == $playerBadgeInfo['max_level']) {
//            return Constant_Status::TEAM_BADGE_MAX_LEVEL;
//        }
//
//        $qualityId = $playerBadgeInfo['quality_id'];
//        $position = $playerBadgeInfo['position'];
//        $level = $playerBadgeInfo['level'];
//
//        //玩家徽章等级
//        $levelInfo = Static_Data::getCoachBadgeLevelInfo($qualityId, $position, $level);
//
//        if($playerBadgeInfo['exp'] >= $levelInfo['exp']) {
//            return Constant_Status::BADGE_EXP_IS_MAX;
//        }
//
//        $leftExp = $levelInfo['exp'] - $playerBadgeInfo['exp'];
//
//        $bagList = M('User_PlayerBag')->getList(BADGE_EXP_ITEM_TYPE);
//        $oneKeyFlag = 1;
//        if(empty($leftExp) || empty($bagList['list'])){
//            $oneKeyFlag = 0;
//        }
//        $result = array(
//            //是否可以一键使用
//            'one_key_flag'=>$oneKeyFlag,
//            'list' =>$bagList,
//
//        );
//        return $result;
//    }

    public function addCoachBadgePiece($badgeId, $num, $count = 0) {
        Redis('PlayerCoachBadge')->addCoachBadgePiece($this->uid, $badgeId, $num, $this->playerExpireTime);
        Redis('PlayerCoachBadge')->addCoachBadgePieceList($this->uid, $badgeId, $this->playerExpireTime);
        //获得教练卡牌碎片日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_BADGE_PIECE_GAIN, $this->uid, $num, $badgeId, array($count));
    }

    /**
     * 碎片合成徽章
     * @param $staticCardId
     * @param $num
     * @throws Exception
     * @return array
     */
    public function pieceToBadge($badgeId, $num) {
        $this->addLock();
        //检查卡库上限
        $staticBadgeInfo = Static_Data::getCoachBadgeInfo($badgeId);
        if(empty($staticBadgeInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        $coachBadgeQuality = Static_Data::getCardQuality($staticBadgeInfo['quality_id']);
        $costPieceNum = (int)($coachBadgeQuality['piece_num'] * $num);
        $hasPieceNum = Redis('PlayerCoachBadge')->getCoachBadgePiece($this->uid, $badgeId);
        //碎片数量不足
        if($hasPieceNum < $costPieceNum) {
            E(Constant_Status::BADGE_PIECE_NOT_SHORT);
        }
        Redis('PlayerCoachBadge')->addCoachBadgePiece($this->uid, $badgeId, -$costPieceNum, $this->playerExpireTime);
        //吃碎片log++
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_BADGE_PIECE_CONSUME , $this->uid , abs($costPieceNum) , $badgeId, array($hasPieceNum, $badgeId));

        if($hasPieceNum <= $costPieceNum) {
            Redis('PlayerCoachBadge')->remCoachBadgePieceList($this->uid, $badgeId);
        }
        //清除碎片红点
        // Redis('PlayerFlag')->setInfo($this->uid, Model_User_PlayerFlag::TYPE_REWARD, Model_User_PlayerFlag::SUBTYPE_GENERAL_PIECE,
        //   ['value' => 0, 'update_time' => tt_time()], $this->playerExpireTime);

        return $this->batchAdd($this->badgeId, $num);

    }
}

