<?php

class Model_Admin_ActivityTeamTrain extends Dao_Static_ActivityTeamTrainSecretEventChild {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->findById($data['id']??0);
        switch ($data['_action']){
            case 'add':
            case 'copy':
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']??0);
                }
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
        }
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0,'reward@1'=>$data['reward_detail_id']??0,'reward@2'=>$data['kill_reward_detail_id']??0,'reward@3'=>$data['kill_reward_detail2_id']??0,'reward@4'=>$data['kill_sp_reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveDataBatch 批量复制]
     * @param $data
     * @param $row
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   17:48
     */
    public function saveDataBatch($data){
        $list = json_decode($data['data'], true);
        $this->beginTransaction();
        $ids = [];
        try {
            foreach ($list as $info){
                $row = [];
                $info['_action'] = $data['_action'];
                $this->validData($info, $row);
                $ids[] = $this->saveData($info, $row)['id'];
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'event_type'=> $data['event_type']??(!empty($row)?$row['event_type']:0),
            'stage_id'=> $data['stage_id']??(!empty($row)?$row['stage_id']:0),
            'image'=> $data['image']??(!empty($row)?$row['image']:''),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'blood'=> $data['blood']??(!empty($row)?$row['blood']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'kill_reward_detail_id'=> $data['kill_reward_detail_id']??(!empty($row)?$row['kill_reward_detail_id']:0),
            'kill_reward_detail2_id'=> $data['kill_reward_detail2_id']??(!empty($row)?$row['kill_reward_detail2_id']:0),
            'kill_sp_reward_detail_id'=> $data['kill_sp_reward_detail_id']??(!empty($row)?$row['kill_sp_reward_detail_id']:0),
            'weight'=> $data['weight']??(!empty($row)?$row['weight']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol===false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500, '新增数据失败');
            }
        }
        return ['id'=>$id];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::activityTeamTrain($id);
    }
}
