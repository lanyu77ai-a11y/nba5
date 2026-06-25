<?php
class Model_Reload_TriggerGift extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $addList = Redis('ActivityTriggerGift')->getPlayerTypeTriggerGiftList($playerId, 0);
        $playerListkey = tt_create_rkey([Model_Redis_ActivityTriggerGift::PLAYER_TYPE_TRIGGER_GIFT_LIST, $playerId]);
        if($addList){
            $this->redis->expireAt($playerListkey, $expireTime);
            foreach ($addList as $id){
                $idKey = tt_create_rkey([Model_Redis_ActivityTriggerGift::TABLE_PLAYER_TRIGGER_GIFT, $playerId, $id]);
                $this->redis->expireAt($idKey, $expireTime);
            }
        }
        $this->commitMulti();

        //修复1.0数据
        foreach (array(Model_User_ActivityTriggerGift::TRIGGER_TYPE_LEVEL,Model_User_ActivityTriggerGift::TRIGGER_TYPE_ABILITY,Model_User_ActivityTriggerGift::TRIGGER_TYPE_STAGE) as $oldType){
            $typeRowList = Static_Data::getTypeTriggerGiftList($oldType, 0);
            if($typeRowList){
                foreach ($typeRowList as $typeRow){
                    $typeIdKey = tt_create_rkey([Model_Redis_ActivityTriggerGift::TABLE_PLAYER_TRIGGER_GIFT, $playerId, $typeRow['id']]);
                    $playerTriggerGift =  $this->redis->hGetAll($typeIdKey);
                    if(empty($playerTriggerGift['create_time'])){
                        continue;
                    }
                    $this->redis->expireAt($typeIdKey, $expireTime);
                    $addScore = !empty($playerTriggerGift['buy_time'])?-$playerTriggerGift['buy_time']:$playerTriggerGift['create_time'] + $typeRow['expire_seconds'];
                    Redis('ActivityTriggerGift')->addPlayerTypeTriggerGiftList($playerId, $typeRow['id'], $addScore, $expireTime);
                    $playerTypekey = tt_create_rkey([Model_Redis_ActivityTriggerGift::PLAYER_TYPE_TRIGGER_GIFT, $playerId, $typeRow['type'], $typeRow['sub_type']]);
                    $typeNum = $this->redis->hGet($playerTypekey, 'num');
                    if(empty($typeNum)){
                        Redis('ActivityTriggerGift')->setPlayerTypeTriggerGiftInfo($playerId, $typeRow['type'], $typeRow['sub_type'], array('num'=>1), $expireTime);
                    }
                }

            }
        }
        $this->commitMulti();

        $typeList = Static_Data::getTriggerGifTypeList();
        if($typeList){
            foreach ($typeList as $type=>$subList){
                foreach ($subList as $subType){
                    $playerTypekey = tt_create_rkey([Model_Redis_ActivityTriggerGift::PLAYER_TYPE_TRIGGER_GIFT, $playerId, $type, $subType]);
                    $num = (int)$this->redis->hGet($playerTypekey, 'num');
                    if($num > 0){
                        $this->redis->expireAt($playerTypekey, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $default = 0;
        $today = date("Ymd");
        $week = tt_monday_date_format().'0';
        $month = date("Ym");
        $batchNos = array($default, $today, $week, $month);
        $batchNoStr = implode(',', $batchNos);
        $playerTypeTriggerGiftList = Dao("Game_PlayerTypeTriggerGift")->querySql("SELECT *  FROM `player_type_trigger_gift` WHERE player_id = $playerId AND batch_no IN ( $batchNoStr )");
        if(!empty($playerTypeTriggerGiftList)){
            foreach ($playerTypeTriggerGiftList as $typeInfo){
                $saveInfo = $typeInfo;
                unset($saveInfo['id']);
                Redis('ActivityTriggerGift')->setPlayerTypeTriggerGiftInfo($playerId, $typeInfo['type'], $typeInfo['sub_type'], $saveInfo, $expireTime);
            }
        }
        $this->commitMulti();

        $playerTriggerList = Dao("Game_PlayerTriggerGift")->query('player_id=? ', [$playerId]);
        foreach ($playerTriggerList as $playerTriggerInfo){
            unset($playerTriggerInfo['id']);
            //Redis('ActivityTriggerGift')->setPlayerTriggerGiftIdList($playerId, $playerTriggerInfo['trigger_gift_id'], $expireTime);
            Redis('ActivityTriggerGift')->setPlayerTriggerGift($playerId, $playerTriggerInfo['trigger_gift_id'], $playerTriggerInfo, $expireTime);
            $score = !empty($playerTriggerInfo['buy_time'])?-$playerTriggerInfo['buy_time']:$playerTriggerInfo['create_time'] + 86400* 2;
            Redis('ActivityTriggerGift')->addPlayerTypeTriggerGiftList($playerId, $playerTriggerInfo['trigger_gift_id'], $score, $expireTime);
            $staticTrigger = Static_Data::getTriggerGift($playerTriggerInfo['trigger_gift_id']);
            //修复1.0数据
            if(!empty($staticTrigger['type']) && in_array($staticTrigger['type'], array(Model_User_ActivityTriggerGift::TRIGGER_TYPE_LEVEL,Model_User_ActivityTriggerGift::TRIGGER_TYPE_ABILITY,Model_User_ActivityTriggerGift::TRIGGER_TYPE_STAGE))){
                $playerTypeInfo = Redis('ActivityTriggerGift')->getPlayerTypeTriggerGiftInfo($playerId, $staticTrigger['type'], $staticTrigger['sub_type']);
                if(empty($playerTypeInfo['num'])){
                    Redis('ActivityTriggerGift')->setPlayerTypeTriggerGiftInfo($playerId, $staticTrigger['type'], $staticTrigger['sub_type'], array('num'=>1), $expireTime);
                }
            }
        }
        $this->commitMulti();
    }
}