<?php
/*
 * @desc: 球队训练
 * @Interface Model_User_TeamTrain
 */
class Model_User_TeamTrain extends Model_User_Base {
    private $redis;

    //训练类型
    const TRAIN_TYPE = [
        1,
        2,
        3,
        4,
    ];



    //专项奖励字段，有特权加成
    const VIP_REWARD_FIELD = [
        'reward_detail_id',
    ];

    const SECRET_CELL_NUM = 6;//一行6个格子
    const SECRET_CELL_MAX = 30;//单次生成行数上限
    const SECRET_CELL_BINGO = 20;//池子里剩余数量时不生成
    const SECRET_MAX_BLOOD = 2;//使用技能最大扣血量

    //积分类型
    const SCORE_TYPE = [
        1,
        2,
        3,
        4,
        99//全部
    ];

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('TeamTrain');
    }

    /**
     * [secretIndex 密训首页]
     * @Time: 2025/3/4   15:09
     */
    public function secretIndex(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //玩家密训信息
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows','secret_rows','secret_current_rows','secret_current_cell','secret_bingo']);
        $playerCurrentRows = (int)$playerSecretInfo['secret_current_rows'];
        $playerCurrentCell = (int)$playerSecretInfo['secret_current_cell'];
        $playerMaxRows = (int)$playerSecretInfo['secret_max_rows'];
        if(empty($playerMaxRows)){//首次
            $playerCurrentRows = 1;
            $playerCurrentCell = 1;
            $playerMaxRows = 1;
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);

        if(empty($playerSecretInfo['secret_rows'])){//首次
            //$this->addLock();
            $result = $this->createSecretTrainRow(7);
            //需要将坐标1，1置为负数
            $result[1][0]['id'] = -$result[1][0]['id'];
            $result[1][0]['attack_1'] = 999;
            $result[1][0]['lamp'] = 1;
            $this->redis->savePlayerSecret($this->uid, 1, ['cell_1'=>$result[1][0]['id'],'attack_1'=>999,'lamp_1'=>1], $this->playerExpireTime);
            //每个点标识是否点亮
            list(, $lampData) = $this->secretLamp(array_values($result), 0, 0);
            //保存点亮数据
            foreach ($lampData as $lampFloor => $lampCellRow){
                $floorCellData = [];
                foreach ($lampCellRow as $lampCell => $lampCellValue){
                    $floorCellData['lamp_'.$lampCell] = 1;
                }
                if(!empty($floorCellData)){
                    $this->redis->savePlayerSecret($this->uid, $lampFloor, $floorCellData, $this->playerExpireTime);
                }
            }
        }else{
            list($result) = $this->getShowCell();
        }

        $time = $config['power_restore'];

        $config['power_restore'] = $time;

        list($num) = $this->getPowerMax();

        $monthCardList = Static_Data::getMonthCardList(Model_User_MonthCard::CAMP_MONTH_CARD_TYPE);
        $monthCardRow = current($monthCardList);//只能有一个
        return ['floor_list'=>array_values($result), 'xy'=>[$playerCurrentRows,$playerCurrentCell], 'params'=>$config, 'player_floor'=>$playerMaxRows, 'last_secret_restore_time'=>(int)$this->restorePower(), 'player_max_power'=>$num, 'month_card_info'=>$monthCardRow];
    }

    public function createSecretTrainRowV($num){
        $result = $this->createSecretTrainRow($num);
        return array_values($result);
    }

    /**
     * [createSecretTrainRow 创建一行格子物品]
     * @Time: 2025/3/4   15:09
     */

    public function createSecretTrainRow($num){
        if($num > self::SECRET_CELL_MAX){
            $num = self::SECRET_CELL_MAX;
        }
        $result = [];
        //玩家密训信息
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows','secret_rows', 'secret_bingo']);
        $playerRows = (int)$playerSecretInfo['secret_rows'];//生成的最大行数
        $playerMaxRows = (int)$playerSecretInfo['secret_max_rows'];//玩家达到的最大行数
        if($playerRows -$playerMaxRows > self::SECRET_CELL_MAX){//库存大于30不生成

            return $result;
        }

        $playerBingo = (int)$playerSecretInfo['secret_bingo'];

        //每行格子物品
        for($i=1; $i<=$num; $i++){
            $result[$i] = $this->createSecretTrainCell($playerRows, $playerBingo);
        }
        return $result;
    }

    //获取生成的数据
    public function getSecretTable($rows, $num){
        if($num > self::SECRET_CELL_MAX){
            $num = self::SECRET_CELL_MAX;
        }

        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows','secret_rows', 'secret_bingo']);
        $playerRows = (int)$playerSecretInfo['secret_rows'];//生成的最大行数
        if($rows > $playerRows+self::SECRET_CELL_MAX){//超过上限
            return [];
        }

        $floors = [];
        for($i=$rows; $i<($rows+$num); $i++){
            $floors[] = $i;
        }
        $playerSecretList = $this->redis->pipePlayerSecret($this->uid, $floors, ['cell_1','attack_1','cell_2','cell_3','cell_4','cell_5','cell_6','attack_1','attack_2','attack_3','attack_4','attack_5','attack_6']);
        $result = [];
        foreach ($playerSecretList as $idx => $playerSecretInfo){
            if(empty($playerSecretInfo['cell_1'])){
                continue;
            }
            for($i=1; $i<=6; $i++){
                $eventChildRow = Static_Data::getTeamTrainSecretEventChild(abs((int)$playerSecretInfo['cell_'.$i]));
                foreach (['reward_detail', 'kill_reward_detail', 'kill_reward_detail2', 'kill_sp_reward_detail'] as $field){
                    $eventChildRow[$field.'_info'] = [];
                    if(!empty($eventChildRow[$field.'_id'])){
                        $rewardInfo = Static_Data::getRewardDetailInfo($eventChildRow[$field.'_id']);
                        $eventChildRow[$field.'_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    }
                }
                $eventChildRow['id'] = $playerSecretInfo['cell_'.$i];
                $eventChildRow['rows'] = $floors[$idx];
                $eventChildRow['attack'] = (int)$playerSecretInfo['attack_'.$i];
                $result[$floors[$idx]][] = $eventChildRow;
            }
        }
        return array_values($result);
    }

    /**
     * [fight 战斗]
     * @param $floor 实际坐标
     * @param $cell 实际坐标
     * @param $topFloor 当前顶行
     * @Time: 2025/3/6   13:27
     */
    public function fight(int $floor, int $cell, $topFloor=0,$isOneKey=0){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_top_rows']);
        $playerTopFloor = (int)$playerSecretInfo['secret_top_rows'];
        if(empty($playerTopFloor)){
            $playerTopFloor = 7;
        }

        $this->restorePower();

        //未购买月卡有一键限制条件
        list(, $monthCardRow) = $this->getPowerMax();
        if($isOneKey && empty($monthCardRow)){
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
            $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows', 'secret_trial_num']);
            if((int)$playerSecretInfo['secret_max_rows'] < $config['one_key_limit'][0] || (int)$playerSecretInfo['secret_trial_num'] > $config['one_key_limit'][1]){
                E(Constant_Status::TEAM_TRAIN_SECRET_NOT_TRIAL_CONDITION);
            }
            //试用战斗次数+1
            $this->redis->incrPlayerTeamTrainStage($this->uid, 'secret_trial_num', 1, $this->playerExpireTime);
        }

        //索引坐标
        $idxEndCell = $cell - 1;

        //首页展示的7条数据
        list($result, $playerCurrentRows, $playerCurrentCell) = $this->getShowCell($topFloor);
        //查询是否有大奖且不能跳过大奖
        $this->findBigReward($result, $floor);
        $validFloorRow = $result[$floor][$idxEndCell]??[];
        if(empty($validFloorRow['event_type'])){
            E(Constant_Status::TEAM_TRAIN_SECRET_EMPTY);
        }
        if($validFloorRow['event_type'] == 6){
            E(Constant_Status::TEAM_TRAIN_SECRET_SPACE_NOT_KILL);
        }
        $validFloor = $validFloorRow['rows'];

        $playerRowInfo = $this->redis->getPlayerSecret($this->uid, $validFloor, ['cell_'.$cell, 'attack_'.$cell]);
        if(empty($playerRowInfo['cell_'.$cell])){//没有东西
            E(Constant_Status::DATA_EXCEPTION);
        }
        $playerAttackBlood = (int)$playerRowInfo['attack_'.$cell];
        $playerCellId = (int)$playerRowInfo['cell_'.$cell];
        $childRow = Static_Data::getTeamTrainSecretEventChild(abs($playerCellId));

        if(!empty($childRow['blood']) && $playerAttackBlood >= $childRow['blood'] || $playerCellId<=0){//没有血了
            E(Constant_Status::TEAM_TRAIN_SECRET_IS_KILLED);
        }
        //验证资源是否足够
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
        $itemId = $config['item_id'];
        $playerItemNum = M('User_PlayerBag')->getItemNum($itemId);
        if($playerItemNum <= 0){
            E(Constant_Status::TEAM_TRAIN_SECRET_POWER_LESS);
        }

        if($result[$floor][$idxEndCell]['id'] <= 0) {//已经击杀
            E(Constant_Status::TEAM_TRAIN_SECRET_IS_KILLED);
        }

        //需要先将要击杀的格子替换成负数，才能检测
        if($childRow['blood']-$playerAttackBlood-1 <= 0) {//被杀死才可以
            $result[$floor][$idxEndCell]['id'] = -$result[$floor][$idxEndCell]['id'];//注意下标
        }

        //将实际坐标转成索引坐标
        $idxRows = array_search($playerCurrentRows, array_keys($result));
        $idxCell = $playerCurrentCell - 1;

        $idxEndRows = array_search($floor, array_keys($result));

        $tmpResult = array_values($result);
        //每个点标识是否点亮
        list($tmpResult, $lampData) = $this->secretLamp($tmpResult, $idxRows, $idxCell);
        //根据点亮标识去验证
        if(empty($tmpResult[$idxEndRows][$idxEndCell]['lamp'])){
            E(Constant_Status::TEAM_TRAIN_SECRET_IS_NOT_PUSH);
        }

        $itemType = 0;//标记宝箱类型
        $data = ['secret_top_rows'=>$topFloor];
        $secretData = [];
        $exchange = [];

        $killBlood = 0;//扣血量
        if(!empty($childRow['blood'])){//大奖没有血
            $killBlood = 1;
        }
        //击杀血量+1
        $this->redis->incrPlayerSecret($this->uid, $floor, 'attack_'.$cell, $killBlood);

        if($result[$floor][$idxEndCell]['id'] > 0 || empty($killBlood)){//挑战奖励,或者大奖时也给挑战奖励
            if(empty($killBlood)){
                //(上面已转负数)
                $secretData['cell_'.$cell] = $result[$floor][$idxEndCell]['id'];
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($childRow['reward_detail_id']);
            if(!empty($rewardInfo)){
                $multiple = 1;
                if(!empty($monthCardRow) && in_array( 'reward_detail_id', self::VIP_REWARD_FIELD)){//有特权加成
                    $multiple = $config['month_multiple'];
                }
                tt_reward_to_exchange($rewardInfo['awards'], $exchange, $multiple);
            }
        }else{//击杀
            //(上面已转负数)
            $secretData['cell_'.$cell] = $result[$floor][$idxEndCell]['id'];

            if($result[$floor][0]['event_type'] != 7){//大奖不保存当前坑位
                $data['secret_current_rows'] = $floor;
                $data['secret_current_cell'] = $cell;
            }

            //击杀奖励
            $this->killRewardFormatter($childRow, $config, $exchange, $itemType);

            //保存当前通关最大层
            $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows', 'secret_top_rows']);
            if($floor > (int)$playerSecretInfo['secret_max_rows']){
                $data['secret_max_rows'] = $floor;
            }
        }

        //保存点亮数据
        foreach ($lampData as $lampFloor => $lampCellRow){
            $floorCellData = [];
            foreach ($lampCellRow as $lampCell => $lampCellValue){
                $floorCellData['lamp_'.$lampCell] = 1;
            }
            if($floor == $lampFloor){
                $secretData = array_merge($secretData, $floorCellData);
                continue;
            }
            if(!empty($floorCellData)){
                $this->redis->savePlayerSecret($this->uid, $lampFloor, $floorCellData, $this->playerExpireTime);
            }
        }

        if(!empty($secretData)){
            $this->redis->savePlayerSecret($this->uid, $floor, $secretData, $this->playerExpireTime);
        }

        //变更当前位置
        $this->redis->savePlayerTeamTrainStage($this->uid, $data, $this->playerExpireTime);

        //埋点
        M('Common_Tracer')->activity(array(
            Constant_Param::TEAM_TRAIN_FIGHT_TIMES => $killBlood,
        ), $this->uid, tt_time());
        //扣除资源
        $cost = [[100, $itemId, $killBlood]];//扣血量
        tt_cost_to_exchange($cost, $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //阶段信息，升阶段用来换图
        $stageRow = Static_Data::getTeamTrainSecretStage($childRow['stage_id']);

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'teamTrain');
        return ['exchange' =>$exchangeResult, 'stage_row'=>$stageRow, 'item_type'=>$itemType];
    }

    /**
     * [cellFight 列战斗]
     * @param $xy
     * 列必然能点
     * @Time: 2025/3/6   17:02
     */
    public function cellFight($xy, $topFloor){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();

        $this->restorePower();

        $exchange = [];
        list($result) = $this->getShowCell();

        //查询是否有大奖且不能跳过大奖
        $this->findBigReward($result, max(array_column($xy, 0)));

        $tmpResult = array_values($result);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);

        list(, $monthCardRow) = $this->getPowerMax();

        $maxStageId = 1;//定义最大阶段
        $allKilled = 1;
        $killFloor = 0;
        $endPosition = [];
        $itemType = 0;//标记宝箱类型

        foreach ($xy as $index => $row){//实际坐标
            list($rows, $cell) = $row;
            if(empty($result[$rows])){//没有这个格子
                continue;
            }

            $childId = $result[$rows][$cell-1]['id']??0;
            if($childId<= 0){//可能被击杀过
                continue;
            }

            if(empty($endPosition)){
                $endPosition = [$rows, $cell];
            }

            $allKilled = 0;
            $childRow = Static_Data::getTeamTrainSecretEventChild($childId);
            if($childRow['stage_id'] > $maxStageId){
                $maxStageId = $childRow['stage_id'];
            }

            //已击杀的血量
            $playerSecretInfo = $this->redis->getPlayerSecret($this->uid, $rows, ['attack_'.$cell]);
            $playerKilledBlood = $playerSecretInfo['attack_'.$cell];
            //剩余血量
            $leaveBlood = $childRow['blood'] - $playerKilledBlood;
            if($leaveBlood <= 0){
                continue;
            }

            $secretData = [];
            //最大扣血量
            if($leaveBlood >= self::SECRET_MAX_BLOOD){
                $killBlood = self::SECRET_MAX_BLOOD;
                //todo::1 => 扣2次血给1个奖励
                $rewardInfo = Static_Data::getRewardDetailInfo($childRow['reward_detail_id']);
                if(!empty($rewardInfo)){
                    $multiple = 1;
                    if(!empty($monthCardRow) && in_array('reward_detail_id', self::VIP_REWARD_FIELD)){//有特权加成
                        $multiple = $config['month_multiple'];
                    }
                    tt_reward_to_exchange($rewardInfo['awards'], $exchange, $multiple);
                }

                if($leaveBlood == 2){//2血会被击杀
                    $secretData['cell_'.$cell] = -$childId;

                    $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];
                    if($rows > $endPosition[0]){
                        $endPosition[0] = $rows;
                        if($cell > $endPosition[1]){
                            $endPosition[1] = $cell;
                        }
                    }

                    if($rows > $killFloor){
                        $killFloor = $rows;
                    }
                    $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];
                    //点亮
                    $this->light_up($tmpResult, $index, $cell-1);
                    //todo::2 => 击杀奖励
                    $this->killRewardFormatter($childRow, $config, $exchange, $itemType);
                }
            }else{
                $killBlood = 1;
                //会被击杀，
                $secretData['cell_'.$cell] = -$childId;
                if($rows > $endPosition[0]){
                    $endPosition[0] = $rows;
                    if($cell > $endPosition[1]){
                        $endPosition[1] = $cell;
                    }
                }

                $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];
                $this->light_up($tmpResult, $index, $cell-1);
                if($rows > $killFloor){
                    $killFloor = $rows;
                }
                //击杀奖励
                $this->killRewardFormatter($childRow, $config, $exchange, $itemType);
            }
            //攻击次数
            $this->redis->incrPlayerSecret($this->uid, $rows,'attack_'.$cell, $killBlood);
            if(!empty($secretData)){
                $this->redis->savePlayerSecret($this->uid, $rows, $secretData, $this->playerExpireTime);
            }

        }

        if($allKilled) {//全部击杀
            E(Constant_Status::TEAM_TRAIN_SECRET_IS_KILLED);
        }

        //保存点亮
        foreach ($tmpResult as $floorList){
            $floorCellData = [];
            foreach ($floorList as $idx => $floorRow){
                if($floorRow['lamp'] == 2){//本次新加的
                    if(!isset($floorCellData[$floorRow['rows']])){
                        $floorCellData[$floorRow['rows']] = [];
                    }
                    $floorCellData[$floorRow['rows']]['lamp_'.($idx+1)] = 1;
                }
            }
            if(!empty($floorCellData)){
                $lampFloor = key($floorCellData);
                $this->redis->savePlayerSecret($this->uid, $lampFloor, $floorCellData[$lampFloor], $this->playerExpireTime);
            }
        }

        $data = ['secret_current_rows'=>$endPosition[0], 'secret_current_cell'=>$endPosition[1], 'secret_top_rows'=>$topFloor];
        //当前最大层
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows']);
        if($killFloor > (int)$playerSecretInfo['secret_max_rows']){
            $data['secret_max_rows'] = $killFloor;
        }

        //变更当前位置
        $this->redis->savePlayerTeamTrainStage($this->uid, $data, $this->playerExpireTime);

        //扣技能资源
        $cellItemId = $config['cell_item_id'];
        tt_cost_to_exchange([[100, $cellItemId, 1]], $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);
        //阶段信息，升阶段用来换图
        $stageRow = Static_Data::getTeamTrainSecretStage($maxStageId);

        //埋点
        M('Common_Tracer')->activity(array(
            Constant_Param::TEAM_TRAIN_FIGHT_TIMES => 1,
        ), $this->uid, tt_time());
        return ['exchange' =>$exchangeResult, 'stage_row'=>$stageRow, 'position'=>$endPosition, 'item_type'=>$itemType];
    }

    /**
     * [tenFight 十字格战斗]
     * @param $xy
     * @Time: 2025/3/6   17:50
     */
    public function tenFight($xy, $topFloor, $center){//[[[3,1],[3,2],[3,3]], [[2,1],[2,2],[2,3]] ,[[1,1],[1,2],[1,3]]]
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $this->addLock();

        $this->restorePower();

        //验证是否是九宫格坐标，坐标顺序依次是上行中行下行
        $exchange = [];
        list($result) = $this->getShowCell();

        //查询是否有大奖且不能跳过大奖
        $floor = 0;
        foreach ($xy as $rows){
            foreach ($rows as $cells){
                if($floor < $cells[0]){
                    $floor = $cells[0];
                }
            }
        }
        $this->findBigReward($result, $floor);

        $tmpResult = array_values($result);
        $isTrue = $this->is_valid_nine_grid($xy);
        if(!$isTrue){
            E(Constant_Status::PARAM_ERROR);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);

        list(, $monthCardRow) = $this->getPowerMax();

        //验证中心点是否在这个表格中
        $bol = false;
        foreach ($xy as $row) {
            foreach ($row as [$r, $c]) {
                if ($r == $center[0] && $c == $center[1]) {
                    $bol = true;
                    break;
                }
            }
        }

        if(!$bol){
            E(Constant_Status::PARAM_ERROR);
        }

        $maxStageId = 1;//定义最大阶段
        $allKilled = 1;
        $killFloor = 0;
        $endPosition = [];
        $itemType = 0;//宝箱类型
        foreach ($xy as $row){//实际坐标
            foreach ($row as $row1){
                list($rows, $cell) = $row1;
                if(empty($result[$rows])){//没有这个格子
                    continue;
                }

                $childId = $result[$rows][$cell-1]['id']??0;
                if($childId<= 0){//可能被击杀过
                    continue;
                }

                $allKilled = 0;
                $childRow = Static_Data::getTeamTrainSecretEventChild($childId);
                if($childRow['stage_id'] > $maxStageId){
                    $maxStageId = $childRow['stage_id'];
                }

                //查找页面索引
                $index = $this->find_index_in_array_values($result, $rows);

                //已击杀的血量
                $playerSecretInfo = $this->redis->getPlayerSecret($this->uid, $rows, ['attack_'.$cell]);
                $playerKilledBlood = $playerSecretInfo['attack_'.$cell];
                //剩余血量
                $leaveBlood = $childRow['blood'] - $playerKilledBlood;
                if($leaveBlood <= 0){
                    continue;
                }

                $secretData = [];
                //最大扣血量
                if($leaveBlood >= self::SECRET_MAX_BLOOD){
                    $killBlood = self::SECRET_MAX_BLOOD;
                    //todo::1 =>  扣2次血给1个挑战奖励
                    $rewardInfo = Static_Data::getRewardDetailInfo($childRow['reward_detail_id']);
                    if(!empty($rewardInfo)){
                        $multiple = 1;
                        if(!empty($monthCardRow) && in_array('reward_detail_id', self::VIP_REWARD_FIELD)){//有特权加成
                            $multiple = $config['month_multiple'];
                        }
                        tt_reward_to_exchange($rewardInfo['awards'], $exchange, $multiple);
                    }

                    if($leaveBlood == 2){//2血会被击杀
                        $secretData['cell_'.$cell] = -$childId;
                        $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];

                        if($rows > $killFloor){
                            $killFloor = $rows;
                        }
                        $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];
                        $this->light_up($tmpResult, $index, $cell-1);
                        //todo:: =>2 给击杀奖励
                        $this->killRewardFormatter($childRow, $config, $exchange, $itemType);
                    }
                }else{
                    $killBlood = 1;
                    //会被击杀，只给击杀奖励
                    $secretData['cell_'.$cell] = -$childId;
                    $tmpResult[$index][$cell-1]['id'] = -$tmpResult[$index][$cell-1]['id'];
                    $this->light_up($tmpResult, $index, $cell-1);
                    if($rows > $killFloor){
                        $killFloor = $rows;
                    }
                    //击杀奖励
                    $this->killRewardFormatter($childRow, $config, $exchange, $itemType);
                }
                //追加攻击次数
                $this->redis->incrPlayerSecret($this->uid, $rows,'attack_'.$cell, $killBlood);
                if(!empty($secretData)){
                    $this->redis->savePlayerSecret($this->uid, $rows, $secretData, $this->playerExpireTime);
                }

            }

        }

        if($allKilled) {//没有可被击杀的对象(已经全部被击杀了)
            E(Constant_Status::TEAM_TRAIN_SECRET_IS_KILLED);
        }

        //保存点亮
        foreach ($tmpResult as $floorList){
            $floorCellData = [];
            foreach ($floorList as $idx => $floorRow){
                if($floorRow['lamp'] == 2){//本次新加的
                    if(!isset($floorCellData[$floorRow['rows']])){
                        $floorCellData[$floorRow['rows']] = [];
                    }
                    $floorCellData[$floorRow['rows']]['lamp_'.($idx+1)] = 1;
                }
            }
            if(!empty($floorCellData)){
                $lampFloor = key($floorCellData);
                $this->redis->savePlayerSecret($this->uid, $lampFloor, $floorCellData[$lampFloor], $this->playerExpireTime);
            }
        }

        $data = ['secret_top_rows'=>$topFloor];
        //中心位置
        list($rows, $cell) = $center;
        if($result[$rows][$cell-1]['blood'] <= 2){//中心点不能被击杀，则当前所在位置不变
            $data['secret_current_rows'] = $result[$rows][$cell-1]['rows'];
            $data['secret_current_cell'] = $cell;
        }

        //当前最大层
        $playerSecretStageInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows']);
        if($killFloor > (int)$playerSecretStageInfo['secret_max_rows']){
            $data['secret_max_rows'] = $killFloor;
        }

        //变更当前位置
        $this->redis->savePlayerTeamTrainStage($this->uid, $data, $this->playerExpireTime);

        //扣技能资源
        $cellItemId = $config['ten_item_id'];
        tt_cost_to_exchange([[100, $cellItemId, 1]], $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);
        //阶段信息，升阶段用来换图
        $stageRow = Static_Data::getTeamTrainSecretStage($maxStageId);

        //埋点
        M('Common_Tracer')->activity(array(
            Constant_Param::TEAM_TRAIN_FIGHT_TIMES => 1,
        ), $this->uid, tt_time());
        return ['exchange' =>$exchangeResult, 'stage_row'=>$stageRow, 'position'=>$endPosition, 'item_type'=>$itemType];
    }

    /**
     * [findBigReward 查找大奖]
     * @param $result 表格
     * @param $floor 实际坐标x
     * @Time: 2025/3/12   19:50
     */
    private function findBigReward($result, $floor){
        foreach ($result as $rows){
            if($rows[0]['event_type'] == 7){//大奖
                if($floor > $rows[0]['rows'] && $rows[0]['id']>0){//必需先打大奖
                    E(Constant_Status::TEAM_TRAIN_SECRET_BIG_REWARD_NOT_KILL);
                }
            }
        }
    }

    private function find_index_in_array_values($A, $target_key) {
        $B = array_values($A); // 重置索引
        foreach ($B as $index => $value) {
            if ($value === $A[$target_key]) {
                return $index;
            }
        }
        return -1; // 未找到
    }

    /**
     * [is_valid_nine_grid 验证是否是有效九宫格]
     * @param $points
     * @return bool
     * @Time: 2025/3/11   13:18
     */
    private function is_valid_nine_grid($points) {
        // 获取行数和列数
        $rows = count($points);
        $cols = count($points[0]);

        // 找到点的最小和最大坐标范围
        $minRow = PHP_INT_MAX;
        $maxRow = PHP_INT_MIN;
        $minCol = PHP_INT_MAX;
        $maxCol = PHP_INT_MIN;

        foreach ($points as $row) {
            foreach ($row as [$r, $c]) {
                $minRow = min($minRow, $r);
                $maxRow = max($maxRow, $r);
                $minCol = min($minCol, $c);
                $maxCol = max($maxCol, $c);
            }
        }

        // 计算矩形的高度和宽度
        $height = $maxRow - $minRow + 1;
        $width = $maxCol - $minCol + 1;

        // 必须是 3×3 或 3×2 或 2×3 或 2×2 或2x1 或3x1
        if (!(($width == 3 && $height == 3) || ($width == 3 && $height == 2) || ($width == 2 && $height == 3) || ($width == 2 && $height == 2) || ($width == 2 && $height == 1) || ($width == 3 && $height == 1))) {
            return false;
        }

        // 生成一个完整的矩形区域
        $fullGrid = [];
        for ($i = $minRow; $i <= $maxRow; $i++) {
            for ($j = $minCol; $j <= $maxCol; $j++) {
                $fullGrid["$i,$j"] = false;
            }
        }

        // 标记已存在的点
        foreach ($points as $row) {
            foreach ($row as [$r, $c]) {
                $fullGrid["$r,$c"] = true;
            }
        }

        // 检查是否所有点都填充满
        return !in_array(false, $fullGrid, true);
    }

    /**
     * [showStageNpc 阶段NPC列表]
     * @Time: 2025/3/8   10:50
     */
    public function showStageNpc(){
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows']);
        $playerFloor = (int)$playerSecretInfo['secret_max_rows'];
        $floor = [];
        $stageIds = Static_Data::getTeamTrainSecretStageList();
        foreach ($stageIds as $stageId){
            $stageRow = Static_Data::getTeamTrainSecretStage($stageId);
            if($playerFloor >= $stageRow['floor']){
                $floor[$stageRow['floor']] = $stageRow['id'];
            }
        }

        //查找当前所属阶段
        $stageId = 1;
        if(!empty($floor)){
            $maxFloor = max(array_keys($floor));
            $stageId = $floor[$maxFloor];
        }
        $npcList = [];
        //子事件奖励
        $childIds = Static_Data::getTeamTrainSecretEventChildListByStageId($stageId);
        foreach ($childIds as $idx => $childId){
            $childRow = Static_Data::getTeamTrainSecretEventChild($childId);
            if(in_array($childRow['event_type'], [1,2,3])){//npc
                $npcList[$idx] = [
                    'event_type' => $childRow['event_type'],
                    'image' => $childRow['image'],
                    'title' => $childRow['title'],
                    'blood' => $childRow['blood'],
                ];

                $rewardList = [];
                foreach (['reward_detail', 'kill_reward_detail','kill_reward_detail2', 'kill_sp_reward_detail'] as $field){
                    if(!empty($childRow[$field.'_id'])){
                        $rewardInfo = Static_Data::getRewardDetailInfo($childRow[$field.'_id']);
                        if(!empty($rewardInfo)){
                            tt_reward_to_gather_merge($rewardInfo['awards'], $rewardList);
                        }
                    }
                }
                $rewardList = array_values($rewardList);
                $npcList[$idx]['reward_detail_info'] = tt_get_view_rewards($rewardList);
            }
        }
        return array_values($npcList);
    }


    /**
     * [showStage 阶段列表]
     * @Time: 2025/3/8   11:22
     */
    public function showStage(){
        $result = [];
        //玩家密训信息
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows']);
        //阶段列表
        $stageIds = Static_Data::getTeamTrainSecretStageList();
        //密训领取记录
        $playerStageList = $this->redis->pipePlayerSecretStage($this->uid, $stageIds, ['create_time']);
        foreach ($stageIds as $idx => $stageId){
            $stageRow = Static_Data::getTeamTrainSecretStage($stageId);
            if(!empty($stageRow['reward_detail_id'])){
                $rewardInfo = Static_Data::getRewardDetailInfo($stageRow['reward_detail_id']);
                $reward2Info = Static_Data::getRewardDetailInfo($stageRow['reward_detail2_id']);
                $stageRow['reward_info'] = tt_get_view_rewards(array_merge($rewardInfo['awards'], $reward2Info['awards']??[]));
            }
            $stageRow['is_receive'] = 0;//领取状态 0不可领 1可领取 2已领取
            if((int)$playerSecretInfo['secret_max_rows'] >= $stageRow['floor']){
                $stageRow['is_receive'] = 1;
            }
            if(!empty($playerStageList[$idx]['create_time'])){
                $stageRow['is_receive'] = 2;
            }
            $result[] = $stageRow;
        }
        return ['list'=>$result, 'player_floor'=>(int)$playerSecretInfo['secret_max_rows']];
    }


    /**
     * [oneTrialInfo 一路向前明细]
     * @Time: 2025/3/8   15:47
     */
    public function oneTrialInfo(){
        //购买月卡信息
        $monthCardList = Static_Data::getMonthCardList(Model_User_MonthCard::CAMP_MONTH_CARD_TYPE);
        $monthCardRow = current($monthCardList);//只能有一个
        $playerMonthCardInfo = Redis('MonthCard')->getPlayerMonthCard($this->uid, $monthCardRow['id'], ['end_time']);
        $endTime = (int)$playerMonthCardInfo['end_time'];

        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows', 'secret_trial_num']);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
        list($start, $limit) = $config['one_key_limit'];
        if(!empty($endTime)){
            $endFloor = 0;
        }else{
            $endFloor = ($limit-(int)$playerSecretInfo['secret_trial_num']) > 0 ? ($limit-(int)$playerSecretInfo['secret_trial_num']) : 0;
        }
        return [
            'month_card_end_time' => $endTime,
            'player_max_floor' => (int)$playerSecretInfo['secret_max_rows'],
            'start_floor' => $start,
            'end_floor' => $endFloor,
        ];
    }


    /**
     * [getPowerMax 获取体力上限]
     * @Time: 2025/3/8   15:55
     */
    public function getPowerMax(){
        $now = tt_time();

        //月卡体力上限加成
        $monthCardList = Static_Data::getMonthCardList(Model_User_MonthCard::CAMP_MONTH_CARD_TYPE);
        $monthCardRow = current($monthCardList);//只能有一个
        if(empty($monthCardRow)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerMonthCardInfo = Redis('MonthCard')->getPlayerMonthCard($this->uid, $monthCardRow['id'], ['end_time']);
        $endTime = (int)$playerMonthCardInfo['end_time'];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
        $num = (int)$config['power'];
        $tmpMonthCardRow = [];
        if($endTime > $now){//已买且未过期
            $num += (int)$config['month_power'];
            $tmpMonthCardRow = $monthCardRow;
        }

        //总体力上限，已购买月卡信息
        return [$num, $tmpMonthCardRow];
    }


    /**
     * [restorePower 心跳体力恢复]
     * @Time: 2025/3/8   16:03
     */
    public function restorePower(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            return false;
        }

        $now = tt_time();
        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
        if (empty($config)){
            return false;
        }

        //恢复锁
        $lockResult = $this->addLock('TEAM_TRAIN_SECRET_RESTORE_POWER' . $this->uid);
        if(!$lockResult) {
            return false;
        }

        //计算体力上限
        list($num) = $this->getPowerMax();

        $playerItemNum = M('User_PlayerBag')->getItemNum($config['item_id']);
        $data = [];
        if($playerItemNum >= $num){
            $data['secret_restore_time'] = $now;
        }else{//未满，恢复
            $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_restore_time']);
            //计算可以加多少体力
            $time = $config['power_restore'];

            $restorePower = intval(($now - (int)$playerSecretInfo['secret_restore_time'])/$time);
            //剩余多少秒
            $leaveTime = ($now - (int)$playerSecretInfo['secret_restore_time']) % $time;

            $data['secret_restore_time'] = $now - $leaveTime;
            if(($restorePower+$playerItemNum) > $num){//体力上限
                $restorePower = $num-$playerItemNum;
                $data['secret_restore_time'] = $now;
            }
            //恢复的体力
            $exchange = [];
            tt_reward_to_exchange([[100, $config['item_id'], $restorePower]], $exchange);
            M('User_Player')->exchange($exchange);
        }
        //体力恢复时间
        $this->redis->savePlayerTeamTrainStage($this->uid, $data, $this->playerExpireTime);
        return $data['secret_restore_time'];
    }


    //获取首页显示的7条数据
    private function getShowCell($topFloor=null){
        //玩家密训信息
        $playerSecretInfo = $this->redis->getPlayerTeamTrainStage($this->uid, ['secret_max_rows','secret_rows','secret_current_rows','secret_current_cell','secret_bingo', 'secret_top_rows']);
        $playerCurrentRows = (int)$playerSecretInfo['secret_current_rows'];
        $playerCurrentCell = (int)$playerSecretInfo['secret_current_cell'];
        $playerMaxRows = (int)$playerSecretInfo['secret_max_rows'];
        $playerTopFloor = (int)$playerSecretInfo['secret_top_rows'];
        if(empty($playerMaxRows)){//首次
            $playerCurrentRows = 1;
            $playerCurrentCell = 1;
            $playerMaxRows = 1;
            $playerTopFloor = 7;
        }
        //原始
        $floors = [];
        $index = 1;
        for($i=$playerTopFloor; $i>0; $i--){
            if($index > 7){
                break;
            }
            $floors[] = $i;
            $index ++;
        }
        //TODO::兼容前端传错top_rows时，则根据当前位置去拿7条
        if(!in_array($playerCurrentRows, $floors)){
            $floors = [];
            for($m=$playerCurrentRows; $m<$playerCurrentRows+7; $m++){
                $floors[] = $m;
            }
        }

        asort($floors);
        $floors = array_values($floors);

        $playerSecretList = $this->redis->pipePlayerSecret($this->uid, $floors, ['cell_1','lamp_1','cell_2','cell_3','cell_4','cell_5','cell_6','attack_1','attack_2','attack_3','attack_4','attack_5','attack_6','lamp_1','lamp_2','lamp_3','lamp_4','lamp_5','lamp_6']);
        $result = [];
        foreach ($playerSecretList as $idx => $playerSecretInfo){
            $result[$floors[$idx]] = [];
            for($i=1; $i<=6; $i++){
                $eventChildRow = Static_Data::getTeamTrainSecretEventChild(abs((int)$playerSecretInfo['cell_'.$i]));
                foreach (['reward_detail', 'kill_reward_detail', 'kill_reward_detail2', 'kill_sp_reward_detail'] as $field){
                    $eventChildRow[$field.'_info'] = [];
                    if(!empty($eventChildRow[$field.'_id'])){
                        $rewardInfo = Static_Data::getRewardDetailInfo($eventChildRow[$field.'_id']);
                        $eventChildRow[$field.'_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    }
                }
                $eventChildRow['id'] = $playerSecretInfo['cell_'.$i];
                $eventChildRow['rows'] = $floors[$idx];
                $eventChildRow['attack'] = (int)$playerSecretInfo['attack_'.$i];
                $eventChildRow['lamp'] = (int)$playerSecretInfo['lamp_'.$i];
                $result[$floors[$idx]][] = $eventChildRow;
            }
        }

        //最后一个是大奖时并且已打则向下移一个
        $lastRows = end($result);
        if(!empty($lastRows) && $lastRows[0]['id']<0){
            $lastRowsId = $lastRows[0]['rows']+1;
            $playerSecretInfo = $this->redis->getPlayerSecret($this->uid, $lastRowsId, ['cell_1','attack_1','cell_2','cell_3','cell_4','cell_5','cell_6','attack_1','attack_2','attack_3','attack_4','attack_5','attack_6','lamp_1','lamp_2','lamp_3','lamp_4','lamp_5','lamp_6']);
            unset($result[array_keys($result)[0]]);//删除第一个，
            $row = [];
            for($i=1; $i<=6; $i++){
                $eventChildRow = Static_Data::getTeamTrainSecretEventChild(abs((int)$playerSecretInfo['cell_'.$i]));
                foreach (['reward_detail', 'kill_reward_detail', 'kill_reward_detail2', 'kill_sp_reward_detail'] as $field){
                    $eventChildRow[$field.'_info'] = [];
                    if(!empty($eventChildRow[$field.'_id'])){
                        $rewardInfo = Static_Data::getRewardDetailInfo($eventChildRow[$field.'_id']);
                        $eventChildRow[$field.'_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    }
                }
                $eventChildRow['id'] = $playerSecretInfo['cell_'.$i];
                $eventChildRow['rows'] = $lastRows[0]['rows']+1;
                $eventChildRow['attack'] = (int)$playerSecretInfo['attack_'.$i];
                $eventChildRow['lamp'] = (int)$playerSecretInfo['lamp_'.$i];
                $row[] = $eventChildRow;

            }

            if(!empty($row)){
                $result[$lastRowsId] = $row;
            }

        }
        return [$result, $playerCurrentRows, $playerCurrentCell];
    }


    /**
     * [createSecretTrainCell 创建一行格子物品]
     * @num 创建数量
     * @Time: 2025/3/4   15:09
     */
    private function createSecretTrainCell(&$playerRows, &$playerBingo){
        $now = tt_time();
        $playerRows ++;
        $playerStageId = 1;
        //查询玩家所在的阶段
        $stageIds = Static_Data::getTeamTrainSecretStageList();
        rsort($stageIds);
        foreach ($stageIds as $stageId){
            $stageRow = Static_Data::getTeamTrainSecretStage($stageId);
            if($playerRows >= $stageRow['floor']){//升段后用新的
                $playerStageId = $stageRow['id'];
                break;
            }
        }
        if($playerStageId > max($stageIds)){
            $playerStageId = max($stageIds);
        }
        $eventList = [];
        $bigEvent = [];//大奖
        //根据阶段获取随机事件

        $eventIds = Static_Data::getTeamTrainSecretEventList($playerStageId);

        foreach ($eventIds as $eventId){
            $eventRow = Static_Data::getTeamTrainSecretEvent($eventId);
            if(empty($eventRow['weight'])){
                continue;
            }
            if($eventRow['type'] == 7){
                $bigEvent = $eventRow;
            }
            $eventList[$eventId] = ['event_id'=>$eventId, 'weight'=>$eventRow['weight'], 'num'=>$eventRow['num']];
        }

        //是否必出大奖
        if(!empty($bigEvent) && $playerBingo >= $bigEvent['bingo']){
            $playerBingo = 0;
            $eventIds = [$bigEvent['id']];
        }else{//有可能出大奖
            if(!empty($bigEvent) && $playerBingo < $bigEvent['debingo']){//反保护，必不出大奖
                unset($eventList[$bigEvent['id']]);
            }
            $playerBingo += 1;//加一行手气值
            $weights = array_values($eventList);
            $eventIds = [];
            $this->randWeight($weights, $eventIds, 0);
            foreach ($eventIds as $eventId){
                $eventRow = Static_Data::getTeamTrainSecretEvent($eventId);
                if($eventRow['type'] == 7){//出现大奖，将本行置空并第一个改为大奖
                    $eventIds = [$eventId];
                    $playerBingo = 0;
                    break;
                }
            }
        }

        //根据事件取格子的物品
        $result = [];
        $cellValue = [];
        foreach ($eventIds as $index => $eventId){
            $eventRow = Static_Data::getTeamTrainSecretEvent($eventId);
            $eventChildIds = Static_Data::getTeamTrainSecretEventChildList($eventRow['type'], $eventRow['stage_id']);
            $childList = [];
            foreach ($eventChildIds as $eventChildId){
                $eventChildRow = Static_Data::getTeamTrainSecretEventChild($eventChildId);
                foreach (['reward_detail', 'kill_reward_detail', 'kill_sp_reward_detail'] as $field){
                    $eventChildRow[$field.'_info'] = [];
                    if(!empty($eventChildRow[$field.'_id'])){
                        $rewardInfo = Static_Data::getRewardDetailInfo($eventChildRow[$field.'_id']);
                        $eventChildRow[$field.'_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    }
                }
                $eventChildRow['rows'] = $playerRows;
                $eventChildRow['lamp'] = 0;
                $eventChildRow['attack'] = 0;
                $childList[] = $eventChildRow;
            }
            if(empty($childList)){
                continue;
            }
            $idx = tt_random_by_weight(array_column($childList, 'weight'));
            $cellValue['cell_'.($index+1)] = $eventChildIds[$idx];
            $cellValue['create_time'] = $now;
            $result[] = $childList[$idx];
        }
        if(empty($cellValue)){//异常
            return [];
        }
        //创建玩家格子行数据日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TEAM_TRAIN_CREATE_ROWS, $this->uid, $playerRows, 0, [$cellValue['cell_1'],$cellValue['cell_2']??0,$cellValue['cell_3']??0,$cellValue['cell_4']??0,$cellValue['cell_5']??0]);
        //保存格子数据
        $this->redis->savePlayerSecret($this->uid, $playerRows, $cellValue, $this->playerExpireTime);
        //保存生成的格子行
        $this->redis->incrPlayerTeamTrainStage($this->uid, 'secret_rows', 1, $this->playerExpireTime);
        $this->redis->savePlayerTeamTrainStage($this->uid, ['secret_bingo'=>$playerBingo], $this->playerExpireTime);
        return $result;
    }

    /**
     * @desc: 随机权重
     * @param: $weights
     * @param: $eventIds
     */
    private function randWeight($weights, &$eventIds, $maxNum){
        if(empty($weights)){//没有了
            return false;
        }
        $maxNum++;
        if($maxNum > self::SECRET_CELL_NUM){//超过最大次数
            return false;
        }
        $events = array_column($weights, 'event_id');
        $randWeights = array_column($weights, 'weight');
        $idx = tt_random_by_weight($randWeights);
        $weights[$idx]['num'] --;
        $eventIds[] = $events[$idx];
        if($weights[$idx]['num'] <= 0){//没有数量需要清除
            unset($weights[$idx]);
            return $this->randWeight(array_values($weights), $eventIds, $maxNum);
        }
        return $this->randWeight($weights, $eventIds, $maxNum);
    }




    function canReach($grid, $startRow, $startCol, $endRow, $endCol) {
        $rows = 7; // 固定行数
        $cols = 6; // 固定列数

        // 检查边界
        if ($startRow < 0 || $startRow >= $rows || $startCol < 0 || $startCol >= $cols ||
            $endRow < 0 || $endRow >= $rows || $endCol < 0 || $endCol >= $cols) {
            return false; // 超出网格范围
        }

        // 广度优先搜索（BFS）方向：上下左右
        $directions = [[-1, 0], [1, 0], [0, -1], [0, 1]];

        // 访问标记
        $visited = array_fill(0, $rows, array_fill(0, $cols, false));
        $queue = [[$startRow, $startCol]];
        $visited[$startRow][$startCol] = true;

        // BFS 遍历
        while (!empty($queue)) {
            list($x, $y) = array_shift($queue);
            $currentCell = $grid[$x][$y];

            // 如果到达目标点
            if ($x == $endRow && $y == $endCol) {
                return true;
            }

            // 检查上下左右的邻接点
            foreach ($directions as $dir) {
                $nx = $x + $dir[0];
                $ny = $y + $dir[1];

                // 检查是否越界
                if ($nx >= 0 && $nx < $rows && $ny >= 0 && $ny < $cols) {
                    $nextCell = $grid[$nx][$ny];

                    // 判断是否可通行(event_type不存在说明到大奖了)
                    if(!isset($nextCell['event_type'])){
                        $nextCell['event_type'] = 7;
                    }
                    if (!$visited[$nx][$ny] && (($nextCell['event_type']==7 && $grid[$nx][0]['id']<0) || $nextCell['event_type'] == 6 || $nextCell['id'] < 0)) {
                        $visited[$nx][$ny] = true;
                        $queue[] = [$nx, $ny];
                    }
                }
            }
        }

        return false; // 无法到达目标点
    }

    //
    private function secretLamp($tmpResult, $idxRows, $idxCell){
        $bakResult = $tmpResult;
        $lampData = [];

        foreach ($tmpResult as $indexRows => $floorRow){
            foreach ($floorRow as $idx => $tmpCell){
                if($floorRow[0]['event_type'] == 7){//大奖，每个格子都需要点亮
                    $tmpResult[$indexRows][$idx]['lamp'] = 1;
                    $lampData[$tmpCell['rows']][$idx+1] = 1;
                    continue;
                }
                if($tmpCell['lamp'] == 1 || $tmpCell['id'] <=0 || $tmpCell['event_type'] == 6){//已亮
                    $tmpResult[$indexRows][$idx]['lamp'] = 1;
                    $lampData[$tmpCell['rows']][$idx+1] = 1;
                }else{
                    $bakResult[$indexRows][$idx]['id'] = - $bakResult[$indexRows][$idx]['id'];

                    $isPush = $this->canReach($bakResult, $idxRows, $idxCell, $indexRows, $idx);//0,5,
                    if($isPush){
                        $tmpResult[$indexRows][$idx]['lamp'] = 1;
                        $lampData[$tmpCell['rows']][$idx+1] = 1;
                    }

                    //还原
                    $bakResult[$indexRows][$idx]['id'] = abs($bakResult[$indexRows][$idx]['id']);
                }
            }
        }
        return [$tmpResult, $lampData];
    }

    /**
     * [light_up 点亮格子]
     * @param $grid 表格(0-6 * 0-7))
     * @param $x 页面坐标
     * @param $y 页面坐标
     * @Time: 2025/3/11   11:41
     */
    function light_up(&$grid, $x, $y) {
        $rows = count($grid);
        $cols = count($grid[0]);
        $queue = [[$x, $y]]; // 维护一个队列用于BFS
        $visited = []; // 记录访问过的点

        while (!empty($queue)) {
            list($cx, $cy) = array_shift($queue);

            // 如果超出边界 或 已访问过，则跳过
            if ($cx < 0 || $cy < 0 || $cx >= $rows || $cy >= $cols || isset($visited["$cx,$cy"])) {
                continue;
            }

            // 标记为已访问，并点亮
            $visited["$cx,$cy"] = true;
            $grid[$cx][$cy]['lamp'] = 2;

            // 光线传播方向（上、下、左、右）
            $directions = [[-1, 0], [1, 0], [0, -1], [0, 1]];
            foreach ($directions as $dir) {
                $nx = $cx + $dir[0];
                $ny = $cy + $dir[1];

                // 确保不越界
                if ($nx >= 0 && $ny >= 0 && $nx < $rows && $ny < $cols) {
                    // 先点亮相邻的格子
                    $grid[$nx][$ny]['lamp'] = 2;

                    // 如果相邻格子是空的（event_type=6 或 id<0），则继续传播
                    //大奖对应列除了第一个列外，其他不存在event_type字段
                    if (isset($grid[$nx][$ny]['event_type']) && ($grid[$nx][$ny]['id'] < 0 || $grid[$nx][$ny]['event_type'] == 6)) {
                        $queue[] = [$nx, $ny];
                    }
                }
            }
        }
    }


    /*
     * 击杀奖励格式化处理
     */
    private function killRewardFormatter($childRow, $config, &$exchange, &$itemType){
        $now = tt_time();
        //击杀奖励
        foreach (['kill_reward_detail_id','kill_sp_reward_detail_id'] as $field){
            if(!empty($childRow[$field])){
                $rewardInfo = Static_Data::getRewardDetailInfo($childRow[$field]);
                $multiple = 1;
                if(!empty($monthCardRow) && in_array( $field, self::VIP_REWARD_FIELD)){//有特权加成
                    $multiple = $config['month_multiple'];
                }

                if($field == 'kill_reward_detail_id'){//指定字段可配置多个宝箱
                    foreach ($rewardInfo['awards'] as $awards){
                        if($awards[0] != 100){//资源奖励
                            tt_reward_to_exchange([$awards], $exchange);
                            continue;
                        }
                        $itemRow = Static_Data::getItemInfo($awards[1]);
                        if(empty($itemRow)){
                            continue;
                        }
                        if(empty($itemRow['drop_ids'])){//不是宝箱
                            tt_reward_to_exchange([$awards], $exchange);
                            continue;
                        }
                        $itemType = Constant_Param::ITEM_TYPE_TREASURE_AUTO;
                        $dropList = explode('|', $itemRow['drop_ids']);
                        foreach ($dropList as $dropRow){
                            list($dropId) = explode(':', $dropRow);
                            $staticDropList = Static_Data::getDropBases($dropId);
                            if(empty($staticDropList)){
                                continue;
                            }
                            foreach ($staticDropList as $staticDropRow){
                                tt_reward_to_exchange([[$staticDropRow['award_type'], $staticDropRow['award_id'], $staticDropRow['award_num']]], $exchange);
                            }
                        }
                    }
                }else{
                    tt_reward_to_exchange($rewardInfo['awards'], $exchange, $multiple);
                }
            }
        }
        if(in_array($childRow['score_type'], self::SCORE_TYPE)){
            $rankScore = $childRow['score'] + tt_rank_decimal($now);
            if($childRow['score_type']==99){
                $mu = 0;
                foreach (self::SCORE_TYPE as $scoreType){
                    if($scoreType != 99){
                        $mu ++;
                        //每个都加一次
                        $playerRankScore = $this->redis->getPlayerTeamTrainRank(C("APP_INFO.server_id"), $scoreType, $this->uid);
                        $this->redis->savePlayerTeamTrainRank(C("APP_INFO.server_id"), $scoreType, $this->uid, $rankScore+$playerRankScore);
                        M('User_Achievement')->triggerAddAchievement($this->uid, constant("Model_User_Achievement::SUBTYPE_TEAM_TRAIN_".$scoreType), 0, 0, ['num' => $childRow['score']]);
                    }
                }
                //给99加（不加成就）
                $playerRankScore = $this->redis->getPlayerTeamTrainRank(C("APP_INFO.server_id"), $childRow['score_type'], $this->uid);
                $this->redis->savePlayerTeamTrainRank(C("APP_INFO.server_id"), $childRow['score_type'], $this->uid, $rankScore*$mu+$playerRankScore);
            }else{
                $playerRankScore = $this->redis->getPlayerTeamTrainRank(C("APP_INFO.server_id"), $childRow['score_type'], $this->uid);
                $this->redis->savePlayerTeamTrainRank(C("APP_INFO.server_id"), $childRow['score_type'], $this->uid, $rankScore+$playerRankScore);
                M('User_Achievement')->triggerAddAchievement($this->uid, constant("Model_User_Achievement::SUBTYPE_TEAM_TRAIN_".$childRow['score_type']), 0, 0, ['num' => $childRow['score']]);
            }
        }
    }

    /*
     * 玩家道具数量
     */
    private function getPlayerItemNum(){
        $itemId = 0;
        $trainIds = Static_Data::getTeamTrainByLevel(self::TRAIN_TYPE[0], 2);
        foreach ($trainIds as $trainId){
            $tmpTrainRow = Static_Data::getTeamTrain($trainId);
            if(!empty($tmpTrainRow['cost'])){
                $costs = json_decode($tmpTrainRow['cost'], true);
                foreach($costs as $cost){
                    list($itemType, $tmp) = $cost;
                    if($itemType == 100){
                        $itemId = $tmp;
                        break;
                    }
                }
            }
        }
        $playerItemNum = M('User_PlayerBag')->getItemNum($itemId);
        return [$itemId, $playerItemNum];
    }

    /*
     * 红点
     */
    public function queueTeamTrain(){
        $flagList = [
            'team_train' => [
                'sp_train' => [//特训
                    'power_full' => 0,//满体力
                    'month_card' => 0,//月卡奖励
                ],
            ]
        ];
        //TODO::未实现
return $flagList;
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            return $flagList;
        }

        //特训是否满体力
        list($maxPower) = $this->getPowerMax();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_TRAIN_SECRET, true);
        $playerItemNum = M('User_PlayerBag')->getItemNum($config['item_id']);
        if($playerItemNum >= $maxPower){
            $flagList['team_train']['sp_train']['power_full'] = 1;
        }

        //每日可领取的月卡奖励
        $staticMonthCardList = Static_Data::getMonthCardList(Model_User_MonthCard::CAMP_MONTH_CARD_TYPE);
        if(!empty($staticMonthCardList)){
            $monthCardRow = current($staticMonthCardList);
            $playerMonthCardInfo = Redis('MonthCard')->getPlayerMonthCard($this->uid, $monthCardRow['id']??0, ['end_time','reward_time']);
            $todayTime = tt_today_zero();
            if(!empty($playerMonthCardInfo['end_time']) && $playerMonthCardInfo['end_time'] > $todayTime){//已买且有效
                if(!isset($playerMonthCardInfo['reward_time']) || $playerMonthCardInfo['reward_time'] < $todayTime){//今天未领取
                    $flagList['team_train']['sp_train']['month_card'] = 1;
                }
            }
        }

        M('User_Flag')->setPlayerFlag($flagList);
        return $flagList;
    }

    /**
     * [rankList 榜单列表]
     * @Time: 2025/1/15   18:10
     */
    public function rankList($type){
        $rankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TEAM_TRAIN);
        if(empty($rankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $minScore = min(array_column($rankRewardList, 'limit_num'));
        $end = max(array_keys($rankRewardList));
        $rankNum = $rankRewardList[$end]['max_rank']-1;
        //玩家排行
        $rankList = $this->redis->getPlayerTeamTrainRankList(C("APP_INFO.server_id"), $type, $rankNum);
        $rank = 0;
        $myRank = [];
        $resultRankList = [];
        if(!empty($rankList)){
            foreach ($rankList as $playerId => $score){
                $rank++;
                $score = (int)$score;
                if($score < $minScore){
                    continue;
                }
                $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $playerInfo['max_score'] = $score;
                $playerInfo['rank'] = $rank;
                if($playerId == $this->uid){
                    $myRank = $playerInfo;
                }
                $resultRankList[] = $playerInfo;
            }
        }

        if(empty($myRank)) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $playerBossMoodInfo = $this->redis->getPlayerTeamTrainRank($this->uid, $type, array('score'));
            $playerInfo['max_score'] = (int)$playerBossMoodInfo['score'];
            $playerInfo['rank'] = 0;
            $myRank = $playerInfo;
        }
        $result = array(
            'list' => $resultRankList,
            'my_rank' => $myRank,
            'min_score' => $minScore
        );
        return $result;
    }
}
