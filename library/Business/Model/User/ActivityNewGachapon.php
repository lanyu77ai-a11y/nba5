<?php

/**
 * @Notes:扭蛋活动新版
 * @Interface Model_User_ActivityNewGachapon
 * @author: Lvzhaoxing
 * @Time: 2024/1/26   14:44
 */
class Model_User_ActivityNewGachapon extends Model_User_Base {

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityNewGachapon');
    }
    /**
     * [gachapon 扭蛋机活动主页]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/19   17:46
     */
    public function gachapon($activityId){
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON);
        if(empty($activityRow['arg'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $params = json_decode($activityRow['arg'], true);
        if(empty($params['cost_num']) || empty($params['ten_cost_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $gachaponList = [];
        $gachaponIds = Static_Data::getActivityNewGachaponList($activityId);
        foreach ($gachaponIds as $gachaponId){
            $gachaponRow = Static_Data::getActivityNewGachaponRow($gachaponId);
            $tmp = [
                'id' => $gachaponId,
                'type' => $gachaponRow['type'],
                'show_type_rare'=>$gachaponRow['show_type_rare'],
                'reward_list' => [],
            ];
            $gachaponRewardIds = Static_Data::getActivityNewGachaponRewardList($gachaponId);
            foreach ($gachaponRewardIds as $gachaponRewardId){
                $gachaponRewardRow = Static_Data::getActivityNewGachaponRewardRow($gachaponRewardId);
                $rewardRow = Static_Data::getRewardDetailInfo($gachaponRewardRow['reward_detail_id']);
                $gachaponRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards'], $gachaponRewardRow['num']);
                $tmp['reward_list'][] = $gachaponRewardRow;
            }
            $gachaponList[] = $tmp;
        }

        $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityId, ['num', 'points_reward']);
        //获取领取进度奖励集合
        $pointsList = array();
        $hasReward = !empty($playerGachaponInfo['points_reward'])?json_decode($playerGachaponInfo['points_reward'],true):array();
        $pointsReward = $params['points_reward'];//进度奖励
        $pointsFlag = 0;
        if(!empty($pointsReward)){
            ksort($pointsReward);
            foreach ($pointsReward as $points=>$rewardDetailId) {
                //未领奖
                if(!$pointsFlag && !empty($playerGachaponInfo['num']) && $playerGachaponInfo['num'] >= $points && empty($hasReward[$points])){
                    $pointsFlag = $points;
                }
                $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                $pointsList[] = array(
                    "points" => $points,
                    "reward_detail" => tt_get_view_rewards($rewardInfo['awards']),
                    "is_receive" => !empty($hasReward[$points])? 1 : 0 // 是否已领取奖励
                );
            }
        }
        $result = [
            'cost_num' => (int)$params['cost_num'],
            'ten_cost_num' => (int)$params['ten_cost_num'],
            'item_id' => (int)$params['item_id'],
            'activity' => $activityRow,
            'list' => $gachaponList,
            'points_reward' => $pointsList,
            'points_num' => (int)$playerGachaponInfo['num'],
            // NBA2改版：拉霸 type 图标映射，type=5时前端可随机展示 1~4 内任意图标
            'type_icon_map' => [
                1 => 'trophy',    // 3个奖杯
                2 => 'mamba',     // 3个黑曼巴蛇
                3 => 'scoreboard',// 3个81分记分牌
                4 => 'jersey',    // 3个球衣
                5 => 'random',    // 其他任意（随机1~4图标）
            ],
        ];
        //限时礼包
        M('User_Activity')->getGiftTimeLimitArg($activityRow, $result);
        return $result;
    }




    /**
     * [gachaponDraw 抽扭蛋]
     * @param $gachaponId
     * @param $drawNum
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   15:01
     */
    public function gachaponDraw($activityId, $drawNum){
        $this->addLock();

        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON);
        $arg = json_decode($activityRow['arg'], true);


        $exchange = [];
        //计算权重
        $weights = [];
        $gachaponIds = Static_Data::getActivityNewGachaponList($activityId);
        foreach ($gachaponIds as $gachaponId){
            $gachaponRewardIds = Static_Data::getActivityNewGachaponRewardList($gachaponId);
            foreach ($gachaponRewardIds as $gachaponRewardId){
                $gachaponRewardRow = Static_Data::getActivityNewGachaponRewardRow($gachaponRewardId);
                $weights[] = ['gachapon_reward_id' => $gachaponRewardRow['id'], 'weights' => $gachaponRewardRow['weight']];
            }
        }
        $gachaponIdList = [];
        for($i=1; $i<=$drawNum; $i++){
            $idx = tt_random_by_weight(array_column($weights, 'weights'));
            $gachaponRewardId = $weights[$idx]['gachapon_reward_id'];
            $gachaponRewardRow = Static_Data::getActivityNewGachaponRewardRow($gachaponRewardId);
            $rewardRow = Static_Data::getRewardDetailInfo($gachaponRewardRow['reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange, $gachaponRewardRow['num']);
            $newGachaponRow = Static_Data::getActivityNewGachaponRow($gachaponRewardRow['gachapon_id']);
            $gachaponType = $newGachaponRow['type'];
            // NBA2改版：type=5（其他任意）时，前端展示图标随机为1~4，但不影响实际抽奖类型
            // $showType = $gachaponType;
            // if($gachaponType == 5) {
            //     $showType = rand(1, 4);
            // }
            $gachaponIdList[] = (int)$gachaponType;
        }

        $this->redis->incrPlayerActivityGachapon($this->uid, $activityRow['id'], 'num', $drawNum, $this->playerExpireTime);
        tt_cost_to_exchange([[100, $arg['item_id'], $drawNum]], $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);
        //红点
        //M('User_Flag')->triggerFlag($this->uid, 'activityNewGachapon', $activityRow);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityRow['type'], $activityRow['id'], $activityRow['pid'], $activityRow['group']);
        return ['exchange'=>$exchangeResult, 'gachapon_ids' =>$gachaponIdList];
    }

    /**
     * 领取进度奖励
     * @param $activityId
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public function receivePointsReward($activityId, $points) {
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);

        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        if($activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $arg = json_decode($activityInfo['arg'], true);

        $list = $arg['points_reward'];//进度奖励
        if(empty($list)){
            E(Constant_Status::CONFIG_ERROR);
        }
        ksort($list);
        if (empty($list[$points])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $rewardDetailId = $list[$points];
        $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityId, ['num','points_reward']);//玩家领取次数
        $receiveNum = (int)$playerGachaponInfo['num'];
        if($receiveNum < $points){
            E(Constant_Status::NEW_GACHAPON_RECEIVE_NUM_NO);
        }
        //领取奖励列表
        $playerGachaponPointsReward = !empty($playerGachaponInfo['points_reward'])?json_decode($playerGachaponInfo['points_reward'], true):array();
        if (isset($playerGachaponPointsReward[$points])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $exchange = array();
        $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        tt_reward_to_exchange($rewardInfo["awards"], $exchange);

        $exchangeResult = M("User_Player")->exchange($exchange);

        //领取进度奖励记录
        $playerGachaponPointsReward[$points] = $nowTime;
        $this->redis->setPlayerActivityGachapon($this->uid, $activityId, ['points_reward'=>json_encode($playerGachaponPointsReward)], $this->playerExpireTime);

        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange'=>$exchangeResult,
            'list'=>$playerGachaponPointsReward,
            'points'=>$points,
        );
        return $result;
    }



    /**
     * [getFlag 红点]
     * @param $activityId
     * @return int
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/7   14:56
     */
    public function queueUpdateFlag($activityId){
        $activityRow = Static_Data::getActivityInfo($activityId);
        //活动 有效期
        $now = tt_time();
        //活动状态
        if (empty($activityRow["state"])) {
            return 0;
        }
        //活动是否开始
        if ($now < $activityRow["start_time"]) {
            return 0;
        }
        //活动是否结束
        if ($now > $activityRow["end_time"]) {
            return 0;
        }

        $flag = 0;
        //我得道具数量
        $params = json_decode($activityRow['arg'], true);
        if(!empty($params) && empty($params['item_id'])){
            $itemNum = M('User_PlayerBag')->getItemNum((int)$params['item_id']);
            if($itemNum > 0){
                $flag = 1;
            }
        }

        if(empty($flag)){
            //可领取得进度奖励
            $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityRow['id'], ['num', 'points_reward']);
            $hasReward = !empty($playerGachaponInfo['points_reward'])?json_decode($playerGachaponInfo['points_reward'],true):array();
            $pointsReward = $params['points_reward'];//进度奖励
            if(!empty($pointsReward)){
                foreach ($pointsReward as $points=>$rewardDetailId) {
                    //未领奖
                    if(!empty($playerGachaponInfo['num']) && $playerGachaponInfo['num'] >= $points && empty($hasReward[$points])){
                        $flag = 1;break;
                    }
                }
            }
        }

        if(empty($flag)){
            //可领取礼包
            $result = [];
            M('User_Activity')->getGiftTimeLimitArg($activityRow, $result);
            $flag = $result['gift_flag'];
        }

        return $flag;


    }

}

