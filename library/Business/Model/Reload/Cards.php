<?php
class Model_Reload_Cards extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //卡牌列表
        $cardListKey = tt_create_rkey(array(Model_Redis_Cards::PLAYER_CARD_LIST, $playerId));
        $list = $this->redis->zRevRange($cardListKey, 0, -1, true);
        if(!empty($list)){
            foreach ($list as $playerCardsId => $staticCardId){
                //玩家卡牌
                $playerCardsKey = tt_create_rkey(array(Model_Redis_Cards::TABLE_PLAYER_CARDS, $playerCardsId));
                $this->redis->expireAt($playerCardsKey, $expireTime);

                $staticCard = Static_Data::getCardInfo($staticCardId);
                $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
                $key = tt_create_rkey(array(Model_Redis_Cards::TABLE_PLAYER_TEMPLATE_MEMBER_CARD_LIST, $playerId, $cardMemberInfo['template_member_id']));
                $this->redis->expireAt($key, $expireTime);

                //卡牌生涯
                foreach ([Model_User_Cards::CAREER_TYPE_MAX, Model_User_Cards::CAREER_TYPE_TOTAL] as $type) {
                    foreach ([Model_User_Season::STAGE_TYPE_1, Model_User_Season::STAGE_TYPE_2, Model_User_Season::STAGE_TYPE_3] as $stage) {
                        $key = tt_create_rkey(array(Model_Redis_Cards::TABLE_CAREER, $playerCardsId, $type, $stage));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //卡牌专精训练
                $trainLevel = (int)$this->redis->hGet($playerCardsKey, 'train_level');
                $trainLevelKey = tt_create_rkey(array(Model_Redis_CardTrain::PLAYER_CARDS_TRAIN_LEVEL, $playerCardsId, $trainLevel));
                $this->redis->expireAt($trainLevelKey, $expireTime);

                //球员特训
                $cardTrainingCardKey = tt_create_rkey(array(Model_Redis_CardTraining::PLAYER_CARD_TRAINING_CARD, $playerCardsId));
                $this->redis->expireAt($cardTrainingCardKey, $expireTime);
                //获取球员特训区域列表
                $staticAreaList = Static_Data::getCardTrainingAreaList();
                foreach ($staticAreaList as $staticAreaRow){
                    //获取球员特训区域信息
                    $cardTrainingAttrKey = tt_create_rkey(array(Model_Redis_CardTraining::PLAYER_CARD_TRAINING_ATTR, $playerCardsId, $staticAreaRow['id']));
                    $this->redis->expireAt($cardTrainingAttrKey, $expireTime);
                }

                if(!empty($staticCard['feature_pos_num'])){//特性卡
                    for($pos=1; $pos<=$staticCard['feature_pos_num']; $pos++){
                        $key = tt_create_rkey([Model_Redis_Feature::TABLE_PLAYER_CARD_FEATURE, $playerCardsId, $pos]);
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
            }
        }
        $this->redis->expireAt($cardListKey, $expireTime);
        $this->commitMulti();

    
        //图鉴
        $cardGroupListKey = tt_create_rkey(array(Model_Redis_CardGroup::PLAYER_CARD_GROUP_LIST_KEY, $playerId));
        $cardGroupList = $this->redis->zRevRange($cardGroupListKey, 0, -1, true);
        if(!empty($cardGroupList)){
            foreach ($cardGroupList as $staticCardId => $staticCardId){
                //玩家图鉴表
                $playerCardGroupKey = tt_create_rkey(array(Model_Redis_CardGroup::PLAYER_CARD_GROUP_KEY, $playerId, $staticCardId));
                $this->redis->expireAt($playerCardGroupKey, $expireTime);
            }
        }
        $this->redis->expireAt($cardGroupListKey, $expireTime);
        $this->commitMulti();

        //玩家球员列表
        $memberListKey = tt_create_rkey(array(Model_Redis_Cards::PLAYER_CARD_MEMBER_LIST, $playerId));
        $memberList = $this->redis->sMembers($memberListKey);
        if($memberList){
            foreach ($memberList as $cardMemberId){
                $playerMemberKey = tt_create_rkey(array(Model_Redis_Cards::TABLE_PLAYER_CARD_MEMBER, $playerId, $cardMemberId));
                $this->redis->expireAt($playerMemberKey, $expireTime);
            }
            $this->redis->expireAt($memberListKey, $expireTime);
        }

        //卡牌等级列表
        $levelListKey = tt_create_rkey(array(Model_Redis_Cards::PLAYER_CARD_LEVEL_LIST, $playerId));
        $this->redis->expireAt($levelListKey, $expireTime);

        //卡牌昵称
        $nicknameListKey = tt_create_rkey([Model_Redis_Cards::PLAYER_NICKNAME_LIST, $playerId]);
        $this->redis->expireAt($nicknameListKey, $expireTime);
        $nicknameUsingListKey = tt_create_rkey([Model_Redis_Cards::PLAYER_NICKNAME_USING_LIST, $playerId]);
        $this->redis->expireAt($nicknameUsingListKey, $expireTime);
        $nicknameList = $this->redis->hGetAll($nicknameListKey);
        foreach ($nicknameList as $nicknameId => $time) {
            $nicknameKey = tt_create_rkey([Model_Redis_Cards::TABLE_PLAYER_NICKNAME, $playerId, $nicknameId]);
            $this->redis->expireAt($nicknameKey, $expireTime);
        }
        $nicknameFlagKey = tt_create_rkey([Model_Redis_Cards::PLAYER_NICKNAME_FLAG_LIST, $playerId]);
        $this->redis->expireAt($nicknameFlagKey, $expireTime);

        //卡牌专精训练位置列表
        $trainPosListKey = tt_create_rkey(array(Model_Redis_CardTrain::PLAYER_CARDS_TRAIN_POS_LIST, $playerId, Constant_Param::COMMON_CARD_TYPE));
        $this->redis->expireAt($trainPosListKey, $expireTime);
       //卡牌专精训练时间列表
        $trainTimeListKey = tt_create_rkey(array(Model_Redis_CardTrain::PLAYER_CARDS_TRAIN_TIME_LIST, $playerId, Constant_Param::COMMON_CARD_TYPE));
        $this->redis->expireAt($trainTimeListKey, $expireTime);

        //球员特训
        $cardTrainingKey = tt_create_rkey(array(Model_Redis_CardTraining::PLAYER_CARD_TRAINING, $playerId));
        $this->redis->expireAt($cardTrainingKey, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        //玩家卡牌列表
        $playerCardIdList = [];
        $start = 0;
        while(true) {
            $playerCardList = Dao("Game_PlayerCards")->query('player_id = ? and state = ?', array($playerId, 1), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardList)){
                break;
            }
            foreach ($playerCardList as $row) {
                Redis('Cards')->setPlayerCardsInfo($row['id'], $row, $expireTime, true);
                Redis('Cards')->addPlayerCardList($row['id'], $playerId, $row['card_id'], $expireTime);

                $staticCard = Static_Data::getCardInfo($row['card_id']);
                $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
                Redis('Cards')->addPlayerTemplateMemberCards($playerId, $cardMemberInfo['template_member_id'], $row['id'], $expireTime);

                if ($row['level']) {
                    Redis('Cards')->addCardsLevelList($playerId, $row['id'], $row['level'], $expireTime);
                }

                //特性
                if(!empty($staticCard['feature_pos_num'])){
                    $featureList = Dao('Game_PlayerCardFeature')->query('player_card_id=? and swallow_time=?', [$row['id'], 0], '*', 'pos asc');
                    foreach ($featureList as $featureInfo){
                        unset($featureInfo['id']);
                        Redis('Feature')->savePlayerFeature($featureInfo['player_card_id'], $featureInfo['pos'], $featureInfo, $expireTime);
                    }
                }

                $playerCardIdList[$row['id']] = $row['id'];

                //专精训练等级
                if(!empty($row['train_level']) || !empty($row['train_attr_type']) || !empty($row['train_pos'])){
                    $trainLevel = Dao("Game_PlayerCardsTrainLevel")->find("cards_id= ? and train_level =? " , array($row['id'], $row['train_level']));
                    if(!empty($trainLevel)){
                        $saveTrainLevel = $trainLevel;
                        unset($saveTrainLevel['id']);
                        Redis('CardTrain')->setCardsTrainLevelInfo($row['id'], $row['train_level'], Constant_Param::COMMON_CARD_TYPE, $saveTrainLevel, $expireTime);
                        //开启训练后没有结束
                        if(!empty($saveTrainLevel['end_time']) && empty($saveTrainLevel['finish_time'])){
                            Redis('CardTrain')->addTrainTimeList($playerId, Constant_Param::COMMON_CARD_TYPE, $row['id'], $saveTrainLevel['end_time'], $expireTime);
                        }
                    }
                }
                //专精训练槽位
                if(!empty($row['train_pos']) ){
                    Redis('CardTrain')->addTrainPosList($playerId, Constant_Param::COMMON_CARD_TYPE, $row['id'], $row['train_pos'], $expireTime);
                }

                //球员特训-专精
                $playerCardTrainingCard = Dao("Game_PlayerCardTrainingCard")->find("cards_id =? " , array($row['id']));
                if(!empty($playerCardTrainingCard)) {
                    unset($playerCardTrainingCard['id']);
                    Redis('CardTraining')->reloadPlayerTrainingCardInfo($row['id'], $playerCardTrainingCard, $expireTime);
                }

                $playerCardTrainingAttrList = Dao("Game_PlayerCardTrainingAttr")->query("cards_id =? " , array($row['id']));
                if(!empty($playerCardTrainingAttrList)) {
                    foreach ($playerCardTrainingAttrList as $playerCardTrainingAttr) {
                        unset($playerCardTrainingAttr['id']);
                        Redis('CardTraining')->setPlayerTrainingAttrInfo($row['id'], $playerCardTrainingAttr['area_id'], $playerCardTrainingAttr, $expireTime);
                    }
                }
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }


        //图鉴
        $start = 0;
        while(true) {
            $playerCardGroupList = Dao("Game_PlayerCardGroup")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($playerCardGroupList)) {
                break;
            }
            foreach ($playerCardGroupList as $groupInfo) {
                //添加玩家卡牌图鉴列表
                $cardGroupData = array(
                    'player_id' => $playerId,
                    'card_id' => $groupInfo['card_id'],
                    'num' => $groupInfo['num'],
                    'create_time' => $groupInfo['create_time'],
                );
                Redis('CardGroup')->reloadPlayerCardGroupInfo($playerId, $groupInfo['card_id'], $cardGroupData, $expireTime);
                //图鉴集合
                Redis('CardGroup')->addPlayerCardGroupList($playerId, $groupInfo['card_id'], $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //玩家球员列表
        $start = 0;
        while(true) {
            $playerCardMemberList = Dao("Game_PlayerCardMember")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($playerCardMemberList)) {
                break;
            }
            foreach ($playerCardMemberList as $playerMemberInfo) {
                $savePlayerMember = $playerMemberInfo;
                unset($savePlayerMember['id']);
                Redis('Cards')->setPlayerCardMember($playerId, $playerMemberInfo['card_member_id'], $savePlayerMember, $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //卡牌生涯
        $start = 0;
        while(true) {
            $list = Dao("Game_PlayerCardsCareer")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $item) {
                //已经删除的卡牌不加载
                if (!isset($playerCardIdList[$item['cards_id']])) {
                    continue;
                }
                unset($item['id']);
                Redis('Cards')->setCareer($item['cards_id'], $item['type'], $item['stage'], $item, $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //卡牌昵称
        $start = 0;
        $nicknameTemplateList = [];
        while(true) {
            $list = Dao("Game_PlayerNickname")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $item) {
                if (!$item['nickname_id'] || !$item['template_member_id']) {
                    continue;
                }
                unset($item['id']);
                Redis('Cards')->setNickname($playerId, $item['nickname_id'], $item, $expireTime);
                if ($item['use_time']) {
                    Redis('Cards')->setUsingNicknameList($playerId, $item['template_member_id'], $item['nickname_id'], $expireTime);
                }
                Redis('Cards')->addNicknameList($playerId, $item['nickname_id'], $item['create_time'], $expireTime);

                if (!isset($nicknameTemplateList[$item['template_member_id']])) {
                    $nicknameTemplateList[$item['template_member_id']] = $item['create_time'];
                } else {
                    if ($item['create_time'] > $nicknameTemplateList[$item['template_member_id']]) {
                        $nicknameTemplateList[$item['template_member_id']] = $item['create_time'];
                    }
                }

                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        if ($nicknameTemplateList) {
            Redis('Cards')->setNicknameFlagLists($playerId, $nicknameTemplateList, $expireTime);
            $this->commitMulti();
        }

        //球员特训-专精
        $playerCardTrainingInfo = Dao("Game_PlayerCardTraining")->find('player_id = ?', array($playerId));
        if(!empty($playerCardTrainingInfo)) {
            unset($playerCardTrainingInfo['id']);
            Redis('CardTraining')->setPlayerTrainingInfo($playerId, $playerCardTrainingInfo, $expireTime);
        }

    }
}