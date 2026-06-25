<?php

/**
 * 巨星时刻阶段得分
 */
class Model_Admin_MomentStageAction extends Dao_Static_ActivityMomentStageAction {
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
        $detail = Dao('Static_ActivityMomentStageAction');
        $row = $detail->find('moment_id=? and detail_index=?', [$data['moment_id'], $data['detail_index']]);
        $saveData = [
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'moment_id' => $data['moment_id']??(!empty($row)?$row['moment_id']:0),
            'stage' => $data['stage']??(!empty($row)?$row['stage']:0),
            'detail_index' => $data['detail_index']??(!empty($row)?$row['detail_index']:0),
            'action_type' => $data['action_type']??(!empty($row)?$row['action_type']:0),
            'rate' => $data['rate']??(!empty($row)?$row['rate']:0),
            'real_rate' => $data['real_rate']??(!empty($row)?$row['real_rate']:0),
            'score' => $data['score']??(!empty($row)?$row['score']:0),
            'free_rate' => $data['free_rate']??(!empty($row)?$row['free_rate']:0),
            'free_score' => $data['free_score']??(!empty($row)?$row['free_score']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
       
    	if(!empty($row)){
            $id = $row['id'];
            $bol = $detail->update($saveData, "id=?", [$row['id']]);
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
        return $id;
    }
}
