<?php
class Model_Reload_TeamTrain extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            return false;
        }

        //球队训练
        foreach (Model_User_TeamTrain::TRAIN_TYPE as $staticType){
            $key = tt_create_rkey([Model_Redis_TeamTrain::TABLE_PLAYER_TEAM_TRAIN, $playerId, $staticType]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

        /**
         * 密训
         */

        //密训信息
        $playerSecretInfo = Redis('TeamTrain')->getPlayerTeamTrainStage($playerId, ['secret_max_rows','secret_rows','secret_current_rows']);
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
                $key = tt_create_rkey([Model_Redis_TeamTrain::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $floor]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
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
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TEAM_TRAIN)) {
            return false;
        }

        //球队训练
        $playerTeamTrainList = Dao('Game_PlayerTeamTrain')->query('player_id=?', [$playerId], '*', 'id asc');
        foreach ($playerTeamTrainList as $playerTeamTrainInfo){
            unset($playerTeamTrainInfo['id']);
            Redis('TeamTrain')->savePlayerTeamTrain($playerId, $playerTeamTrainInfo['type'], $playerTeamTrainInfo, $expireTime);
            $this->commitMulti();
        }

        //球队训练阶段
        $playerTeamTrainStageList = Dao('Game_PlayerTeamTrainStage')->query('player_id=?', [$playerId], '*', 'id asc');
        foreach ($playerTeamTrainStageList as $playerTeamTrainStageInfo){
            unset($playerTeamTrainStageInfo['id']);
            Redis('TeamTrain')->savePlayerTeamTrainStage($playerId, $playerTeamTrainStageInfo, $expireTime);
            $this->commitMulti();
        }


        /**
         * 密训
         */

        //球队密训信息(40条足够)正常是30+7
        $playerTeamTrainSecretList = Dao('Game_PlayerTeamTrainSecret')->query('player_id=?', [$playerId], '*', 'floor desc', '0', 40);
        foreach ($playerTeamTrainSecretList as $playerTeamTrainSecretInfo){
            unset($playerTeamTrainSecretInfo['id']);
            Redis('TeamTrain')->savePlayerSecret($playerId, $playerTeamTrainSecretInfo['floor'], $playerTeamTrainSecretInfo, $expireTime);
            $this->commitMulti();
        }

        $this->commitMulti();
    }
}