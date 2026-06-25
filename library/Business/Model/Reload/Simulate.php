<?php
class Model_Reload_Simulate extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {

        $week = tt_monday_date_format();
        $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_MATE, $playerId, $week]);
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_ROOM, $playerId]);
        $this->redis->expireAt($key, $expireTime);

        $playerSimulateRoomInfo = Redis('Simulate')->getPlayerSimulateRoomInfo($playerId, ['room_id']);
        if(!empty($playerSimulateRoomInfo['room_id'])){
            $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $playerSimulateRoomInfo['room_id']]);
            $this->redis->expireAt($key, $expireTime);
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
        $week = tt_monday_date_format();
        $playerSimulateMateInfo = Dao("Game_PlayerSimulateMate")->find('player_id = ? and batch_no=?', array($playerId, $week), 'mate_num,batch_no', 'id desc');
        if(!empty($playerSimulateMateInfo)){
            $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_MATE, $playerId, $playerSimulateMateInfo['batch_no']]);
            $this->redis->expireAt($key, $expireTime);
        }
        $this->commitMulti();

        $playerSimulateRoomInfo = Dao('Game_PlayerSimulateRoom')->find('player_id=?', [$playerId]);
        if(!empty($playerSimulateRoomInfo['room_id'])){
            $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_ROOM, $playerId]);
            $this->redis->expireAt($key, $expireTime);

            $playerSimulateCardsInfo = Dao('Game_PlayerSimulateCards')->find('player_id=? and room_id=?', [$playerId, $playerSimulateRoomInfo['room_id']]);
            if(!empty($playerSimulateCardsInfo['room_id'])){
                $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $playerSimulateCardsInfo['room_id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
            /*foreach ($playerSimulateCardsList as $playerSimulateCardsInfo){
                $key = tt_create_rkey([Model_Redis_Simulate::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $playerSimulateCardsInfo['room_id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }*/
            $this->commitMulti();
        }
        $this->commitMulti();
    }
}