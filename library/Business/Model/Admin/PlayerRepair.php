<?php
/**
 * 玩家数据修正
 */
class Model_Admin_PlayerRepair extends Model_User_Base {

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $playerIds = json_decode($data['player_ids'], 1);
        if(!is_array($playerIds)){
            $playerIds = [$playerIds];
        }
        $list = [];
        foreach ($playerIds as $playerId){
            $userRow = Redis('Player')->getPlayerById($playerId, ['id', 'state','player_name','is_out']);
            if(empty($userRow['id'])){
                E(-500,'用户不存在:'.$playerId);
            }
            $list[$playerId] = $userRow;
        }

        $row = $list;
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $userRow){
        $playerIds = json_decode($data['player_ids'], 1);
        if(!is_array($playerIds)){
            $playerIds = [$playerIds];
        }
        $refers = [];
        if(!empty($data['refer'])){
            $refers = [
                $data['type'] => $data['refer']
            ];
        }
        foreach ($playerIds as $playerId){//TODO::这里不支持nba3.0的切换
            M('Common_Tracer')->activity([
                $data['type'] => $data['num'],
            ], $playerId, tt_time(),
                $refers
            );
            Redis()->commitMulti();
        }

        return ['id'=>$playerIds];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){

    }
}