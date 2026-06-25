<?php
//吉星高照
class Model_User_ActivityAuspiciousStar extends Model_User_Activity {

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityAuspiciousStar');
    }

    /**
     * 获取吉星高照信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function index($activityId) {
        $nowTime = tt_time();
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_AUSPICIOUS_STAR);
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList['reward_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        $rewardItem = array();
        if($argList['reward_type'] == Constant_Param::AWARD_TYPE_ITEM){
            if(empty($argList['reward_item_id'])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $rewardItem = tt_get_item_info(Static_Data::getItemInfo($argList['reward_item_id']));
        }
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        $currInfo = array();
        foreach($detailList as $row) {
            $activityDetailId = $row['id'];
            $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
            //关闭的活动,统计继续,不展示给用户
            if(empty($activityDetailRow['state'])) {
                continue;
            }
            $batchNo = $this->getBatchNo($activityDetailRow);
            $playerActivityDetailInfo = $this->getPlayerActivity($activityInfo, $activityDetailRow, $batchNo);
            $playerActivityDetailInfo['types']= [[
                'type' => $activityDetailRow['condition']['type'],
                'min' => $activityDetailRow['condition']['num'],
                'value' => $this->getValue($batchNo, $activityDetailRow),
                'loop' => $activityDetailRow['loop'],
            ]];

            if ($playerActivityDetailInfo['reward_state'] == 1){
                $playerAuspiciousStarInfo = $this->redis->getPlayerActivityAuspiciousStar($this->uid, $activityId, $activityBatchNo, $activityDetailId);
                if (!empty($playerAuspiciousStarInfo['create_time'])){
                    //已领奖
                    $playerActivityDetailInfo['reward_state'] = 2;
                    $playerActivityDetailInfo['ratio'] = (float)$playerAuspiciousStarInfo['ratio'];
                }
            }

            unset($playerActivityDetailInfo['state'], $playerActivityDetailInfo['reward_time'], $playerActivityDetailInfo['reward_times']);
            $row['player_info'] = $playerActivityDetailInfo;
            $row['score'] = $activityDetailRow['score'];

            unset($row['state'], $row['description'],$row['count_des'],$row['reward_detail_id'],$row['taggroup']);

            if (empty($currInfo) && empty($playerActivityDetailInfo['reward_state'])){
                $currInfo = $row;
            }
            $list[] = $row;
        }

        //走马灯
        $noticeList = array();
        $auspiciousStarNoticeList = $this->redis->getAuspiciousStarNoticeList($this->serverId, $activityId, $activityBatchNo);
        if (!empty($auspiciousStarNoticeList)){
            $userMap = array();
            foreach ($auspiciousStarNoticeList as $noticeRow){
                list($playerId, $activityDetailId, $ratio, $rewardNum) = explode(':', $noticeRow);
                if (empty($playerId) || empty($activityDetailId) || empty($ratio) || empty($rewardNum)){
                    continue;
                }
                $noticeAuspiciousStarInfo = $this->redis->getPlayerActivityAuspiciousStar($playerId, $activityId, $activityBatchNo, $activityDetailId);
                if (empty($noticeAuspiciousStarInfo['create_time'])){
                    continue;
                }
                $info['ratio'] = $ratio;
                $info['reward_num'] = $rewardNum;
                if (isset($userMap[$playerId])) {
                    $info["player_name"] = $userMap[$playerId];
                }
                else {
                    $playerInfo = Redis("Player")->getPlayerById($playerId, array("player_name"));
                    $info["player_name"] = $userMap[$playerId] = $playerInfo["player_name"];
                }
                $noticeList[] = $info;
            }
        }

        $ratioList = array();
        $activityRatioList = Static_Data::getAuspiciousStarRatioList($activityId);
        if (!empty($activityRatioList)){
            foreach ($activityRatioList as $activityRatioId){
                $staticAuspiciousStarRatioInfo = Static_Data::getAuspiciousStarRatioInfo($activityRatioId);
                if(empty($staticAuspiciousStarRatioInfo['activity_id']) || $staticAuspiciousStarRatioInfo['activity_id'] != $activityId){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $ratioList[] = array('ratio' => (float)$staticAuspiciousStarRatioInfo['ratio'], 'is_rate' => $staticAuspiciousStarRatioInfo['is_rate']);
            }
        }

        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'info'        => $showActivity,
            'list'        => $list,
            'notice_list' => $noticeList,
            'curr_info'   => $currInfo,
            'ratio_list'  => $ratioList,
            'reward_type' => $argList['reward_type'],
            'reward_item' => $rewardItem,
        );
        return $result;
    }


    /**
     * 吉星高照抽奖
     * @param $activityDetailId
     * @return array|bool|int|mixed
     * @throws Exception
     */
    public function draw($activityDetailId) {
        $this->addLock();
        $staticActivityDetailInfo = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
        if(empty($staticActivityDetailInfo) || empty($staticActivityDetailInfo['state'])  || empty($staticActivityDetailInfo['activity_id']) || empty($staticActivityDetailInfo['score'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticActivityDetailInfo['activity_id'];
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_AUSPICIOUS_STAR);
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList['reward_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if($argList['reward_type'] == Constant_Param::AWARD_TYPE_ITEM){
            if(empty($argList['reward_item_id'])){
                E(Constant_Status::CONFIG_ERROR);
            }
        }
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        $nowTime = tt_time();
        $batchNo = $this->getBatchNo($staticActivityDetailInfo);
        $playerActivityInfo = $this->getPlayerActivity($activityInfo, $staticActivityDetailInfo, $batchNo);
        if(empty($playerActivityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        if(empty($playerActivityInfo['reward_state'])) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        //获取玩家吉星高照信息
        $playerAuspiciousStarInfo = $this->redis->getPlayerActivityAuspiciousStar($this->uid, $activityId, $activityBatchNo, $activityDetailId);
        if (!empty($playerAuspiciousStarInfo['create_time'])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $weightList = array();
        $staticAuspiciousStarRatioList = Static_Data::getAuspiciousStarRatioList($activityId);
        if (!empty($staticAuspiciousStarRatioList)){
            foreach ($staticAuspiciousStarRatioList as $staticAuspiciousStarRatioId){
                $staticRatio = Static_Data::getAuspiciousStarRatioInfo($staticAuspiciousStarRatioId);
                $weightList[$staticRatio['id']] = $staticRatio['weight'];
            }
        }
        if(empty($weightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $ratioId = tt_random_by_weight($weightList);
        if($ratioId <= 0) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $staticAuspiciousStarRatioInfo = Static_Data::getAuspiciousStarRatioInfo($ratioId);
        if(empty($staticAuspiciousStarRatioInfo['activity_id']) || $staticAuspiciousStarRatioInfo['activity_id'] != $activityId){
            E(Constant_Status::CONFIG_ERROR);
        }
        //乘法
        $rewardNum = bcmul($staticActivityDetailInfo['score'], $staticAuspiciousStarRatioInfo['ratio'], 0);
        //发放资源
        $exchange = array();
        tt_reward_to_exchange(array(array($argList['reward_type'], $argList['reward_item_id'], $rewardNum)), $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        //保存玩家吉星高照信息
        $this->redis->setPlayerActivityAuspiciousStar($this->uid, $activityId, $activityBatchNo, $activityDetailId, array('score' => $staticActivityDetailInfo['score'], 'ratio' => $staticAuspiciousStarRatioInfo['ratio'], 'reward_num' => $rewardNum, 'create_time' => $nowTime), $this->playerExpireTime);
        //--3.加入广播
        $this->redis->addAuspiciousStarNoticeList($this->serverId, $activityId, $activityBatchNo, $this->uid, $activityDetailId, $staticAuspiciousStarRatioInfo['ratio'], $rewardNum, $activityInfo['reward_end_time'] + 86400 * 3) ;
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'ratio' => (float)$staticAuspiciousStarRatioInfo['ratio'],
            'reward_num' => $rewardNum,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

}
