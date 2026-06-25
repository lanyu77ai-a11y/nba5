<?php
class Model_User_ActivityWishChest extends Model_User_Activity {

    private $redis;

    /**
     * 构造函数
     */
    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityWishChest');
    }

    /**
     * @desc 获取当前期次信息
     * @param $activityId int 活动ID
     * @return int|array 期次信息
     */
    private function _getActivityInfo($activityId){
        $time = tt_time();
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST, 'reward_end_time');
        $res = array(
            'batch_no'          => $activityInfo['batch_no'],
            'start_time'        => $activityInfo['start_time'],
            'end_time'          => $activityInfo['end_time'],
            'reward_start_time' => $activityInfo['reward_start_time'],
            'reward_end_time'   => $activityInfo['reward_end_time'],
            'is_ongoing'        => ($time <= $activityInfo['end_time']) ? 1 : 0,//活动是否进行中
            'is_rewarding'      => ($time <= $activityInfo['reward_end_time']) ? 1 : 0,//活动领奖是否结束
            'arg'              => !empty($activityInfo['arg'])?json_decode($activityInfo['arg'], true):array(),
        );

        return $res;
    }

    /**
     * @desc 获取主页信息
     * @param $activityId int 活动ID
     * @return  array|int
     */
    public function getHome($activityId){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST, 'reward_end_time');
        $args = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : array();
        //获取参数信息
        if (empty($args['guess_limit_num'])  || empty($args['cost_type']) || empty($args['one_guess_cost']) || empty($args['ten_guess_cost']) || empty($args['type_limit_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //宝箱总数量
        $boxTotalNum = 0;
        foreach ($args['type_limit_num'] as $type => $limitNum){
            $boxTotalNum += $limitNum;
        }

        //总权重
        $totalWeight = 0;
        //已选奖励
        $hasSelectRewardArr = array();
        for($pos = 1; $pos <= $boxTotalNum; $pos++){
            $playerWishChestSelectRewardInfo = $this->redis->getPlayerWishChestSelectRewardInfo($this->uid, $activityId, $activityInfo['batch_no'], $pos);
            if (!empty($playerWishChestSelectRewardInfo['wish_chest_reward_id'])){
                $playerWishChestSelectRewardInfo['luck'] = !empty($playerWishChestSelectRewardInfo['luck']) ? $playerWishChestSelectRewardInfo['luck'] : 0;
                //获取奖励权重必出次数(静态数据)
                $staticWishChestRewardInfo = Static_Data::getWishChestRewardInfo($playerWishChestSelectRewardInfo['wish_chest_reward_id']);
                $rewardInfo = Static_Data::getRewardDetailInfo($staticWishChestRewardInfo['reward_detail_id']);
                $rewardInfo = tt_get_view_rewards($rewardInfo['awards']);
                //总权重
                $totalWeight += $staticWishChestRewardInfo['weight'];

                $hasSelectRewardArr[] = array('reward_info' => $rewardInfo, 'must_get_num' => $staticWishChestRewardInfo['bingo'], 'weight' => $staticWishChestRewardInfo['weight'], 'type' => $staticWishChestRewardInfo['type']);
            }
        }

        if (!empty($hasSelectRewardArr)){
            $index = 1;
            $rateTotal = 0;
            foreach ($hasSelectRewardArr as &$hasSelectRewardValue){
                //获取支持率
                $weightRate = 0;

                if ($index == count($hasSelectRewardArr)){
                    $weightRate = bcsub(100, $rateTotal, 2);
                }else{
                    if ($totalWeight > 0 && $hasSelectRewardValue['weight'] > 0){
                        $weightRate = bcmul(bcdiv($hasSelectRewardValue['weight'], $totalWeight, 4), 100 ,2);
                        $weightRate = floatval($weightRate);
                        $rateTotal = bcadd($rateTotal, $weightRate, 2);
                    }
                }

                $hasSelectRewardValue['weight_rate'] = $weightRate;
                $index++;
            }
        }

        //获取抽包次数
        $playerWishChestInfo = $this->redis->getPlayerWishChestInfo($this->uid, $activityId, $activityInfo['batch_no']);
        $playerWishChestInfo['guess_total_num'] = !empty($playerWishChestInfo['guess_total_num']) ? $playerWishChestInfo['guess_total_num'] : 0;

        $result = array(
            'activity_info'          => $activityInfo,
            'has_select_reward'      => !empty($playerWishChestSelectRewardInfo['wish_chest_reward_id']) ? 1 : 0,
            'has_select_reward_list' => $hasSelectRewardArr,
            'surplus_guess_num'      => $args['guess_limit_num'] - $playerWishChestInfo['guess_total_num']
        );
        return $result;
    }

    /**
     * @desc 获取父分类
     * @param $activityId int 活动ID
     * @param $type       int 心愿类型 1:传说心愿,2:稀有心愿,3:普通心愿
     * @return  array|int
     */
    public function getParentCategory($activityId, $type){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST);
        return Static_Data::getWishChestRewardCategoryParentList($activityId, $type);
    }

    /**
     * @desc 获取父分类
     * @param $activityId           int 活动ID
     * @param $parentCategoryId     int 父分类ID
     * @return  array|int
     */
    public function getChildCategory($activityId, $parentCategoryId){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST);
        return Static_Data::getWishChestRewardCategoryChildList($activityId, $parentCategoryId);
    }

    /**
     * @desc 获取父分类
     * @param $activityId           int 活动ID
     * @param $categoryId           int 分类ID
     * @return  array|int
     */
    public function getRewardList($activityId, $categoryId){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST);
        $list = array();

        $staticWishChestRewardList = Static_Data::getWishChestRewardListByCategoryId($activityId, $categoryId);
        if (!empty($staticWishChestRewardList)){
            foreach ($staticWishChestRewardList as $staticWishChestRewardRow){
                $staticWishChestRewardInfo = Static_Data::getWishChestRewardInfo($staticWishChestRewardRow['id']);

                if (!empty($staticWishChestRewardInfo['reward_detail_id'])){
                    $rewardInfo = Static_Data::getRewardDetailInfo($staticWishChestRewardInfo['reward_detail_id']);
                    $rewardInfo = tt_get_view_rewards($rewardInfo['awards']);
                    $list[] = array('id' => $staticWishChestRewardInfo['id'], 'reward_info' => $rewardInfo);
                }
            }
        }

        return $list;
    }

    /**
     * @desc 保存选择的奖励
     * @param $activityId   int         活动ID
     * @param $ids          array       奖励id(solid_wish_chest_reward 主键id)
     * @return array|int
     */
    public function saveSelectReward($activityId, $ids){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST);
        $args = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : array();

        //获取参数信息
        if (empty($args['type_limit_num']) || !is_array($args['type_limit_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $typeLimitNumArr = $args['type_limit_num'];
        //有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);
        $pos = 1;
        //是否已经选择过奖励(需求不让修改)
        //202050410:王云飞要支持修改
        $playerWishChestSelectRewardInfo = $this->redis->getPlayerWishChestSelectRewardInfo($this->uid, $activityId, $activityInfo['batch_no'], $pos);
        if (!empty($playerWishChestSelectRewardInfo)){
            //return Constant_Status::WISH_CHEST_HAS_SELECT_REWARD;
        }

        foreach ($ids as $type => $wishChestRewardIdArr){
            $wishChestRewardIdArr = array_unique($wishChestRewardIdArr);
            //每个奖励类型下面的数量是否正确
            if (count($wishChestRewardIdArr) != $typeLimitNumArr[$type]){
                E(Constant_Status::PARAM_ERROR);
            }

            foreach ($wishChestRewardIdArr as $wishChestRewardId){
                //获取奖励配置信息
                $staticWishChestRewardInfo = Static_Data::getWishChestRewardInfo($wishChestRewardId);
                if (empty($staticWishChestRewardInfo) || $staticWishChestRewardInfo['activity_id'] != $activityId){
                    E(Constant_Status::PARAM_ERROR);
                }
                //是否为奖励类型
                if ($staticWishChestRewardInfo['type'] != $type){
                    E(Constant_Status::PARAM_ERROR);
                }

                //设置玩家许愿宝箱选择的奖励信息
                $this->redis->setPlayerWishChestSelectRewardInfo($this->uid, $activityId, $activityInfo['batch_no'], $pos, array('wish_chest_reward_id' => $wishChestRewardId), $expireTime);
                $pos++;
            }
        }

        return true;
    }

    /**
     * @desc 保存选择的奖励
     * @param $activityId   int       活动ID
     * @param $isTen        int       是否十连抽 0:否,1:是
     * @return array|int
     */
    public function guess($activityId, $isTen){
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_WISH_CHEST);
        $args = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : array();

        //获取参数信息
        if (empty($args['guess_limit_num']) || empty($args['cost_type'])  || empty($args['one_guess_cost']) || empty($args['ten_guess_cost']) || empty($args['type_limit_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //消耗金币数量
        $costTotalNum = !empty($isTen) ? $args['ten_guess_cost'] : $args['one_guess_cost'];

        $typeLimitNumArr = $args['type_limit_num'];
        if (empty($typeLimitNumArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $period = $activityInfo['batch_no'];

        $playerWishChestInfo = $this->redis->getPlayerWishChestInfo($this->uid, $activityId, $period);
        $playerWishChestInfo['guess_total_num'] = !empty($playerWishChestInfo['guess_total_num']) ? $playerWishChestInfo['guess_total_num'] : 0;

        //本次抽的次数
        $currGuessNum = !empty($isTen) ? 10 : 1;
        //是否已达抽宝箱次数上限
        if ($playerWishChestInfo['guess_total_num'] + $currGuessNum > $args['guess_limit_num']){
            E(Constant_Status::WISH_CHEST_GUESS_LIMIT_NUM);
        }

        //宝箱总数量
        $boxTotalNum = 0;
        foreach ($typeLimitNumArr as $type => $limitNum){
            $boxTotalNum += $limitNum;
        }

        //权重数组
        $weightArr = array();

        $staticWishChestRewardList = array();

        for($pos = 1; $pos <= $boxTotalNum; $pos++){
            $playerWishChestSelectRewardInfo = $this->redis->getPlayerWishChestSelectRewardInfo($this->uid, $activityId, $period, $pos);
            if (empty($playerWishChestSelectRewardInfo['wish_chest_reward_id'])){
                E(Constant_Status::WISH_CHEST_NOT_SELECT_REWARD);
            }

            //当前奖励手气值
            $playerWishChestSelectRewardInfo['luck'] = !empty($playerWishChestSelectRewardInfo['luck']) ? $playerWishChestSelectRewardInfo['luck']: 0;
            //获取奖励权重必出次数(静态数据)
            $staticWishChestRewardList[$playerWishChestSelectRewardInfo['wish_chest_reward_id']] = $staticWishChestRewardInfo = Static_Data::getWishChestRewardInfo($playerWishChestSelectRewardInfo['wish_chest_reward_id']);

            $weightArr[$pos] = array('id' => $staticWishChestRewardInfo['id'], 'weight' => $staticWishChestRewardInfo['weight'], 'bingo' => $staticWishChestRewardInfo['bingo'], 'curr_luck' => $playerWishChestSelectRewardInfo['luck'], 'type' => $staticWishChestRewardInfo['type']);
        }
        if (empty($weightArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);
        $exchange = array();
        //奖励结果
        $rewardRes = array();

        for($i = 1; $i <= $currGuessNum; $i++){
            $staticWishChestRewardId = $this->_randData($weightArr);

            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticWishChestRewardList[$staticWishChestRewardId]['reward_detail_id']);
            if (empty($rewardDetailInfo)){
                E(Constant_Status::ACTIVITY_NOT_REWARD);
            }
            //--1.获得奖励
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

            $rewardInfo = Static_Data::getRewardDetailInfo($staticWishChestRewardList[$staticWishChestRewardId]['reward_detail_id']);
            $rewardInfo = tt_get_view_rewards($rewardInfo['awards']);

            $rewardRes[] = array('id' => $staticWishChestRewardId, 'type' => $staticWishChestRewardList[$staticWishChestRewardId]['type'],'reward_info' => $rewardInfo);
        }

        //--2.消耗金币
        tt_cost_to_exchange(array(array($args['cost_type'], 0, $costTotalNum)), $exchange);

        $exchangeResult = M("User_Player")->exchange($exchange);

        //--3.更新手气值
        foreach ($weightArr as $pos => $weightRow){
            $this->redis->setPlayerWishChestSelectRewardInfo($this->uid, $activityId, $period, $pos, array('luck' => $weightRow['curr_luck']), $expireTime);
        }

        //--4.更新抽宝箱次数
        $this->redis->setPlayerWishChestInfo($this->uid, $activityId, $period, array('guess_total_num' => $playerWishChestInfo['guess_total_num'] + $currGuessNum), $expireTime);

        return array(
            'exchange' => $exchangeResult,
            'reward_list' => $rewardRes,
        );
    }

    /**
     * @desc 有效期
     * @param $time
     * @return int
     */
    public function getExpireTime($time){
        $nowTime = tt_time();
        return $time - $nowTime + 86400 * 30;//活动结束后30天
    }

    /**
     * @desc 随机数据
     * @param $list
     * @return int|string
     */
    private function _randData(&$list, $key='id'){
        $weightList = array();
        //必出类别数组
        $needTypeList = array();
        foreach ($list as $pos => $row) {
            if(isset($row['weight']) && $row['weight']) {
                $weightList[$row[$key]] = $row['weight'];
                if (!empty($row['bingo']) && ($row['curr_luck'] + 1) >= $row['bingo']){
                    $needTypeList[$row['type']][$row[$key]] = $row['weight'];
                    //重置手气值
                    $list[$pos]['curr_luck'] = 0;
                }else{
                    //手气值+1
                    $list[$pos]['curr_luck']++;
                }
            }
        }
        //必出
        if (!empty($needTypeList)){
            ksort($needTypeList);
            $weightList = current($needTypeList);
        }

        if(empty($weightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $id = tt_random_by_weight($weightList);
        if(empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        return $id;
    }
}