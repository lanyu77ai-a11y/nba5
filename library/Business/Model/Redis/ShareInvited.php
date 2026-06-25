<?php

/**
 * @Notes:邀请人记录被邀请人的注册，充值总数
 * @Interface Model_Redis_ShareInvited
 * @author: Lvzhaoxing
 * @Time: 2023/8/21   13:43
 */
class Model_Redis_ShareInvited extends Model_Redis_Base {

    const TABLE_PLAYER_SHARE_INVITED = 'player_share_invited';//被邀请人的注册，充值表

    const PLAYER_SHARE_INVITED_LIST = 'reload_player_share_invited_list';//邀请人邀请的玩家集合


    /**
     * [getShareInvitedInfo 获取被邀请人的注册，充值]
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   14:08
     */
    public function getShareInvitedInfo($playerId,$batchNo,$invitedThirdUid, $field){
        if(strpos($invitedThirdUid, ':') !== false){
            $invitedThirdUid = str_replace(":", "-", $invitedThirdUid);
        }
        $key = tt_create_rkey([self::TABLE_PLAYER_SHARE_INVITED, $playerId, $batchNo, $invitedThirdUid]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipeGetShareInvitedList 批量获取]
     * @param $playerId
     * @param $batchNo
     * @param $invitedThirdUids
     * @param array $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   11:33
     */
    public function pipeGetShareInvitedList($playerId,$batchNo,$invitedThirdUids, $field=[]){
        $keys= [];
        foreach ($invitedThirdUids as $invitedThirdUid) {
            if(strpos($invitedThirdUid, ':') !== false){
                $invitedThirdUid = str_replace(":", "-", $invitedThirdUid);
            }
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_SHARE_INVITED, $playerId, $batchNo, $invitedThirdUid]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }


    /**
     * [setShareInvited 保存被邀请人的注册，充值]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   14:10
     */
    public function setShareInvited($playerId, $batchNo,$invitedThirdUid, $field, $expireTime){
        if(strpos($invitedThirdUid, ':') !== false){
            $invitedThirdUid = str_replace(":", "-", $invitedThirdUid);
        }
        $key = tt_create_rkey([self::TABLE_PLAYER_SHARE_INVITED, $playerId, $batchNo, $invitedThirdUid]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [incrShareInvited 自增]
     * @param $playerId
     * @param $batchNo
     * @param $invitedThirdUid
     * @param $filedName
     * @param int $count
     * @Author: Lvzhaoxing
     * @Time: 2023/8/24   16:16
     */
    public function incrShareInvited($playerId, $batchNo, $invitedThirdUid, $filedName, $count, $expireTime){
        if(strpos($invitedThirdUid, ':') !== false){
            $invitedThirdUid = str_replace(":", "-", $invitedThirdUid);
        }
        $key = tt_create_rkey([self::TABLE_PLAYER_SHARE_INVITED, $playerId, $batchNo, $invitedThirdUid]);
        $this->redis->hIncrBy($key, $filedName, $count);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [addShareInvitedThirdUid 设置邀请人获得的被邀请人third_uid集合]
     * @param $playerId
     * @param $invitedThirdUid
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/24   17:35
     */
    public function addShareInvitedThirdUid($playerId, $batchNo, $invitedThirdUid, $expireTime){
        if(strpos($invitedThirdUid, ':') !== false){
            $invitedThirdUid = str_replace(":", "-", $invitedThirdUid);
        }
        $key = tt_create_rkey([self::PLAYER_SHARE_INVITED_LIST, $playerId, $batchNo]);
        $this->redis->sAdd($key, $invitedThirdUid);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getShareInvitedThirdUid 获取邀请人获得的被邀请人third_uid集合]
     * @param $playerId
     * @return array|bool|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/24   17:36
     */
    public function getShareInvitedThirdUid($playerId, $batchNo){
        $key = tt_create_rkey([self::PLAYER_SHARE_INVITED_LIST, $playerId, $batchNo]);
        return $this->redis->sMembers($key);
    }

}
