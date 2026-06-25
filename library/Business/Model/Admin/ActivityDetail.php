<?php

/**
 * 活动明细
 */
class Model_Admin_ActivityDetail extends Dao_Static_Activity {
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
        switch ($data['cond_type']??0){
            case 1031://被消耗的道具
                $errorMeg = M('Admin_Validate')->validData(['item'=>$data['cond_refer']??0]);
                break;
            case 1006://月卡
            case 1019:
                $errorMeg = M('Admin_Validate')->validData(['month_card'=>$data['cond_refer']??0]);
                break;
            case 1008://卡包
            case 1009:
            case 1018:
                $errorMeg = M('Admin_Validate')->validData(['card_shop'=>$data['cond_refer']??0]);
                break;
        }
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
        $activityDetail = Dao('Static_ActivityDetail');
        $detailRow = $activityDetail->find('activity_id=? and detail_index=?', [$data['activity_id'], $data['detail_index']]);
        $saveData = [
            'activity_id' => $data['activity_id']??(!empty($detailRow)?$detailRow['activity_id']:0),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:0),
            'description' => $data['description']??(!empty($detailRow)?$detailRow['description']:''),
            'daily' => $data['daily']??(!empty($detailRow)?$detailRow['daily']:0),
            'loop' => $data['loop']??(!empty($detailRow)?$detailRow['loop']:0),
            'loop_max_num' => $data['loop_max_num']??(!empty($detailRow)?$detailRow['loop_max_num']:0),
            'is_gain_more' => $data['is_gain_more']??(!empty($detailRow)?$detailRow['is_gain_more']:0),
            'amount' => $data['amount']??(!empty($detailRow)?$detailRow['amount']:0),
            'cond_type' => $data['cond_type']??(!empty($detailRow)?$detailRow['cond_type']:0),
            'cond_refer' => $data['cond_refer']??(!empty($detailRow)?$detailRow['cond_refer']:0),
            'cond_refer2' => $data['cond_refer2']??(!empty($detailRow)?$detailRow['cond_refer2']:0),
            'cond_refer_contain' => $data['cond_refer_contain']??(!empty($detailRow)?$detailRow['cond_refer_contain']:0),
            'cond_refer2_contain' => $data['cond_refer2_contain']??(!empty($detailRow)?$detailRow['cond_refer2_contain']:0),
            'cond_num' => $data['cond_num']??(!empty($detailRow)?$detailRow['cond_num']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'state' => $data['state']??(!empty($detailRow)?$detailRow['state']:0),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
            'default_show' => $data['default_show']??(!empty($detailRow)?$detailRow['default_show']:0),
            'taggroup' => $data['taggroup']??(!empty($detailRow)?$detailRow['taggroup']:0),
            'score' => $data['score']??(!empty($detailRow)?$detailRow['score']:0),
            'link_url' => $data['link_url']??(!empty($detailRow)?$detailRow['link_url']:''),
        ];
    	if(!empty($detailRow)){
            $saveData['update_time'] = time();
            $bol = $activityDetail->update($saveData, "id=?", [$detailRow['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $saveData['create_time'] = time();
            $maxId = $activityDetail->getMaxId();
            if($maxId < $this->maxId){
                $saveData['id'] = $this->maxId;
            }
            $id = $activityDetail->insert($saveData);
            if(!$id){
                throw new Exception("修改数据失败");
            }
        }
    }
}
