<?php

//翻牌子活动
class Model_User_ActivityFlop extends Model_User_Activity {
    private $redis;

    private $triggerRand            = array(200,50,10);//翻牌到了指定次数必出

    //玩家卡牌初始信息
    private $playerFlopInitInfo  = array( 'pay_time' => 0, 'flop_reward_id' => 0, 'has_select' => '', 'card_type_order' => '');

    const SELECT_MAX_CARD_NUM       = 3;    //最多可选择卡牌数量
    const CARD_POS_TOTAL            = 16;   //卡牌最多位置数量

    private $cardTypeNum            = array(1 => 5, 2 => 4, 3 => 4, 4 => 3);//16张卡牌中各类型的总数量


    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityFlop');
    }


    /**
     * 获取玩家当前翻牌信息
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function index($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);

        //获取配置信息
        $config = json_decode($activityInfo['arg'], true);
        if(empty($config['cost_type']) || empty($config['cost_num']) ){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerFlopInfo = $this->redis->getPlayerFlopInfo($this->uid, $activityId, $activityBatchNo);
        //玩家已选位置
        $hasSelected = array();
        //允许选的位置
        $allowSelectPosArr = array();
        if (!empty($playerFlopInfo['has_select'])){
            $formatHasSelectRes   = $this->_formatHasSelect($playerFlopInfo['has_select']);
            $hasSelected          = !empty($formatHasSelectRes['has_select']) ? $formatHasSelectRes['has_select'] : array();
            $allowSelectPosArr    = !empty($formatHasSelectRes['allow_select_pos']) ? $formatHasSelectRes['allow_select_pos'] : array();
        }
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'info'             => $showActivity,
            'has_select'       => $hasSelected,
            'cost_type'        => $config['cost_type'],//每次消耗的幸运币,
            'cost_item_id'     => $config['cost_item_id'],//每次消耗的幸运币,
            'cost_num'         => $config['cost_num'],//每次消耗的幸运币,
            'join_num'         => !empty($playerFlopInfo['join_num']) ? (int)$playerFlopInfo['join_num'] : 0,//玩家参与次数
            'max_join_num'     =>!empty($config['max_join_num']) ? (int)$config['max_join_num'] : 0,//参与上限
            'allow_select_pos' => $allowSelectPosArr,
            'diamond_exchange' => $config["diamond_exchange"],//钻石兑换幸运币比例
            'pay_time'         => !empty($playerFlopInfo['pay_time']) ? (int)$playerFlopInfo['pay_time'] : 0,//玩家开启时间
        );
        return $result;
    }

    /**
     * 检测是否允许翻牌
     * @param $playerFlopInfo
     * @return bool
     * @throws Exception
     */
    public function checkAllowOpen($playerFlopInfo){
        //获取玩家翻牌信息
        //验证如果有已开启翻牌但未选完3张牌，则不允许再次翻牌
        if (!empty($playerFlopInfo['pay_time'])){
            if (empty($playerFlopInfo['has_select'])){
                E(Constant_Status::FLOP_SELECT_CARD_UNFINISHED);
            }
            $hasSelectRes = $this->_formatHasSelect($playerFlopInfo['has_select']);
            if (empty($hasSelectRes['has_select']) || count($hasSelectRes['has_select']) < self::SELECT_MAX_CARD_NUM){
                E(Constant_Status::FLOP_SELECT_CARD_UNFINISHED);
            }
        }
        return true;
    }

    /**
     * 随机获取翻牌奖励具体ID
     * @param $joinNum
     * @return array|int|mixed
     * @throws Exception
     */
    public function getRandFlopReward($activityId, $joinNum){
        //到了指定次数。则获取稀有权重
        $wegihtNum = 0;//权重的数字
        foreach ($this->triggerRand as $v){
            if (($joinNum % $v) == 0){
                $wegihtNum = $v;
                break;
            }
        }
        //获取奖项列表id
        $flopRewardIds = Static_Data::getFlopRewardList($activityId);
        //奖项列表为空。返回错误码
        if (empty($flopRewardIds)){
            E(Constant_Status::ACTIVITY_NOT_REWARD);
        }
        //处理权重信息
        $weightList = array();
        //权重字段名称
        $weightFiled = ($wegihtNum > 0) ? 'weight_'.$wegihtNum : 'weight';
        foreach ($flopRewardIds as $flopRewardId){
            //获取奖项具体信息
            $flopRewardInfo = Static_Data::getFlopRewardInfo($flopRewardId);
            if(empty($flopRewardInfo['state']) || empty($flopRewardInfo['activity_id']) || $flopRewardInfo['activity_id'] != $activityId){
                E(Constant_Status::ACTIVITY_NOT_REWARD);
            }
            if (!empty($flopRewardInfo)){
                if(isset($flopRewardInfo[$weightFiled]) && $flopRewardInfo[$weightFiled]) {
                    $weightList[$flopRewardInfo['id']] = $flopRewardInfo[$weightFiled];
                }
            }
        }
        //权重信息验证
        if(empty($weightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //根据权重随机获取奖项ID
        $id = tt_random_by_weight($weightList);
        if($id <= 0) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //获取奖项信息
        $randFlopRewardInfo = Static_Data::getFlopRewardInfo($id);
        if (empty($randFlopRewardInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }
        return $randFlopRewardInfo;
    }

    /**
     * 开启翻牌
     * @param $activityId
     * @return bool|int
     * @throws Exception
     */
    public function open($activityId){
        $this->addLock();
        $nowTime = tt_time();
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        $playerFlopInfo = $this->redis->getPlayerFlopInfo($this->uid, $activityId, $activityBatchNo);
        //检测是否允许翻牌
        $this->checkAllowOpen($playerFlopInfo);
        //获取配置信息
        $config = json_decode($activityInfo['arg'], true);
        if(empty($config['cost_type']) || empty($config['cost_num']) || empty($config['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //是否达到翻牌次数上限
        if (!empty($playerFlopInfo['join_num']) && !empty($config['max_join_num']) && $playerFlopInfo['join_num'] >= $config['max_join_num']){
            E(Constant_Status::FLOP_JOIN_MAX_NUM);
        }
        //扣钱
        $exchange = array();
        tt_cost_to_exchange(array(array($config['cost_type'], $config['cost_item_id'], $config['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $newJoinNum = !empty($playerFlopInfo['join_num']) ? $playerFlopInfo['join_num'] + 1 : 1;
        //获取奖励信息
        $flopRewardInfo = $this->getRandFlopReward($activityId, $newJoinNum);
        //该奖项所有的卡牌类型
        $allCardTypeArr = array($flopRewardInfo['card_type_1'], $flopRewardInfo['card_type_2'], $flopRewardInfo['card_type_3']);
        //随机排序
        shuffle($allCardTypeArr);
        //array('period' => 0, 'is_pay' => 0, 'flop_reward_id' => 0, 'has_select' => '', 'card_type_order' => '');
        $updateFlop = array(
            'join_num'        => $newJoinNum,
            'pay_time'         => $nowTime,
            'flop_reward_id'  => $flopRewardInfo['id'],
            'has_select'      => '',
            'card_type_order' => implode('|', $allCardTypeArr),
        );
        //设置玩家翻牌子初始化信息
        $this->redis->setPlayerFlopInfo($this->uid, $activityId, $activityBatchNo, $updateFlop, $this->playerExpireTime);
        //排行榜参与次数++
        $timeScore = tt_rank_decimal($nowTime);
        $playerNewScore =  $newJoinNum + $timeScore;
        $activityExpireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $this->redis->addPlayerActivityFlopScore($this->serverId, $activityId, $activityBatchNo, $this->uid, $playerNewScore, $activityExpireTime);
        //翻牌子活动次数++
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FLOP_TIMES => 1,
        ], $this->uid, $nowTime);
        $result = array(
            'join_num'     => $newJoinNum,
            'exchange'     => $exchangeResult,
            'max_join_num' => !empty($config['max_join_num']) ? (int)$config['max_join_num'] : 0,
        );
        return $result;
    }


    /**
     * 翻牌
     * @param $activityId
     * @param $posNo
     * @return array|bool|int
     * @throws Exception
     */
    public function flop($activityId, $posNo){
        $this->addLock();
        if (!tt_is_int($posNo) || $posNo < 1 || $posNo > self::CARD_POS_TOTAL){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取当前期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        //获取配置信息
        $config = json_decode($activityInfo['arg'], true);
        if(empty($config['cost_type']) || empty($config['cost_num']) || empty($config['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //获取玩家翻牌信息
        $playerFlopInfo = $this->redis->getPlayerFlopInfo($this->uid, $activityId, $activityBatchNo);
        //如果期次ID不存在。未支付、玩家的期次ID和当前翻牌活动的期次ID不一样
        if (empty($playerFlopInfo['flop_reward_id'])  || empty($playerFlopInfo['pay_time'])){
            E(Constant_Status::FLOP_MUST_REOPEN);
        }
        //本次翻牌中的第几次翻
        $flopCardNum = 1;
        //获取已选择的卡牌信息
        if (!empty($playerFlopInfo['has_select'])){
            //格式化已选择的卡牌信息
            $formatHasSelectRes = $this->_formatHasSelect($playerFlopInfo['has_select']);
            $allowSelectPosArr = !empty($formatHasSelectRes['allow_select_pos']) ? $formatHasSelectRes['allow_select_pos'] : array();
            //已选择卡牌是否超过3张
            if (!empty($formatHasSelectRes['has_select_pos']) && count($formatHasSelectRes['has_select_pos']) >= self::SELECT_MAX_CARD_NUM){
                E(Constant_Status::FLOP_SELECT_CARD_LIMIT);
            }

            //位置是否已经选择过了
            if (!empty($formatHasSelectRes['has_select_pos'][$posNo])){
                E(Constant_Status::FLOP_SELECT_CARD_POS_EXIST);
            }

            //该位置是否允许被选择(相邻的位置才允许选择)
            if (!empty($allowSelectPosArr) && !in_array($posNo, $allowSelectPosArr)){
                E(Constant_Status::FLOP_SELECT_CARD_ERROR);
            }
            $flopCardNum = count($formatHasSelectRes['has_select_pos'])+1;
        }

        //获取奖项信息
        $flopRewardInfo = Static_Data::getFlopRewardInfo($playerFlopInfo['flop_reward_id']);
        if (empty($flopRewardInfo['state']) || empty($flopRewardInfo['activity_id']) || $flopRewardInfo['activity_id'] != $activityId){
            E(Constant_Status::ACTIVITY_NOT_REWARD);
        }
        //卡牌类型
        $cardTypeOrder = explode('|', $playerFlopInfo['card_type_order']);
        $randCardType = $cardTypeOrder[$flopCardNum-1];
        //最终选择的卡牌数据
        $newHasSelect = $posNo.':'.$randCardType;
        if (!empty($playerFlopInfo['has_select'])){
            $newHasSelect = $playerFlopInfo['has_select'].'|'.$newHasSelect;
        }
        //如果本次是第三张卡牌。则返回奖励
        $exchangeResult = array();
        if (count(explode('|', $newHasSelect)) >= self::SELECT_MAX_CARD_NUM){
            $exchange = array();
            //领取对应的奖励
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($flopRewardInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $openRewardInfo = Static_Data::getRewardDetailInfo($config['reward_detail_id']);
            tt_reward_to_exchange($openRewardInfo['awards'], $exchange);
            //增加资源
            $exchangeResult = M('User_Player')->exchange($exchange);
            //重置玩家翻牌子初始信息
            $this->redis->setPlayerFlopInfo($this->uid, $activityId, $activityBatchNo, $this->playerFlopInitInfo, $this->playerExpireTime);
        }else{
            //保存已选位置
            $this->redis->setPlayerFlopInfo($this->uid, $activityId, $activityBatchNo, array('has_select' => $newHasSelect), $this->playerExpireTime);
        }
        //已选择的卡牌信息
        $formatHasSelectRes = $this->_formatHasSelect($newHasSelect);
        //如果是最后一次选择翻牌。则显示剩余所有位置的卡牌类型
        $allPosList = array();
        if (count($formatHasSelectRes['has_select_pos']) >= self::SELECT_MAX_CARD_NUM){
            $allPosList = $this->showAllCardPos($formatHasSelectRes['has_select_pos']);
        }
        $result = array(
            'all_pos_list' => $allPosList,
            'exchange'     => $exchangeResult,
            'select_info'  => $formatHasSelectRes,
        );
        return $result;
    }

    /**
     * @desc 获取所有位置的卡牌类型及选中状态
     * @param $hasSelectPosArr
     * @return array
     */
    public function showAllCardPos($hasSelectPosArr){
        //获取所有卡牌的类型数量
        $cardTypeNumArr = $this->cardTypeNum;
        //剩余未选的卡牌数量
        foreach ($hasSelectPosArr as $key => $value){
            $cardTypeNumArr[$value]--;
        }
        //剩余未选的所有卡牌类型
        $surplusCardTypeArr = array();
        foreach ($cardTypeNumArr as $cardType => $cardTypeNum){
            for($i = 1; $i <= $cardTypeNum; $i++){
                $surplusCardTypeArr[] = $cardType;
            }
        }
        //随机排序
        shuffle($surplusCardTypeArr);

        //获取所有卡牌位置对应的类型及选中状态
        $res = array();
        for ($pos = 1; $pos <= self::CARD_POS_TOTAL; $pos++){
            if (empty($hasSelectPosArr[$pos])){
                $res[$pos] = array('card_type' => array_shift($surplusCardTypeArr), 'is_select' => 0);
            }else{
                $res[$pos] = array('card_type' => intval($hasSelectPosArr[$pos]), 'is_select' => 1);;
            }
        }
        return $res;
    }

    /**
     *
     * 格式化玩家已选择的卡牌
     * @param $hasSelect
     * @return array
     * @throws Exception
     */
    private function _formatHasSelect($hasSelect){
        $result = array();
        $allowSelectPosArr = array();//允许选择的位置
        $hasSelectPosArr = array();//已选择的位置
        if (!empty($hasSelect)){
            $cardTypePosArr = explode('|', $hasSelect);
            if (!empty($cardTypePosArr)){
                foreach ($cardTypePosArr as $info){
                    $infoArr = explode(':', $info);
                    if (!empty($infoArr[0])){
                        $hasSelectPosArr[] = $infoArr[0];
                        //获取指定位置的相邻位置
                        $flopPosInfo = Static_Data::getFlopPosInfoByPos($infoArr[0]);
                        //合并数组
                        if (!empty($flopPosInfo['adjacent_pos']) && count($cardTypePosArr) < self::SELECT_MAX_CARD_NUM){
                            $allowSelectPosArr = array_merge($allowSelectPosArr, $flopPosInfo['adjacent_pos']);
                        }
                        //已选择的卡牌位置和类型数据格式化
                        $result['has_select'][] = array('pos_no' => $infoArr[0], 'card_type' => $infoArr[1]);
                        $result['has_select_pos'][$infoArr[0]] = $infoArr[1];
                    }
                }
            }
        }
        //相邻位置去重
        if (!empty($allowSelectPosArr)){
            $allowSelectPosArr = array_unique($allowSelectPosArr);
            //已选择的不显示可选择的位置中
            if (!empty($hasSelectPosArr)){
                $allowSelectPosArr = array_diff($allowSelectPosArr, $hasSelectPosArr);
                if (!empty($allowSelectPosArr)){
                    $allowSelectPosArr = array_values($allowSelectPosArr);
                }
            }
        }
        $result['allow_select_pos'] = $allowSelectPosArr;
        return $result;
    }

    /**
     * 一键翻牌
     * @param $activityId
     * @param int $isTen
     * @return array|bool|int|mixed
     * @throws Exception
     */
    public function autoFlop($activityId, $isTen = 0){
        $this->addLock();
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $num = $isTen ? 10 : 1;
        //获取当前期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        //获取玩家翻牌信息
        $playerFlopInfo = $this->redis->getPlayerFlopInfo($this->uid, $activityId, $activityBatchNo);
        //是否达到翻牌次数上限
        if (!empty($playerFlopInfo['join_num']) && !empty($config['max_join_num']) && $playerFlopInfo['join_num'] + $num > $config['max_join_num']){
            E(Constant_Status::FLOP_JOIN_MAX_NUM);
        }
        //检测是否允许翻牌
        $this->checkAllowOpen($playerFlopInfo);
        //获取配置信息
        $config = json_decode($activityInfo['arg'], true);
        if(empty($config['cost_type']) || empty($config['cost_num']) || empty($config['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $totalCost  = $config['cost_num'] * $num;
        //已参与次数
        $joinedNum  = !empty($playerFlopInfo['join_num']) ? $playerFlopInfo['join_num'] : 0;

        $list = $exchange = array();
        for ($flopIndex = 1; $flopIndex <= $num; $flopIndex ++) {
            //本次参与次数
            $newJoinNum = $joinedNum + $flopIndex;
            //获取奖励信息
            $flopRewardInfo = $this->getRandFlopReward($activityId, $newJoinNum);
            //该奖项所有的卡牌类型
            $allCardTypeArr = array($flopRewardInfo['card_type_1'], $flopRewardInfo['card_type_2'], $flopRewardInfo['card_type_3']);
            //随机排序
            shuffle($allCardTypeArr);
            //---随机3张卡牌位置
            $hasSelect = '';    //已选择卡牌,位置:卡牌类型|位置:卡牌类型
            //随机选择位置三次
            for ($i = 1; $i <= 3; $i++){
                //本次翻牌的卡牌类型
                $randCardType = $allCardTypeArr[$i-1];
                //第一次选择卡牌
                if (empty($hasSelect)){
                    //1到16随机一个位置
                    $hasSelect = mt_rand(1, self::CARD_POS_TOTAL).':'.$randCardType;
                }else{
                    //获取可选择的卡牌位置
                    $formatHasSelectRes = $this->_formatHasSelect($hasSelect);
                    if (empty($formatHasSelectRes['allow_select_pos'])){
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    //从可选择的卡牌位置中随机出一个
                    $randKey = array_rand($formatHasSelectRes['allow_select_pos'], 1);
                    //位置
                    $posNo = $formatHasSelectRes['allow_select_pos'][$randKey];
                    //已选择的卡牌位置和类型
                    $hasSelect = $hasSelect.'|'.$posNo.':'.$randCardType;
                }
            }

            //--4.领取对应的奖励
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($flopRewardInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            //已选择的卡牌信息
            $formatHasSelectRes = $this->_formatHasSelect($hasSelect);
            $flopInfo = array(
                'index'        => $flopIndex,
                'select_info'  => $formatHasSelectRes,
                'reward_info'  => tt_get_view_rewards($rewardDetailInfo['awards']),
                //显示剩余所有位置的卡牌类型
                'all_pos_list' => $this->showAllCardPos($formatHasSelectRes['has_select_pos']),
            );
            $list[] = $flopInfo;
        }
        //扣钱
        tt_cost_to_exchange(array(array($config['cost_type'], $config['cost_item_id'], $totalCost)), $exchange);
        //每次翻牌子给奖励
        $openRewardInfo = Static_Data::getRewardDetailInfo($config['reward_detail_id']);
        tt_reward_to_exchange($openRewardInfo['awards'], $exchange, $num);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //排行榜参与次数++
        $timeScore = tt_rank_decimal($nowTime);
        $playerNewNum = $joinedNum + $num;
        $updatePlayerFlop = $this->playerFlopInitInfo;
        $updatePlayerFlop['join_num'] = $playerNewNum;
        //重置玩家翻牌子初始信息
        $this->redis->setPlayerFlopInfo($this->uid, $activityId, $activityBatchNo, $updatePlayerFlop, $this->playerExpireTime);
        $playerNewScore =  $playerNewNum + $timeScore;
        $activityExpireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $this->redis->addPlayerActivityFlopScore($this->serverId, $activityId, $activityBatchNo, $this->uid,  $playerNewScore, $activityExpireTime);
        //翻牌子活动次数++
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FLOP_TIMES => $num,
        ], $this->uid, $nowTime);
        $result = array(
            'list' => $list,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 参与次数一样，按时间排序
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function flopRankList($activityId, $pageCount, $lastIndexRank = 0){
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_FLOP){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_FLOP_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = array();
        $maxRank = $rankMinScore = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                $rankMinScore = $rankReward['limit_num'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //获取当前期次信息
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        $backupList = $rankList = $this->redis->getActivityFlopScoreList( $this->serverId, $activityId, $activityBatchNo, 0,$maxRank -1, true);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    if($playerStr == $this->uid){
                        $playerRank = $rank;
                    }
                    break;
                }
            }
            if($rank <= $lastIndexRank){
                continue;
            }
            if(count($list) < $pageCount){
                $list[] = [
                    'score' => $intScore,
                    'rank' => $rank,
                ];
                $lastRank = $rank;
            }else{
                $isLastPage = 0;
            }
        }
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerId = $rankPlayerList[$item['rank']];
                //玩家信息列表
                $playerFlop = $this->redis->getPlayerFlopInfo($playerId, $activityId, $activityBatchNo);
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['rank'] = $item['rank'];
                $itemPlayerInfo['is_self'] = 0;
                $itemPlayerScore = !empty($playerFlop['join_num'])?$playerFlop['join_num']:0;
                //玩家数据过期，取排行榜数据
                if(empty($itemPlayerScore)){
                    $itemPlayerScore = !empty($backupList[$playerId])?(int)$backupList[$playerId]:0;
                }
                $itemPlayerInfo['activity_score'] = (int)$itemPlayerScore;
                if($playerId == $this->uid){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        $myFlop = $this->redis->getPlayerFlopInfo($this->uid, $activityId, $activityBatchNo);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'min_score'=>$rankMinScore,
            'rank_list'=>$list,
            'rank_num'=>$maxRank,
            'activity_info'=>$showActivity,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'my'=>array(
                'activity_score'=>!empty($myFlop['join_num'])?$myFlop['join_num']:0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
        );
        return $result;
    }


    /**
     * 排名奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function flopRankReward($activityId){
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_FLOP){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_FLOP_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 购买翻牌券
     * @param $activityId
     * @param $buyNum
     * @return bool|int|mixed
     * @throws Exception
     */
    public function buyFlopTicket($activityId, $buyNum) {
        $this->addLock();
        if (empty($buyNum) || !tt_is_int($buyNum) || $buyNum <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        //获取配置信息
        $config = json_decode($activityInfo['arg'], true);
        if(empty($config['diamond_exchange']) ){
            E(Constant_Status::CONFIG_ERROR);
        }
        $costDiamond = $buyNum * $config['diamond_exchange'];
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $costDiamond)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_FLOP_TICKET, 0, $buyNum)), $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 获取翻牌奖励列表
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function flopRewardList($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_FLOP);
        $rewardList = array();
        //获取静态库累计积分奖励列表
        $flopRewardList = Static_Data::getFlopRewardList($activityId);
        if (!empty($flopRewardList)){
            foreach ($flopRewardList as $flopRewardId){
                $flopRewardInfo = Static_Data::getFlopRewardInfo($flopRewardId);
                $info = array('card_type_1' => $flopRewardInfo['card_type_1'], 'card_type_2' => $flopRewardInfo['card_type_2'], 'card_type_3' => $flopRewardInfo['card_type_3']);
                //奖励信息
                if (!empty($flopRewardInfo['reward_detail_id'])){
                    //获取奖励信息
                    $rewardDetail = Static_Data::getRewardDetailInfo($flopRewardInfo['reward_detail_id']);
                    $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                }
                $rewardList[] = $info;
            }
        }
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'reward_list'   => $rewardList,
            'activity_info' => $showActivity,
        );
        return $result;
    }

    /**
     * 结算翻牌子活动并发奖
     */
    public function cronFinishActivityFlop(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $flopActivityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_FLOP);
            if(empty($flopActivityList)){
                continue;
            }
            foreach ($flopActivityList as $activityRow){
                $activityInfo =  Static_Data::getServerActivityInfo($serverId, $activityRow['id']);
                if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_FLOP){
                    continue;
                }
                //活动未结束
                if($nowTime < $activityInfo['end_time']){
                    continue;
                }
                //结束超3天不再结算
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $this->redis->triggerFinishActivityFlop($activityInfo['id'], $serverId);
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 结算翻牌子活动
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityFlop($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_FLOP){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_FLOP_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }
        //获取当前期次信息
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        $rankList = $this->redis->getActivityFlopScoreList($serverId, $activityId, $activityBatchNo , 0, $maxRank -1, true);
        if(empty($rankList)){
            return false;
        }

        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    break;
                }
            }
        }
        if(empty($playerRankList) || empty($rankPlayerList)){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_FLOP_LOCK', $activityId, $serverId));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }
        foreach ($rankPlayerList as $finalRank=>$rankUid){
            Redis()->clear();
            //玩家信息列表
            $playerActivity = $this->redis->getPlayerFlopInfo($rankUid, $activityId, $activityBatchNo);
            if(!empty($playerActivity['finish_time']) || !empty($playerActivity['finish_rank'])){
                continue;
            }
            $playerScore = !empty($playerActivity['join_num'])?$playerActivity['join_num']:0;
            if(empty($playerScore) || empty($scoreLimits[$finalRank]) || $playerScore < $scoreLimits[$finalRank]){
                continue;
            }
            if(empty($playerRankList[$rankUid]) || $playerRankList[$rankUid] != $finalRank){
                continue;
            }
            if(!empty($rankRewardList[$finalRank]['message_id'])){
                $this->setPlayerId($rankUid);
                $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                M('User_Message')->createPlayerMessage($message, array($finalRank));
                //结算时间
                $this->redis->setPlayerFlopInfo($rankUid, $activityId, $activityBatchNo, array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }
        return true;
    }

}
