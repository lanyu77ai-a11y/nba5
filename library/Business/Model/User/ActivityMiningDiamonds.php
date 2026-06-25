<?php
//开采钻石活动
class Model_User_ActivityMiningDiamonds extends Model_User_Activity {

    private $redis;
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityMiningDiamonds');
    }

    /**
     * 首页
     * @return array|int|mixed
     */
    public function index($activityId){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_MINING_DIAMONDS, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);

        //新开储蓄罐
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityId, $activityInfo['batch_no'], $this->uid);
        if(empty($playerTimes)){
            $playerTimes = 1;
            $this->redis->setPlayerMiningDiamonds($activityInfo['id'], $activityInfo['batch_no'], $this->uid, array('times' => 1, 'create_time' => tt_time()), $this->playerExpireTime);
        }
        //已达最大次数
        $isMaxTimes = 0;
        if($playerTimes > count($extra['buy_times'])){
            $isMaxTimes = 1;
            $playerTimes = count($extra['buy_times']);
        }
        if(empty($extra['buy_times'][$playerTimes]) || empty($extra['buy_times'][$playerTimes]['max_score']) || !isset($extra['buy_times'][$playerTimes]['cost_type']) || empty($extra['buy_times'][$playerTimes]['cost_num']) || empty($extra['reward_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $detailInfo = $this->redis->getPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $playerTimes);

        $detailInfo['score'] = $detailInfo['score'] ?? 0;
        $originalScore = $detailInfo['pre_score'] ?? 0;
        //计算活动积分
        $detailList = Static_Data::getActivityDetailList($activityId);
        //活动detailInfo
        $list = $this->getDetailListScore($detailList);
        //累加基础积分
        $detailInfo['score'] += $extra['buy_times'][$playerTimes]['base_score'];
        foreach($extra['buy_times'] as $times => &$buyTimesInfo) {
            //处理价格
            $buyTimesInfo['cost_num'] = M("User_Payment")->getInitPrice($buyTimesInfo['cost_num']);
            $miningDiamondsDetainInfo = $this->redis->getPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $times);
            $buyTimesInfo['buy_time'] = $miningDiamondsDetainInfo['buy_time'] ?? 0;
        }

        //当前阶段是否是第一次上
        $isNewBank = 0;
        if(empty($isMaxTimes)) {
            if(empty($detailInfo['is_join'])){
                $isNewBank = 1;
                $detailInfo['is_join'] = 1;
            }
            $this->redis->setPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $playerTimes, array('is_join' => 1, 'pre_score' => $detailInfo['score']), $this->playerExpireTime);

            //超过最大值取最大值
            $detailInfo['score'] = min($detailInfo['score'], $extra['buy_times'][$playerTimes]['max_score']);

            //活动红点重置
            if($detailInfo['score'] >= $extra['buy_times'][$playerTimes]['mini_score']) {
                $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('score' => $detailInfo['score']));
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
            }
        } else {
            //超过购买上限 积分设置为0
            $originalScore = $detailInfo['score'] = 0;
        }
        unset($activityInfo['arg']);
        $result = array(
            'list' => $list,
            'mining_diamonds_detail' => $detailInfo,
            'activity_info' => $activityInfo,
            'arg' => $extra,
            'max_times' => count($extra['buy_times']),
            'times' => $playerTimes,
            'is_max_times' => $isMaxTimes,
            'original_score' => $originalScore,
            'is_new' => $isNewBank,
        );
        return $result;
    }

    /**
     * 任务积分累积
     * @param $activityDetailRow
     * @param $value
     * @return bool
     */
    public function addActivityMiningDiamondsScore($activityDetailRow, $value, $amount) {
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityDetailRow['activity_id'], $activityDetailRow['batch_no'], $this->uid);
        $playerTimes = $playerTimes ?: 1;
        $min = $activityDetailRow['condition']['num'];

        //总次数
        $multiple = (int)($value / $min);
        if ($multiple <= 0) {
            return false;
        }
        //上次已完成次数
        $preTotalNum = $value - $amount;
        $preMultiple = (int)($preTotalNum / $min);
        if (empty($activityDetailRow['loop'])) {
            if(!empty($preMultiple)) {
                return false;
            }
        }

        if(!empty($activityDetailRow['loop_max_num'])) {
            //超过最大次数
            if ($preMultiple >= $activityDetailRow['loop_max_num']) {
                return false;
            }
        }

        //总次数
        $multiple = (int)($value / $min);
        if (empty($activityDetailRow['loop'])) {
            $multiple = $multiple >= 1 ? 1 : 0;
        }

        //当前可领奖次数
        $multiple -= $preMultiple;
        if ($multiple <= 0) {
            return false;
        }

        if (!empty($activityDetailRow['loop_max_num'])) {
            //超过最大次数
            $num = $activityDetailRow['loop_max_num'] - $preMultiple;
            $multiple = min($num, $multiple);
        }

        if(!empty($multiple)) {
            $this->redis->setPlayerMiningDiamondsDetail($activityDetailRow['activity_id'], $activityDetailRow['batch_no'], $this->uid, $playerTimes, array('score' => $activityDetailRow['score'] * $multiple), $this->playerExpireTime);
        }
        return true;
    }

    /**
     * 获取活动进度积分
     * @param $detailList
     * @param $extra
     * @return array
     * @throws Exception
     */
    private function getDetailListScore($detailList){
        $list = array();
        foreach($detailList as $detailInfo) {
            $activityDetailRow = Static_Data::getActivityDetailInfo($detailInfo['id']);
            if (empty($activityDetailRow['state'])) {
                continue;
            }

            $min = $activityDetailRow['condition']['num'];
            $batchNo = $this->getBatchNo($activityDetailRow);
            $value = $this->getValue($batchNo, $activityDetailRow);
            //可领奖次数
            $multiple = (int)($value / $min);
            if (empty($activityDetailRow['loop'])) {
                $multiple = $multiple >= 1 ? 1 : 0;
            }
            //剩余最大领奖次数
            if ($activityDetailRow['loop_max_num']) {
                $multiple = min($multiple, $activityDetailRow['loop_max_num']);
            }
            $referInfo['value'] = $value;
            $referInfo['type_score'] = $multiple;
            $referInfo['loop'] = $activityDetailRow['loop'] ?: 0;

            $info = array(
                'id' => $activityDetailRow['id'],
                'description' => $activityDetailRow['description'],
                'taggroup' => $activityDetailRow['taggroup'],
                'player_info' => $referInfo,
                'need' => $min,
                'link_url' => $activityDetailRow['link_url'],
                'sort' => $activityDetailRow['sort'],
                'day' => $activityDetailRow['day'] ?: 0,
                'score' => $activityDetailRow['score'] ?: 0,
                'loop_max_num' => $activityDetailRow['loop_max_num'],
                'mining_diamonds_times' => $multiple,
                'mining_diamonds_score' => $value,
            );

            $list[] = $info;
        }
        return $list;
    }

    /**
     * 购买储蓄罐
     * @param $activityId
     * @return bool|int|mixed
     */
    public function buyMiningDiamonds($activityId, $extraParam){
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_MINING_DIAMONDS);
        $extra = json_decode($activityInfo['arg'], true);
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityId, $activityInfo['batch_no'], $this->uid);
        //超过最大次数
        if($playerTimes > count($extra['buy_times'])){
            E(Constant_Status::ACTIVITY_MINING_DIAMONDS_BUY_MAX_TIMES);
        }

        if(empty($extra['buy_times'][$playerTimes]['mini_score']) || empty($extra['buy_times'][$playerTimes]['max_score']) || !isset($extra['buy_times'][$playerTimes]['cost_type']) || empty($extra['buy_times'][$playerTimes]['cost_num']) || empty($extra['reward_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $detailInfo = $this->redis->getPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $playerTimes);
        $detailInfo['score'] += $extra['buy_times'][$playerTimes]['base_score'];
        //积分不足
        if(empty($detailInfo['score']) || $detailInfo['score'] < $extra['buy_times'][$playerTimes]['mini_score']){
            E(Constant_Status::ACTIVITY_MINING_DIAMONDS_SCORE_LESS);
        }
        //已购买
        if(!empty($detailInfo['buy_time'])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        //超过最大积分
        if($detailInfo['score'] > $extra['buy_times'][$playerTimes]['max_score']){
            $detailInfo['score'] = $extra['buy_times'][$playerTimes]['max_score'];
        }
        $result = $exchange = $exchangeResult = array();
        if (!empty($extra['buy_times'][$playerTimes]['cost_type'])) { // 资源购买
            tt_cost_to_exchange(array(array($extra['buy_times'][$playerTimes]['cost_type'], 0, $extra['buy_times'][$playerTimes]['cost_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        } else {//人民币购买(不支持免费)
            if(!empty($extra['buy_times'][$playerTimes]['cost_num'])){
                $args = array_merge($extraParam, array(
                    'type' => Constant_Param::EXCHANGE_TO_ACTIVITY_MINING_DIAMONDS,
                    'type_id' => $activityId,
                    'payment_id' => $playerTimes,
                    'num' => $extra['buy_times'][$playerTimes]['cost_num'],
                    'name' => $extra['title'],
                ));

                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }
        }

        return array('result' => $result, 'exchange' => $exchangeResult);
    }

    /**
     * 储蓄罐购买成功
     * @param $id
     * @param $playerId
     * @param array $exchange
     * @param $num
     * @return array
     */
    public function finishBuyMiningDiamonds($activityId, $times, $exchange = array()) {
        $nowTime = tt_time();
        $activityInfo = $this->getActivityInfo($activityId);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time']){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extra = json_decode($activityInfo['arg'], true);
        if(empty($extra['buy_times'][$times]['mini_score']) || empty($extra['buy_times'][$times]['max_score']) || !isset($extra['buy_times'][$times]['cost_type']) || empty($extra['buy_times'][$times]['cost_num']) || empty($extra['reward_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityId, $activityInfo['batch_no'], $this->uid);
        if($times != $playerTimes){
            E(Constant_Status::PARAM_ERROR);
        }
        $detailInfo = $this->redis->getPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $times);
        //基础积分
        $detailInfo['score'] += $extra['buy_times'][$playerTimes]['base_score'];
        //积分不足
        if(empty($detailInfo['score']) || $detailInfo['score'] < $extra['buy_times'][$times]['mini_score']){
            E(Constant_Status::ACTIVITY_MINING_DIAMONDS_SCORE_LESS);
        }
        //已购买
        if(!empty($detailInfo['buy_time'])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }
        //积分上限
        if($detailInfo['score'] > $extra['buy_times'][$times]['max_score']){
            $detailInfo['score'] = $extra['buy_times'][$times]['max_score'];
        }
        tt_reward_to_exchange(array(array($extra['reward_type'], 0, $detailInfo['score'])), $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新购买时间
        $this->redis->setPlayerMiningDiamondsDetail($activityId, $activityInfo['batch_no'], $this->uid, $times, array('buy_time' => $nowTime, 'reward_type' => $extra['reward_type'], 'num' => $detailInfo['score']), $this->playerExpireTime);

        //更新玩家购买次数
        $this->redis->setPlayerMiningDiamonds($activityId, $activityInfo['batch_no'], $this->uid, array('times' => 1, 'update_time' => $nowTime), $this->playerExpireTime);
        //购买成功，清空玩家活动进度 重新0开始累积
        $this->clearMiningDiamondsActivityProgress($activityId);

        //重置红点
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('times' => $times + 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 清除储蓄罐活动进度(再次重新0开始累计)
     * @param $cardShopId
     * @param int $playerId
     * @return bool
     */
    public function clearMiningDiamondsActivityProgress($activityId){
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        foreach($detailList as $row) {
            $activityDetailRow = Static_Data::getActivityDetailInfo($row['id']);
            if(empty($activityDetailRow['state'])) {
                continue;
            }
            $batchNo = $this->getBatchNo($activityDetailRow);
            //登录的不剔除进度
            if($activityDetailRow['condition']['type'] == Constant_Param::ACTIVITY_LOGIN) {
                continue;
            }
            $this->clearDetailValue($batchNo, $activityDetailRow);
        }

        return true;
    }

    /**
     * 获取储蓄罐活动列表
     * @return array
     */
    public function getMiningDiamondsActivity(){
        $result = array();
        $activityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_MINING_DIAMONDS);
        if(empty($activityInfo) || empty($activityInfo['arg'])){
            return $result;
        }
        $extra = json_decode($activityInfo['arg'], true);
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityInfo['id'], $activityInfo['batch_no'], $this->uid);
        $isNewBank = 0;
        if(empty($playerTimes)){
            $playerTimes = 1;
            $this->redis->setPlayerMiningDiamonds($activityInfo['id'], $activityInfo['batch_no'], $this->uid, array('times' => 1, 'create_time' => tt_time()), $this->playerExpireTime);
        }

        //超过最大给最大值
        if($playerTimes > count($extra['buy_times'])){
            $playerTimes = count($extra['buy_times']);
        }

        $playerMiningDiamondsDetail = $this->redis->getPlayerMiningDiamondsDetail($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $playerTimes);
        if(empty($playerMiningDiamondsDetail) || empty($playerMiningDiamondsDetail['is_join'])){
            $isNewBank = 1;
            $this->redis->setPlayerMiningDiamondsDetail($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $playerTimes, array('is_join' => 1), $this->playerExpireTime);
        }
        $result = array(
            'activity_id' => $activityInfo['id'],
            'activity_type' => $activityInfo['type'],
            'image' => $activityInfo['image'],
            'link_url' => $activityInfo['link_url'],
            'is_new' => $isNewBank,
            'base_score' => $extra['buy_times'][$playerTimes]['base_score'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'icon' => $activityInfo['icon'],
        );
        return $result;
    }

    /**
     * 红点
     * @param $activityInfo
     * @param $info
     * @return int
     */
    public function getMiningDiamondsRed($activityInfo, $info = array()){
        $flag = 0;
        $extra = json_decode($activityInfo['arg'], true);
        $playerTimes = $this->redis->getPlayerMiningDiamonds($activityInfo['id'], $activityInfo['batch_no'], $this->uid);
        $times = $info['times'] ?? 0;
        //超过最大次数
        if($playerTimes > count($extra['buy_times'])){
            return $flag;
        }

        if(empty($extra['buy_times'][$playerTimes]['mini_score']) || empty($extra['buy_times'][$playerTimes]['max_score']) || !isset($extra['buy_times'][$playerTimes]['cost_type']) || empty($extra['buy_times'][$playerTimes]['cost_num']) || empty($extra['reward_type'])){
            return $flag;
        }

        $detailInfo = $this->redis->getPlayerMiningDiamondsDetail($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $playerTimes);
        //已购买
        if(!empty($detailInfo['buy_time']) || !empty($times)){
            return $flag;
        }

        if(!empty($info['score'])) {
            $detailInfo['score'] = $info['score'];
        }
        //积分不足
        if(empty($detailInfo['score']) || $detailInfo['score'] < $extra['buy_times'][$playerTimes]['mini_score']){
            return $flag;
        }


        return 1;
    }
}
