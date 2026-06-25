<?php
//吉祥好物活动
class Model_User_ActivityMascotGift extends Model_User_Activity{
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityMascotGift');
    }

    /**
     * 吉祥好物首页
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function index($activityId) {
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_MASCOT_GIFT);
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $staticRewardList = Static_Data::getActivityMascotMascotGifts($activityId);
        if(empty($staticRewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList) || count($detailList) != 1){
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailListRow = current($detailList);
        $activityDetailId = $detailListRow['id'];
        $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
        //关闭的活动,统计继续,不展示给用户
        if(empty($activityDetailRow['state'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $activityDetailbatchNo = $this->getBatchNo($activityDetailRow);
        $ratio = $activityDetailRow['condition']['num'];
        $referValue = $this->getValue($activityDetailbatchNo, $activityDetailRow);
        if(empty($ratio)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $todayTime = strtotime(date("Ymd"));
        //玩家总的可领取次数
        $totalNum = bcdiv($referValue, $ratio);
        //玩家再消耗多少增加一次
        $hasAddNum = $ratio - ($referValue % $ratio);
        //获取玩家已领取信息
        $playerActivityInfo = $this->redis->getPlayerActivityMascotGift($this->uid, $activityId, $batchNo);
        //玩家开始次数
        $startTimes = !empty($playerActivityInfo['times'])?$playerActivityInfo['times']:1;
        $receivedRewardList = !empty($playerActivityInfo['reward_list'])?$playerActivityInfo['reward_list']:array();
        $dayRewardTime = !empty($playerActivityInfo['day_reward_time'])?$playerActivityInfo['day_reward_time']:0;
        //历史总已开启次数
        $playerAllNum = !empty($playerActivityInfo['open_num'])?$playerActivityInfo['open_num']:0;
        //玩家已经领取次数
        $playerOpenNum = count($receivedRewardList);
        $list = array();
        foreach ($staticRewardList as $rewardInfo) {
            $showReward = Static_Data::getRewardDetailInfo($rewardInfo['reward_detail_id']);
            $info = array(
                'id' => $rewardInfo['id'],
                'reward_info' => tt_get_view_rewards($showReward['awards']),
                'is_open' => 0,
            );
            if(!empty($receivedRewardList[$rewardInfo['reward_detail_id']])) {
                //领奖时间
                $info['is_open'] = $receivedRewardList[$rewardInfo['reward_detail_id']];
            }
            $list[] = $info;
        }
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $dailyReward = Static_Data::getRewardDetailInfo($argList['reward_detail_id']);
        $result = array(
            'list' => $list,
            //总可开启次数
            'player_total_num'=>$totalNum,
            //总已开启次数
            'player_total_open_num'=>$playerAllNum,
            'cost_num' => $referValue,
            'radio' => $ratio,
            'has_add_num' => $hasAddNum,
            'activity_info' => $showActivity,
            //每日奖励
            'dayily_reward' => array(
                'is_received'=>$dayRewardTime >= $todayTime?1:0,
                'reward_info'=> tt_get_view_rewards($dailyReward['awards']),
            ),
        );
        return $result;
    }

    /**
     * 开启圣诞好物
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function open($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_MASCOT_GIFT);
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $argList = json_decode($activityInfo['arg'], true);
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList) || count($detailList) != 1){
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailListRow = current($detailList);
        $activityDetailId = $detailListRow['id'];
        $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
        //关闭的活动,统计继续,不展示给用户
        if(empty($activityDetailRow['state'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $activityDetailbatchNo = $this->getBatchNo($activityDetailRow);
        $ratio = $activityDetailRow['condition']['num'];
        $referValue = $this->getValue($activityDetailbatchNo, $activityDetailRow);
        if(empty($ratio)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //玩家总共可以开多少次
        $totalAbleNum = bcdiv($referValue, $ratio);
        //获取玩家已领取信息
        $playerActivityInfo = $this->redis->getPlayerActivityMascotGift($this->uid, $activityId, $batchNo);
        //玩家开始次数
        $startTimes = !empty($playerActivityInfo['times'])?$playerActivityInfo['times']:1;
        $receivedRewardList = !empty($playerActivityInfo['reward_list'])?$playerActivityInfo['reward_list']:array();
        //历史总已开启次数
        $playerAllNum = !empty($playerActivityInfo['open_num'])?$playerActivityInfo['open_num']:0;
        //本局玩家已经领取次数
        $playerRoundNum = count($receivedRewardList);
        //开启次数不足
        if(empty($totalAbleNum) || $playerAllNum >= $totalAbleNum || $playerRoundNum >= $totalAbleNum) {
            E(Constant_Status::ACTIVITY_OPEN_NUM_LESS);
        }
        //奖励列表
        $staticRewardList = Static_Data::getActivityMascotMascotGifts($activityId);
        if(empty($staticRewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        if($playerRoundNum >= count($staticRewardList)) {
            return Constant_Status::ACTIVITY_OPEN_NUM_LESS;
        }
        //当前轮次领取的奖励ID记录
        $rewardWeights = $rewardBaseWeights = $rewardIds = array();
        foreach ($staticRewardList as $rewardInfo) {
            //已经开启过的过滤
            if(!empty($receivedRewardList[$rewardInfo['reward_detail_id']])) {
                continue;
            }
            $rewardIds[$rewardInfo['reward_detail_id']] = $rewardInfo['id'];
            $rewardBaseWeights[$rewardInfo['reward_detail_id']] = $rewardInfo['weight'];
            if($playerRoundNum < $argList['debingo']) {
                //没有抽到指定次数将稀有奖励剔除
                if($rewardInfo['type'] == 2) {
                    continue;
                }
            } else {
                if(!empty($argList['normal_bingo']) && $playerRoundNum % $argList['normal_bingo'] === 0) {
                    if($rewardInfo['type'] == 1) {
                        continue;
                    }
                }
            }
            $rewardWeights[$rewardInfo['reward_detail_id']] = $rewardInfo['weight'];
        }
        $weights = $rewardWeights ?: $rewardBaseWeights;
        if(empty($weights)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $rewardDetailId = tt_random_by_weight($weights);
        //开启失败
        if($rewardDetailId <= 0 || empty($rewardIds[$rewardDetailId])){
            E(Constant_Status::ACTIVITY_OPEN_FAIL);
        }
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $receivedRewardList[$rewardDetailId] = $nowTime;
        //保存玩家开奖记录
        $this->redis->setPlayerActivityMascotGift($this->uid, $activityId, $batchNo, array('reward_list'=>json_encode($receivedRewardList), 'times'=>$startTimes), $this->playerExpireTime);
        $this->redis->hincrPlayerActivityMascotGiftNum($this->uid, $activityId, $batchNo);
        //获得日志++
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_MASCOT_GIFT_OPEN, $this->uid, $rewardDetailId, $activityId, array($startTimes, $referValue, $ratio));
        $result = array(
            'open_id'  => $rewardIds[$rewardDetailId],
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 重置吉祥好物奖励
     * @param $activityId
     * @return int|mixed
     * @throws Exception
     */
    public function reset($activityId) {
        $this->addLock();
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_MASCOT_GIFT);
        $batchNo = date('Ymd', $activityInfo['start_time']);
        //获取玩家活动信息
        $playerActivityInfo = $this->redis->getPlayerActivityMascotGift($this->uid, $activityId, $batchNo);
        //玩家开始次数
        $startTimes = !empty($playerActivityInfo['times'])?$playerActivityInfo['times']:1;
        if(empty($startTimes)) {
            E(Constant_Status::ACTIVITY_RESET_EMPTY);
        }
        $receivedRewardList = !empty($playerActivityInfo['reward_list'])?$playerActivityInfo['reward_list']:array();
        $newRewardList = array();
        $saveData = array(
            'times' => $startTimes + 1,
            'reward_list'=>json_encode($newRewardList),
        );
        $this->redis->setPlayerActivityMascotGift($this->uid, $activityId, $batchNo, $saveData, $this->playerExpireTime);
        //重置日志++
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_MASCOT_GIFT_RESET, $this->uid, $saveData['times'], $activityId, array(count($receivedRewardList)));
        $result = array(
            'times'=>$saveData['times'],
        );
        return $result;
    }

    /**
     * 领取每日奖励
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function receiveDayReward($activityId) {
        $this->addLock();
        $nowTime = tt_time();
        $todayTime = strtotime(date("Ymd"));
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_MASCOT_GIFT);
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityInfo = $this->redis->getPlayerActivityMascotGift($this->uid, $activityId, $batchNo);
        //今日已领取
        $lastRewardTime = !empty($playerActivityInfo['day_reward_time'])?$playerActivityInfo['day_reward_time']:0;
        if($lastRewardTime >= $todayTime) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $exchange = array();
        $rewardDetailRow = Static_Data::getRewardDetailInfo($argList['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //记录玩家领取记录
        $this->redis->setPlayerActivityMascotGift($this->uid, $activityId, $batchNo, array('day_reward_time'=>$nowTime), $this->playerExpireTime);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 获取吉祥好物红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getActivityMascotGiftFlag($activityId){
        $nowTime = tt_time();
        $todayTime = strtotime(date("Ymd"));
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if ($nowTime < $activityInfo["start_time"] || $nowTime > $activityInfo["reward_end_time"]) {
            return 0;
        }
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $argList = json_decode($activityInfo['arg'], true);
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList) || count($detailList) != 1){
            return 0;
        }
        $detailListRow = current($detailList);
        $activityDetailId = $detailListRow['id'];
        $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
        //关闭的活动,统计继续,不展示给用户
        if(empty($activityDetailRow['state'])) {
            return 0;
        }
        $activityDetailbatchNo = $this->getBatchNo($activityDetailRow);
        $ratio = $activityDetailRow['condition']['num'];
        $referValue = $this->getValue($activityDetailbatchNo, $activityDetailRow);
        if(empty($ratio)) {
            return 0;
        }
        //玩家总共可以开多少次
        $totalAbleNum = bcdiv($referValue, $ratio);
        //获取玩家已领取信息
        $playerActivityInfo = $this->redis->getPlayerActivityMascotGift($this->uid, $activityId, $batchNo);
        //历史总已开启次数
        $playerAllNum = !empty($playerActivityInfo['open_num'])?$playerActivityInfo['open_num']:0;
        //还有可开启次数
        if($playerAllNum < $totalAbleNum){
            return 1;
        }
        //今日奖励未领取
        if(!empty($argList['reward_detail_id'])){
            $lastRewardTime = !empty($playerActivityInfo['day_reward_time'])?$playerActivityInfo['day_reward_time']:0;
            if($lastRewardTime < $todayTime) {
                return 2;
            }
        }
        return 0;
    }

}
