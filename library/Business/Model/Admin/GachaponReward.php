<?php

/**
 * 扭蛋机奖励
 */
class Model_Admin_GachaponReward extends Dao_Static_GachaponReward {
    public function __construct() {
        parent::__construct();
    }
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->find('gachapon_id=? and detail_index=?', [$data['gachapon_id'], $data['detail_index']]);
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }
        //唯一检测
        $exitRow = $this->find('gachapon_id=? and num=? and id != ?', [$data['gachapon_id'], $data['num'], $row['id']??0]);
        if(!empty($exitRow)){
            throw new Exception('已存在相同num值');
        }
        $exitRow = $this->find('gachapon_id=? and detail_index=? and id != ?', [$data['gachapon_id'], $data['detail_index'], $row['id']??0]);
        if(!empty($exitRow)){
            throw new Exception('已存在相同detail_index值');
        }
    }
    /**
     * [saveData 保存活动明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $saveData = [
            'gachapon_id' => $data['gachapon_id']??(!empty($row)?$row['gachapon_id']:0),
            'title' => $data['title']??(!empty($detailRow)?$detailRow['title']:''),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:0),
            'num' => $data['num']??(!empty($row)?$row['num']:99999),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
    	if(!empty($row)){
            $bol = $this->update($saveData, "id=?", [$row['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $id = $this->insert($saveData);
            if(!$id){
                throw new Exception("修改数据失败");
            }
        }
    }
}
