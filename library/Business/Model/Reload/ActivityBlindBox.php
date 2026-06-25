<?php
class Model_Reload_ActivityBlindBox extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_BLIND_BOX);
        foreach ($activityList as $activityInfo){
            //获取盒子
            $boxList = Static_Data::getActivityBlindBoxList($activityInfo['id']);
            foreach ($boxList as $boxRow){
                $key = tt_create_rkey([Model_Redis_ActivityBlindBox::TABLE_PLAYER_ACTIVITY_BLIND_BOX, $playerId, $activityInfo['id'], $boxRow['id']]);
                $this->redis->expireAt($key, $expireTime);

                $boxerDetailList = Static_Data::getActivityBlindBoxDetailList($boxRow['id']);
                foreach ($boxerDetailList as $boxerDetailRow){
                    $key = tt_create_rkey([Model_Redis_ActivityNewBlindBox::TABLE_BLIND_BOX_DRAW, $playerId, $activityInfo['id'], $boxerDetailRow['id']]);
                    $this->redis->expireAt($key, $expireTime);
                }
                $types = Model_User_ActivityBlindBox::TYPES;
                foreach ($types as $type){
                    $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxRow['id'], $type);
                    foreach ($boxRewardList as $boxRewardRow){
                        $key = tt_create_rkey([Model_Redis_ActivityBlindBox::TABLE_PLAYER_ACTIVITY_BLIND_BOX_REFER, $playerId, $boxRow['id'], $type, $boxRewardRow['num']]);
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_BLIND_BOX);
        foreach ($activityList as $activityInfo){
            $playerBlindBoxList = Dao("Game_PlayerActivityBlindBox")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
            foreach($playerBlindBoxList as $info){
                Redis('ActivityBlindBox')->setPlayerBlindBox($playerId, $info['activity_id'], $info['box_id'], $info, $expireTime);
                $boxDetailList = Static_Data::getActivityBlindBoxDetailList($info['box_id']);
                foreach ($boxDetailList as $boxDetailRow){
                    $playerBoxDrawList = Dao('Game_PlayerActivityBlindBoxDraw')->query('player_id=? and activity_id=? and detail_id=?', [$playerId, $info['activity_id'], $boxDetailRow['id']]);
                    foreach ($playerBoxDrawList as $playerBoxDrawInfo){
                        unset($playerBoxDrawInfo['id']);
                        Redis('ActivityNewBlindBox')->saveBlindBoxerDrawReload($playerId, $info['activity_id'], $playerBoxDrawInfo['detail_id'], $playerBoxDrawInfo, $expireTime);
                    }
                }

                $playerBoxReferList = Dao('Game_PlayerActivityBlindBoxRefer')->query('player_id=? and box_id=?', [$playerId, $info['box_id']]);
                foreach ($playerBoxReferList as $playerBoxRefer){
                    unset($playerBoxRefer['id']);
                    Redis('ActivityBlindBox')->setPlayerBlindBoxRefer($playerId, $info['activity_id'], $info['box_id'], $playerBoxRefer['type'], $playerBoxRefer['num'], $playerBoxRefer, $expireTime);
                }
            }
        }
        $this->commitMulti();
    }
}