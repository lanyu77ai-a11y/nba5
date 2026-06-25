<?php

/**
 * @Notes:称号
 * @Interface Model_Redis_Title
 * @author: Lvzhaoxing
 * @Time: 2023/8/11   14:53
 */
class Model_Redis_Title extends Model_Redis_Base {
    const TABLE_PLAYER_TITLE = 'player_title';//玩家获得的称号表
    const PLAYER_TITLES = 'player_title_list';//玩家获得的称号id集合
    const TABLE_PLAYER_TITLE_BATTLE = 'player_title_battle';//玩家上阵称号表


    /**
     * [setTitle 玩家获得称号]
     * @param $playerId
     * @param array $fields
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   13:43
     */
    public function setTitle($playerId, $titleId, $fields, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TITLE, $playerId, $titleId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setTitleList 玩家获取的称号id集合]
     * @param $playerId
     * @param $titleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/30   13:12
     */
    public function setTitleList($playerId, $titleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_TITLES, $playerId]);
        $this->redis->sAdd($key, $titleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getTitleInfo 称号信息]
     * @param $playerId
     * @param $titleId
     * @param array $field
     * @return mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   13:56
     */
    public function getTitleInfo($playerId, $titleId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_TITLE, $playerId, $titleId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [getTitleList 获取玩家获取的称号id集合]
     * @param $playerId
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/8/30   13:16
     */
    public function getTitleList($playerId){
        $key = tt_create_rkey([self::PLAYER_TITLES, $playerId]);
        return $this->redis->sMembers($key);
    }

    /**
     * [pipeTitle 批量获取称号]
     * @param $playerId
     * @param $titleIds
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   14:04
     */
    public function pipeTitle($playerId, $titleIds, $field=[]){
        $keys = [];
        foreach ($titleIds as $titleId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_TITLE, $playerId, $titleId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getTitleBattleInfo 获取上阵称号]
     * @param $playerId
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   17:23
     */
    public function getTitleBattleInfo($playerId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_TITLE_BATTLE, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setTitleBattle 保存上阵称号]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   17:38
     */
    public function setTitleBattle($playerId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TITLE_BATTLE, $playerId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [incrTitleUnlockNum 解锁个数]
     * @param $playerId
     * @param int $count
     * @Author: Lvzhaoxing
     * @Time: 2023/9/4   19:53
     */
    public function incrTitleUnlockNum($playerId, $count, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TITLE_BATTLE, $playerId]);
        $this->redis->hIncrBy($key, 'unlock_num', $count);
        $this->redis->expireAt($key, $expireTime);
    }
}
