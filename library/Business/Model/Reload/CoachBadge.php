<?php
class Model_Reload_CoachBadge extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //玩家教练徽章总列表
        $playerCoachBadgeListKey = tt_create_rkey([Model_Redis_PlayerCoachBadge::PLAYER_COACH_BADGE_LIST_KEY, $playerId]);
        $this->redis->expireAt($playerCoachBadgeListKey, $expireTime);

        $coachBadgeList = $this->redis->zRange($playerCoachBadgeListKey, 0, -1, false);
        if (!empty($coachBadgeList)) {
            foreach ($coachBadgeList as $playerCoachBadgeId) {
                //玩家教练徽章详细信息
                $playerCoachBadgeKey = tt_create_rkey([Model_Redis_PlayerCoachBadge::PLAYER_COACH_BADGE, $playerCoachBadgeId]);
                $this->redis->expireAt($playerCoachBadgeKey, $expireTime);
            }
        }

        //徽章碎片列表
        $playerBadgePieceListKey = tt_create_rkey([Model_Redis_PlayerCoachBadge::PLAYER_COACH_BADGE_PIECE_LIST, $playerId]);
        $this->redis->expireAt($playerBadgePieceListKey, $expireTime);

        //从碎片列表中获取玩家拥有的徽章碎片
        $coachBadgePieceList = $this->redis->sMembers($playerBadgePieceListKey);
        if (!empty($coachBadgePieceList)) {
            foreach ($coachBadgePieceList as $badgeId) {
                //教练徽章碎片
                $playerCoachBadgePieceKey = tt_create_rkey([Model_Redis_PlayerCoachBadge::PLAYER_COACH_BADGE_PIECE, $playerId, $badgeId]);
                $this->redis->expireAt($playerCoachBadgePieceKey, $expireTime);
            }
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_PlayerCoachBadge $redisPlayerCoachBadge */
        $redisPlayerCoachBadge = Redis('PlayerCoachBadge');

        //一次性加载玩家徽章完整信息，包括详细信息和列表
        $start = 0;
        while (true) {
            $playerBadgeList = Dao("Game_PlayerCoachBadge")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerBadgeList)) {
                break;
            }

            foreach ($playerBadgeList as $row) {
                if (empty($row['player_id']) || empty($row['badge_id'])) {
                    continue;
                }
                $badgeId = $row['badge_id'];
                $playerCoachBadgeId = $row['id'];
                //加载玩家教练徽章详细信息
                $redisPlayerCoachBadge->setPlayerCoachBadgeInfo($playerCoachBadgeId, $row, $expireTime);
                 //加载玩家教练徽章列表
                $redisPlayerCoachBadge->addPlayerCoachBadgeList($playerId, $playerCoachBadgeId, $badgeId, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //加载玩家徽章碎片数据
        $start = 0;
        while (true) {
            $playerBadgePieceList = Dao("Game_PlayerCoachBadgePiece")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerBadgePieceList)) {
                break;
            }

            foreach ($playerBadgePieceList as $row) {
                if (empty($row['player_id']) || empty($row['badge_id'])) {
                    continue;
                }
                $badgeId = $row['badge_id'];
                $pieceNum = isset($row['num']) ? $row['num'] : 0;

                if ($pieceNum > 0) {
                    //加载教练徽章碎片详细信息
                    $redisPlayerCoachBadge->addCoachBadgePiece($playerId, $badgeId, $pieceNum, $expireTime);
                    //加载教练徽章碎片列表
                    $redisPlayerCoachBadge->addCoachBadgePieceList($playerId, $badgeId, $expireTime);
                }
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}
