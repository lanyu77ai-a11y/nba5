<?php
class Model_Redis_Frame extends Model_Redis_Base {
    /**
     * 玩家头像框列表
     * @var string
     */
    const PLAYER_HEAD_FRAME_LIST = 'player_head_frame_list';

    /**
     * 玩家头像框详情
     */
    const PLAYER_HEAD_FRAME_INFO = 'player_head_frame_info';


    /**
     * 记录玩家上一个头像框的ID
     */
    const PLAYER_LAST_HEAD_FRAME = 'player_last_head_frame_list';


    /**
     * 玩家头像框列表
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerHeadFrameList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_HEAD_FRAME_LIST, $playerId));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * 获取头像框时间
     * @param $playerId
     * @param $frameId
     * @return float
     */
    public function getPlayerHeadFrameScore($playerId, $frameId) {
        $key = tt_create_rkey(array(self::PLAYER_HEAD_FRAME_LIST, $playerId));
        return $this->redis->zScore($key, $frameId);
    }

    /**
     * 添加玩家头像框列表
     * @param $playerId
     * @param $headFrameId
     * @param $limitTime
     * @param $expireTime
     */
    public function addPlayerHeadFrameList($playerId, $headFrameId, $limitTime, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_HEAD_FRAME_LIST, $playerId));
        $this->redis->zAdd($key, $limitTime, $headFrameId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 玩家头像框详情
     * @param $playerId
     * @param $headFrameId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerHeadFrameInfo($playerId, $headFrameId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_HEAD_FRAME_INFO, $playerId, $headFrameId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 添加玩家上一个头像框ID
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerLastHeadFrame($playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_LAST_HEAD_FRAME, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}