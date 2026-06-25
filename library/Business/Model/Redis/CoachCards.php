<?php
class Model_Redis_CoachCards extends Model_Redis_Base{
    /**
     * 玩家卡牌表
     * @var string
     */
    const TABLE_PLAYER_COACH_CARDS = 'player_coach_cards';


    /**
     * 玩家卡牌集合
     * @var string
     */
    const PLAYER_COACH_CARD_LIST = 'player_coach_card_list';

    /**
     * 玩家卡牌等级集合
     */
    const PLAYER_COACH_CARD_LEVEL_LIST = 'player_coach_card_level_list';

   
   

    /**
     * 玩家最后一次刷新天赋buff
     */
    const TABLE_PLAYER_COACH_CARD_FACTORY_LIST = 'player_coach_card_factor_list';

    /**
     * 玩家球员PID对应的卡牌数量
     */
    const TABLE_PLAYER_COACH_TEMPLATE_MEMBER_CARD_LIST = 'player_coach_card_template_member_card_list';

    /**
     * 玩家球员信息列表
     */
    const  TABLE_PLAYER_COACH_CARD_MEMBER = 'player_coach_card_member';

    /**
     * 玩家球员集合
     */
    const  PLAYER_COACH_CARD_MEMBER_LIST = 'player_coach_card_member_list';

    /**
     * 联赛球队球员比赛列表(保留10场)
     */
    const SEASON_TEAM_COACH_CARD_MATCH_LIST = 'coach_cards_season_match_list';

    /**
     * 生涯
     */
    const TABLE_COACH_CAREER = 'player_coach_cards_career';

    /**
     * 玩家教练进修信息
     */
    const PLAYER_COACH_FURTHER_INFO = 'player_coach_further';
    /**
     * 玩家进修详情
     */
    const TABLE_PLAYER_COACH_FURTHER_DETAIL = 'player_coach_further_detail';


    /**
     * 玩家新卡牌id
     * @return int
     */
    public function getPlayerCardsCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_COACH_CARDS);
    }


    /**
     * 获取玩家指定卡牌id
     * @param $playerId
     * @param $staticCoachCardId
     * @return int|mixed
     */
    public function getPlayerCardListId($playerId, $staticCoachCardId){
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
        $playerCardsList = $this->redis->zRangeByScore($listKey, $staticCoachCardId, $staticCoachCardId);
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
        if (!$isReload) {
            if (isset($fields['duty_ids'])) {
                $fields['duty_ids'] = json_encode($fields['duty_ids']);
            }

            if (isset($fields['player_badge_ids'])) {
                $fields['player_badge_ids'] = json_encode($fields['player_badge_ids']);
            }
        }
          // 处理player_badge_ids的null值，统一转换为空数组
        if (array_key_exists('player_badge_ids', $fields) && is_null($fields['player_badge_ids'])) {
            $fields['player_badge_ids'] = json_encode([]);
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
        $result =  $this->getInfoByKey($key, $fields);
        foreach (['player_badge_ids'] as $field) {
            if(isset($result[$field])){
                $result[$field] = !empty($result[$field]) ? json_decode($result[$field], true) : array();
            }
        }

        return $result;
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
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc 删除玩家卡牌
     * @param $id
     */
    public function delPlayerCardsInfo($id){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
        $this->redis->delete($key);
    }

    /**
     * 删除玩家卡牌等级列表
     * @param $playerId
     * @param $cardsId
     * @return void
     */
    public function remCardsLevelList($playerId, $cardsId) {
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_LEVEL_LIST, $playerId));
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
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_LEVEL_LIST, $playerId));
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
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_LEVEL_LIST, $playerId));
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
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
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
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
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
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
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
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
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
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_LIST, $playerId));
        $result = $this->redis->zRangeByScore($listKey, $cardId, $cardId);
        return $result;
    }

    /**
     * 增加玩家卡牌点数
     * @param $id
     * @param $addPoints
     * @param $expireTime
     */
    public function addPlayerCardsPoints($id, $addPoints, $expireTime = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
        $this->redis->hIncrBy($key , 'points', $addPoints);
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARDS, $id));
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, 86400);
    }

    /**
     * 获取临时保存天赋
     * @param $playerCardId
     * @return array|bool|string
     */
    public function getPlayerLastFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_FACTORY_LIST, $playerCardId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 保存成功删除
     * @param $playerCardId
     */
    public function delPlayerLastFactoryBuff($playerCardId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_FACTORY_LIST, $playerCardId));
        $this->redis->unlink($key);
    }

    /**
     * 添加玩家球员PID对应的的玩家卡牌ID
     * @param $playerId
     * @param $templateMemberId
     * @param $playerCardsId
     * @param $expireTime
     */
    public function addPlayerTemplateMemberCards($playerId, $templateMemberId, $playerCardsId, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
        $this->redis->sRem($key, $playerCardsId);
    }


    /**
     * 根据球员PID获取卡牌ID列表
     * @param $playerId
     * @param $templateMemberId
     * @return array
     */
    public function getPlayerTemplateMemberCards($playerId, $templateMemberId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_TEMPLATE_MEMBER_CARD_LIST, $playerId, $templateMemberId));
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_MEMBER, $playerId, $cardMemberId));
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
        $key = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_MEMBER, $playerId, $cardMemberId));
        $this->redis->hMSet($key, $data);
        $listKey = tt_create_rkey(array(self::PLAYER_COACH_CARD_MEMBER_LIST, $playerId));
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
        $key = tt_create_rkey([self::SEASON_TEAM_COACH_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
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
        $key = tt_create_rkey([self::SEASON_TEAM_COACH_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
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
            $key = tt_create_rkey([self::SEASON_TEAM_COACH_CARD_MATCH_LIST, $seasonTeamId, $stage, $newCardsId]);
            $oldKey = tt_create_rkey([self::SEASON_TEAM_COACH_CARD_MATCH_LIST, $seasonTeamId, $stage, $oldCardsId]);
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
            $key = tt_create_rkey([self::SEASON_TEAM_COACH_CARD_MATCH_LIST, $seasonTeamId, $stage, $cardsId]);
            $this->redis->delete($key);
        }
    }

    /**
     * 获取玩家球员列表
     * @param $playerId
     * @return array
     */
    public function getCardMemberIdList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_MEMBER_LIST, $playerId));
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
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_COACH_CARD_MEMBER, $playerId, $staticCardMemberId));
        }
        return $this->redis->pipeline($keys, 'hGet', $field);
    }

    public function setCareer($cardsId, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_COACH_CAREER, $cardsId));
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getCareer($cardsId, $hashKeys = []) {
        $key = tt_create_rkey(array(self::TABLE_COACH_CAREER, $cardsId));
        if (!$hashKeys) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $hashKeys);
        }
    }

    public function incrCareer($cardsId, $hashKeys, $expireAtTime = 0) {
        $key = tt_create_rkey(array(self::TABLE_COACH_CAREER, $cardsId));
        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
        if ($expireAtTime) {
            $this->redis->expireAt($key, $expireAtTime);
        }
    }

    public function delCareer($cardsId) {
        $key = tt_create_rkey(array(self::TABLE_COACH_CAREER, $cardsId));
        $this->redis->delete($key);
    }

    /**
     * 玩家教练进修数据
     * @param $playerId
     * @param $playerCardsId
     * @param $coachFurtherId
     * @return array|bool|int|string
     */
    public function getPlayerCoachFurtherInfo($playerId, $playerCardsId, $coachFurtherId) {
        $key = tt_create_rkey([self::PLAYER_COACH_FURTHER_INFO, $playerId, $playerCardsId, $coachFurtherId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家进修信息
     * @param $playerId
     * @param $playerCardsId
     * @param $coachFurtherId
     * @param $info
     * @param $expireAtTime
     * @return void
     */
    public function setPlayerCoachFurtherInfo($playerId, $playerCardsId, $coachFurtherId, $data, $expireAtTime, $incrLevel = 1) {
        $key = tt_create_rkey([self::PLAYER_COACH_FURTHER_INFO, $playerId, $playerCardsId, $coachFurtherId]);
        if($incrLevel){
            foreach (['level', 'reset_times'] as $field) {
                if(!empty($data[$field])) {
                    $this->redis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 获取玩家进修详情
     * @param $playerId
     * @param $playerCardsId
     * @param $coachFurtherDetailId
     * @param $resetTimes
     * @return array|bool|int|string
     */
    public function getPlayerCoachFurtherDetailInfo($playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes) {
        $key = tt_create_rkey([self::TABLE_PLAYER_COACH_FURTHER_DETAIL, $playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家进修详情
     * @param $playerId
     * @param $playerCardsId
     * @param $coachFurtherDetailId
     * @param $resetTimes
     * @param $info
     * @param $expireAtTime
     * @return void
     */
    public function setPlayerCoachFurtherDetailInfo($playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes, $info, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_COACH_FURTHER_DETAIL, $playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes]);
        $this->redis->hMSet($key, $info);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 重置清除数据
     * @param $playerId
     * @param $playerCardsId
     * @param $coachFurtherDetailId
     * @param $resetTimes
     * @return void
     */
    public function delPlayerCoachFurtherDetailInfo($playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes) {
        $key = tt_create_rkey([self::TABLE_PLAYER_COACH_FURTHER_DETAIL, $playerId, $playerCardsId, $coachFurtherDetailId, $resetTimes]);
        $this->redis->delete($key);
    }

    /**
     * @desc 修复player_coach_cards中player_badge_ids为null的数据
     * 使用scan + pipeline分批处理
     * @param int $scanBatchSize 每次scan获取的key数量
     * @return array ['total' => 总扫描数, 'fixed' => 修复数]
     */
    public function repairPlayerCardsBadgeIds($scanBatchSize = 1000) {
        $keyPattern = tt_create_rkey([self::TABLE_PLAYER_COACH_CARDS, '*']);
        $fixedCount = 0;
        $totalCount = 0;

        $iterator = null;
        do {
            // 使用 scan 分批获取所有匹配的 keys
            $keys = $this->redis->scan($iterator, $keyPattern, $scanBatchSize);

            if (empty($keys)) {
                continue;
            }

            // 使用 pipeline 批量获取所有 key 的 player_badge_ids 字段
            $results = $this->redis->pipeline($keys, 'hGet', 'player_badge_ids');

            $needUpdateKeys = [];

            foreach ($keys as $index => $key) {
                $totalCount++;

                $badgeIds = $results[$index] ?? null;

                // 检查 player_badge_ids 字段是否为 null、'null'（字符串）或空字符串
                if ($badgeIds === null || $badgeIds === 'null' || $badgeIds === '') {
                    $needUpdateKeys[$key] = $badgeIds;
                }
            }

            // 批量更新需要修复的 keys
            if (!empty($needUpdateKeys)) {
                $updateKeys = array_keys($needUpdateKeys);
                $this->redis->pipeline($updateKeys, 'hSet', 'player_badge_ids', json_encode([]));
                $fixedCount += count($needUpdateKeys);
            }

        } while ($iterator != 0);

        return ['total' => $totalCount, 'fixed' => $fixedCount];
    }
}