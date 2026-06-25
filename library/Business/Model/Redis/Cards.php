<?php
class Model_Redis_Cards extends Model_Redis_Base{
    /**
     * 玩家卡牌表
     * @var string
     */
    const TABLE_PLAYER_CARDS = 'player_cards';


    /**
     * 玩家卡牌集合
     * @var string
     */
    const PLAYER_CARD_LIST = 'player_card_list';

    /**
     * 玩家卡牌等级集合
     */
    const PLAYER_CARD_LEVEL_LIST = 'player_card_level_list';



    /**
     * 玩家最后一次刷新天赋buff
     */
    const TABLE_PLAYER_CARD_FACTORY_LIST = 'player_card_factor_list';

    /**
     * 玩家球员PID对应的卡牌数量
     */
    const TABLE_PLAYER_TEMPLATE_MEMBER_CARD_LIST = 'player_card_template_member_card_list';

    /**
     * 玩家球员信息列表
     */
    const  TABLE_PLAYER_CARD_MEMBER = 'player_card_member';

    /**
     * 玩家球员集合
     */
    const  PLAYER_CARD_MEMBER_LIST = 'player_card_member_list';

    /**
     * 联赛球队球员比赛列表(保留10场)
     */
    const SEASON_TEAM_CARD_MATCH_LIST = 'cards_season_match_list';

    /**
     * 生涯
     */
    const TABLE_CAREER = 'player_cards_career';

    /**
     * 玩家最后一次刷新专职天赋buff
     */
    const TABLE_PLAYER_CARD_DUTY_FACTORY_LIST = 'player_card_duty_factor_list';

    /**
     * 玩家最后一次刷新球星生涯天赋buff
     */
    const TABLE_PLAYER_CARD_STAR_CAREER_FACTORY_LIST = 'player_card_duty_factor_list';

    const TABLE_PLAYER_NICKNAME = 'player_nickname';
    const PLAYER_NICKNAME_LIST = 'player_nickname_list';
    const PLAYER_NICKNAME_USING_LIST = 'player_nickname_using_list';
    const PLAYER_NICKNAME_FLAG_LIST = 'player_nickname_flag_list';

    /**
     * 玩家新卡牌id
     * @return int
     */
    public function getPlayerCardsCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_CARDS);
    }


    /**
     * 获取玩家指定卡牌id
     * @param $generalId
     * @param $playerId
     * @return int|mixed
     */
    public function getPlayerCardListId($playerId, $staticCardId){
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $playerCardsList = $this->redis->zRangeByScore($listKey, $staticCardId, $staticCardId);
        if(empty($playerCardsList)){
            return 0;
        }
        return current($playerCardsList);
    }

    /**
     * 保存玩家卡牌信息
     * @param $id
     * @param $fields
     * @param $expireTime
     */
    public function setPlayerCardsInfo($id, $fields, $expireTime = 0, $isReload = false){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        if (!$isReload) {
            if (isset($fields['points_dist'])) {
                $fields['points_dist'] = json_encode($fields['points_dist']);
            }
            if (isset($fields['factor_list'])) {
                $fields['factor_list'] = json_encode($fields['factor_list']);
            }
            if (isset($fields['duty_factor_list'])) {
                $fields['duty_factor_list'] = json_encode($fields['duty_factor_list']);
            }
            if (isset($fields['star_career_factor_list'])) {
                $fields['star_career_factor_list'] = json_encode($fields['star_career_factor_list']);
            }

            //专职ＩＤ列表
            if (isset($fields['duty_ids'])) {
                $fields['duty_ids'] = json_encode($fields['duty_ids']);
            }
        }
        $this->redis->hMSet($key , $fields);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * @desc 获取玩家卡牌信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerCardsInfo($id, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        $result =  $this->getInfoByKey($key, $fields);
        $this->formatCardsInfo($result);
        return $result;
    }

    /**
     * 删除指定字段
     * @param $id
     * @param $field
     * @return void
     */
    public function hDelPlayerCardsField($id, $field) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        $this->redis->hDel($key, $field);
    }

    /**
     * 格式化卡牌数据
     * @param $playerCardsInfo
     */
    public function formatCardsInfo(&$playerCardsInfo) {
        foreach (['points_dist', 'factor_list', 'duty_factor_list', 'duty_ids', 'star_career_factor_list'] as $field) {
            if(isset($playerCardsInfo[$field])){
                $playerCardsInfo[$field] = !empty($playerCardsInfo[$field]) ? json_decode($playerCardsInfo[$field], true) : array();
            }
        }
        //卡牌皮肤已过期
        if(!empty($playerCardsInfo['skin_time']) && $playerCardsInfo['skin_time'] > 1 && $playerCardsInfo['skin_time'] < tt_time()){
            $playerCardsInfo['skin_id'] = $playerCardsInfo['skin_time'] = 0;
        }

        if (isset($playerCardsInfo['name']) && !$playerCardsInfo['name']) {
            $playerCardsInfo['name'] = '';
        }

        if (empty($playerCardsInfo['star_career_factor_list'])){
            $playerCardsInfo['star_career_factor_list'] = [];
        }
        foreach (['star', 'star_luck'] as $f){
            if(isset($playerCardsInfo[$f])){
                $playerCardsInfo[$f] = (int)$playerCardsInfo[$f];
            }
        }
    }

    /**
     * 批量获取玩家卡牌信息
     * @param $ids
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerCardsInfos($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        }
        $results = $this->redis->pipeline($keys, 'hMGet', $fields);
        if (array_intersect(['points_dist', 'factor_list', 'duty_factor_list', 'skin_time', 'name', 'duty_ids', 'star_career_factor_list'], $fields)) {
            foreach ($results as &$result) {
                $this->formatCardsInfo($result);
            }
        }
        return $results;
    }

    /**
     * @desc 删除玩家卡牌
     * @param $id
     */
    public function delPlayerCardsInfo($id){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        $this->redis->delete($key);
    }

    /**
     * 删除玩家卡牌等级列表
     * @param $playerId
     * @param $cardsId
     * @return void
     */
    public function remCardsLevelList($playerId, $cardsId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_LEVEL_LIST, $playerId));
        $this->redis->zRem($key, $cardsId);
    }

    /**
     * 添加玩家卡牌等级列表
     * @param $playerId
     * @param $cardsId
     * @param $level
     * @param $expireAtTime
     * @return void
     */
    public function addCardsLevelList($playerId, $cardsId, $level, $expireAtTime) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_LEVEL_LIST, $playerId));
        $this->redis->zAdd($key, $level, $cardsId);
        if($expireAtTime){
            $this->redis->expireAt($key, $expireAtTime);
        }
    }

    /**
     * 获取卡牌等级列表
     * @param $playerId
     * @return array|null
     */
    public function getCardsLevelList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_LEVEL_LIST, $playerId));
        return $this->redis->zRevRange($key, 0, -1, true);
    }

    /**
     * 保存玩家卡牌列表
     * @param $playerCardsId
     * @param $playerId
     * @param $staticCardId
     * @param $expireTime
     */
    public function addPlayerCardList($playerCardsId, $playerId, $staticCardId, $expireTime){
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $this->redis->zAdd($listKey, $staticCardId, $playerCardsId);
        if($expireTime){
            $this->redis->expireAt($listKey , $expireTime);
        }
    }

    /**
     * @desc 从玩家卡库删除
     * @param $playerCardsId
     * @param $playerId
     * @param $expireTime
     */
    public function remPlayerCardList($playerCardsId, $playerId, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $this->redis->zRem($key, $playerCardsId);
        if($expireTime){
            $this->redis->expireAt($key, $expireTime);
        }
    }

   



    /**
     * 获取玩家所有卡牌总数量
     * @param $playerId
     * @return int|mixed
     */
    public function getPlayerCardNum($playerId){
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $result = $this->redis->zCard($listKey);
        return $result;
    }

    /**
     * 获取玩家所有卡牌列表
     * @param $playerId
     * @param bool $withScores
     * @return int|mixed
     */
    public function getPlayerCardsList($playerId , $withScores = false){
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $result = $this->redis->zRange($listKey, 0, -1, $withScores);
        return $result;
    }

    /**
     * 获取玩家指定静态卡牌ID的卡牌列表
     * @param $playerId
     * @param $cardId
     * @return int|mixed
     */
    public function getPlayerCardIdList($playerId, $cardId){
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_LIST, $playerId));
        $result = $this->redis->zRangeByScore($listKey, $cardId, $cardId);
        return $result;
    }


    /**
     * 更新玩家卡牌的战力
     * @param int $playerId
     */
    public function triggerUpPlayerCardAbility($playerId, $playerCardsIds){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        foreach ($playerCardsIds as $playerCardsId){
            $data = array(
                'player_id' => $playerId,
                'player_cards_id' => $playerCardsId,
                'controller' => $controller,
                'action' => $action,
            );
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerCardsId, 'upPlayerCardAbility', $data);
        }
    }

    /**
     * 保存卡牌信息
     * @param $id
     * @param $score
     * @param $expireTime
     */
    public function incrPlayerCards($id, $score, $field='points',$expireTime = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        $this->redis->hIncrBy($key , $field, $score);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 重置卡牌点数
     * @param $id
     * @param $data
     * @param int $expireTime
     */
    public function setPlayerCardsPoints($id, $data, $expireTime = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS, $id));
        $this->redis->hMSet($key, $data);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 临时保存玩家最后一次刷新天赋的值（防止玩家误操作）
     * @param $playerCardId
     * @param $data
     */
    public function addPlayerLastFactoryBuff($playerCardId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, 86400);
    }

    /**
     * 获取临时保存天赋
     * @param $playerCardId
     * @return array|bool|string
     */
    public function getPlayerLastFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 保存成功删除
     * @param $playerCardId
     */
    public function delPlayerLastFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->unlink($key);
    }

    // ====== 多栏位独立暂存（新需求） ======

    /**
     * 多栏位独立暂存刷新天赋数据
     * 每个槽位独立保存，互不覆盖
     * @param $playerCardId
     * @param $cardFactorId 槽位对应的 card_factor_id，作为hash field，实现多槽位独立
     * @param $data 刷新数据
     */
    public function addPlayerLastSlotFactoryBuff($playerCardId, $cardFactorId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hSet($key, (string)$cardFactorId, json_encode($data));
        $this->redis->expire($key, 86400);
    }

    /**
     * 获取指定槽位的临时保存数据
     * @param $playerCardId
     * @param $cardFactorId
     * @return array|null
     */
    public function getPlayerLastSlotFactoryBuff($playerCardId, $cardFactorId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $val = $this->redis->hGet($key, (string)$cardFactorId);
        return $val ? json_decode($val, true) : null;
    }

    /**
     * 获取该卡牌所有槽位的临时保存数据
     * @param $playerCardId
     * @return array [cardFactorId => data, ...]
     */
    public function getAllPlayerLastSlotFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $all = $this->redis->hGetAll($key, true);
        $result = [];
        foreach ($all as $factorId => $json) {
            if (is_numeric($factorId)) {
                $result[$factorId] = json_decode($json, true);
            }
        }
        return $result;
    }

    /**
     * 删除指定槽位的临时保存数据
     * @param $playerCardId
     * @param $cardFactorId
     */
    public function delPlayerLastSlotFactoryBuff($playerCardId, $cardFactorId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hDel($key, (string)$cardFactorId);
    }

    /**
     * 新天赋接口：多栏位独立暂存刷新天赋数据
     * @param $playerCardId
     * @param $cardFactorId
     * @param $data
     */
    public function addPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hSet($key, (string)$cardFactorId, json_encode($data));
        $this->redis->expire($key, 86400);
    }

    /**
     * 新天赋接口：获取指定槽位的临时保存数据
     * @param $playerCardId
     * @param $cardFactorId
     * @return array|null
     */
    public function getPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $field = (string)$cardFactorId;
        $vals = $this->redis->hMGetByMaster($key, [$field]);
        $val = $vals[$field] ?? null;
        return $val ? json_decode($val, true) : null;
    }

    /**
     * 新天赋接口：获取该卡牌所有槽位的临时保存数据
     * @param $playerCardId
     * @return array
     */
    public function getAllPlayerNewLastSlotFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        // factor 写入主库 pipeline，读从库可能未同步，导致列表 has_temp=0
        $all = $this->redis->hGetAll($key, true);
        $result = [];
        foreach ($all as $factorId => $json) {
            if (is_numeric($factorId)) {
                $result[$factorId] = json_decode($json, true);
            }
        }
        return $result;
    }

    /**
     * 新天赋接口：删除指定槽位的临时保存数据
     * @param $playerCardId
     * @param $cardFactorId
     */
    public function delPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hDel($key, (string)$cardFactorId);
    }

    /**
     * 添加玩家球员PID对应的的玩家卡牌ID
     * @param $playerId
     * @param $templateMemberId
     * @param $playerCardsId
     * @param $expireTime
     */
    public function addPlayerTemplateMemberCards($playerId, $templateMemberId, $playerCardsId, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
        $this->redis->sAdd($key, $playerCardsId);
        if($expireTime){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 删除球员PID列表的玩家卡牌ID
     * @param $playerId
     * @param $templateMemberId
     * @param $playerCardsId
     */
    public function remPlayerTemplateMemberCards($playerId, $templateMemberId, $playerCardsId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
        $this->redis->sRem($key, $playerCardsId);
    }


    /**
     * 根据球员PID获取卡牌ID列表
     * @param $playerId
     * @param $templateMemberId
     * @return array
     */
    public function getPlayerTemplateMemberCards($playerId, $templateMemberId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
        return $this->redis->sMembers($key);
    }

    /**
     * 获取玩家球员信息
     * @param $playerId
     * @param $cardMemberId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerCardMember($playerId, $cardMemberId, array $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_MEMBER, $playerId, $cardMemberId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家球员信息
     * @param $playerId
     * @param $cardMemberId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerCardMember($playerId, $cardMemberId, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_MEMBER, $playerId, $cardMemberId));
        $this->redis->hMSet($key, $data);
        $listKey = tt_create_rkey(array(self::PLAYER_CARD_MEMBER_LIST, $playerId));
        $this->redis->sAdd($listKey, $cardMemberId);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
            $this->redis->expireAt($listKey, $expireTime);
        }
    }

    /**
     * 获取赛季卡牌数据
     * @param $seasonTeamId
     * @param $stage
     * @param $cardsId
     * @return array
     * @throws Exception
     */
    public function getSeasonTeamCardMatchList($seasonTeamId, $stage, $cardsId) {
        $key = tt_create_rkey([self::SEASON_TEAM_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
        return $this->redis->lRange($key, 0, -1);
    }

    /**
     * 卡牌赛季数据添加
     * @param $seasonTeamId
     * @param $stage
     * @param $cardsId
     * @param $hashKeys
     * @param $limit
     * @param $expireTime
     * @return void
     */
    public function pushSeasonTeamCardMatchList($seasonTeamId, $stage, $cardsId, $hashKeys, $limit, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
        $this->redis->lPush($key, json_encode($hashKeys));
        $this->redis->lTrim($key, 0, $limit - 1);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * 卡牌赛季数据继承
     * @param $seasonTeamId
     * @param $newCardsId
     * @param $oldCardsId
     * @return void
     */
    public function changeCardMatchList($seasonTeamId, $newCardsId, $oldCardsId) {
        foreach ([Model_User_Season::STAGE_TYPE_1, Model_User_Season::STAGE_TYPE_2, Model_User_Season::STAGE_TYPE_3] as $stage) {
            $key = tt_create_rkey([self::SEASON_TEAM_CARD_MATCH_LIST, $seasonTeamId, $stage, $newCardsId]);
            $oldKey = tt_create_rkey([self::SEASON_TEAM_CARD_MATCH_LIST, $seasonTeamId, $stage, $oldCardsId]);
            $this->redis->rename($oldKey, $key);
        }
    }

    /**
     * 卡牌赛季比赛数据
     * @param $cardsId
     * @param $seasonTeamId
     * @return void
     */
    public function delCardMatchList($seasonTeamId, $cardsId) {
        //卡牌3个大阶段[常规赛，季中赛，季后赛]
        foreach ([Model_User_Season::STAGE_TYPE_1, Model_User_Season::STAGE_TYPE_2, Model_User_Season::STAGE_TYPE_3] as $stage) {
            $key = tt_create_rkey([self::SEASON_TEAM_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
            $this->redis->delete($key);
        }
    }

    /**
     * 获取玩家球员列表
     * @param $playerId
     * @return array
     */
    public function getCardMemberIdList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_MEMBER_LIST, $playerId));
        return $this->redis->sMembers($key);
    }

    /**
     * 批量获取卡牌球员信息
     * @param $playerId
     * @param $staticCardMemberIds
     * @param $field
     * @return array
     * @throws Exception
     */
    public function mGetCardMember($playerId, $staticCardMemberIds, $field) {
        $keys = array();
        foreach ($staticCardMemberIds as $staticCardMemberId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_CARD_MEMBER, $playerId, $staticCardMemberId));
        }
        return $this->redis->pipeline($keys, 'hGet', $field);
    }

    public function setCareer($cardsId, $type, $stage, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_CAREER, $cardsId, $type, $stage));
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getCareer($cardsId, $type, $stage, $hashKeys) {
        $key = tt_create_rkey(array(self::TABLE_CAREER, $cardsId, $type, $stage));
        return $this->redis->hMGet($key, $hashKeys);
    }

    public function getCareers($cardsId, $typeStages) {
        $keys = [];
        foreach ($typeStages as $typeStage) {
            $keys[] = tt_create_rkey(array(self::TABLE_CAREER, $cardsId, $typeStage[0], $typeStage[1]));
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    public function incrCareer($cardsId, $type, $stage, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_CAREER, $cardsId, $type, $stage));
        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function delCareer($cardsId, $type, $stage) {
        $key = tt_create_rkey(array(self::TABLE_CAREER, $cardsId, $type, $stage));
        $this->redis->delete($key);
    }

    /**
     * 获取临时保存天赋
     * @param $playerCardId
     * @return array|bool|string
     */
    public function getPlayerLastDutyFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_DUTY_FACTORY_LIST, $playerCardId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 保存成功删除
     * @param $playerCardId
     */
    public function delPlayerLastDutyFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_DUTY_FACTORY_LIST, $playerCardId));
        $this->redis->unlink($key);
    }

    /**
     * 临时保存玩家最后一次刷新天赋的值（防止玩家误操作）
     * @param $playerCardId
     * @param $data
     */
    public function addPlayerLastDutyFactoryBuff($playerCardId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_DUTY_FACTORY_LIST, $playerCardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, 86400);
    }

    /**
     * 获取临时保存天赋
     * @param $playerCardId
     * @return array|bool|string
     */
    public function getPlayerLastStarCareerFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_STAR_CAREER_FACTORY_LIST, $playerCardId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 保存成功删除
     * @param $playerCardId
     */
    public function delPlayerLastStarCareerFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_STAR_CAREER_FACTORY_LIST, $playerCardId));
        $this->redis->unlink($key);
    }

    /**
     * 临时保存玩家最后一次刷新天赋的值（防止玩家误操作）
     * @param $playerCardId
     * @param $data
     */
    public function addPlayerLastStarCareerFactoryBuff($playerCardId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARD_STAR_CAREER_FACTORY_LIST, $playerCardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, 86400);
    }

    public function getNicknameList($playerId)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_LIST, $playerId]);
        return $this->redis->hGetAll($key);
    }

    public function addNicknameList($playerId, $nicknameId, $time, $expireAtTime)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_LIST, $playerId]);
        $this->redis->hSet($key, $nicknameId, $time);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getUsingNicknameList($playerId, $templateMemberIds = [])
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_USING_LIST, $playerId]);
        return $this->getInfoByKey($key, $templateMemberIds);
    }

    public function delUsingNicknameList($playerId, $templateMemberId, $expireAtTime)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_USING_LIST, $playerId]);
        $this->redis->hDel($key, $templateMemberId);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function setUsingNicknameList($playerId, $templateMemberId, $nicknameId, $expireAtTime)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_USING_LIST, $playerId]);
        $this->redis->hSet($key, $templateMemberId, $nicknameId);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getNickname($playerId, $nicknameId, $fields)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_NICKNAME, $playerId, $nicknameId]);
        return $this->redis->hMGet($key, $fields);
    }

    public function setNickname($playerId, $nicknameId, $fields, $expireAtTime)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_NICKNAME, $playerId, $nicknameId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getNicknameFlagList($playerId)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_FLAG_LIST, $playerId]);
        return $this->redis->hGetAll($key);
    }

    public function setNicknameFlagList($playerId, $templateMemberId, $time, $expireAtTime)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_FLAG_LIST, $playerId]);
        $this->redis->hSet($key, $templateMemberId, $time);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function setNicknameFlagLists($playerId, $templateMemberList, $expireAtTime)
    {
        $key = tt_create_rkey([self::PLAYER_NICKNAME_FLAG_LIST, $playerId]);
        $this->redis->hMSet($key, $templateMemberList);
        $this->redis->expireAt($key, $expireAtTime);
    }
}
