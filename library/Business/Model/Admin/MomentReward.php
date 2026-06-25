<?php

/**
 * 巨星时刻奖励
 */
class Model_Admin_MomentReward extends Dao_Static_ActivityMomentReward {
    //id从这里自增
    private $maxId = 1000001;
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }
    }
    /**
     * [saveData 保存活动明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data){
        $detail = Dao('Static_ActivityMomentReward');
        $detailRow = $detail->find('moment_id=? and detail_index=?', [$data['moment_id'], $data['detail_index']]);
        $saveData = [
            'moment_id' => $data['moment_id']??(!empty($detailRow)?$detailRow['moment_id']:0),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:0),
            'type' => $data['type']??(!empty($detailRow)?$detailRow['type']:0),
            'score' => $data['score']??(!empty($detailRow)?$detailRow['score']:0),
            'limit_times' => $data['limit_times']??(!empty($detailRow)?$detailRow['limit_times']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'assess' => $data['assess']??(!empty($detailRow)?$detailRow['assess']:''),
        ];
       
    	if(!empty($detailRow)){
            $id = $detailRow['id'];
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
        return $id;
    }
}
