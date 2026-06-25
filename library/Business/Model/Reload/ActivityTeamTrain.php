<?php
class Model_Reload_ActivityTeamTrain extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_TRAIN_SECRET);

        /**
         * 密训
         */
        foreach ($activityList as $activityRow){
            $activityId = $activityRow['id'];

            //球队训练阶段
            $key = tt_create_rkey([Model_Redis_PlayerTeamTrain::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId, $activityId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();

            //密训信息
            $playerSecretInfo = Redis('PlayerTeamTrain')->getPlayerTeamTrainStage($playerId, $activityId, ['secret_max_rows','secret_rows','secret_current_rows']);
            $max = (int)$playerSecretInfo['secret_rows'];//生成的最大行
            $currentRow = (int)$playerSecretInfo['secret_current_rows'];//当前行
            if(!empty($currentRow)){
                $currentRow -= 7;//玩家在顶，下面的6行也需要显示
                if($currentRow<=0){
                    $currentRow = 1;
                }
            }
            if(!empty($max)){
                for($floor=$currentRow; $floor<=$max; $floor++){
                    $key = tt_create_rkey([Model_Redis_PlayerTeamTrain::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $activityId, $floor]);
                    $this->redis->expireAt($key, $expireTime);
                    $this->commitMulti();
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
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_TRAIN_SECRET);

        foreach ($activityList as $activityRow){
            $activityId = $activityRow['id'];

            //球队训练阶段
            $playerTeamTrainStageList = Dao('Game_PlayerActivityTeamTrainStage')->query('player_id=? and activity_id=?', [$playerId, $activityId], '*', 'id asc');
            foreach ($playerTeamTrainStageList as $playerTeamTrainStageInfo){
                unset($playerTeamTrainStageInfo['id']);
                Redis('PlayerTeamTrain')->savePlayerTeamTrainStage($playerId, $activityId, $playerTeamTrainStageInfo, $expireTime);
                $this->commitMulti();
            }

            /**
             * 密训
             */

            //球队密训信息(40条足够)正常是30+7
            $playerTeamTrainSecretList = Dao('Game_PlayerActivityTeamTrainSecret')->query('player_id=? and activity_id=?', [$playerId, $activityId], '*', 'floor desc', '0', 40);
            foreach ($playerTeamTrainSecretList as $playerTeamTrainSecretInfo){
                unset($playerTeamTrainSecretInfo['id']);
                Redis('PlayerTeamTrain')->savePlayerSecret($playerId, $activityId, $playerTeamTrainSecretInfo['floor'], $playerTeamTrainSecretInfo, $expireTime);
                $this->commitMulti();
            }

            $this->commitMulti();
        }

        $this->commitMulti();
    }
}