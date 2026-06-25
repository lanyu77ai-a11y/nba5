<?php
/**
 * 赛季全明星
 */
class Model_Redis_SeasonAllStar extends Model_Redis_Base {
    //竞价表
    const TABLE_AUCTION = 'season_allstar_auction';

    const TABLE_LINEUP = 'season_allstar_lineup';

    const TABLE_PLAYER_LINEUP = 'player_season_allstar_lineup';

    const TABLE_DATE = 'player_season_allstar_date';

    //竞价玩家列表
    const AUCTION_LIST = 'season_allstar_auction_list';

    const AUCTION_LOG_LIST = 'season_allstar_auction_log_list';

    const SQUAD_RANK_LIST = 'season_allstar_squad_rank_list';
    const SQUAD_LIST = 'season_allstar_squad_list';
    const VOTE_LIST = 'season_allstar_vote_list';

    public function setAuction($seasonId, $playerId, $fields, $expireTime)
    {
        $key = tt_create_rkey([self::TABLE_AUCTION, $seasonId, $playerId]);
        $this->solidRedis->hMSet($key, $fields);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function hIncrByAuction($seasonId, $playerId, $fields)
    {
        $key = tt_create_rkey([self::TABLE_AUCTION, $seasonId, $playerId]);
        foreach ($fields as $field => $value) {
            $this->solidRedis->hIncrBy($key, $field, $value);
        }
    }

    public function getAuction($seasonId, $playerId, $fields)
    {
        $key = tt_create_rkey([self::TABLE_AUCTION, $seasonId, $playerId]);
        return $this->solidRedis->hMGet($key, $fields);
    }

    public function addAuctionPlayer($seasonId, $playerId, $time, $expireTime)
    {
        $key = tt_create_rkey([self::AUCTION_LIST, $seasonId]);
        $this->solidRedis->zAdd($key, $time, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getAuctionLastPlayer($seasonId)
    {
        $key = tt_create_rkey([self::AUCTION_LIST, $seasonId]);
        return current($this->solidRedis->zRevRange($key, 0, 0));
    }

    public function addAuctionLog($seasonId, $data, $expireTime)
    {
        $key = tt_create_rkey([self::AUCTION_LOG_LIST, $seasonId]);
        $this->solidRedis->lPush($key, json_encode($data));
        $this->solidRedis->lTrim($key, 0, 20);
        $this->redis->expire($key , $expireTime);
    }

    public function getAuctionLog($seasonId)
    {
        $key = tt_create_rkey([self::AUCTION_LOG_LIST, $seasonId]);
        return $this->solidRedis->lRange($key, 0, -1);
    }

    public function addSquadRankList($seasonId, $division, $rankList, $expireTime)
    {
        $key = tt_create_rkey([self::SQUAD_RANK_LIST, $seasonId, $division]);
        foreach ($rankList as $pcid => $value) {
            $this->solidRedis->zAdd($key, $value, $pcid);
        }
        $this->solidRedis->expire($key, $expireTime);
    }

    public function addSquadRank($seasonId, $division, $score, $pcid)
    {
        $key = tt_create_rkey([self::SQUAD_RANK_LIST, $seasonId, $division]);
        $this->solidRedis->zIncrBy($key, $score, $pcid);
    }

    public function getSquadRankList($seasonId, $division)
    {
        $key = tt_create_rkey([self::SQUAD_RANK_LIST, $seasonId, $division]);
        return $this->solidRedis->zRevRange($key, 0, -1, true);
    }

    public function setSquadList($seasonId, $division, $fields, $expireTime)
    {
        $key = tt_create_rkey([self::SQUAD_LIST, $seasonId, $division]);
        $this->solidRedis->hMSet($key, $fields);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getSquadList($seasonId, $division, $fields = [])
    {
        $key = tt_create_rkey([self::SQUAD_LIST, $seasonId, $division]);
        return $this->getInfoByKey($key, $fields, true);
    }

    public function setPlayerLineup($seasonId, $playerId, $fields, $expireTime)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_LINEUP, $seasonId, $playerId]);
        $this->solidRedis->hMSet($key, $fields);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getPlayerLineup($playerId, $seasonId, $fields)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_LINEUP, $playerId, $seasonId]);
        return $this->solidRedis->hMGet($key, $fields);
    }

    public function getPlayerLineups($seasonId, $playerIds, $fields)
    {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_LINEUP, $playerId, $seasonId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function setLineup($seasonId, $fields, $expireTime)
    {
        $key = tt_create_rkey([self::TABLE_LINEUP, $seasonId]);
        $this->solidRedis->hMSet($key, $fields);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getLineup($seasonId, $fields)
    {
        $key = tt_create_rkey([self::TABLE_LINEUP, $seasonId]);
        return $this->solidRedis->hMGet($key, $fields);
    }

    public function setDate($playerId, $date, $fields, $expireTime)
    {
        $key = tt_create_rkey([self::TABLE_DATE, $playerId, $date]);
        $this->solidRedis->hMSet($key, $fields);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getDate($playerId, $date, $fields)
    {
        $key = tt_create_rkey([self::TABLE_DATE, $playerId, $date]);
        return $this->solidRedis->hMGet($key, $fields);
    }

    public function addVote($seasonId, $division, $playerId, $addNum, $expireTime)
    {
        $key = tt_create_rkey([self::VOTE_LIST, $seasonId, $division]);
        $this->solidRedis->zIncrBy($key, $addNum, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getVotePlayerList($seasonId, $division)
    {
        $key = tt_create_rkey([self::VOTE_LIST, $seasonId, $division]);
        return $this->solidRedis->zRevRange($key, 0, -1);
    }
}
