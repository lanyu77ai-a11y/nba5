<?php

/**
 * @Notes:称号
 * @Interface Model_User_Title
 * @author: Lvzhaoxing
 * @Time: 2023/8/11   11:27
 */
class Model_User_Title extends Model_User_Base{
    const TYPE_FREE = 1;//免费获得
    const TYPE_ACHIEVEMENT = 2;//成就获得
    const TYPE_RECHANGE = 3;//资源购买
    const TYPE_ITEM = 4;//道具
    //类型
    const TITLE_TYPE = [self::TYPE_FREE,self::TYPE_ACHIEVEMENT,self::TYPE_RECHANGE,self::TYPE_ITEM];
    //成就任务列表缓存
    public $taskList = [];
    /**
     * [getTitleList 玩家称号列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   11:28
     */
    public function getTitleList(){
        $now = tt_time();
        $obtainList = [];//获得的
        $unObtainList = [];//未获得的
        $titleBattleList = $this->getTitleBattleList($this->uid);
        $titleList = Static_Data::getTitleList();
        //获取玩家获得的称号
        $playerTitleIds = Redis('Title')->getTitleList($this->uid);
        $playerTitleList = Redis('Title')->pipeTitle($this->uid, $playerTitleIds, ['valid_time']);
        $newTitleIdKey = array_flip($playerTitleIds);
        foreach ($titleList as $key=> &$row){
            $row['task'] = [];
            if(in_array($row['id'], $playerTitleIds)){//已获得
                if((int)$playerTitleList[$newTitleIdKey[$row['id']]]['valid_time'] > $now || (!is_bool($playerTitleList[$newTitleIdKey[$row['id']]]['valid_time'])&& $playerTitleList[$newTitleIdKey[$row['id']]]['valid_time']==0)){//有效期内的
                    $obtainList[] = [
                        'id' => $row['id'],
                        'valid_time' => (int)$playerTitleList[$newTitleIdKey[$row['id']]]['valid_time'],//已购买的 显示到期时间
                    ];
                    continue;
                }
            }
            if($row['type'] == 1){//送的
                $obtainList[] = [
                    'id' => $row['id'],
                    'valid_time' => $row['valid_time'],
                ];
                continue;
            }

            if($row['type'] == 2){//成就
                $taskIds = explode('|', $row['condition']);
                if(!empty($taskIds)){
                    $tmpId = [];
                    foreach ($taskIds as $taskId){
                        $taskInfo = Static_Data::getAchievementTaskInfo($taskId);
                        if(empty($taskInfo) || empty($taskInfo['state'])){//剔除无效成就
                            continue;
                        }
                        //获取当前任务是否已完成
                        $achievementInfo = Static_Data::getAchievementInfo($taskInfo['achievement_id']);
                        if(empty($achievementInfo) || empty($achievementInfo['state'])){
                            continue;
                        }
                        $playerAchievementInfo = Redis('Achievement')->getPlayerAchievementSubTypeInfo($this->uid, $achievementInfo['subtype'], $achievementInfo['condition1'], $achievementInfo['condition2'], ['max_num']);
                        $taskInfo['current_condition_num'] = (int)$playerAchievementInfo['max_num'];//当前进度
                        $tmpId[] = $taskId;
                        $row['task'][] = $taskInfo;
                    }
                    $row['condition'] = implode('|', $tmpId);
                }
                if(empty($row['condition'])){
                    continue;
                }
            }else if($row['type'] == 3){//资源兑换类
                $cost = [[$row['cost_type'], 0, $row['cost_num']]];
                $row['task'] = tt_get_view_rewards($cost);
            }
            if(!$row['is_show']){//不展示未获得的部分字
                continue;
            }
            $newRow = [
                'id' => $row['id'],
                'valid_time' => $row['valid_time'],
                'task' => $row['task'],
            ];
            if (isset($row['condition'])) {
                $newRow['condition'] = $row['condition'];
            }
            $unObtainList[] = $newRow;
        }
        return ['title_battle_list'=>$titleBattleList['position'],'unlock_num'=>$titleBattleList['unlock_num'], 'obtain_list'=>$obtainList, 'unobtain_list'=>$unObtainList];
    }

    /**
     * [clearFlag 清除红点]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/8   17:19
     */
    public function clearFlag(){
        //清除字红点
        $playerFlagInfo = Redis('Flag')->getPlayerFlag($this->uid, ['title']);
        if(!empty($playerFlagInfo['title'])){
            $titleBattleList = $this->getTitleBattleList($this->uid);
            $flag = [
                'word' => [],//titleId红点
                'battle_num' => (int)$titleBattleList['unlock_num'],//position红点
            ];
            M('User_Flag')->triggerSetFlag(['title'=>$flag]);
        }
        return true;
    }

    /**
     * [buyTitle 购买称号]
     * @param $titleId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   16:24
     */
    public function buyTitle($titleId, $num){
        $this->addLock();
        $titleInfo = Static_Data::getTitleInfo($titleId);
        if(empty($titleInfo) || empty($titleInfo['state']) || $titleInfo['type'] != 3){
            E(Constant_Status::TITLE_NOT_EXIST);
        }
        if(empty($titleInfo['valid_time'])){//无期限的称号只能购买1个
            $num = 1;
        }
        //检测是否已购买过
        $playerTitleInfo = Redis('Title')->getTitleInfo($this->uid, $titleId, ['create_time', 'valid_time']);
        if(!empty((int)$playerTitleInfo['create_time']) && empty($titleInfo['valid_time'])){//永久的只能买一次
            E(Constant_Status::TITLE_PURCHASED);
        }

        $exchange = [];
        if(empty($titleInfo['cost_type'])){//RMB资源购买(目前没开放)
            E(Constant_Status::CONFIG_ERROR);
        }
        $cost = [[$titleInfo['cost_type'], 0, $titleInfo['cost_num']]];
        tt_cost_to_exchange($cost, $exchange);
        $result = $this->addBuyTitle($titleId, $num, $exchange);
        return $result;
    }

    /**
     * [addBuyTitle 购买成功后发货]
     * @param $titleId
     * @param $num
     * @param $exchange
     * @Author: Lvzhaoxing
     * @Time: 2023/8/24   13:11
     */
    public function addBuyTitle($titleId, $num, $exchange=[]){
        $now = tt_time();
        $titleInfo = Static_Data::getTitleInfo($titleId);
        if(empty($titleInfo) || empty($titleInfo['state'])){
            E(Constant_Status::TITLE_NOT_EXIST);
        }
        if(empty($titleInfo['valid_time'])){//无期限的称号只能购买1个
            $num = 1;
        }
        //限时的称号到期时间
        $validTime = 0;
        if(!empty($titleInfo['valid_time'])){
            $validTime = $now+(int)$titleInfo['valid_time']*$num;
        }
        //之前已获得过的时效性称号，过期：当前称号的时效时间+当前时间 ，未过期：还有多长时间过期+当前称号时效时间+当前时间
        if(!empty($playerTitleInfo['valid_time'])){
            if((int)$playerTitleInfo['valid_time'] > $now){//未过期
                $validTime = (int)$playerTitleInfo['valid_time'] - $now + $validTime;//剩余的秒数+称号的有效时间
            }
        }
        Redis('Title')->setTitleList($this->uid, $titleId, $this->playerExpireTime);
        Redis('Title')->setTitle($this->uid, $titleId, ['create_time'=>$now, 'valid_time'=>$validTime], $this->playerExpireTime);
        //添加红点
        M('User_Flag')->triggerFlag($this->uid, 'title', ['id'=>[$titleId], 'valid_time'=>$validTime]);

        $result = [];
        if ($exchange) {
            $result = M('User_Player')->exchange($exchange);
        }
        return ['exchange'=>$result];
    }

    /**
     * [queueCheckTitleProgress 进度检测（多任务均都完成）]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   16:17
     */
    public function queueCheckTitleProgress($data){
        $now = tt_time();
        $achievementId = (int)$data['achievement_id'];
        $achievementInfo = Static_Data::getAchievementInfo($achievementId);
        if(empty($achievementInfo) || empty($achievementInfo['state'])){
            return true;
        }
        if(empty($taskList)){
            $this->taskList = Static_Data::getAchievementTaskList($achievementId);
        }
        $validTaskList = [];
        //成就称号列表
        $titleList = Static_Data::getTitleByTypeList(self::TYPE_ACHIEVEMENT);
        $titleIds = array_column($titleList, 'id');
        //获取玩家获得的称号
        $playerTitleList = Redis('Title')->pipeTitle($this->uid, $titleIds, ['create_time']);
        foreach ($titleList as $key=> $titleRow){
            if(!empty($titleRow['condition'])){
                //该称号已完成
                if(!empty((int)$playerTitleList[$key]['create_time'])){
                    continue;
                }
                $taskIds = explode('|', $titleRow['condition']);
                foreach ($taskIds as $taskId){
                    if(isset($this->taskList[$taskId])){//有效的任务
                        $validTaskList[$titleRow['id']][] = $this->taskList[$taskId];//可能是多个称号关联一个成就任务情况
                    }
                }
            }
        }
        if(empty($validTaskList)){
            return true;
        }
        $titleIdList = [];//完成任务的称号ID
        $maxValidTime = 0;//最大有效期
        //获取任务与成就关系 [称号ID][成就任务ID]=成就任务
        foreach ($validTaskList as $titleId => $taskList){
            $allTaskIsFinish = true;//称号下的任务是否全部完成
            foreach ($taskList as $task){//一个称号下的所有任务
                $achievementInfo = Static_Data::getAchievementInfo($task['achievement_id']);
                if(empty($achievementInfo) || empty($achievementInfo['state'])){
                    continue;
                }
                $playerAchievementInfo = Redis('Achievement')->getPlayerAchievementSubTypeInfo($this->uid, $achievementInfo['subtype'],$achievementInfo['condition1'],$achievementInfo['condition2'], ['max_num']);
                if((int)$playerAchievementInfo['max_num'] < $task['condition_num']){//有1个未完成则未完成
                    $allTaskIsFinish = false;
                }
            }
            if($allTaskIsFinish){//已完成则发放称号
                $validTime = 0;
                $titleInfo = Static_Data::getTitleInfo($titleId);
                if(empty($titleInfo) || empty($titleInfo['state'])){
                    continue;
                }
                if(!empty($titleInfo['valid_time'])){//成就只支持1个数量级的（多个累计时长）
                    $validTime = $now+$titleId['valid_time'];
                }
                $titleIdList[] = $titleId;
                Redis('Title')->setTitleList($this->uid, $titleId, $this->playerExpireTime);
                Redis('Title')->setTitle($this->uid, $titleId, ['create_time'=>$now, 'valid_time'=>$validTime], $this->playerExpireTime);
            }
            if(!empty($titleIdList)){
                //红点
                M('User_Flag')->triggerFlag($this->uid, 'title', ['id'=>$titleIdList]);
            }
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * [getTitleBattleList 获取上阵的称号]
     * @param $playerId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   17:16
     */
    public function getTitleBattleList($playerId){
        $now = tt_time();
        $playerTitleBattleInfo = Redis('Title')->getTitleBattleInfo($playerId, ['pos_title_id_1','pos_title_id_2','pos_title_id_3','pos_title_id_4','pos_title_id_5','pos_title_id_6', 'unlock_num']);
        $playerTitleIds = [];
        $unlockNum = (int)$playerTitleBattleInfo['unlock_num'];
        unset($playerTitleBattleInfo['unlock_num']);
        foreach ($playerTitleBattleInfo as $value){
            if(empty($value)){
                continue;
            }
            $playerTitleIds[] = $value;
        }
        $newPlayerTitleIdKey = array_flip($playerTitleIds);//titleid=>索引
        //获得的称号
        $playerTitleList = Redis('Title')->pipeTitle($playerId, $playerTitleIds, ['valid_time']);
        $position = [];
        $i = 0;
        foreach ($playerTitleBattleInfo as $titleId){
            $i++;
//            $position[$i] = [];
            if(empty($titleId)){
                continue;
            }
            //获取当前称号是否已过期
            $validTime = (int)$playerTitleList[$newPlayerTitleIdKey[$titleId]]['valid_time'];
            if(!empty($validTime) && $validTime < $now){//已过期
                continue;
            }
            $titleInfo = Static_Data::getTitleInfo($titleId);
            if(empty($titleInfo) || empty($titleInfo['state'])){
                continue;
            }
            $titleInfo['valid_time'] = $validTime;
            $position[$i] = [
                'id' => $titleId,
                'valid_time' => $titleInfo['valid_time']
            ];
        }
        return ['position' => $position, 'unlock_num' => $unlockNum];
    }

    /**
     * @desc 获取上阵的称号
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getTitleBattleListByDb($playerId){
        $now = tt_time();

        $playerTitleBattleInfo = Dao('Game_PlayerTitleBattle')->find('player_id=?', $playerId, 'pos_title_id_1,pos_title_id_2,pos_title_id_3,pos_title_id_4,pos_title_id_5,pos_title_id_6,unlock_num');

        $playerTitleIds = [];
        $unlockNum = (int)$playerTitleBattleInfo['unlock_num'];
        unset($playerTitleBattleInfo['unlock_num']);
        foreach ($playerTitleBattleInfo as $value){
            if(empty($value)){
                continue;
            }
            $playerTitleIds[] = $value;
        }

        $position = [];
        $i = 0;

        if (!empty($playerTitleIds)){
            foreach ($playerTitleIds as $titleId){
                $i++;
                $playerTitleInfo = Dao('Game_PlayerTitle')->find('player_id = ? AND title_id = ?', array($playerId, $titleId), 'valid_time');


                //获取当前称号是否已过期
                $validTime = (int)$playerTitleInfo['valid_time'];
                if(!empty($validTime) && $validTime < $now){//已过期
                    continue;
                }
                $titleInfo = Static_Data::getTitleInfo($titleId);
                if(empty($titleInfo) || empty($titleInfo['state'])){
                    continue;
                }
                $titleInfo['valid_time'] = $validTime;
                $position[$i] = [
                    'id' => $titleId,
                    'valid_time' => $titleInfo['valid_time']
                ];
            }
        }

        return ['position' => $position, 'unlock_num' => $unlockNum];
    }

    /**
     * [saveTitleBattle 保存上阵的称号]
     * @param $titleId
     * @param $pos
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   17:47
     */
    public function saveTitleBattle($titleId, $pos){
        $now = tt_time();
        $postion = [
            "player_id"=>$this->uid,
            'create_time' => tt_time()
        ];
        if(empty($titleId)){//下称号
            $postion["pos_title_id_$pos"] = 0;
            $this->checkWord($pos);
            Redis('Title')->setTitleBattle($this->uid, $postion, $this->playerExpireTime);
        }else{//上称号
            $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DESIGNATION, true);
            $num = 0;//格子配置的数量
            //免费的个数
            if(isset($params['free']) && !empty($params['free'])){
                $num += (int)$params['free'];
            }
            //玩家等级解锁个数
            if(isset($params['level']) && !empty($params['level']) && is_array($params['level'])){
                $num += count($params['level']);
            }
            //vip解锁个数
            if(isset($params['vip']) && !empty($params['vip']) && is_array($params['vip'])){
                $num += count($params['vip']);
            }
            if($num != 6){//必须配置6个格子
                E(Constant_Status::PARAM_ERROR);
            }

            $titleInfo = Static_Data::getTitleInfo($titleId);
            if(empty($titleInfo) || empty($titleInfo['state'])){
                E(Constant_Status::TITLE_NOT_EXIST);
            }
            if($titleInfo['type'] != self::TYPE_FREE){//不是免费的
                $playerTitleInfo = Redis('Title')->getTitleInfo($this->uid, $titleId, ['create_time', 'valid_time']);
                if(empty($playerTitleInfo['create_time']) ||(!empty($playerTitleInfo['valid_time'])&&$playerTitleInfo['valid_time']<$now)){//未购买或已过期
                    E(Constant_Status::TITLE_NOT_BUY);
                }
            }

            //获取解锁个数
            $playerTitleBattleInfo = Redis('Title')->getTitleBattleInfo($this->uid, ['pos_title_id_1','pos_title_id_2','pos_title_id_3','pos_title_id_4','pos_title_id_5','pos_title_id_6','unlock_num']);
            $unlockedNum = (int)$playerTitleBattleInfo['unlock_num'];
            if($pos > $unlockedNum){
                E(Constant_Status::TITLE_LOCK);
            }
            //判定当前格子是否满足上阵条件(当前格子+后续格子)
            $playerTitleBattleInfo = Redis('Title')->getTitleBattleInfo($this->uid, ['pos_title_id_1','pos_title_id_2','pos_title_id_3','pos_title_id_4','pos_title_id_5','pos_title_id_6']);
            for ($m=0; $m<(int)$titleInfo['length']; $m++){//占多个格子时，需要验证多个格子是否都是空的
                $next = $pos+$m;
                if(!empty($playerTitleBattleInfo["pos_title_id_$next"]) || $next >$unlockedNum){//填充数量不满足/当前格子已被填充 || 超出已解锁格子数量
                    E(Constant_Status::TITLE_UN_BATTLE);
                }
            }
            //判定当前格子是否满足上阵条件(前置格子+当前格子)
            for($q=$pos; $q>0; $q--){//第一个格子不判定
                if(!empty($playerTitleBattleInfo["pos_title_id_$q"])){
                    $tInfo = Static_Data::getTitleInfo($playerTitleBattleInfo["pos_title_id_$q"]);
                    if($pos < $q+(int)$tInfo['length']){
                        E(Constant_Status::TITLE_OCCUPIED);
                    }
                }
            }
            //检测违禁字
            $this->checkWord($pos, $titleInfo['title']);
            //免费的上阵时加到玩家获取的列表中
            if($titleInfo['type'] == self::TYPE_FREE){
                Redis('Title')->setTitle($this->uid, $titleId, ['create_time'=>$now, 'valid_time'=>0], $this->playerExpireTime);
            }
            $postion["pos_title_id_$pos"] = $titleId;
            Redis('Title')->setTitleBattle($this->uid, $postion, $this->playerExpireTime);

            //获取最大所占格子
            $maxPos = ($pos + (int)$titleInfo['length'])-1;
            //红点
            M('User_Flag')->triggerFlag($this->uid, 'title', ['battle_num'=>$maxPos]);
        }
        return ['title_id'=>$titleId, 'pos'=>$pos];
    }

    /**
     * [queueUpdateFlag 队列更新称号红点]
     * @param $data ['id'=>[1,23],'battle_num'=>3]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/4   17:11
     */
    public function queueUpdateFlag($data){
        $titleFlag = [];
        $playerTitleFlagInfo = Redis('Flag')->getPlayerFlag($this->uid, ['title']);
        if(!empty($playerTitleFlagInfo['title'])){
            $titleFlag = json_decode($playerTitleFlagInfo['title'], true);
        }
        if(isset($data['id']) && !empty($data['id'])){
            if (!isset($titleFlag['word'])) {
                $titleFlag['word'] = [];
            }
            array_push($titleFlag['word'], ...$data['id']);
            $titleFlag['word'] = array_unique($titleFlag['word']);
        }

        if(isset($data['battle_num']) && !empty($data['battle_num'])){
            if(empty($titleFlag['battle_num'])){//第一次
                $titleFlag['battle_num'] = $data['battle_num'];
                $titleFlag['word'] = [];
            }else if(isset($titleFlag['battle_num']) && (int)$titleFlag['battle_num'] < (int)$data['battle_num']){//battle_num只记录最大占用的格子数（如已解锁4个格子，但只占用3个则battle_num=3）
                $titleFlag['battle_num'] = $data['battle_num'];
            }
        }
        if(!empty($titleFlag) && !empty($data)){
            M('User_Flag')->setPlayerFlag(['title'=>$titleFlag]);
        }
        Redis()->commitMulti();
        return ['title'=>$titleFlag];
    }

    /**
     * [initTitleUnlockNum 注册时初始称号]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/4   19:42
     */
    public function initTitleUnlockNum(){
        //解锁条件
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DESIGNATION, true);
        //免费的个数
        if(isset($params['free']) && !empty($params['free'])){
            Redis('Title')->incrTitleUnlockNum($this->uid, (int)$params['free'], $this->playerExpireTime);
            //红点（赠送的格子无红点）
            M('User_Flag')->triggerFlag($this->uid, 'title', ['word'=>[], 'battle_num'=>(int)$params['free']]);
        }
    }

    /**
     * [triggerTitleLevelUp 升级或vip升级触发解锁个数]
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2023/9/4   19:49
     */
    public function triggerTitleLevelUp($level, $field){
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DESIGNATION, true);
        if(isset($params[$field]) && !empty($params[$field])){
            if(!is_array($params[$field])){
                $params[$field] = [$params[$field]];
            }
            if(in_array($level, $params[$field])){
                Redis('Title')->incrTitleUnlockNum($this->uid, 1, $this->playerExpireTime);
            }
        }
    }

    /**
     * [checkWord 检测上阵文字是否是违禁字]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/5   16:28
     */
    private function checkWord($pos, $word=''){
        $validRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_TITLE);
        if(!empty($validRow) && empty($validRow['state'])){//不检测屏蔽字
            return true;
        }
        //剩余字是否合规
        $validWords = '';
        $playerTitleBattleInfo = Redis('Title')->getTitleBattleInfo($this->uid, ['pos_title_id_1','pos_title_id_2','pos_title_id_3','pos_title_id_4','pos_title_id_5','pos_title_id_6']);
        foreach ($playerTitleBattleInfo as $field=>$titleId){
            if($field == 'pos_title_id_'.$pos && empty($word)){//下阵时，剔除位置对应的字
                continue;
            }else if($field == 'pos_title_id_'.$pos && !empty($word)){//上阵，要填充到对应格子的字
                $validWords .= $word;
            }
            if(empty($titleId)){
                continue;
            }
            $titleInfo = Static_Data::getTitleInfo($titleId);
            $validWords .= $titleInfo['title'];
        }
        if(!empty($validWords)){
            M('User_Home')->checkMaskWord($validWords);
        }
    }
}