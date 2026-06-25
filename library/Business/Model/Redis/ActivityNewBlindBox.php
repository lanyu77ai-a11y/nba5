<?php

class Model_Redis_ActivityNewBlindBox extends Model_Redis_Base {
    /**
     * 玩家参与盲盒表
     */
    const TABLE_PLAYER_ACTIVITY_BLIND_BOX = 'player_activity_blind_box';

    /**
     * 盒子奖励抽取次数
     */
    const TABLE_BLIND_BOX_DRAW = 'player_activity_blind_box_draw';
    //第多少次中了大奖(最高级别的奖励)
    const BLIND_BOX_BIG_PRICE_MAX_NUM = 'blind_box_big_price_max_num';
    //电视墙
    const BLIND_BOX_REWARD_SHOW_LIST = 'blind_box_reward_show_list';
    //全服奖励完成进度
    const TABLE_PLAYER_ACTIVITY_BLIND_BOX_REFER = 'player_activity_blind_box_refer';
    //中全服奖励的玩家
    const BLIND_BOX_SERVER_LIST = 'blind_box_server_list';
    /**
     * [getPlayerBlindBoxInfo 获取玩家参与记录]
     * @param $playerId
     * @param $activityId
     * @param $boxId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   15:19
     */
    public function getPlayerBlindBoxInfo($playerId, $activityId, $boxId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX, $playerId, $activityId, $boxId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerBlindBox 设置玩家抽取盲盒]
     * @param $playerId
     * @param $activityId
     * @param $boxId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   16:56
     */
    public function setPlayerBlindBox($playerId, $activityId, $boxId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX, $playerId, $activityId, $boxId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [incrPlayerBlindBox 玩家抽取扭蛋次数]
     * @param $playerId
     * @param $activityId
     * @param $boxId
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   17:04
     */
    public function incrPlayerBlindBox($playerId, $activityId, $boxId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX, $playerId, $activityId, $boxId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [pipeBlindBoxDraw 批量获取盲盒盒子奖励抽取次数]
     * @param $playerId
     * @param $activityId
     * @param $boxIdsDetailIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   16:40
     */
    public function pipeBlindBoxDraw($playerId, $activityId, $boxIdsDetailIds){
        $keys = [];
        foreach ($boxIdsDetailIds as $boxIdsDetailId){
            $keys[] = tt_create_rkey([self::TABLE_BLIND_BOX_DRAW, $playerId, $activityId, $boxIdsDetailId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', ['num']);
    }

    /**
     * [incrBlindBoxDraw 设置盲盒盒子奖励抽取次数]
     * @param $playerId
     * @param $boxId
     * @param $boxDetailId
     * @param $value
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   16:33
     */
    public function incrBlindBoxDraw($playerId, $activityId, $boxDetailId, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_BLIND_BOX_DRAW, $playerId, $activityId, $boxDetailId]);
        $this->redis->hIncrBy($key, 'num', $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 设置盲盒盒子奖励抽取次数
     */
    public function saveBlindBoxerDraw($playerId, $activityId, $boxDetailId, $expireTime){
        $key = tt_create_rkey([self::TABLE_BLIND_BOX_DRAW, $playerId, $activityId, $boxDetailId]);
        $this->redis->hMSet($key, ['num'=>0]);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 设置盲盒盒子奖励抽取次数
     */
    public function saveBlindBoxerDrawReload($playerId, $activityId, $boxDetailId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_BLIND_BOX_DRAW, $playerId, $activityId, $boxDetailId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setBigPriceMaxNum 设置第多少次中了大奖]
     * @param $serverId
     * @param $activityId
     * @param $boxId
     * @param $value
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   15:34
     */
    public function setBigPriceMaxNum($serverId, $activityId, $boxId, $value, $expireTime){
        $key = tt_create_rkey([self::BLIND_BOX_BIG_PRICE_MAX_NUM, $serverId, $activityId, $boxId]);
        $this->solidRedis->set($key, $value);
        $this->solidRedis->expireAt($key, $expireTime+7*86400);
    }

    /**
     * [getBigPriceMaxNum 获取第多少次中了大奖]
     * @param $serverId
     * @param $activityId
     * @param $boxId
     * @return array|bool|string
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   15:52
     */
    public function getBigPriceMaxNum($serverId, $activityId, $boxId){
        $key = tt_create_rkey([self::BLIND_BOX_BIG_PRICE_MAX_NUM, $serverId, $activityId, $boxId]);
        return $this->solidRedis->get($key);
    }

    /**
     * [pushPlayerRewardShowList 设置电视墙]
     * @param $serverId
     * @param $activityId
     * @param $boxId
     * @param $value
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   17:15
     */
    public function pushPlayerRewardShowList($serverId, $activityId, $boxId, $value, $expireTime){
        $key = tt_create_rkey([self::BLIND_BOX_REWARD_SHOW_LIST, $serverId, $activityId, $boxId]);
        $this->solidRedis->lPush($key, $value);
        $this->solidRedis->expireAt($key, $expireTime+7*86400);
    }

    /**
     * [rangePlayerRewardShowList 获取电视墙]
     * @param $serverId
     * @param $activityId
     * @param $boxId
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   17:15
     */
    public function rangePlayerRewardShowList($serverId, $activityId, $boxId){
        $key = tt_create_rkey([self::BLIND_BOX_REWARD_SHOW_LIST, $serverId, $activityId, $boxId]);
        return $this->solidRedis->lRange($key, 0, -1);
    }

    /**
     * [getPlayerBlindBoxRefer 获取奖励进度]
     * @param $playerId
     * @param $boxId
     * @param $num
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   14:09
     */
    public function getPlayerBlindBoxRefer($playerId, $activityId, $boxId, $type, $num, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX_REFER, $playerId, $activityId, $boxId, $type, $num]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerBlindBoxRefer 批量获取奖励进度]
     * @param $playerId
     * @param $boxId
     * @param $nums
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   14:28
     */
    public function pipePlayerBlindBoxRefer($playerId, $activityId, $boxId, $type, $nums, $field){
        $keys = [];
        foreach ($nums as $num){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX_REFER, $playerId, $activityId, $boxId, $type, $num]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerBlindBoxRefer 设置全服奖励进度]
     * @param $playerId
     * @param $boxId
     * @param $num
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   14:11
     */
    public function setPlayerBlindBoxRefer($playerId, $activityId, $boxId, $type, $num, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_BLIND_BOX_REFER, $playerId, $activityId, $boxId, $type, $num]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setBlindBoxReferServer 设置中全服目标奖励的玩家信息]
     * @param $serverId
     * @param $value
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/31   14:43
     */
    public function setBlindBoxReferServer($serverId, $activityId, $boxId, $num, $field, $expireTime){
        $key = tt_create_rkey([self::BLIND_BOX_SERVER_LIST, $serverId, $activityId, $boxId, $num]);
        $this->solidRedis->hMSet($key, $field);
        $this->solidRedis->expireAt($key, $expireTime+7*86400);
    }

    /**
     * [getBlindBoxReferServer 获取中全服目标奖励的玩家信息]
     * @param $serverId
     * @param $activityId
     * @param $boxId
     * @param $num
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/1/31   14:46
     */
    public function getBlindBoxReferServer($serverId, $activityId, $boxId, $num, $field=[]){
        $key = tt_create_rkey([self::BLIND_BOX_SERVER_LIST, $serverId, $activityId, $boxId, $num]);
        return $this->getInfoByKey($key, $field, true);
    }

}
