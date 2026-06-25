<?php
class Model_Redis_FantasyMemberMatch extends Model_Redis_CrossBase {
    const MEMBER_MATCH_KEY = 'fantasy_member_match';

    const MEMBER_MATCH_LIST_KEY = 'fantasy_member_match_list';

    public function getMemberMatchInfo($memberId, $matchId, $fields) {
        $key = tt_create_rkey([self::MEMBER_MATCH_KEY, $memberId, $matchId]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function getMemberMatchInfos($memberMatches, $fields) {
        $keys = [];
        foreach ($memberMatches as $memberId => $matchId) {
            $keys[] = tt_create_rkey([self::MEMBER_MATCH_KEY, $memberId, $matchId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function setMemberMatchInfo($memberId, $matchId, $fields, $expireAtTime = 0) {
        $key = tt_create_rkey([self::MEMBER_MATCH_KEY, $memberId, $matchId]);
        $this->crossRedis->hMSet($key, $fields);
        if ($expireAtTime) {
            $this->crossRedis->expireAt($key, $expireAtTime);
        }
    }

    /**
     * 获取球员真实比赛列表
     * @param $teamIndexId
     * @param $memberIds
     * @return array|bool|string
     */
    public function getMemberMatchList($teamIndexId, $memberIds = []) {
        $key = tt_create_rkey([self::MEMBER_MATCH_LIST_KEY, $teamIndexId]);
        if (!$memberIds) {
            return $this->crossRedis->hGetAll($key);
        }
        return $this->crossRedis->hMGet($key, $memberIds);
    }

    /**
     * 设置球员真实比赛列表(如房间有多场比赛，球员可能只有其中的1场比赛{房间持续多天，则可能有多场比赛})
     * @param $teamIndexId
     * @param $memberMatches
     * @param $expireAtTime
     * @return void
     */
    public function setMemberMatchList($teamIndexId, $memberMatches, $expireAtTime) {
        $key = tt_create_rkey([self::MEMBER_MATCH_LIST_KEY, $teamIndexId]);
        $this->crossRedis->hMSet($key, $memberMatches);
        $this->crossRedis->expireAt($key, $expireAtTime);
    }
}
