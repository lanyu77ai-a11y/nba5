<?php
//玩家卡牌专精训练
class Model_Redis_CardTrain extends Model_Redis_Base {
    //卡牌培养等级数据(reload)
    const PLAYER_CARDS_TRAIN_LEVEL = 'player_cards_train_level';

    //训练槽位列表(reload)
    const PLAYER_CARDS_TRAIN_POS_LIST = 'player_cards_train:pos_list';

    //训练中的卡牌列表(reload)
    const PLAYER_CARDS_TRAIN_TIME_LIST = 'player_cards_train:time_list';


    //卡牌培养数据
    public function getCardsTrainInfo($cardsId, $cardType, $fields = array()) {
        if($cardType == Constant_Param::COMMON_CARD_TYPE){
            $key = tt_create_rkey(array(Model_Redis_Cards::TABLE_PLAYER_CARDS, $cardsId));
        }
        $result = $this->getInfoByKey($key, $fields);
        return $result;
    }

    //卡牌培养数据
    public function setCardsTrainInfo($cardsId, $cardType, $fields, $expireTime) {
        if($cardType == Constant_Param::COMMON_CARD_TYPE){
            $key = tt_create_rkey(array(Model_Redis_Cards::TABLE_PLAYER_CARDS, $cardsId));
        }
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //卡牌培养等级数据
    public function getCardsTrainLevelInfo($cardsId, $level, $cardType, $fields = array()) {
        if($cardType == Constant_Param::COMMON_CARD_TYPE){
            $key = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_LEVEL, $cardsId, $level));
        }
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //卡牌培养等级数据
    public function setCardsTrainLevelInfo($cardsId, $level, $cardType, $fields, $expireTime) {
        if($cardType == Constant_Param::COMMON_CARD_TYPE){
            $key = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_LEVEL, $cardsId, $level));
        }
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }


    //删除等级key
    public function deleteCardsTrainLevelKey($cardsId, $level, $cardType) {
        if($cardType == Constant_Param::COMMON_CARD_TYPE){
            $key = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_LEVEL, $cardsId, $level));
        }
        $this->redis->delete($key);
    }

    //获取玩家已使用槽位数量
    public function getTrainPosNum($playerId, $cardType) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, $cardType));
        return (int)$this->redis->zCard($listKey);
    }

    //玩家训练列表++
    public function addTrainPosList($playerId, $cardType, $cadrsId, $pos, $expireTime) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, $cardType));
        $this->redis->zAdd($listKey, $pos, $cadrsId);
        if($expireTime > 0) {
            $this->redis->expireAt($listKey, $expireTime);
        }
    }

    //训练结束时间
    public function getTrainPosById($playerId, $cardType, $cadrsId) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, $cardType));
        $score = (int)$this->redis->zScore($listKey, $cadrsId);
        return $score;
    }

    //训练--
    public function remTrainPosById($playerId, $cardType, $cadrsId, $expireTime) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, $cardType));
        $this->redis->zRem($listKey, $cadrsId);
        if($expireTime > 0) {
            $this->redis->expireAt($listKey, $expireTime);
        }
    }

    //获取玩家已使用槽位列表
    public function getTrainPosList($playerId, $cardType) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, $cardType));
        $list = $this->redis->zRange($listKey,0, -1, true);
        return $list;
    }

    //玩家训练结束时间列表++
    public function addTrainTimeList($playerId, $cardType, $cadrsId, $endTime, $expireTime) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, $cardType));
        $this->redis->zAdd($listKey, $endTime, $cadrsId);
        if($expireTime > 0) {
            $this->redis->expireAt($listKey, $expireTime);
        }
    }

    //玩家训练结束时间列表--
    public function remTrainTimeList($playerId, $cardType, $cadrsId, $expireTime) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, $cardType));
        $this->redis->zRem($listKey, $cadrsId);
        if($expireTime > 0) {
            $this->redis->expireAt($listKey, $expireTime);
        }
    }

    //训练结束时间
    public function getTrainTimeListById($playerId, $cardType, $cadrsId) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, $cardType));
        $score = (int)$this->redis->zScore($listKey, $cadrsId);
        return $score;
    }

    //正在训练的数量
    public function getTrainingNum($playerId, $cardType) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, $cardType));
        return (int)$this->redis->zCard($listKey);
    }

    //正在训练的列表
    public function getTrainingList($playerId, $cardType) {
        $listKey = tt_create_rkey(array(self::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, $cardType));
        $list = $this->redis->zRevRange($listKey, 0, -1, true);
        return $list;
    }

}
