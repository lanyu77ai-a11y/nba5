<?php

/**
 * 强手棋明细等级
 */
class Model_Admin_MonopolyDetailLevel extends Dao_Static_ActivityMonopolyDetailLevel {
    //id从这里自增
    private $maxId = 1000001;
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){

    }
    /**
     * [saveData 保存活动明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data){
        $detail = Dao('Static_ActivityMonopolyDetailLevel');
        $detailRow = $detail->find('monopoly_detail_id=? and level=?', [$data['monopoly_detail_id'], $data['level']]);
        $saveData = [
            'monopoly_detail_id' => $data['monopoly_detail_id']??(!empty($detailRow)?$detailRow['monopoly_detail_id']:0),
            'level' => $data['level']??(!empty($detailRow)?$detailRow['level']:0),
            'num' => $data['num']??(!empty($detailRow)?$detailRow['num']:0),
        ];
       
    	if(!empty($detailRow)){
            $bol = $detail->update($saveData, "id=?", [$detailRow['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $maxId = $detail->getMaxId();
            if($maxId < $this->maxId){
                $saveData['id'] = $this->maxId;
            }
            $id = $detail->insert($saveData);
            if(!$id){
                throw new Exception("修改数据失败");
            }
        }
    }
}
