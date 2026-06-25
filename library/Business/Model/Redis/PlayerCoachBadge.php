<?php
class Model_Redis_PlayerCoachBadge extends Model_Redis_Base {
    const PLAYER_COACH_BADGE = 'player_coach_badge';
    //玩家徽章总列表redis key
    const PLAYER_COACH_BADGE_LIST_KEY = 'player_coach_badge_list';

    //徽章碎片
    const PLAYER_COACH_BADGE_PIECE = 'player_coach_badge_piece';
    //徽章碎片列表
    const PLAYER_COACH_BADGE_PIECE_LIST = 'player_coach_badge_piece_list';


    /**
     * 生成自增ID
     * @return int
     */
    public function getNewCreateId() {
        return $this->getCreateId(self::PLAYER_COACH_BADGE);
    }

 
    /**
     * @desc    获取玩家教练徽章信息
     * @param   $id         int      玩家教练徽章ID
     * @param   $fields     array    要获取的字段，空数组表示获取所有字段
     * @return  array|false          返回徽章信息数组，失败返回false
     */
    public function getPlayerCoachBadgeInfoById($id, $fields = array()) {
        $key = tt_create_rkey([self::PLAYER_COACH_BADGE, $id]);
        if (empty($fields)) {
            $result = $this->redis->hGetAll($key);
        } else {
            $result = $this->redis->hMGet($key, $fields);
        }
        return $result;
    }

    public function getPlayerCoachBadgeInfos($ids, $fields = array()) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey([self::PLAYER_COACH_BADGE, $id]);
        }
        if(empty($fields)) {
            return $this->redis->pipeline($keys, 'hGetAll');
        } else {
            return $this->redis->pipeline($keys, 'hMGet', $fields);
        }
    }

    public function setPlayerCoachBadgeInfo($id, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_COACH_BADGE, $id]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    public function addPlayerCoachBadgeList($playerId, $playerCoachBadgeId, $staticBadgeId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_COACH_BADGE_LIST_KEY, $playerId]);
        $this->redis->zAdd($key, $staticBadgeId, $playerCoachBadgeId);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    public function remPlayerCoachBadgeList($playerId, $playerCoachBadgeId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_COACH_BADGE_LIST_KEY, $playerId]);
        $this->redis->zRem($key, $playerCoachBadgeId);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    public function getPlayerCoachBadgeList($playerId) {
        $key = tt_create_rkey([self::PLAYER_COACH_BADGE_LIST_KEY, $playerId]);
        return $this->redis->zRange($key, 0, -1,  true);
    }



    public function getCoachBadgePiece($playerId, $badgeId){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_PIECE, $playerId, $badgeId));
        return  (int)$this->redis->hGet($key, 'num');
    }



    /**
     * 移除碎片
     * @param $playerId
     * @param $badgeId
     */
    public function remCoachBadgePieceList($playerId, $badgeId) {
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_PIECE_LIST, $playerId));
        $this->redis->sRem($key, $badgeId);
    }
}