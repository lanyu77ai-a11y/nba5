<?php
class Model_Redis_PlayerOut extends Model_Redis_Base {

    const TABLE_PLAYER_OUT = 'player_out';//账号白单

    /**
     * [setPlayerOut 设置白单账号列表]
     * @param $userId
     * @Author: Lvzhaoxing
     * @Time: 2023/11/9   17:23
     */
    public function setPlayerOut($userId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_OUT, $userId]);
        $this->solidRedis->hMset($key, $field);
    }

    /**
     * [getPlayerOut 获取白单账号]
     * @param $userId
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/11/9   17:24
     */
    public function getPlayerOut($userId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_OUT, $userId]);
        return $this->solidRedis->hMGet($key, $field);
    }

}
