<?php

/**
 * @Notes:扭蛋活动
 * @Interface Model_User_ActivityGachapon
 * @author: Lvzhaoxing
 * @Time: 2024/1/26   14:44
 */
class Model_User_ActivityGachapon extends Model_User_Base {
    //扭蛋活动达成5次一样触发
    const ACTIVITY_GACHAPON_NUM = 5;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityGachapon');
    }
    /**
     * [gachapon 扭蛋机活动主页]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/19   17:46
     */
    public function gachapon($activityId){
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_GACHAPON);
        if(empty($activityRow['arg'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $params = json_decode($activityRow['arg'], true);
        if(empty($params['rate']) || empty($params['cost_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //默认人物
        $gachaponBase = Static_Data::getGachaponDefault($activityId);
        if(empty($gachaponBase)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $po = [];
        //最大奖励为5个一样的
        $num = 5;
        //最终可能获得大奖的扭蛋ID
        $gachaponBaseId = $gachaponBase['id'];
        //获取玩家参与的扭蛋
        $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityId, ['gachapon_id_1','gachapon_id_2','gachapon_id_3','gachapon_id_4','gachapon_id_5']);
        $playerGachaponIds = [];//gachapon_id=>num
        for($i=1; $i<=5; $i++){
            $gachaponId = (int)$playerGachaponInfo["gachapon_id_$i"];
            if(!empty($gachaponId)){//参与过
                $playerNum = 1;
                if(in_array($gachaponId, array_keys($playerGachaponIds))){
                    $playerNum = $playerGachaponIds[$gachaponId]+1;
                }
                $playerGachaponIds[$gachaponId] = $playerNum;
                $po[] = $gachaponId;
            }
        }
        //查找最大奖励(补齐空缺位置)
        if(!empty($playerGachaponIds)){
            foreach ($playerGachaponIds as $playerGachaponId => $num){
                $gachaponRow = Static_Data::getGachapon($playerGachaponId);
                $playerGachaponList[] = ['gachapon_id'=>$playerGachaponId, 'num'=>$num, 'sort'=>$gachaponRow['sort']];
            }

            $this->sortByNum($playerGachaponList);
            $gachaponBaseId = $playerGachaponList[0]['gachapon_id'];
        }
        $baseGachaponRow = Static_Data::getGachapon($gachaponBaseId);
        if(!empty($po)){
            $countPo = count($po);
            for($i=$countPo+1; $i<=5; $i++){//补齐5个占位符
                $po[] = $baseGachaponRow['id'];
            }
        }else{
            $po = [$gachaponBase['id'],$gachaponBase['id'],$gachaponBase['id'],$gachaponBase['id'],$gachaponBase['id']];
        }

        $poNums = array_count_values($po);
        $baseGachaponList = [];
        foreach ($poNums as $gachaponId => $num){
            $gachaponRow = Static_Data::getGachapon($gachaponId);
            $baseGachaponList[] = ['gachapon_id'=>$gachaponId, 'num'=>$num, 'sort'=>$gachaponRow['sort']];
        }
        $this->sortByNum($baseGachaponList);
        //最好的奖励
        $baseReward = Static_Data::getGachaponReward($baseGachaponList[0]['gachapon_id'], $baseGachaponList[0]['num']);
        if(empty($baseReward)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $baseRewardRow = Static_Data::getRewardDetailInfo($baseReward['reward_detail_id']);

        //广告
        $adRow = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_GACHAPON);

        return [
            'cost_num' => (int)$params['cost_num'],
            'score_rate' => (int)$params['score_rate']??0,
            'rate' => (int)$params['rate'],
            'activity' => $activityRow,
            'list' => Static_Data::getGachaponList($activityId),
            'po' => $po,
            'reward' => tt_get_view_rewards($baseRewardRow['awards']),
            'ad_info' => $adRow,
        ];
    }

    /**
     * [myGachapon 我的奖励]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:24
     */
    public function myGachapon($activityId, $tile=true){
        M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_GACHAPON);
        //当前我的抽奖
        $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityId, ['gachapon_id_1','gachapon_id_2','gachapon_id_3','gachapon_id_4','gachapon_id_5']);
        //获取当前抽奖奖励
        $po = [];
        for($i=1; $i<=5; $i++){
            $gachaponId = (int)$playerGachaponInfo["gachapon_id_$i"];
            $po[] = $gachaponId;
        }
        $playerGachaponIds = array_count_values(array_filter($po));
        $awards=$awardsArr=$baseReward=[];
        //查找最好的奖励
        if(!empty($playerGachaponIds)){
            $bastGachaponId = array_search(max($playerGachaponIds), $playerGachaponIds);
            $bastGachaponRow = Static_Data::getGachaponReward($bastGachaponId, $playerGachaponIds[$bastGachaponId]);
            $baseRewardRow = Static_Data::getRewardDetailInfo($bastGachaponRow['reward_detail_id']);
        }
        //查找其他的奖励
        foreach ($playerGachaponIds as $gachaponId=>$num){
            //查找奖励
            $gachaponRewardRow = Static_Data::getGachaponReward($gachaponId, $num);
            $rewardRow = Static_Data::getRewardDetailInfo($gachaponRewardRow['reward_detail_id']);
            $gachaponRow = Static_Data::getGachapon($gachaponId);
            $awards[] = ['gachapon_id'=>$gachaponId, 'num'=>$num, 'sort'=>$gachaponRow['sort'],'view_reward'=>tt_get_view_rewards($rewardRow['awards'])];
            foreach ($rewardRow['awards'] as $award){
                $awardsArr[] = $award;
            }
        }

        if(!empty($awards)){//数量排序
            $this->sortByNum($awards);
            $baseReward = $awards[0]['view_reward'];
        }
        return ['po'=>$tile?$po:$playerGachaponIds, 'awards'=>$awards, 'awards_arr'=>$awardsArr, 'base_reward'=>$baseReward];
    }


    /**
     * [gachaponDraw 抽扭蛋]
     * @param $activityId
     * @param $drawNum
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   15:01
     */
    public function gachaponDraw($activityId, $drawNum){
        $this->addLock();
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_GACHAPON);
        $arg = json_decode($activityRow['arg'], true);
        if(empty($arg) || empty($arg['item_id']) || empty($arg['score_rate']) || empty($arg['cost_num']) || empty($arg['rate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //获取玩家参与的扭蛋
        $playerGachaponInfo = $this->redis->getPlayerActivityGachapon($this->uid, $activityId, ['gachapon_id_1','gachapon_id_2','gachapon_id_3','gachapon_id_4','gachapon_id_5']);
        $playerFilterGachaponInfo = array_filter($playerGachaponInfo);
        $playerGacheponIds = array_count_values($playerFilterGachaponInfo);
        //计算权重
        $gachaponList = Static_Data::getGachaponList($activityId);
        $weights = array_column($gachaponList, 'weight', 'id');
        foreach ($playerGacheponIds as $gachaponId => $num){
            $diffGachaponRow = Static_Data::getGachaponWeight($gachaponId, $num);
            if(empty($diffGachaponRow)){
                continue;
            }
            $weights[$diffGachaponRow['gachapon_id']] += $diffGachaponRow['add_weight'];
        }

        $gachaponIds = [];//抽取的扭蛋ID集合
        for($d=1; $d<=$drawNum; $d++){
            $idx = tt_random_by_weight(array_values($weights));
            $gachaponId = $gachaponList[$idx]['id'];
            if(isset($playerGacheponIds[$gachaponId])){
                $playerGacheponIds[$gachaponId]++;
            }else{
                $playerGacheponIds[$gachaponId] = 1;
            }
            $diffGachaponRow = Static_Data::getGachaponWeight($gachaponId, $playerGacheponIds[$gachaponId]);
            if(!empty($diffGachaponRow)){
                $weights[$diffGachaponRow['gachapon_id']] += $diffGachaponRow['add_weight'];
            }
            $gachaponIds[] = $gachaponId;
        }
        //已抽次数
        $useNum = count(array_filter($playerGachaponInfo));
        $leaveDrawNum = 5 - $useNum;
        if(count($gachaponIds) > $leaveDrawNum){//位置个数不满足
            E(Constant_Status::ACTIVITY_GACHAPON_NOT_DRAW);
        }
        $playerGachaponData = [];
        $m = 0;
        for($i=$useNum+1; $i<=5; $i++){
            if(empty($gachaponIds[$m])){
                break;
            }
            $gachaponId = (int)$playerGachaponInfo["gachapon_id_$i"];
            if(empty($gachaponId)){//此位置未抽
                $playerGachaponData["gachapon_id_$i"] = $gachaponIds[$m];
                $m++;
            }
        }
        if(empty($playerGachaponData)){
            E(Constant_Status::PARAM_ERROR);
        }
        $this->redis->setPlayerActivityGachapon($this->uid, $activityId, $playerGachaponData, $this->playerExpireTime);
        $exchange = [];
        $playerResourceInfo = Redis('Resource')->getById($this->uid, ['activity_gachepon']);
        $playerGacheponNum = (int)$playerResourceInfo['activity_gachepon'];
        $playerCostNum = $arg['cost_num']*$drawNum;//需要扣除券的数量
        if($playerCostNum > $playerGacheponNum){//不够，抵扣钻石
            $lackNum = abs($playerGacheponNum-$playerCostNum);//缺少的券量
            $useNum = $lackNum * $arg['rate'];//钻石抵扣量
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
            $playerCostNum = $playerGacheponNum;//扣券的量
        }
        if($playerCostNum > 0) {
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_ACTIVITY_GACHEPON, 0, $playerCostNum]], $exchange);
        }
        //加积分
        tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $arg['item_id'], $arg['cost_num']*$drawNum*$arg['score_rate']]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        M('User_Flag')->triggerFlag($this->uid, 'activityGachapon');
        return $exchangeResult;
    }

    /**
     * [receiveGachapon 领取我的奖励]
     * @param $activityId
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:44
     */
    public function receiveGachapon($activityId){
        $this->addLock();
        $myReward = $this->myGachapon($activityId, false);
        if(empty($myReward['awards_arr']) || empty($myReward['po'])){
            E(Constant_Status::ACTIVITY_GACHAPON_REWARD_NOT);
        }
        //重置抽取的扭蛋
        $field = [];
        for($i=1; $i<=5; $i++){
            $field["gachapon_id_$i"] = 0;
        }
        $this->redis->setPlayerActivityGachapon($this->uid, $activityId, $field, $this->playerExpireTime);
        //活动计数
        /*foreach ($myReward['po'] as $gachaponId => $num){
            if($num == self::ACTIVITY_GACHAPON_NUM){
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_GACHAPON_NUM => 1,
                ], $this->uid, tt_time(),
                    [Constant_Param::ACTIVITY_GACHAPON_NUM => $gachaponId]
                );
            }
        }*/
        //领取奖励
        $exchange = [];
        tt_reward_to_exchange($myReward['awards_arr'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        return $exchangeResult;
    }

    /**
     * [gachaponReward 扭蛋机奖励预览]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/23   17:27
     */
    public function gachaponReward($activityId){
        M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_GACHAPON);
        $list = Static_Data::getGachaponList($activityId);
        $result = [];
        foreach ($list as $row){
            $gachaponRewardList = Static_Data::getGachaponRewardList($row['id']);
            foreach ($gachaponRewardList as $gachaponRow){
                $gachaponRow['reward'] = [];
                if(!empty($gachaponRow['reward_detail_id'])){
                    $rewardRow = Static_Data::getRewardDetailInfo($gachaponRow['reward_detail_id']);
                    $gachaponRow['reward'] = tt_get_view_rewards($rewardRow['awards']);
                }
                $result[] = $gachaponRow;
            }
        }
        $result = tt_array_sort($result, 'sort', 'SORT_ASC');
        return $result;
    }

    /**
     * [getFlag 红点]
     * @param $activityRow
     * @return int
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/7   14:56
     */
    private function getFlag($activityRow){
        return 0;
        $activityId = $activityRow['id'];
        $detailList = Static_Data::getActivityDetailList($activityId);
        $list = [];
        foreach ($detailList as $value) {
            $activityDetailRow = Static_Data::getActivityDetailInfo($value['id']);
            $list[] = M('User_Activity')->formatActivityDetailData($activityDetailRow, $activityRow);
        }
        $flag = 0;
        foreach ($list as $row){
            if($row['player_info']['reward_state'] == 1){
                $flag = 1;break;
            }
        }
        return $flag;
    }

    /**
     * [sortByNum 根据数量倒序，sort正序]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2024/3/8   11:24
     */
    private function sortByNum(&$data){
        usort($data, function($a, $b) {
            // 先按照 num 进行倒序排序
            if ($a['num'] != $b['num']) {
                return $b['num'] - $a['num'];
            }
            // 如果 num 相同，则按照 sort 进行排序
            return $a['sort'] - $b['sort'];
        });
    }

    /*
     * 红点
     */
    public function queueUpdateFlag(){
        return M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_GACHAPON);
    }
}

