<?php
//玩家教练卡牌
class Model_Reload_CoachCards extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //教练卡牌列表
        $coachCardListKey = tt_create_rkey(array(Model_Redis_CoachCards::PLAYER_COACH_CARD_LIST, $playerId));
        $list = $this->redis->zRevRange($coachCardListKey, 0, -1, true);
        if(!empty($list)){
            foreach ($list as $playerCoachCardsId => $staticCoachCardId){
                //玩家卡牌
                $playerCoachCardsKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_CARDS, $playerCoachCardsId));
                $this->redis->expireAt($playerCoachCardsKey, $expireTime);
                $staticCard = Static_Data::getCoachCardInfo($staticCoachCardId);

                //教练进修
                $furtherId = (int)$this->redis->hGet($playerCoachCardsKey, 'further_id');
                if(!empty($furtherId)){
                    $coachFurtherList = Static_Data::getCoachFurtherList($staticCard['quality']);
                    $playerCurrentCoachFurtherInfo = Static_Data::getCoachFurtherInfo($furtherId);
                    $playerFurtherStage = $playerCurrentCoachFurtherInfo['stage'] ?? 1;
                    foreach ($coachFurtherList as $coachFurtherId) {
                        $staticCoachFurtherInfo = Static_Data::getCoachFurtherInfo($coachFurtherId);
                        if($staticCoachFurtherInfo['stage'] > $playerFurtherStage) {
                            break;
                        }
                        $playerCoachFurtherKey = tt_create_rkey(array(Model_Redis_CoachCards::PLAYER_COACH_FURTHER_INFO, $playerId, $playerCoachCardsId, $coachFurtherId));
                        $this->redis->expireAt($playerCoachFurtherKey, $expireTime);

                        $resetTimes = (int)$this->redis->hGet($playerCoachFurtherKey, 'reset_times');
                        $staticCoachFurtherDetailList = Static_Data::getCoachFurtherDetailList($coachFurtherId);
                        foreach ($staticCoachFurtherDetailList as $staticCoachFurtherDetailId) {
                            $playerCoachFurtherDetailKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_FURTHER_DETAIL, $playerId, $playerCoachCardsId, $staticCoachFurtherDetailId, $resetTimes));
                            $this->redis->expireAt($playerCoachFurtherDetailKey, $expireTime);
                        }
                    }
                }

                $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
                $coachTemplateKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_TEMPLATE_MEMBER_CARD_LIST, $playerId, $cardMemberInfo['template_member_id']));
                $this->redis->expireAt($coachTemplateKey, $expireTime);

                //卡牌生涯
                $coachCareerKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_COACH_CAREER, $playerCoachCardsId));
                $this->redis->expireAt($coachCareerKey, $expireTime);

            }
        }
        $this->redis->expireAt($coachCardListKey, $expireTime);
        $this->commitMulti();

        //教练碎片列表
        $coachPieceListKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_CARD_MEMBER_PIECE_LIST, $playerId));
        $coachPieceList = $this->redis->sMembers($coachPieceListKey);
        foreach ($coachPieceList as $staticCardMemberId) {
            //玩家卡牌碎片
            $playerCoachCardPieceKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_CARD_MEMBER_PIECE, $playerId, $staticCardMemberId));
            $this->redis->expireAt($playerCoachCardPieceKey, $expireTime);
        }
        $this->redis->expireAt($coachPieceListKey, $expireTime);
        $this->commitMulti();

        //图鉴
        $coachCardGroupListKey = tt_create_rkey(array(Model_Redis_CoachCardGroup::PLAYER_COACH_CARD_GROUP_LIST_KEY, $playerId));
        $coachCardGroupList = $this->redis->zRevRange($coachCardGroupListKey, 0, -1, true);
        if(!empty($coachCardGroupList)){
            foreach ($coachCardGroupList as $staticCardId => $staticCardId){
                //玩家图鉴表
                $playerCardGroupKey = tt_create_rkey(array(Model_Redis_CoachCardGroup::PLAYER_COACH_CARD_GROUP_KEY, $playerId, $staticCardId));
                $this->redis->expireAt($playerCardGroupKey, $expireTime);
            }
        }
        $this->redis->expireAt($coachCardGroupListKey, $expireTime);
        //玩家教练球员列表
        $coachMemberListKey = tt_create_rkey(array(Model_Redis_CoachCards::PLAYER_COACH_CARD_MEMBER_LIST, $playerId));
        $coachMemberList = $this->redis->sMembers($coachMemberListKey);
        if($coachMemberList){
            foreach ($coachMemberList as $cardMemberId){
                $playerCoachMemberKey = tt_create_rkey(array(Model_Redis_CoachCards::TABLE_PLAYER_COACH_CARD_MEMBER, $playerId, $cardMemberId));
                $this->redis->expireAt($playerCoachMemberKey, $expireTime);
            }
            $this->redis->expireAt($coachMemberListKey, $expireTime);
        }
        $this->commitMulti();

        //教练卡牌等级列表
        $coachLevelListKey = tt_create_rkey(array(Model_Redis_CoachCards::PLAYER_COACH_CARD_LEVEL_LIST, $playerId));
        $this->redis->expireAt($coachLevelListKey, $expireTime);

        //教练卡牌昵称：暂无


        $this->commitMulti();
    }


    /**
     *  登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        //玩家教练卡牌列表
        $playerCoachCardIdList = [];
        $start = 0;
        while(true) {
            $playerCoachCardList = Dao("Game_PlayerCoachCards")->query('player_id = ? and state = ?', array($playerId, 1), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCoachCardList)){
                break;
            }
            foreach ($playerCoachCardList as $row) {
                Redis('CoachCards')->setPlayerCardsInfo($row['id'], $row, $expireTime, true);
                Redis('CoachCards')->addPlayerCardList($row['id'], $playerId, $row['card_id'], $expireTime);

                $staticCoachCard = Static_Data::getCoachCardInfo($row['card_id']);
                $cardMemberInfo = Static_Data::getCardMemberInfo($staticCoachCard['card_member_id']);
                Redis('CoachCards')->addPlayerTemplateMemberCards($playerId, $cardMemberInfo['template_member_id'], $row['id'], $expireTime);

                if ($row['level']) {
                    Redis('CoachCards')->addCardsLevelList($playerId, $row['id'], $row['level'], $expireTime);
                }
                $playerCoachCardsId = $row['id'];

                //教练进修
                if ($row['further_id']) {
                    $playerCoachFurtherList = Dao("Game_PlayerCoachCards")->querySql('select  * from player_coach_further where  player_id = ? and player_coach_cards_id = ?', array($playerId, $row['id']));
                    if(!empty($playerCoachFurtherList)){
                        foreach ($playerCoachFurtherList as $playerCoachFurther){
                            $saveCoachFurther = $playerCoachFurther;
                            unset($saveCoachFurther['id']);
                            Redis('CoachCards')->setPlayerCoachFurtherInfo($playerId, $playerCoachCardsId, $saveCoachFurther['further_id'], $saveCoachFurther, $expireTime, 0);

                            $staticCoachFurtherDetailList = Static_Data::getCoachFurtherDetailList($saveCoachFurther['further_id']);
                            $staticCoachFurtherDetailStr = implode(',', $staticCoachFurtherDetailList);

                            $resetTimes = !empty($saveCoachFurther['reset_times'])?$saveCoachFurther['reset_times']:0;
                            $playerCoachFurtherDetailList = Dao("Game_PlayerCoachCards")->querySql("SELECT *  FROM `player_coach_further_detail` WHERE player_id = $playerId AND player_coach_cards_id= $playerCoachCardsId AND reset_times = $resetTimes  AND state = 1 AND further_detail_id IN ( $staticCoachFurtherDetailStr )");
                            if(!empty($playerCoachFurtherDetailList)){
                                foreach ($playerCoachFurtherDetailList as $playerCoachFurtherDetail){
                                    $saveCoachFurtherDetail = $playerCoachFurtherDetail;
                                    unset($saveCoachFurtherDetail['id']);
                                    Redis('CoachCards')->setPlayerCoachFurtherDetailInfo($playerId, $playerCoachCardsId, $saveCoachFurtherDetail['further_detail_id'], $resetTimes, $saveCoachFurtherDetail, $expireTime);
                                }
                            }
                        }
                    }
                }

                $playerCoachCardIdList[$row['id']] = $row['id'];

                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //教练卡牌碎片
        $start = 0;
        while(true) {
            $playerCoachCardPieceList = Dao("Game_PlayerCoachCardMemberPiece")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCoachCardPieceList)){
                break;
            }
            foreach ($playerCoachCardPieceList as $pieceInfo) {
                Redis('CoachCards')->addCardPiece($playerId, $pieceInfo['card_member_id'], $pieceInfo['num'], $expireTime, true);
                if (!empty($pieceInfo['num'])) {
                    Redis('CoachCards')->addCardPieceList($playerId, $pieceInfo['card_member_id'], $expireTime);
                    $this->commitMulti();
                }
            }
            $start += self::PAGE_LIMIT;
        }

        //教练图鉴
        $start = 0;
        while(true) {
            $playerCoachCardGroupList = Dao("Game_PlayerCoachCardGroup")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($playerCoachCardGroupList)) {
                break;
            }
            foreach ($playerCoachCardGroupList as $groupInfo) {
                //添加玩家教练卡牌图鉴列表
                $cardGroupData = array(
                    'player_id' => $playerId,
                    'card_id' => $groupInfo['card_id'],
                    'num' => $groupInfo['num'],
                    'create_time' => $groupInfo['create_time'],
                );
                Redis('CoachCardGroup')->reloadPlayerCoachCardGroupInfo($playerId, $groupInfo['card_id'], $cardGroupData, $expireTime);
                //图鉴集合
                Redis('CoachCardGroup')->addPlayerCoachCardGroupList($playerId, $groupInfo['card_id'], $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //玩家教练球员列表
        $start = 0;
        while(true) {
            $playerCoachCardMemberList = Dao("Game_PlayerCoachCardMember")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($playerCoachCardMemberList)) {
                break;
            }
            foreach ($playerCoachCardMemberList as $playerMemberInfo) {
                $savePlayerMember = $playerMemberInfo;
                unset($savePlayerMember['id']);
                Redis('CoachCards')->setPlayerCardMember($playerId, $playerMemberInfo['card_member_id'], $savePlayerMember, $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        $start = 0;
        while(true) {
            $list = Dao("Game_PlayerCoachCardsCareer")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                if (!isset($playerCoachCardIdList[$row['id']])) {
                    continue;
                }
                $id = $row['id'];
                unset($row['id']);
                Redis('CoachCards')->setCareer($id, $row, $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }

        //教练卡牌昵称：暂无


    }
}
