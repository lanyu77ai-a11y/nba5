<?php
class Model_Redis_ExternalPlayer extends Model_Redis_Base {
    /**
     * code表
     * @var string
     */
    const TABLE_CODE = 'user_code';

    const TABLE_EXTERNAL_PLAYER = 'external_player';//外部玩家信息
    const EXTERNAL_PLAYER_BALLOT_RELATION = 'external_player_ballot_relation';//冗余投票关系
    const TABLE_EXTERNAL_PLAYER_BALLOT = 'external_player_ballot';//投票信息
    const EXTERNAL_BALLOT_RANK = 'external_ballot_rank';//排行榜
    const EXTERNAL_BALLOT_CARD_NUM = 'external_ballot_card_num';//玩家卡牌投票次数
    const TABLE_EXTERNAL_BALLOT_BATCH = 'external_ballot_batch';//7日批次
    const EXTERNAL_BALLOT_PLAYER_RANK_LAST_TIME = 'external_ballot_player_rank_last_time';//最后票选时间(7日排行排行榜使用)

    /**
     * 获取用户token
     * @param $userCode
     * @param array $fields
     * @return array
     */
    public function getUserCodeInfo($userCode, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_CODE, $userCode));
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * 获取当前已登录用户信息
     *
     * @param string $userTokens
     * @return int|array
     */
    public function getUserByToken(string $userTokens){
        $userTokens = explode('-', $userTokens);
        $userCode = $userTokens[0] ?? '';
        $userToken = $userTokens[1] ?? '';

        // 根据token获取用户信息
        $localUserToken = $this->getUserCodeInfo($userCode, array('token', 'expire_time', 'tzpt_user_id'));
        //redis不存在或者已过期
        if(empty($localUserToken['token']) || $localUserToken['expire_time'] < tt_time()){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }

        if (!$userToken) {
            E(Constant_Status::PLATFORM_TOKEN_EMPTY);
        }

        //参数非法
        if($localUserToken['token'] != $userToken){
            E(Constant_Status::PLATFORM_TOKEN_REPLACEMENT);
        }

        return $localUserToken;
    }

    /**
     * @param $userCode
     * @param $fields
     */
    public function setUserCodeInfo($userCode, $fields) {
        $key = tt_create_rkey(array(self::TABLE_CODE, $userCode));
        $this->crossRedis->hMSet($key, $fields);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * [getExternalPlayerInfo 获取外部用户信息]
     * @param $uid
     * @param $isMaster
     * @return array|null
     * @Time: 2024/11/13   18:46
     */
    public function getExternalPlayerInfo($uid, $field=[]){
        $key = tt_create_rkey(array(self::TABLE_EXTERNAL_PLAYER, $uid));
        return $this->crossRedis->hMGet($key, $field);
    }

    /**
     * [setExternaPlayerInfo 保存外部用户信息]
     * @param $uid
     * @param $field
     * @Time: 2024/11/14   11:13
     */
    public function setExternaPlayerInfo($uid, $field){
        $key = tt_create_rkey(array(self::TABLE_EXTERNAL_PLAYER, $uid));
        $this->crossRedis->hMSet($key, $field);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * [pipeGetBallotRelation 批量获取冗余投票信息]
     * @param $uids
     * @param $roomId
     * @param $field
     * @return mixed
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   15:59
     */
    public function pipeGetBallotRelation($uids, $roomId, $field){
        $keys = [];
        foreach ($uids as $uid){
            $keys[] = tt_create_rkey(array(self::EXTERNAL_PLAYER_BALLOT_RELATION, $uid, $roomId));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setBallotRelation 保存冗余投票信息]
     * 包含用户名，用户头像，用户投票时间
     * @param $uid
     * @param $roomId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   15:57
     */
    public function setBallotRelation($uid, $roomId, $field){
        $key = tt_create_rkey(array(self::EXTERNAL_PLAYER_BALLOT_RELATION, $uid, $roomId));
        $this->crossRedis->hMSet($key, $field);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * [getPlayerBallotInfo 获取票选信息]
     * @param $uid
     * @param $roomId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   14:19
     */
    public function getPlayerBallotInfo($uid, $roomId, $field){
        $key = tt_create_rkey([self::TABLE_EXTERNAL_PLAYER_BALLOT, $uid, $roomId]);
        return $this->crossRedis->hMGet($key, $field);
    }

    /**
     * [pipePlayerBallot 批量获取票选信息]
     * @param $uid
     * @param $roomIds
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   15:16
     */
    public function pipePlayerBallot($uid, $roomIds, $field){
        $keys = [];
        foreach ($roomIds as $roomId){
            $keys[] = tt_create_rkey([self::TABLE_EXTERNAL_PLAYER_BALLOT, $uid, $roomId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerBallotInfo 保存票选信息]
     * @param $uid
     * @param $roomId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   14:19
     */
    public function setPlayerBallotInfo($uid, $roomId, $field){
        $key = tt_create_rkey([self::TABLE_EXTERNAL_PLAYER_BALLOT, $uid, $roomId]);
        $this->crossRedis->hMSet($key, $field);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * [getBallotRank 获取排行榜]
     * @param $key
     * @param $start
     * @param $end
     * @param $withScores
     * @return array|null
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   14:34
     */
    public function getBallotRank($type, $roomId, $start, $end, $withScores = true) {
        $key = tt_create_rkey([self::EXTERNAL_BALLOT_RANK, $type, $roomId]);
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * [getMyBallotRank 我的排名]
     * @Time: 2024/11/15   13:54
     */
    public function getMyBallotRank($type, $roomId, $uid){
        $key = tt_create_rkey([self::EXTERNAL_BALLOT_RANK, $type, $roomId]);
        return (int)$this->crossRedis->zScore($key, $uid);
    }

    /**
     * [setBallotRank 保存排行榜]
     * @param $uid
     * @param $roomId
     * @param $score
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   14:34
     */
    public function setBallotRank($type, $uid, $roomId, $score){
        $key = tt_create_rkey([self::EXTERNAL_BALLOT_RANK, $type, $roomId]);
        $this->crossRedis->zAdd($key, $score, $uid);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * 获取卡牌投票次数
     */
    public function getBallotNum($type, $roomId, $field){
        $key = tt_create_rkey([self::EXTERNAL_BALLOT_CARD_NUM, $type, $roomId]);
        return $this->crossRedis->hMGet($key, $field);
    }

    /**
     * [incrBallotNum 卡牌投票次数 ]
     * @param $type
     * @param $roomId
     * @param $num
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   14:51
     */
    public function incrBallotNum($type, $roomId, $num, $field){
        $key = tt_create_rkey([self::EXTERNAL_BALLOT_CARD_NUM, $type, $roomId]);
        $this->crossRedis->hIncrBy($key, $field, $num);
        $this->crossRedis->expire($key, 86400 * 30);
    }

    /**
     * [getBallotBatch 7日榜单批次]
     * @param $id
     * @param $period
     * @Time: 2024/11/21   18:11
     */
    public function getBallotBatch($id, $field){
        $key = tt_create_rkey([self::TABLE_EXTERNAL_BALLOT_BATCH, $id]);
        return $this->crossRedis->hMGet($key, $field);
    }

    /**
     * [saveBallotBatch 保存日榜单批次]
     * @param $id
     * @param $period
     * @Author: Lvzhaoxing
     * @Time: 2024/11/21   18:12
     */
    public function saveBallotBatch($id, $field){
        $key = tt_create_rkey([self::TABLE_EXTERNAL_BALLOT_BATCH, $id]);
        $this->crossRedis->hMSet($key, $field);
    }


}