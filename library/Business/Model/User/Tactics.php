<?php
//战术
class Model_User_Tactics extends Model_User_Base{

    public function __construct() {
        parent::__construct();
    }

    /**
     * 战术类型
     * @var array
     */
    public $tacticsType = array(
        1=>'offense',
        2=>'defense'
    );

    /**
     * 战术风格
     */
    public $tacticsStyleList = array(
        1=>'进攻风格',
        2=>'防守风格',
        3=>'前场篮板',
        4=>'后场篮板',
    );

    /**
     * 玩家使用战术
     * @param $staticAttackId
     * @param $type
     * @param int $level
     * @return int
     */
    public function useTacticsWithLevel($staticTacticsId, $type, $level = 1){
        $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $staticTacticsId, array('level'));
        if(empty($playerTacticsInfo['level'])){
            E(Constant_Status::TACTICS_LOCKED);
        }
        $data = array(
            'player_id'=>$this->uid,
            'tactics_id'=>$staticTacticsId,
            'type'=>$type ,
            'level'=>$level,
        );
        Redis('Tactics')->setPlayerTacticsInfo($this->uid, $staticTacticsId, $data, $this->playerExpireTime);
        return $staticTacticsId;
    }

    /**
     * 更新使用战术
     * @param $staticTacticsId
     * @param $playerLineUpId
     * @return array
     * @throws Exception
     */
    public function useTactics($staticTacticsId , $playerLineUpId){
        $this->addLock();
        $staticTactics = Static_Data::getTacticsInfo($staticTacticsId);
        if(!$staticTactics){
            E(Constant_Status::PARAM_ERROR);
        }
        $lineUpInfo = Redis('Lineup')->getLineupInfo($playerLineUpId);
        //更新战术
        if(empty($lineUpInfo['player_id']) || $lineUpInfo['player_id'] != $this->uid || empty($lineUpInfo['type'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //战术使用中
        if(isset($lineUpInfo[$this->tacticsType[$staticTactics['type']]."_tactic"])){
            if($lineUpInfo[$this->tacticsType[$staticTactics['type']]."_tactic"] == $staticTacticsId){
                E(Constant_Status::LINEUP_TACTICS_USEING);
            }
        }
        $this->useTacticsWithLevel($staticTacticsId , $staticTactics['type']);
        Redis('Lineup')->setLineupInfo($playerLineUpId, array($this->tacticsType[$staticTactics['type']]."_tactic" => $staticTacticsId), $this->playerExpireTime);
        $result = array(
            'static_tactics_id'=>$staticTacticsId,
            'lineup_id'=>$playerLineUpId,
        );

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_USE_TACTICS_REFER => 1,
            Constant_Param::ACTIVITY_USE_TACTICS_TIMES => 1,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_USE_TACTICS_REFER => [$staticTactics['type'], $staticTacticsId],
        ], tt_monday_date_format());

        $lineUpInfo[$this->tacticsType[$staticTactics['type']]."_tactic"] = $staticTacticsId;
        //战术
        $tacticAdditionArr = M('User_CoachLineup')->getTacticAdditionArr($this->uid, $playerLineUpId, array(), $lineUpInfo);

        if (!empty($tacticAdditionArr['lineup_cards_tactic_arr'])){
            //更新阵容位置卡牌
            foreach ($tacticAdditionArr['lineup_cards_tactic_arr'] as $_pos => $updateLineupCardsRow){
                //教练战术加成
                Redis('CoachLineup')->setLineupCardsInfo($playerLineUpId, $_pos, $updateLineupCardsRow, $this->playerExpireTime);
            }
        }
        //总战术加成
        Redis('CoachLineup')->setLineupInfo($playerLineUpId, $tacticAdditionArr['lineup_tactic_addition_arr'], $this->playerExpireTime);
        return $result;
    }

    /**
     * 战术列表
     * @param int $type
     * @param int $lineUpId：指定阵容Id
     * @return array
     * @throws Exception
     */
    public function getTacticsList($type = 1 , $lineUpId = 0){
        $list = array();
        $specTacticsId = $hasInUse = 0;
        if($lineUpId){
            $lineUp = Redis('Lineup')->getLineupInfo($lineUpId);
            if(empty($lineUp['player_id']) || $lineUp['player_id'] != $this->uid){
                E(Constant_Status::PARAM_ERROR);
            }
            if(isset($lineUp[$this->tacticsType[$type].'_tactic']) && $lineUp[$this->tacticsType[$type].'_tactic']){
                $specTacticsId =  $lineUp[$this->tacticsType[$type].'_tactic'];
            }
        }
        //本类型所有战术列表
        $tacticsList = Static_Data::getCardTacticsList($type);
        $count = 0;
        foreach($tacticsList as $row){
            $staticTacticsId = $row['id'];
            //正在使用中的阵容
            $inUse = 0;
            $level = 0;
            $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $staticTacticsId, array('level'));
            if(!empty($playerTacticsInfo['level'])){
                if($specTacticsId && $staticTacticsId == $specTacticsId){
                    $inUse = 1;
                    $hasInUse = 1;
                }
                $level = (int)$playerTacticsInfo['level'];
            }
            $staticTactics = Static_Data::getTacticsInfo($staticTacticsId);

            $temp = array(
                'id'=>$staticTacticsId,
                'type'=>$type,
                'in_use'=>$inUse,
                'is_selected'=>$inUse,
                'is_unlock' => empty($playerTacticsInfo['level']) ? 0 : 1,
                'level'=>$level,
                'poss' => $row['poss'],
                'unlock_cost' => empty($row['unlock_cost']) ? [] : tt_get_view_rewards(json_decode($row['unlock_cost'], true)),
                'name'=>$staticTactics['name'],
                'description'=>$staticTactics['description'],
            );
            $list[$count] = $temp;
            $count ++;
        }
        if($list){
            if(!$hasInUse){
                $list[0]['is_selected'] = 1;
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /*
     * 解锁战术
     */
    public function unlockTactics($tacticsId){
        $this->addLock();
        $taticsRow = Static_Data::getTacticsInfo($tacticsId);
        if(empty($taticsRow['unlock_cost'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $tacticsId, ['level']);
        if(!empty($playerTacticsInfo['level'])){
            E(Constant_Status::TACTICS_UNLOCKED);
        }

        //解锁
        Redis('Tactics')->setPlayerTacticsInfo($this->uid, $tacticsId, ['level' => 1], $this->playerExpireTime);

        //扣资源
        $exchange = [];
        $exchangeResult = [];
        tt_cost_to_exchange(json_decode($taticsRow['unlock_cost'], true), $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult
        ];
    }

    /**
     * 战术首页
     * 单个战术详情
     * @param int $type
     * @param int $lineUpId
     * @param int $staticAttackId
     * @return array
     * @throws Exception
     */
    public function getTacticsInfo($type =1 , $lineUpId =0 , $tacticsId = 0){
        //指定战术
        if($tacticsId){
            //指定战术
            $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $tacticsId);
        }else{
            //指定阵容战术
            if($lineUpId){
                $lineUp = Redis('Lineup')->getLineupInfo($lineUpId);
                if(empty($lineUp['player_id']) || $lineUp['player_id'] != $this->uid){
                    E(Constant_Status::PARAM_ERROR);
                }
                if(isset($lineUp[$this->tacticsType[$type].'_tactic']) && $lineUp[$this->tacticsType[$type].'_tactic']){
                    $tacticsId =  $lineUp[$this->tacticsType[$type].'_tactic'];
                    $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $tacticsId);
                }
            }
        }
        //没有指定战术, 按本类型第一个战术指定
        if(!$tacticsId){
            $typeAttackList = Static_Data::getCardTacticsList($type);
            $currStaticAttack = current($typeAttackList);
            $tacticsId = $currStaticAttack['id'];
            $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $tacticsId);
        }

        $level = $playerTacticsInfo['level'] ?? 1;
        $tacticsRow = Static_Data::getTacticsInfo($tacticsId);
        $tacticsLevelRow = Static_Data::getTacticsLevelInfo($tacticsId , $level);
        $nextTacticsLevelRow = Static_Data::getTacticsLevelInfo($tacticsId, $level +1);
        $maxLevel = Static_Data::getTacticsMaxLevel($tacticsId);

        $result = array(
            'max_level'=>$maxLevel,
            'tactics_info'=>array(
                'tactics_id'=>$tacticsId,
                'type'=>$tacticsRow['type'],
                'name'=>$tacticsRow['name'],
                'description'=>$tacticsRow['description'],
                'level'=>$level,
                'buff_title'=>$tacticsLevelRow['buff_title'],
                'debuff_title'=>$tacticsLevelRow['debuff_title'],
            ),
        );
        if($nextTacticsLevelRow){
            $result['next_level_tactics'] =array(
                'level'=>$level + 1,
                'cost'=>$nextTacticsLevelRow['cost'],
                'buff_title'=>$nextTacticsLevelRow['buff_title'],
                'debuff_title'=>$nextTacticsLevelRow['debuff_title'],
            );
        }
        return $result;
    }


    /**
     * 玩家战术升级
     * @param $tacticsId
     * @return array|int
     * @throws Exception
     */
    public function upgrade($tacticsId){
        $this->addLock();
        $staticTactics = Static_Data::getTacticsInfo($tacticsId);
        if(empty($staticTactics)){
            E(Constant_Status::PARAM_ERROR);
        }

        //玩家战术集合
        $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $tacticsId, ['level']);
        if(empty($playerTacticsInfo['level'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $tacticsLevelRow = Static_Data::getTacticsLevelInfo($tacticsId, $playerTacticsInfo['level'] + 1);
        //已经是最大等级
        if(!$tacticsLevelRow){
            E(Constant_Status::LINEUP_TACTICS_MAX_LEVEL);
        }

        //升级
        $exchangeResult = array();
        if($tacticsLevelRow['cost']){
            $exchange = array();
            tt_cost_to_exchange($tacticsLevelRow['cost'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $newLevel = $playerTacticsInfo['level'] + 1;
        //更新战术等级和经验值
        Redis('Tactics')->setPlayerTacticsInfo($this->uid, $tacticsId, array(
            'level'=>$newLevel), $this->playerExpireTime);
        $result = array(
            'new_level'=>$newLevel,
            'upgrade_title'=>$tacticsLevelRow['upgrade_title'],
            'exchange' =>$exchangeResult,
        );
        $nowTime = tt_time();
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_TACTICS_UPGRADE_REFER => 1,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_TACTICS_UPGRADE_REFER => $newLevel,
        ]);

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_PLAYER_TACTICS_MAX => $newLevel,
        ], $this->uid, tt_time());
        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'tactics');
        return $result;
    }


    /**
     * 重置玩家战术等级
     * @param $staticTacticsId
     * @return array
     * @throws Exception
     */
    public function levelReset($staticTacticsId){
        $this->addLock();
        $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $staticTacticsId);
        if(empty($playerTacticsInfo['level'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $staticTactics = Static_Data::getTacticsInfo($staticTacticsId);
        if(empty($staticTactics)){
            E(Constant_Status::PARAM_ERROR);
        }
        //单独配置
        $paramId = Constant_Param::SOLID_PARAMETER_TACTICS_RESET;
        $config = Static_Data::getParam($paramId, true);
        if(empty($config['mini_level']) || empty($config['cost_type'])  || empty($config['cost_type'])  || empty($config['ratio'])  || empty($config['return_item_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if($playerTacticsInfo['level'] < $config['mini_level']){
            E(Constant_Status::LINEUP_TACTICS_RESET_LEVEL_SHORT);
        }

        //计算返还资源
        $rewards = [];
        $tacticsList = Static_Data::getCardTacticsList($staticTactics['type']);
        foreach ($tacticsList as $tacticsRow){
            if($tacticsRow['level'] <= $playerTacticsInfo['level'] && !empty($tacticsRow['cost'])){
                tt_reward_to_count_gather(json_decode($tacticsRow['cost'], true), $rewards);
            }
        }
        $tmpRewards = [];
        foreach ($rewards as &$reward){
            list($itemType, $itemId, $itemNum) = $reward;
            if(!empty($itemNum)){
                array_push($tmpRewards, [$itemType, $itemId, (int)($itemNum*$config['ratio'])]);
            }
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($config['cost_type'], 0, abs($config['cost']) )), $exchange);
        if(!empty($tmpRewards)){
            tt_reward_to_exchange($tmpRewards, $exchange);
        }

        $exchangeResult = M("User_Player")->exchange($exchange);
        //更新战术等级和经验值
        Redis('Tactics')->setPlayerTacticsInfo($this->uid, $staticTacticsId, ['level'=>1], $this->playerExpireTime);
        //日志库记录
        M('Common_Tracer')->trace(Model_Common_Tracer::TACTICS_LEVEL_RESET, $this->uid, $playerTacticsInfo['level'] , $staticTacticsId);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'tactics');
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 判断玩家是否可以一键使用战术经验道具
     * @return mixed
     */
    public function getOneKeyFalg(){
        //$userVip = M("User_Player")->getPlayerVip();
        //$oneKeyFlag = M('User_PlayerVipPrivilege')->vvip(Model_User_PlayerVipPrivilege::VIP_TYPE_ONE_KEY_USE_ATTACK_ITEM, $userVip);
        return 1;//(int)$oneKeyFlag;
    }

    /**
     * 查找是否有未使用的战术道具
     */
    public function getTacticsItemFlag($playerId = 0){
        if(!$playerId){
            $playerId = $this->uid;
        }
        $flag = 0;
        $attacKItemList = Static_Data::getTacticsExpItemList();
        if($attacKItemList){
            foreach ($attacKItemList as $row) {
                $bagInfo = Redis('PlayerBag')->getBagInfo($playerId, $row['id'], ['num','is_del']);
                if(!empty($bagInfo['num'])){
                    $flag = 1;
                    break;
                }
            }
        }
        return $flag;
    }


    /**
     * 战术风格列表
     * @param $playerLineUpId
     * @return array
     * @throws Exception
     */
    public function styleList($playerLineUpId){
        $lineUpInfo = Redis('Lineup')->getLineupInfo($playerLineUpId);
        if(empty($lineUpInfo['player_id']) || $lineUpInfo['player_id'] != $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = array();
        $useStyleList = !empty($lineUpInfo['tactic_style'])?json_decode($lineUpInfo['tactic_style'], true):array();
        foreach ($this->tacticsStyleList as $type =>$typeName){
            $list = array();
            $typeList = Static_Data::getTacticsStyleListByType($type);
            foreach ($typeList as $row){
                $list[] = array(
                    'id'=>$row['id'],
                    'type'=>$row['type'],
                    'name'=>$row['name'],
                    'description'=>$row['description'],
                    'is_use'=>isset($useStyleList[$type]) && $useStyleList[$type] == $row['id']?1:0,
                );
            }
            $result[] = array(
                'type'=>$type,
                'type_name'=>$typeName,
                'list'=>$list,
            );
        }
        return $result;
    }

    /**
     * 战术风格列表
     * @param $playerLineUpId
     * @return array
     * @throws Exception
     */
    public function useStyle($playerLineUpId, $type, $styleId){
        $lineUpInfo = Redis('Lineup')->getLineupInfo($playerLineUpId);
        if(empty($lineUpInfo['player_id']) || $lineUpInfo['player_id'] != $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        $useStyleList = !empty($lineUpInfo['tactic_style'])?json_decode($lineUpInfo['tactic_style'], true):array();
        if(isset($useStyleList[$type]) && $useStyleList[$type] == $styleId){
            E(Constant_Status::TACTICS_STYLE_USEING);
        }
        $staticStyle = Static_Data::getTacticsStyleById($styleId);
        if(empty($staticStyle) || empty($staticStyle['type']) || $staticStyle['type'] != $type){
            E(Constant_Status::PARAM_ERROR);
        }
        $useStyleList[$type] = $styleId;
        Redis('Lineup')->setLineupInfo($playerLineUpId, array('tactic_style'=>json_encode($useStyleList)), $this->playerExpireTime);
        $nowTime = tt_time();
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_TACTICS_STYLE_REFER => 1,
            Constant_Param::ACTIVITY_TACTICS_STYLE_TIMES => 1,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_TACTICS_STYLE_REFER => [$staticStyle['type'], $styleId],
        ]);
        $result = array(
            'style_id'=>$styleId,
        );
        //战术风格不影响阵容战力
        return $result;
    }

    /**
     * @desc 更新战术可升级红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){

    }


    //检查更新红点
    public function checkAddTacticsFlag($upgradeId){
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['tactics']);
        if(empty($playerFlagInfo['tactics'])){
            M("User_Flag")->triggerSetFlag(['tactics'=>$upgradeId]);
        }
    }

}