<?php

/**
 * @Notes:账号白单
 * @Interface Model_Admin_CardBook
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:47
 */
class Model_Admin_PlayerOut extends Model_User_Base {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $playerLoginTimeList = Redis('Player')->getPlayerList($data['user_id']);
        if(empty($playerLoginTimeList)){
            E(-500,'玩家不存在');
        }
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $userId = (int)$data['user_id'];
        $playerOutInfo = Redis('PlayerOut')->getPlayerOut($userId, ['state','create_time', 'delete_time']);
        $saveData = [];
        if(empty($playerOutInfo['create_time'])){
            $saveData['create_time'] = tt_time();
        }
        if(empty($data['state'])){//删除
            $saveData['delete_time'] = tt_time();
        }
        if($playerOutInfo['state'] != $data['state']){
            $saveData['state'] = $data['state'];
            Redis('PlayerOut')->setPlayerOut($userId, $saveData);
        }
        return ['id'=>1];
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
