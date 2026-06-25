<?php
/**
 * 玩家
 */
class Model_Admin_Player extends Model_User_Base {

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $playerIds = json_decode($data['id'], 1);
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
        $playerIds = json_decode($data['id'], 1);
        if(!is_array($playerIds)){
            $playerIds = [$playerIds];
        }
        foreach ($playerIds as $playerId){
            $playerName = $data['player_name']??'';
            $state = $data['state']??'';
            $isOut = $data['is_out']??'';
            $resource = $data['resource']??'';
            M('User_Player')->setPlayerId($playerId);
            $resource = json_decode($resource, 1);
            if(is_array($resource) && !empty($resource) && count($resource) != count($resource,1)){//必须是[[type, id, num]]格式
                $exchange = [];
                tt_reward_to_exchange($resource, $exchange);
                M('User_Player')->exchange($exchange, 1);
            }
            //更新用户状态
            $saveData = [];
            if($state !== '' && in_array($state, [0,1]) && $state != $userRow[$playerId]['state']){
                $saveData['state'] = $state;
            }
            if(!empty($playerName) && $playerName!=$userRow[$playerId]['player_name']){
                $saveData['player_name'] = $playerName;
            }
            if($isOut !== '' && in_array($isOut, [0,1]) && $isOut != $userRow[$playerId]['is_out']){
                $saveData['is_out'] = $isOut;
            }
            if(!empty($saveData)){
                Redis('Player')->save($playerId, $saveData);
            }
        }

        return ['id'=>$playerIds];
    }

    /**
     * 卡包统计
     * @param $cardShopId
     * @return array
     */
    public function cardShopStat($cardShopId) {
        $result = [
            'players' => 0,
            'times' => 0,
            'total' => 0,
        ];

        $stat = Redis('CardShop')->getCardShopStat($cardShopId);
        $result['times'] = $stat[0] ?? 0;
        if(isset($stat[0])) {
            unset($stat[0]);
        }
        if($stat) {
            $result['total'] = current($stat);
        }
        $result['players'] = (int)Redis('CardShop')->getCardShopPlayerCount($cardShopId);
        return $result;
    }

    /**
     * 教练卡包统计
     * @param $cardShopId
     * @return array
     */
    public function coachCardShopStat($cardShopId) {
        $result = [
            'players' => 0,
            'times' => 0,
            'total' => 0,
        ];

        $stat = Redis('CoachCardShop')->getCoachCardShopStat($cardShopId);
        $result['times'] = $stat[0] ?? 0;
        if(isset($stat[0])) {
            unset($stat[0]);
        }
        if($stat) {
            $result['total'] = current($stat);
        }
        $result['players'] = (int)Redis('CoachCardShop')->getCoachCardShopPlayerCount($cardShopId);
        return $result;
    }

    /**
     * 教练徽章统计
     * @param $cardShopId
     * @return array
     */
    public function coachBadgeShopStat($cardShopId) {
        $result = [
            'players' => 0,
            'times' => 0,
            'total' => 0,
        ];

        $stat = Redis('CoachBadgeShop')->getCoachBadgeShopStat($cardShopId);
        $result['times'] = $stat[0] ?? 0;
        if(isset($stat[0])) {
            unset($stat[0]);
        }
        if($stat) {
            $result['total'] = current($stat);
        }
        $result['players'] = (int)Redis('CoachBadgeShop')->getCoachBadgeShopPlayerCount($cardShopId);
        return $result;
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