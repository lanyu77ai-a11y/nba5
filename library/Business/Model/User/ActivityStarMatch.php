<?php
/*
 * 球星对对碰
 */
class Model_User_ActivityStarMatch extends Model_User_Activity {
    //类型(1两碰 2 三碰 3四碰 4清台 5许愿球星 6一号位许愿球星)
    //9个坑位
    const POS = 9;

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityStarMatch');
    }


    /**
     * 首页
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function index($activityId){
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        foreach ($playerStarMatchInfo as &$value){
            $value = (int)$value;
        }
        unset($value);
        $activityRow = $this->getActivityInfo($activityId);
        $config = json_decode($activityRow['arg'], true);
        if(!empty($config['show_reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($config['show_reward_detail_id']);
            $config['show_reward_info'] = $rewardRow;
        }
        $activityRow['arg'] = $config;
        //获取当前转盘坑位
        $fields = [];
        for ($i = 1; $i <= 9; $i++) {
            $fields[] = 'pos_' . $i;
        }
        $fields[] = 'num';
        $fields[] = 'pond_id';
        $fields[] = 'finish_time';
        $fields[] = 'start_time';

        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, $playerStarMatchInfo['round'], $fields);
        $isFinish = 0;
        if(!empty($playerRoundInfo['finish_time'])){//当前已结算，数据给空
            $isFinish = 1;
        }
        foreach ($playerRoundInfo as $field => $value){
            if($isFinish && $field != 'finish_time'){
                $value = 0;
            }
            $playerRoundInfo[$field] = (int)$value;
        }
        unset($value);
        //卡池
        $tmpPondList = [];
        $pondList = Static_Data::getStarMatchPondList($activityId);
        foreach ($pondList as $id => $weight){
            $pondRow = Static_Data::getStarMatchPondRow($id);
            $tmpPondList[] = $pondRow;
        }

        //玩家活动总积分
        $activitySubRow = [];
        $activitySubList = Static_Data::getActivitySubList($activityId);
        foreach ($activitySubList as $subRow){
            if($subRow['type'] == Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
                $activitySubRow = $this->getActivityInfo($subRow['id']);
                break;
            }
        }
        $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $activitySubRow['id'], $activitySubRow['batch_no']);

        $rounds = [];
        //对局记录
        for($i=1; $i<=$playerStarMatchInfo['round'];$i++){
            $rounds[] = $i;
        }
        $tmpPlayerRoundList = [];
        $playerRoundList = $this->redis->pipePlayerStarMatchDataInfo($this->uid, $activityId, $rounds, ['type_1','type_2','type_3','type_4','type_5','type_6','score', 'add_num', 'finish_time']);
        foreach ($playerRoundList as $k => $v){
            if(!empty($v['finish_time'])){
                foreach ($v as $kk => $vv){
                    if(strpos($kk, 'type_') === false) {
                        $tmpPlayerRoundList[$k][$kk] = (int)$vv;
                    }else{
                        $tmpPlayerRoundList[$k][$kk] = empty($vv) ? [] : json_decode($vv, true);
                    }
                }
            }
        }

        $typeRewardRow = Static_Data::getStarMatchTypeRewardRow($activityId, 3);
        //子活动
        $activitySubList = M('User_Activity')->getSubList($activityRow['id']);

        //礼包红点
        $giftActivityRow = $this->getActivityInfo($config['gift_activity_id']);
        $giftFlag = M('User_Activity')->getGiftTimeLimitType($config['gift_type'], $giftActivityRow, $giftActivityRow['batch_no']);

        //碰给积分
        $tmpTypeRewardList = [];
        $typeRewardList = Static_Data::getStarMatchTypeRewardList($activityId);
        foreach ($typeRewardList as $type => $ab){
            $typeRow = Static_Data::getStarMatchTypeRewardRow($activityId, $type);
            $tmpTypeRewardList[] = [
                'name'=>$typeRow['name'],
                'type'=>$typeRow['type'],
                'score'=>$typeRow['score'],
                'num'=>$typeRow['num'],
            ];
        }
        $giftList = [];
        $tmpActivityRow = $activityRow;
        $tmpActivityRow['arg'] = json_encode($tmpActivityRow['arg']);
        M('User_Activity')->getGiftTimeLimitArg($tmpActivityRow, $giftList);

        //是否首次进入
        $isFirst = 0;
        if(empty($playerStarMatchInfo['create_time'])){
            $isFirst = 1;
            $this->redis->savePlayerStarMatchInfo($this->uid, $activityId, ['create_time'=>tt_time()], $this->playerExpireTime);
        }
        return [
            'activity_info'=>$activityRow,
            'gift' => $giftList,
            'player_round_info'=>$playerRoundInfo,
            'player_star_info'=>[
                'round_2'=>$playerStarMatchInfo['round_2'],
                'round_3'=>$playerStarMatchInfo['round_3'],
                'round_4'=>$playerStarMatchInfo['round_4'],
                'round'=>$playerStarMatchInfo['round'],
                'bingo' => $typeRewardRow['bingo'],//保底次数
            ],
            'pond_list'=>$tmpPondList,//卡池列表
            'score'=>$playerActivity['score']??0,//总积分
            'player_round_list' => array_values($tmpPlayerRoundList),//日志加包=>积分量
            'activity_sub_list' => $activitySubList,
            'gift_flag' => $giftFlag,
            'type_reward_list' => $tmpTypeRewardList,//简化图鉴信息
            'is_first'=> $isFirst,
        ];
    }

    /*
     * 玩法
     */
    public function playerMethod($activityId)
    {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_STAR_MATCH, 'reward_end_time');

        $typeRewardList = Static_Data::getStarMatchTypeRewardList($activityId);
        $list = [];
        foreach ($typeRewardList as $type => $weight){
            $typeRewardRow = Static_Data::getStarMatchTypeRewardRow($activityId, $type);
            $typeRewardRow['base_reward_info'] = [];
            if(!empty($typeRewardRow['base_reward_detail_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($typeRewardRow['base_reward_detail_id']);
                $typeRewardRow['base_reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            }
            $typeRewardRow['finish_reward_info'] = [];
            if(!empty($typeRewardRow['finish_reward_detail_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($typeRewardRow['finish_reward_detail_id']);
                $typeRewardRow['finish_reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            }
            $list[] = $typeRewardRow;
        }
        return $list;
    }


    /*
     * 许愿
     */
    public function makeWish($activityId, $pondId){
        $this->addLock();

        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, (int)$playerStarMatchInfo['round'], ['start_time','finish_time']);

        if(!empty($playerRoundInfo['start_time']) && empty($playerRoundInfo['finish_time'])){//已开始不能许愿
            E(Constant_Status::STAR_MATCH_STARTING);
        }

        $pondRow = Static_Data::getStarMatchPondRow($pondId);
        if($pondRow['activity_id'] != $activityId){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //保存许愿
        $now = tt_time();
        $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, (int)$playerStarMatchInfo['round']+1, [
            'pond_id' => $pondId,
            'wish_time' => $now,
        ], $this->playerExpireTime);
        $this->redis->savePlayerStarMatchInfo($this->uid, $activityId, ['pond_id'=>$pondId], $this->playerExpireTime);
        $this->redis->incrPlayerStarMatchInfo($this->uid, $activityId, 'round', 1, $this->playerExpireTime);
        return $pondRow;
    }

    /*
     * 抽包
     */
    public function draw($activityId)
    {
        $this->addLock();

        $now = tt_time();
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        if (empty($playerStarMatchInfo['pond_id'])) {//未许愿
            E(Constant_Status::STAR_MATCH_NO_WISH);
        }
        //轮次
        $playerRound = (int)$playerStarMatchInfo['round'];
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, ['finish_time','wish_time', 'start_time', 'pond_id','type_1','type_2','type_3','type_4','type_5','type_6']);
        foreach ($playerRoundInfo as $field => $v){
            if (strpos($field, 'type_') !== false) {
                $playerRoundInfo[$field] = empty($v) ? [] : json_decode($v, true);
            }
        }
        $activityInfo = $this->getActivityInfo($activityId);
        $exchange = [];
        $playerMatchData = [];//局内表现
        $costNum = 0;//抽包数量
        if (empty($playerRoundInfo['start_time'])) {//首次,创建矩阵
            $list = $this->createData($activityId);
            if (empty($activityInfo['arg']) || empty(json_decode($activityInfo['arg'], true)['cost_num'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $config = json_decode($activityInfo['arg'], true);
            tt_cost_to_exchange([[$config['cost_type'], $config['cost_item_id'], $config['cost_num']]], $exchange);

            $playerMatchData['pond_id'] = $playerStarMatchInfo['pond_id'];
            $playerMatchData['start_time'] = $now;
        } else {
            $list = $this->_draw($activityId);
            $costNum = -count($list);
        }
        $score = 0;
        $addNum = 0;
        foreach ($list as $pondRow) {
            if ($pondRow['id'] == $playerStarMatchInfo['pond_id']) {//存在许愿卡牌
                if ($pondRow['pos'] == 1) {//坑位1
                    if (!isset($playerMatchData['type_6'])) {
                        $playerMatchData['type_6'] = [];
                    }
                    $playerMatchData['type_6'] = array_merge($playerRoundInfo['type_6'], $playerMatchData['type_6'], [$playerStarMatchInfo['pond_id']]);
                    $typeRewardRow = Static_Data::getStarMatchTypeRewardRow($activityId, 6);
                    $score += (int)$typeRewardRow['score'];
                } else {
                    if (!isset($playerMatchData['type_5'])) {
                        $playerMatchData['type_5'] = [];
                    }
                    $playerMatchData['type_5'] = array_merge($playerRoundInfo['type_5'], $playerMatchData['type_5'], [$playerStarMatchInfo['pond_id']]);
                    $typeRewardRow = Static_Data::getStarMatchTypeRewardRow($activityId, 5);
                    $score += (int)$typeRewardRow['score'];
                }
                $addNum += $typeRewardRow['num'] ?? 0;
                $costNum += $typeRewardRow['num'] ?? 0;
            }
        }
        if (!empty($score)) {
            //埋点
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COMMON_PLACE_HOLDER => $score,
            ], $this->uid, tt_time());
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'score', $score, $this->playerExpireTime);
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'add_num', $addNum, $this->playerExpireTime);
        }
        //保存局内表现
        if (!empty($playerMatchData)) {
            foreach ($playerMatchData as $k => $v) {
                if (strpos($k, 'type_') !== false) {
                    $playerMatchData[$k] = json_encode(empty($v) ? [] : $v);
                }
            }

            $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $playerMatchData, $this->playerExpireTime);
        }
        //加/减 抽包次数
        if (!empty($costNum)) {
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'num', $costNum, $this->playerExpireTime);
        }
        $exchangeResult = [];
        if (!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        return ['exchange' => $exchangeResult, 'list' => $list];
    }

    /*
     * 抽包
     */
    private function _draw($activityId){
        //获取当前转盘坑位
        $field = [];
        for ($i = 1; $i <= 9; $i++) {
            $field[] = 'pos_' . $i;
        }
        $field[] = 'num';

        $activityRow = $this->getActivityInfo($activityId);
        if(empty($activityRow['arg']) || empty(json_decode($activityRow['arg']))){
            E(Constant_Status::CONFIG_ERROR);
        }

        //许愿信息
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        //轮次
        $playerRound = (int)$playerStarMatchInfo['round'];
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $field);
        $playerNum = (int)$playerRoundInfo['num'];

        $emptyPoss = [];//空格子
        foreach ($playerRoundInfo as $k => $v){
            if(strpos($k, 'pos_') !== false) {
                list(, $pos) = explode('pos_', $k);
                if(!empty($pos) && empty($v) && $playerNum>0){
                    $emptyPoss[$pos] = $pos;
                    $playerNum --;
                }
            }
        }
        if(empty($emptyPoss)){//没有空格无法抽包应该结算
            E(Constant_Status::STAR_MATCH_NOT_EMPTY_POS);
        }

        $list = [];
        $playerData = [];
        //抽卡填坑
        foreach ($emptyPoss as $pos){
            $pondWeights = Static_Data::getStarMatchPondList($activityId);
            $pondId = tt_random_by_weight($pondWeights);
            $playerData['pos_'.$pos] = $pondId;
            $pondRow = Static_Data::getStarMatchPondRow($pondId);
            $list[] = $pondRow+['pos'=>$pos];
        }

        //保存坑位信息
        $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $playerData, $this->playerExpireTime);
        return $list;
    }



    /**
     * [eliminate 碰碰销]
     * @param $activityId
     * @param $poss 数组[[2,3],[5,6,7],[1,8]]
     * @throws Exception
     * @Time: 2025/8/28   14:06
     */
    public function eliminate($activityId, $poss)
    {
        $this->addLock();

        $now = tt_time();
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        //轮次
        $playerRound = (int)$playerStarMatchInfo['round'];
        $field = [];
        for ($i = 1; $i <= 9; $i++) {
            $field[] = 'pos_' . $i;
        }
        $field[] = 'finish_time';
        $field[] = 'wish_time';
        for($m=1; $m<=6; $m++){
            $field[] = 'type_' . $m;
        }
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $field);

        if (!empty($playerRoundInfo['finish_time']) || empty($playerRoundInfo['wish_time'])) {//已结束或未许愿
            E(Constant_Status::STAR_MATCH_NO_WISH);
        }
        $activityDetailList = Static_Data::getActivityDetailList($activityId);
        if (empty($activityDetailList)) {
            Constant_Status::CONFIG_ERROR;
        }
        $activityDetailRow = current($activityDetailList);

        //不能存在重复点
        $newPoss = call_user_func_array('array_merge', $poss);
        if (count($newPoss) != count(array_unique($newPoss))) {
            E(Constant_Status::STAR_MATCH_DATA_ERROR);
        }

        //获取玩家当前转盘数据
        $playerValidData = [];
        foreach ($playerRoundInfo as $k => $v) {
            if(strpos($k, 'pos_') !== false){
                list(, $pos) = explode('pos_', $k);
                if (!empty($pos) && !empty($v)) {
                    $pondRow = Static_Data::getStarMatchPondRow($v);
                    $playerValidData[$pos] = $pondRow;
                }
            }
        }
        $playerFieldData = [];
        $countP = [];
        //验证传入的是否是同一个卡牌//[[2,3],[5,6,7],[1,8]]
        foreach ($poss as $idx=> $posP) {
            $validP = [];
            foreach ($posP as $p) {
                if (empty($playerValidData[$p])) {
                    E(Constant_Status::STAR_MATCH_DATA_ERROR);
                }
                $validP[] = $playerValidData[$p]['id'];
                $playerFieldData['pos_' . $p] = 0;
                unset($playerValidData[$p]);//清除
            }
            $bol = true;
            if(count($posP) == 2){
                if (count(array_unique($validP)) != 1) {//不是同一个值
                    E(Constant_Status::STAR_MATCH_DATA_ERROR);
                }
            }else{
                $bol = $this->getLineIsValid($posP);
            }

            if (!$bol) {
                E(Constant_Status::STAR_MATCH_DATA_ERROR);
            }
            //几碰对应人id
            if (!isset($countP[count($posP)])) {
                $countP[count($posP)] = [];
            }

            //位置对应人
            $posPeopleId = $playerRoundInfo['pos_'.current($posP)];
            $pondArr = [$posPeopleId];
            $countP[count($posP)] = array_merge($countP[count($posP)], $pondArr);
        }
        if (empty($countP)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->getActivityInfo($activityId);

        $exchange = [];
        $score = 0;
        $playerNum = 0;//加包数量
        $playerTmpData = [];//['类型'=>pengarr]这里只处理碰，许愿卡的积分在生成时给
        for($i=1; $i<=6; $i++){
            $playerTmpData['type_'.$i] = empty($playerRoundInfo['type_'.$i])?[]:json_decode($playerRoundInfo['type_'.$i], true);
        }

        foreach ($countP as $peng => $pengArr) {
            $pengNum = count($pengArr);
            $starTypeRow = Static_Data::getStarMatchTypeRewardRow($activityId, $peng - 1);
            $playerTmpData['type_'.($peng-1)] = array_merge($playerTmpData['type_'.($peng-1)], $pengArr);
            $playerNum += ($starTypeRow['num']??0) * $pengNum;
            if(!empty($starTypeRow['base_reward_detail_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($starTypeRow['base_reward_detail_id']);
                tt_reward_to_exchange($rewardRow['awards'], $exchange);
            }
            $score += (int)$starTypeRow['score']*$pengNum;
        }
        if(empty(count(array_filter($playerValidData)))){//触发清台
            $starTypeRow = Static_Data::getStarMatchTypeRewardRow($activityId, 4);
            $playerTmpData['type_4'] = array_merge($playerTmpData['type_4'], ['all']);
            $playerNum += $starTypeRow['num']??0;
            if(!empty($starTypeRow['base_reward_detail_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($starTypeRow['base_reward_detail_id']);
                tt_reward_to_exchange($rewardRow['awards'], $exchange);
            }
            $score += (int)$starTypeRow['score'];
        }
        if(!empty($score)){
            //埋点
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COMMON_PLACE_HOLDER => $score,
            ], $this->uid, tt_time());
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'score', $score, $this->playerExpireTime);
        }
        //坑位重置+保存局内表现
        if(!empty($playerTmpData)){
            foreach ($playerTmpData as $k => $v){
                $playerTmpData[$k] = json_encode(empty($v)?[]:$v);
            }
        }
        $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $playerFieldData+$playerTmpData, $this->playerExpireTime);
        if(!empty($playerNum)){
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'num', $playerNum, $this->playerExpireTime);
            $this->redis->incrPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, 'add_num', $playerNum, $this->playerExpireTime);
        }
        $exchangeResult = [];
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        return ['exchange'=>$exchangeResult, 'num'=>$playerNum, 'score'=>$score];
    }

    /*
     * 本局结算
     */
    public function finish($activityId){
        $this->addLock();

        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        //轮次
        $playerRound = (int)$playerStarMatchInfo['round'];
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, ['start_time','wish_time','finish_time','type_1','type_2','type_3','type_4','type_5','type_6']);
        if(!empty($playerRoundInfo['finish_time']) || empty($playerRoundInfo['start_time'])){//已结算或者未开始(已许愿未抽卡)
            E(Constant_Status::STAR_MATCH_NOT_FINISH_DATA);
        }

        $activityDetailList = Static_Data::getActivityDetailList($activityId);
        if (empty($activityDetailList)) {
            Constant_Status::CONFIG_ERROR;
        }
        $activityInfo = $this->getActivityInfo($activityId);
        $activityDetailRow = current($activityDetailList);
        $baseScore = $activityDetailRow['score'] ?? 1;

        $exchange = [];
        $allScore = 0;
        //结算
        foreach ($playerRoundInfo as $k => $v){
            if(strpos($k, 'type_') !== false) {
                $v = json_decode($v, true);
                $playerRoundInfo[$k] = $v;
                list(, $type) = explode('type_', $k);
                if (!empty($type) && !empty($v)) {
                    $num = count($v);
                    $starTypeRow = Static_Data::getStarMatchTypeRewardRow($activityId, $type);
                    if (!empty($starTypeRow['finish_reward_detail_id'])) {
                        $rewardRow = Static_Data::getRewardDetailInfo($starTypeRow['finish_reward_detail_id']);
                        tt_reward_to_exchange($rewardRow['awards'], $exchange, $num);
                    }
                    $allScore += $starTypeRow['score'] * $num * $baseScore;
                }
            }else{
                $playerRoundInfo[$k] = (int)$v;
            }
        }
        $playerMatchData = [];
        for($i=1; $i<=9; $i++){
            $playerMatchData['pos_'.$i] = 0;
        }
        //结算时间(对局过程中积分已给)
        $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, ['finish_time'=>time()], $this->playerExpireTime);

        $exchangeResult = [];
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        return ['all_score'=>$allScore, 'player_round_info'=>$playerRoundInfo, 'exchange'=>$exchangeResult];
    }

    /*
     * 创建矩阵数据
     * 1/先根据随机值大小，如果随机值<=许愿卡配置 则必出许愿卡，否则剔除许愿卡，其他卡随机出
     * 2/出许愿卡后，验证坑位1：如果随机值<=坑位1配置 则坑位1是许愿卡，其他位置随机出
     * 3/出许愿卡后，验证坑位2：同上坑位2...，然后坑位3...,4......
     */
    private function createData($activityId){
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        $playerRound = (int)$playerStarMatchInfo['round'];
        if(empty($playerStarMatchInfo['pond_id'])){//未许愿
            E(Constant_Status::STAR_MATCH_NO_WISH);
        }

        $activityRow = $this->getActivityInfo($activityId);
        if(empty($activityRow['arg']) || empty(json_decode($activityRow['arg']))){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $config = json_decode($activityRow['arg'], true);
        $probability = $config['probability']??0;
        if(empty($probability)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //球星列表
        $pondList = Static_Data::getStarMatchPondList($activityId);
        if(empty($pondList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //类型
        $types = Static_Data::getStarMatchTypeRewardList($activityId);
        if(empty($types) || count($types) != 6){
            E(Constant_Status::CONFIG_ERROR);
        }
        $posPond = [];
        //是否会出许愿球星的概率
        $rand = rand(0, 10000)/10000;
        if($rand <= $types[5]){//一定出现许愿球星
            for($i=1; $i<=self::POS; $i++){//从1-9坑位验证是否是许愿球星
                $lunPb = rand(0, 10000)/10000;
                $probability = $probability;
                if($i == 1){//坑位1有特殊概率
                    $probability = $types[6];
                }
                if($lunPb <= $probability) {//坑位$i是许愿球星
                    $posPond[$i] = $playerStarMatchInfo['pond_id'];
                }else{
                    $pondId = tt_random_by_weight($pondList);
                    $posPond[$i] = $pondId;
                }
            }
        }else{//没有许愿球星，则随机生成其他球星
            unset($pondList[$playerStarMatchInfo['pond_id']]);
            for($i=1 ;$i<=self::POS; $i++){
                $pondId = tt_random_by_weight($pondList);
                $posPond[$i] = $pondId;
            }
        }
        if(empty($posPond)){
            E(Constant_Status::STAR_MATCH_ERROR);
        }
        //动态干预
        $resetPeng = [];
        $posPond = $this->dynamicIntervention($activityId, $posPond, $resetPeng);
        $list = [];
        $data = [];
        foreach ($posPond as $pos => $pondId){
            $data['pos_'.$pos] = $pondId;
            $pondRow = Static_Data::getStarMatchPondRow($pondId);
            $list[] = $pondRow+['pos'=>$pos];
        }
        //填坑数据
        $this->redis->savePlayerStarMatchDataInfo($this->uid, $activityId, $playerRound, $data, $this->playerExpireTime);
        //抽包轮次
        foreach([2,3,4] as $peng){
            if(!isset($resetPeng[$peng])){
                $this->redis->incrPlayerStarMatchInfo($this->uid, $activityId, 'round_'.$peng, 1, $this->playerExpireTime);
            }
        }

        return $list;
    }

    /*
     * 动态干预计算
     * 从2位置开始，验证是否存在4碰
     * 存在：直接返回
     * 不存在，随机4碰概率然后对比，如果不出4碰再概率3碰，不出则再概率2碰
     */
    private function dynamicIntervention($activityId, $posPond, &$resetPeng){
        $playerStarMatchInfo = $this->getPlayerStarMatchInfo($activityId);
        foreach([4,3,2] as $peng){
            if($peng == 4){
                $type = 3;
            }else if($peng == 3){
                $type = 2;
            }else{
                $type = 1;
            }
            //检测是否存在多碰
            $bol = $this->checkLine($posPond, $peng);
            if($bol){
                //重置
                $resetPeng[$peng] = $peng;
                $this->redis->savePlayerStarMatchInfo($this->uid, $activityId, ['round_'.$peng=>1], $this->playerExpireTime);
                break;
            }else{
                $typeRewardRow = Static_Data::getStarMatchTypeRewardRow($activityId, $type);
                if(!empty($typeRewardRow['bingo']) && $playerStarMatchInfo['round_'.$peng] >= $typeRewardRow['bingo']) {//保底
                    $posPond = $this->generateLine($posPond, $peng, $playerStarMatchInfo['pond_id']);
                    if($posPond === false){
                        E(Constant_Status::STAR_MATCH_INIT_ERROR);
                    }
                    $resetPeng[$peng] = $peng;
                    //重置
                    $this->redis->savePlayerStarMatchInfo($this->uid, $activityId, ['round_'.$peng=>1], $this->playerExpireTime);
                    break;
                }else{
                    $rand = rand(0, 10000)/10000;
                    if($rand <= $typeRewardRow['trigger_probability']) {//强制出
                        $posPond = $this->generateLine($posPond, $peng, $playerStarMatchInfo['pond_id']);
                        if ($posPond === false)
                            E(Constant_Status::STAR_MATCH_INIT_ERROR);

                        //重置
                        $resetPeng[$peng] = $peng;
                        $this->redis->savePlayerStarMatchInfo($this->uid, $activityId, ['round_' . $peng => 1], $this->playerExpireTime);
                        break;
                    }
                }
            }
        }
        return $posPond;
    }

    /*
     * 获取玩家许愿信息
     */
    private function getPlayerStarMatchInfo($activityId){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_STAR_MATCH, 'reward_end_time');

        $playerStarMatchInfo = $this->redis->getPlayerStarMatchInfo($this->uid, $activityId, ['round_4', 'round_3', 'round_2', 'round', 'pond_id', 'create_time']);
        $playerStarMatchInfo['round'] = (int)$playerStarMatchInfo['round'];

        return $playerStarMatchInfo;
    }

    /**
     * [getLineIsValid 是否符合有效线段]
     * @param $playerOuterPoints 玩家当前转盘上的外围点
     * @param $validPoints 被检测的点[2,3]
     * @return bool
     * @Time: 2025/8/28   15:45
     */
    private function getLineIsValid($validPoints) {
        $center = 1;
        $outerPoints = range(2, 9);
        //四碰，三碰连续
        $lines = [[2,3,4,5],[3,4,5,6],[4,5,6,7],[5,6,7,8],[6,7,8,9],[7,8,9,2],[8,9,2,3],[9,2,3,4],[2,3,4],[3,4,5],[4,5,6],[5,6,7],[6,7,8],[7,8,9],[8,9,2],[9,2,3]];
        //经过中心点的线(3点)
        foreach ($outerPoints as $point){
            if($point > 5){
                break;
            }
            $lines[] = [$point, $center, $point+4];
            $lines[] = [$point+4, $center, $point];
        }
        if(in_array($validPoints, $lines)){
            return true;
        }

        return false;
    }

    /*
     * 检测是否存在多碰情况
     */
    private function checkLine($map, $peng) {
        $lines = $this->_findLines($peng);

        foreach ($lines as $line) {
            $values = array_map(fn($idx)=>$map[$idx], $line);
            if (count(array_unique($values)) === 1) {
                return $line; // 找到连线
            }
        }
        return false;
    }


    /**
     * [generateLine 更改数据]
     * @param $map 9宫格
     * @param $peng 几碰
     * @param $protectedValue 排除哪个卡
     * @return false
     * @Time: 2025/9/1   13:48
     */
    function generateLine($map, $peng, $protectedValue) {
        $lines = $this->_findLines($peng); // 候选线

        foreach ($lines as $line) {
            $newMap = $map;

            // 找 line 上非 protectedValue 的格子，统计出现最多的值作为 target
            $vals = array_map(fn($i) => $map[$i], $line);
            $valsFiltered = array_filter($vals, fn($v) => $v != $protectedValue);
            if (empty($valsFiltered)) continue; // 全是保护值，无法修改
            $counts = array_count_values($valsFiltered);
            arsort($counts);
            $targetVal = key($counts);

            // 修改 line 上非 protectedValue 的格子
            foreach ($line as $idx) {
                if ($map[$idx] != $protectedValue) {
                    $newMap[$idx] = $targetVal;
                }
            }

            // 验证碰数正好是 $peng
            $check = $this->checkLine($newMap, $peng);
            if ($check != false) {
                // 验证不会产生更高碰数
                $higher = $peng+1 <=4 ? $this->checkLine($newMap, $peng+1) : false;
                if (!$higher) {
                    return $newMap; // 找到合法修改
                }
            }
        }
        return false; // 无法生成
    }


    /*
     * 候选线
     */
    private function _findLines($peng) {
        $lines = [];
        $outer = [2,3,4,5,6,7,8,9];
        $n = count($outer);

        if ($peng == 4) {
            // 外圈连续4点
            for ($i=0; $i<$n; $i++) {
                $line = [];
                for ($j=0; $j<4; $j++) {
                    $line[] = $outer[($i+$j)%$n];
                }
                $lines[] = $line;
                $lines[] = array_reverse($line);
            }
        }

        if ($peng == 3) {
            // 外圈连续3点
            for ($i=0; $i<$n; $i++) {
                $line = [];
                for ($j=0; $j<3; $j++) {
                    $line[] = $outer[($i+$j)%$n];
                }
                $lines[] = $line;
                $lines[] = array_reverse($line);
            }
            // 圆心+对称点
            $pairs = [[2,6],[3,7],[4,8],[5,9]];
            foreach ($pairs as $pair) {
                $line = [$pair[0],1,$pair[1]];
                $lines[] = $line;
                $lines[] = array_reverse($line);
            }
        }

        if ($peng == 2) {
            // 外圈连续2点
            for ($i=0; $i<$n; $i++) {
                $line = [$outer[$i], $outer[($i+1)%$n]];
                $lines[] = $line;
                $lines[] = array_reverse($line);
            }
            // 圆心+任意外圈点
            foreach ($outer as $o) {
                $line = [1,$o];
                $lines[] = $line;
                $lines[] = array_reverse($line);
            }
        }

        return $lines;
    }

    /*
     * 红点
     */
    public function getActivityRed($activityRow){
        $config = json_decode($activityRow['arg'], true);
        //道具数量
        $playerItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);
        if($playerItemNum >= $config['cost_num']){
            return 1;
        }

        //已开始未结算
        $playerStarInfo = $this->redis->getPlayerStarMatchInfo($this->uid, $activityRow['id'], ['round']);
        $playerRound = (int)$playerStarInfo['round'];
        $playerRoundInfo = $this->redis->getPlayerStarMatchDataInfo($this->uid, $activityRow['id'], $playerRound, ['start_time', 'finish_time']);
        if(!empty($playerRoundInfo['start_time']) && empty($playerRoundInfo['finish_time'])){
            return 1;
        }
        //未领取的成就奖励
        $achievementActivityRow = [];
        $activitySubList = M('User_Activity')->getSubList($activityRow['id']);
        foreach ($activitySubList['list'] as $activitySubRow){
            if($activitySubRow['type'] == Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
                $achievementActivityRow = $activitySubRow;
            }
        }
        if(!empty($achievementActivityRow)){
            $flag = M('User_ActivityResourceScore')->resScoreAchievement($achievementActivityRow['id'], 1);
            if($flag){
                return $flag;
            }
        }

        //限时礼包
        $giftActivityRow = $this->getActivityInfo($config['gift_activity_id']);
        $giftFlag = M('User_Activity')->getGiftTimeLimitType($config['gift_type'],$giftActivityRow, $giftActivityRow['batch_no']);
        return $giftFlag;

    }

}
