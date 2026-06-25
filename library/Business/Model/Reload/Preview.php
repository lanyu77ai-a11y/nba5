<?php
class Model_Reload_Preview extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)) {
            return false;
        }

        //领奖信息
        $ids = Static_Data::getPreviewList();
        foreach ($ids as $id){
            //领奖信息
            $key = tt_create_rkey([Model_Redis_Preview::TABLE_PLAYER_PREVIEW, $playerId, $id]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)) {
            return false;
        }

        //领奖信息
        $playerPreviewList = Dao('Game_PlayerPreview')->query('player_id=?', [$playerId], '*', 'id asc');
        foreach ($playerPreviewList as $playerPreviewInfo){
            unset($playerPreviewInfo['id']);
            Redis('Preview')->savePlayerPreview($playerId, $playerPreviewInfo['preview_id'], $playerPreviewInfo, $expireTime);
            $this->commitMulti();
        }

        $this->commitMulti();
    }
}